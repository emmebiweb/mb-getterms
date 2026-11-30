<?php
/**
 * Sincronizzazione con GetTerms: dati dell'API, aggiornamento automatico giornaliero
 * e avviso per le pagine che usano policy non più presenti su GetTerms.
 *
 * @package mb-getterms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizza la risposta dell'API GetTerms (a volte è JSON codificato più volte).
 *
 * @param mixed $data Risposta.
 * @return array|null
 */
function mb_gt_decode_api_response( $data ) {
	for ( $i = 0; $i < 3 && is_string( $data ); $i++ ) {
		$decoded = json_decode( $data, true );
		if ( null === $decoded ) {
			return null;
		}
		$data = $decoded;
	}
	return ( is_array( $data ) && ! empty( $data['token'] ) && ! empty( $data['widget_slug'] ) ) ? $data : null;
}

/**
 * Salva i dati restituiti dall'API GetTerms.
 *
 * @param array $data Dati API decodificati.
 * @return array Impostazioni aggiornate.
 */
function mb_gt_store_api_data( array $data ) {
	$languages = array();
	if ( ! empty( $data['available_languages'] ) && is_array( $data['available_languages'] ) ) {
		foreach ( $data['available_languages'] as $code => $name ) {
			$languages[ sanitize_key( $code ) ] = sanitize_text_field( is_string( $name ) ? $name : $code );
		}
	}
	$policies = array();
	if ( ! empty( $data['available_policies'] ) && is_array( $data['available_policies'] ) ) {
		foreach ( $data['available_policies'] as $p ) {
			$policies[] = sanitize_key( $p );
		}
	}
	$current = mb_gt_get();
	$default = mb_gt_norm_lang( isset( $data['default_language'] ) ? sanitize_text_field( $data['default_language'] ) : '' );

	$values = array(
		'source'           => 'token',
		'token'            => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $data['token'] ),
		'widget_slug'      => sanitize_text_field( $data['widget_slug'] ),
		'languages'        => $languages,
		'policies'         => array_values( array_unique( $policies ) ),
		'default_language' => $default,
		'last_sync'        => time(),
	);
	if ( empty( $current['lang'] ) ) {
		$values['lang'] = $default;
	}
	mb_gt_update( $values );
	return mb_gt_get();
}

/**
 * Scarica i dati della proprietà GetTerms (lato server).
 *
 * @param string $token Token GetTerms.
 * @return array|WP_Error Dati decodificati.
 */
function mb_gt_fetch_api_data( $token ) {
	$token = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $token );
	if ( ! $token ) {
		return new WP_Error( 'mb_gt_no_token', 'Token mancante.' );
	}
	$host     = wp_parse_url( home_url(), PHP_URL_HOST );
	$origin   = 'https://' . $host;
	$response = wp_remote_get(
		'https://app.getterms.io/api/wp-plugin/v1/' . rawurlencode( $token ) . '?dm=' . rawurlencode( base64_encode( $origin ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		array(
			'timeout' => 15,
			'headers' => array(
				'X-Site-Domain' => $host,
				'Origin'        => $origin,
				'Referer'       => admin_url(),
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'mb_gt_network', 'Errore di rete: ' . $response->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	$data = mb_gt_decode_api_response( $body );
	if ( 200 !== $code || ! $data ) {
		$msg  = json_decode( $body, true );
		$text = ( is_array( $msg ) && ! empty( $msg['message'] ) ) ? $msg['message'] : 'risposta non valida (HTTP ' . $code . ')';
		return new WP_Error( 'mb_gt_api', 'GetTerms: ' . sanitize_text_field( $text ) );
	}
	return $data;
}

/*
 * ------------------------------------------------------------------
 * Sincronizzazione automatica giornaliera.
 * Aggiorna policy, lingue e banner da GetTerms (non tocca le impostazioni del sito).
 * Se GetTerms non risponde restano i dati precedenti.
 * ------------------------------------------------------------------
 */

define( 'MB_GT_CRON_HOOK', 'mb_gt_daily_sync' );

add_action(
	'init',
	function () {
		$active = 'token' === mb_gt_get( 'source' ) && mb_gt_get( 'token' );
		$next   = wp_next_scheduled( MB_GT_CRON_HOOK );
		if ( $active && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', MB_GT_CRON_HOOK );
		} elseif ( ! $active && $next ) {
			wp_clear_scheduled_hook( MB_GT_CRON_HOOK );
		}
	}
);

add_action(
	MB_GT_CRON_HOOK,
	function () {
		if ( 'token' !== mb_gt_get( 'source' ) || ! mb_gt_get( 'token' ) ) {
			return;
		}
		$data = mb_gt_fetch_api_data( mb_gt_get( 'token' ) );
		if ( is_wp_error( $data ) ) {
			update_option( 'mb_gt_auto_sync', array( 'time' => time(), 'ok' => false, 'error' => $data->get_error_message() ), false );
			return;
		}
		mb_gt_store_api_data( $data );
		update_option( 'mb_gt_auto_sync', array( 'time' => time(), 'ok' => true, 'error' => '' ), false );
	}
);

register_deactivation_hook(
	MB_GT_DIR . 'mb-getterms.php',
	function () {
		wp_clear_scheduled_hook( MB_GT_CRON_HOOK );
	}
);

/*
 * ------------------------------------------------------------------
 * Policy usate nelle pagine ma non più presenti su GetTerms.
 * ------------------------------------------------------------------
 */

/**
 * Nome canonico di una policy (terms / terms-of-service -> tos, cookies -> cookie, acceptable-use -> aup).
 *
 * @param string $policy Nome policy.
 * @return string
 */
function mb_gt_policy_key( $policy ) {
	// Nomi dell'API GetTerms (terms-of-service, cookies, acceptable-use) e alias degli shortcode.
	$map    = array(
		'terms'            => 'tos',
		'terms-of-service' => 'tos',
		'cookies'          => 'cookie',
		'acceptable-use'   => 'aup',
		'acceptable_use'   => 'aup',
	);
	$policy = strtolower( trim( (string) $policy ) );
	return isset( $map[ $policy ] ) ? $map[ $policy ] : $policy;
}

/**
 * Policy disponibili su GetTerms (nomi canonici). Vuoto = elenco non noto (es. embed code).
 *
 * @return array
 */
function mb_gt_available_policies() {
	$policies = mb_gt_get( 'policies' );
	if ( is_string( $policies ) ) {
		$policies = json_decode( $policies, true );
	}
	return is_array( $policies ) ? array_values( array_unique( array_map( 'mb_gt_policy_key', $policies ) ) ) : array();
}

/**
 * Contenuti pubblicati che usano policy non disponibili, in cache per 12 ore.
 *
 * @param bool $refresh Ricalcola ignorando la cache.
 * @return array Lista di [ post_id, title, policies[] ].
 */
function mb_gt_missing_policy_usage( $refresh = false ) {
	$available = mb_gt_available_policies();
	if ( ! $available ) {
		return array();
	}
	$cached = $refresh ? false : get_transient( 'mb_gt_missing_policies' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$like_a = '%' . $wpdb->esc_like( 'mb_getterms_policy' ) . '%';
	$like_b = '%' . $wpdb->esc_like( '[getterms_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, p.post_title, p.post_content, m.meta_value AS builder
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_elementor_data'
			WHERE p.post_status = 'publish' AND p.post_type NOT IN ('revision','nav_menu_item')
			AND ( p.post_content LIKE %s OR p.post_content LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s )
			LIMIT 200",
			$like_a,
			$like_b,
			$like_a,
			$like_b
		)
	);
	$out = array();
	foreach ( (array) $rows as $row ) {
		$text  = $row->post_content . ' ' . wp_unslash( (string) $row->builder );
		$found = array();
		if ( preg_match_all( '#\[mb_getterms_policy\b([^\]]*)\]#i', $text, $m ) ) {
			foreach ( $m[1] as $attrs ) {
				$type    = preg_match( '#type\s*=\s*[\\\\"\']*([a-z_-]+)#i', $attrs, $t ) ? $t[1] : 'privacy';
				$found[] = mb_gt_policy_key( $type );
			}
		}
		if ( preg_match_all( '#\[getterms_([a-z-]+)_[a-z_]+\]#i', $text, $m ) ) {
			foreach ( $m[1] as $type ) {
				$found[] = mb_gt_policy_key( $type );
			}
		}
		$missing = array_values( array_diff( array_unique( $found ), $available ) );
		if ( $missing ) {
			$out[] = array(
				'id'       => (int) $row->ID,
				'title'    => $row->post_title,
				'policies' => $missing,
			);
		}
	}
	set_transient( 'mb_gt_missing_policies', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

// La verifica si rifà quando cambiano le impostazioni (sincronizzazione) o un contenuto.
add_action( 'update_option_' . MB_GT_OPTION, function () {
	delete_transient( 'mb_gt_missing_policies' );
} );
add_action( 'save_post', function () {
	delete_transient( 'mb_gt_missing_policies' );
} );

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$usage = mb_gt_missing_policy_usage();
		if ( ! $usage ) {
			return;
		}
		$items = array();
		foreach ( $usage as $u ) {
			$items[] = '<a href="' . esc_url( get_edit_post_link( $u['id'] ) ) . '">' . esc_html( $u['title'] ? $u['title'] : '#' . $u['id'] ) . '</a> (' . esc_html( implode( ', ', $u['policies'] ) ) . ')';
		}
		echo '<div class="notice notice-warning"><p><strong>mB GetTerms:</strong> queste pagine mostrano policy che non esistono più su GetTerms (i visitatori non vedono nulla): '
			. wp_kses_post( implode( ', ', $items ) )
			. '. Togli lo shortcode dalla pagina o ricrea la policy su GetTerms.</p></div>';
	}
);
