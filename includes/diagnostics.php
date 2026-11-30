<?php
/**
 * Avvisi di conflitto in bacheca e verifica della homepage.
 *
 * @package mb-getterms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin attivi che entrano in conflitto (altri CMP o altri inseritori di GTM).
 *
 * @param bool $only_cmp Solo gli altri CMP, senza i controlli su GTM.
 * @return array Elenco di messaggi.
 */
function mb_gt_detect_conflicts( $only_cmp = false ) {
	$active = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	$folders = array();
	foreach ( $active as $plugin ) {
		$folders[] = strtolower( strtok( $plugin, '/' ) );
	}

	$cmps = array(
		'complianz-gdpr'                    => 'Complianz',
		'complianz-gdpr-premium'            => 'Complianz Premium',
		'cookiebot'                         => 'Cookiebot',
		'cookie-law-info'                   => 'CookieYes',
		'cookieyes'                         => 'CookieYes',
		'iubenda-cookie-law-solution'       => 'iubenda',
		'borlabs-cookie'                    => 'Borlabs Cookie',
		'real-cookie-banner'                => 'Real Cookie Banner',
		'real-cookie-banner-pro'            => 'Real Cookie Banner Pro',
		'gdpr-cookie-compliance'            => 'GDPR Cookie Compliance',
		'cookie-notice'                     => 'Cookie Notice',
		'getterms-cookie-consent-policies'  => 'GetTerms (plugin ufficiale)',
	);

	$messages = array();
	foreach ( $cmps as $folder => $label ) {
		if ( in_array( $folder, $folders, true ) ) {
			$messages[] = $label . ' è attivo: con il banner GetTerms avresti due CMP. Disattivalo.';
		}
	}
	if ( ! $only_cmp && mb_gt_get( 'gtm_enabled' ) ) {
		if ( in_array( 'duracelltomi-google-tag-manager', $folders, true ) && mb_gt_gtm4wp_prints_container() ) {
			$messages[] = 'GTM4WP inserisce anche lui il container GTM (doppio caricamento). In Impostazioni → Google Tag Manager imposta "Container code placement" su "Off": i dati e-commerce nel dataLayer continuano a funzionare.';
		}
		if ( in_array( 'google-site-kit', $folders, true ) ) {
			$tags = mb_gt_sitekit_snippets();
			if ( $tags ) {
				$messages[] = 'Site Kit by Google inserisce ' . implode( ' e ', $tags ) . ' (doppio caricamento con GTM). In Site Kit → Impostazioni disattiva l\'inserimento dello snippet per questi servizi.';
			}
		}
		// Plugin di snippet: avviso solo se uno snippet attivo contiene davvero GTM o gtag.
		if ( in_array( 'insert-headers-and-footers', $folders, true ) ) {
			$names = mb_gt_wpcode_gtm_snippets();
			if ( $names ) {
				$messages[] = 'WPCode: ' . mb_gt_snippet_list( $names ) . ' contiene GTM o gtag (doppio caricamento). Disattiva lo snippet: GTM lo inserisce già questo plugin.';
			}
		}
		if ( in_array( 'header-footer-code-manager', $folders, true ) ) {
			$names = mb_gt_hfcm_gtm_snippets();
			if ( $names ) {
				$messages[] = 'Header Footer Code Manager: ' . mb_gt_snippet_list( $names ) . ' contiene GTM o gtag (doppio caricamento). Disattiva lo snippet: GTM lo inserisce già questo plugin.';
			}
		}
	}
	return $messages;
}

/**
 * GTM4WP stampa il container? Solo se ha un ID e il posizionamento non è "Off".
 *
 * @return bool
 */
function mb_gt_gtm4wp_prints_container() {
	$opt = get_option( 'gtm4wp-options', array() );
	if ( ! is_array( $opt ) || empty( $opt['gtm-code'] ) ) {
		return false;
	}
	$off = defined( 'GTM4WP_PLACEMENT_OFF' ) ? (int) GTM4WP_PLACEMENT_OFF : 3;
	return ! isset( $opt['gtm-code-placement'] ) || (int) $opt['gtm-code-placement'] !== $off;
}

/**
 * Servizi per cui Site Kit inserisce il proprio snippet (GA4, Tag Manager, Google Ads).
 *
 * @return array Etichette dei servizi.
 */
function mb_gt_sitekit_snippets() {
	$active  = (array) get_option( 'googlesitekit_active_modules', array() );
	$modules = array(
		'analytics-4' => array( 'googlesitekit_analytics-4_settings', 'measurementID', 'il tag GA4' ),
		'tagmanager'  => array( 'googlesitekit_tagmanager_settings', 'containerID', 'il container GTM' ),
		'ads'         => array( 'googlesitekit_ads_settings', 'conversionID', 'il tag Google Ads' ),
	);
	$tags = array();
	foreach ( $modules as $slug => $m ) {
		if ( ! in_array( $slug, $active, true ) ) {
			continue;
		}
		$s = get_option( $m[0], array() );
		if ( ! is_array( $s ) || empty( $s[ $m[1] ] ) ) {
			continue;
		}
		if ( ! isset( $s['useSnippet'] ) || $s['useSnippet'] ) {
			$tags[] = $m[2];
		}
	}
	return $tags;
}

/**
 * Il codice contiene GTM o gtag?
 *
 * @param string $code Codice dello snippet.
 * @return bool
 */
function mb_gt_code_has_gtm( $code ) {
	return (bool) preg_match( '#googletagmanager\.com|\bGTM-[A-Z0-9]{4,10}\b|\bgtag\s*\(#i', (string) $code );
}

/**
 * Elenco leggibile dei nomi degli snippet.
 *
 * @param array $names Nomi.
 * @return string
 */
function mb_gt_snippet_list( array $names ) {
	$names = array_slice( $names, 0, 5 );
	return ( count( $names ) > 1 ? 'gli snippet «' : 'lo snippet «' ) . implode( '», «', $names ) . '»';
}

/**
 * Snippet WPCode attivi (post "wpcode" pubblicati) che contengono GTM o gtag.
 *
 * @return array Titoli degli snippet.
 */
function mb_gt_wpcode_gtm_snippets() {
	$names = array();
	$posts = get_posts(
		array(
			'post_type'        => 'wpcode',
			'post_status'      => 'publish',
			'numberposts'      => 200,
			'suppress_filters' => true,
		)
	);
	foreach ( $posts as $post ) {
		if ( mb_gt_code_has_gtm( $post->post_content ) ) {
			$names[] = '' !== $post->post_title ? $post->post_title : '#' . $post->ID;
		}
	}
	// Header e footer globali di WPCode (versione lite).
	$global = (string) get_option( 'ihaf_insert_header', '' ) . (string) get_option( 'ihaf_insert_body', '' ) . (string) get_option( 'ihaf_insert_footer', '' );
	if ( mb_gt_code_has_gtm( $global ) ) {
		$names[] = 'Header & Footer globale';
	}
	return $names;
}

/**
 * Snippet attivi di Header Footer Code Manager che contengono GTM o gtag.
 *
 * @return array Nomi degli snippet.
 */
function mb_gt_hfcm_gtm_snippets() {
	global $wpdb;
	$table = $wpdb->prefix . 'hfcm_scripts';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array();
	}
	$rows  = $wpdb->get_results( "SELECT name, snippet FROM `{$table}` WHERE status = 'active'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$names = array();
	foreach ( (array) $rows as $row ) {
		if ( mb_gt_code_has_gtm( $row->snippet ) ) {
			$names[] = (string) $row->name;
		}
	}
	return $names;
}

/**
 * ID dei gtag.js inseriti direttamente nella pagina (fuori da GTM).
 *
 * @param string $html HTML della pagina.
 * @return array Es. array( 'AW-16481231912', 'G-ABC123' ).
 */
function mb_gt_gtag_ids( $html ) {
	preg_match_all( '#googletagmanager\.com/gtag/js\?id=((?:G|AW|UA|DC)-[A-Za-z0-9]+)#', (string) $html, $m );
	return array_values( array_unique( array_map( 'strtoupper', $m[1] ) ) );
}

/**
 * gtag.js inseriti volutamente da plugin noti: ID => nome del plugin.
 * Google for WooCommerce mette la conversione acquisto (AW-...), Site Kit GA4/Ads.
 * Altri ID si aggiungono con il filtro mb_gt_expected_gtag_ids.
 *
 * @return array
 */
function mb_gt_expected_gtag_ids() {
	$known = array();
	if ( defined( 'WC_GLA_VERSION' ) || class_exists( 'Automattic\WooCommerce\GoogleListingsAndAds\PluginFactory' ) ) {
		$action = get_option( 'gla_ads_conversion_action' );
		if ( is_array( $action ) && ! empty( $action['conversion_id'] ) ) {
			$known[ strtoupper( $action['conversion_id'] ) ] = 'Google for WooCommerce';
		}
	}
	if ( defined( 'GOOGLESITEKIT_VERSION' ) ) {
		$ga4 = get_option( 'googlesitekit_analytics-4_settings' );
		if ( is_array( $ga4 ) && ! empty( $ga4['measurementID'] ) ) {
			$known[ strtoupper( $ga4['measurementID'] ) ] = 'Site Kit by Google';
		}
		$ads = get_option( 'googlesitekit_ads_settings' );
		if ( is_array( $ads ) && ! empty( $ads['conversionID'] ) ) {
			$known[ strtoupper( $ads['conversionID'] ) ] = 'Site Kit by Google';
		}
	}
	return (array) apply_filters( 'mb_gt_expected_gtag_ids', $known );
}

/**
 * Conta GTM e gtag diretti in un HTML.
 * I gtag.js di plugin noti (vedi mb_gt_expected_gtag_ids) non sono un doppio caricamento.
 *
 * @param string $html HTML della pagina.
 * @return array ids, loaders, gtag, gtag_ids, gtag_unknown, gtag_known, dup.
 */
function mb_gt_gtm_scan_html( $html ) {
	preg_match_all( '#GTM-[A-Z0-9]{4,10}#', $html, $ids );
	$ids      = array_values( array_unique( $ids[0] ) );
	$loaders  = preg_match_all( '#googletagmanager\.com/gtm\.js#', $html );
	$gtag_ids = mb_gt_gtag_ids( $html );
	$expected = mb_gt_expected_gtag_ids();
	$known    = array();
	$unknown  = array();
	foreach ( $gtag_ids as $gid ) {
		if ( isset( $expected[ $gid ] ) ) {
			$known[ $gid ] = $expected[ $gid ];
		} else {
			$unknown[] = $gid;
		}
	}
	return array(
		'ids'          => $ids,
		'loaders'      => (int) $loaders,
		'gtag'         => (bool) $gtag_ids,
		'gtag_ids'     => $gtag_ids,
		'gtag_unknown' => $unknown,
		'gtag_known'   => $known,
		'dup'          => $loaders > 1 || count( $ids ) > 1 || (bool) $unknown,
	);
}

/**
 * Esito della verifica GTM sulla homepage, in cache per 12 ore.
 * Restituisce null se la homepage non si può scaricare.
 *
 * @param string|null $html HTML già scaricato (aggiorna la cache).
 * @return array|null
 */
function mb_gt_home_gtm_status( $html = null ) {
	if ( null === $html ) {
		$cached = get_transient( 'mb_gt_home_gtm' );
		if ( is_array( $cached ) ) {
			return $cached['ok'] ? $cached : null;
		}
		$response = wp_remote_get(
			add_query_arg( 'mb_gt_check', time(), home_url( '/' ) ),
			array(
				'timeout'    => 8,
				'user-agent' => 'Mozilla/5.0 (mB GetTerms check)',
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( 'mb_gt_home_gtm', array( 'ok' => false ), HOUR_IN_SECONDS );
			return null;
		}
		$html = (string) wp_remote_retrieve_body( $response );
	}
	$status       = mb_gt_gtm_scan_html( $html );
	$status['ok'] = true;
	set_transient( 'mb_gt_home_gtm', $status, 12 * HOUR_IN_SECONDS );
	return $status;
}

/**
 * Messaggi da mostrare: i conflitti con altri CMP sempre; quelli su GTM solo se la
 * homepage carica davvero GTM o gtag due volte (o se non si riesce a verificarla).
 *
 * @param array|null $scan Esito di mb_gt_home_gtm_status().
 * @return array
 */
function mb_gt_conflict_messages( $scan ) {
	$all = mb_gt_detect_conflicts();
	if ( null === $scan || ! mb_gt_get( 'gtm_enabled' ) ) {
		return $all;
	}
	$messages = mb_gt_detect_conflicts( true );
	if ( $scan['dup'] ) {
		$gtm_msgs = array_values( array_diff( $all, $messages ) );
		if ( $gtm_msgs ) {
			$messages = array_merge( $messages, $gtm_msgs );
		} else {
			$loaders = isset( $scan['loaders'] ) ? (int) $scan['loaders'] : 0;
			$ids     = isset( $scan['ids'] ) ? (array) $scan['ids'] : array();
			// Cache della 1.4.7 senza l'elenco degli ID: vale come gtag sconosciuto.
			$unknown = isset( $scan['gtag_unknown'] ) ? (array) $scan['gtag_unknown'] : ( empty( $scan['gtag'] ) ? array() : array( 'ID non letto' ) );
			if ( $loaders > 1 || count( $ids ) > 1 ) {
				$messages[] = 'La homepage carica Google Tag Manager più di una volta ('
					. ( $ids ? implode( ', ', $ids ) . ', ' : '' ) . 'loader gtm.js: ' . $loaders
					. '). Cerca chi lo inserisce: tema, altri plugin o codice nell\'header.';
			}
			if ( $unknown ) {
				$messages[] = 'La homepage carica gtag.js fuori da GTM (' . implode( ', ', $unknown ) . '). '
					. 'Se lo stesso ID è anche in GTM, visite o conversioni vengono contate due volte: cerca chi lo inserisce (tema, plugin o codice nell\'header). '
					. 'Se è voluto, dichiaralo con il filtro mb_gt_expected_gtag_ids.';
			}
		}
	}
	return $messages;
}

// La verifica della homepage va rifatta quando cambiano le impostazioni o i plugin attivi.
foreach ( array( 'update_option_' . MB_GT_OPTION, 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete' ) as $mb_gt_hook ) {
	add_action(
		$mb_gt_hook,
		function () {
			delete_transient( 'mb_gt_home_gtm' );
		}
	);
}

/**
 * Avviso in bacheca quando il banner è attivo e ci sono conflitti.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! mb_gt_get( 'enabled' ) ) {
			return;
		}
		// Solo in Bacheca, nella pagina Plugin e nelle impostazioni del plugin.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'settings_page_' . MB_GT_SLUG ), true ) ) {
			return;
		}
		$conflicts = mb_gt_conflict_messages( mb_gt_get( 'gtm_enabled' ) ? mb_gt_home_gtm_status() : null );
		if ( ! $conflicts ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>mB GetTerms Consent:</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $conflicts as $msg ) {
			echo '<li>' . esc_html( $msg ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/**
 * AJAX: scarica la homepage e la analizza.
 */
add_action(
	'wp_ajax_mb_gt_check',
	function () {
		check_ajax_referer( 'mb_gt_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permessi insufficienti.' );
		}

		$url      = add_query_arg( 'mb_gt_check', time(), home_url( '/' ) );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 25,
				'user-agent' => 'Mozilla/5.0 (mB GetTerms check)',
			)
		);
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( 'Impossibile scaricare la homepage: ' . $response->get_error_message() );
		}
		$html = (string) wp_remote_retrieve_body( $response );
		$code = (int) wp_remote_retrieve_response_code( $response );

		$checks = array();
		$add    = function ( $status, $text ) use ( &$checks ) {
			$checks[] = array(
				'status' => $status,
				'text'   => $text,
			);
		};

		$add( 200 === $code ? 'ok' : 'warn', 'Homepage: HTTP ' . $code . ', ' . size_format( strlen( $html ) ) . '.' );

		// Banner GetTerms.
		$blockers = preg_match_all( '#<script[^>]+src=["\'][^"\']*gettermscmp\.com/cookie-consent/blocker/#i', $html );
		$widgets  = preg_match_all( '#<script[^>]+src=["\'][^"\']*gettermscmp\.com/cookie-consent/widget/#i', $html );
		if ( 1 === $blockers && 1 === $widgets ) {
			$add( 'ok', 'Banner GetTerms presente una volta (blocker + widget).' );
		} elseif ( 0 === $blockers ) {
			$add( mb_gt_get( 'enabled' ) ? 'error' : 'info', 'Banner GetTerms non trovato' . ( mb_gt_get( 'enabled' ) ? ' (attivo nelle impostazioni: svuota la cache).' : ' (plugin non attivo).' ) );
		} else {
			$add( 'error', 'Banner GetTerms duplicato: ' . $blockers . ' blocker e ' . $widgets . ' widget. Controlla plugin ufficiale / tema.' );
		}

		// Il blocker è il primo script dell'head?
		$head_end = stripos( $html, '</head>' );
		$head     = false === $head_end ? $html : substr( $html, 0, $head_end );
		$pos_b    = stripos( $head, 'gettermscmp.com/cookie-consent/blocker/' );
		if ( $blockers && false !== $pos_b ) {
			// Tutti i tag <script> che aprono prima del blocker.
			preg_match_all( '#<script\b[^>]*>#i', substr( $head, 0, $pos_b ), $before, PREG_OFFSET_CAPTURE );
			$before   = $before[0];
			// L'ultimo è il tag del blocker stesso se l'attributo src è dentro quel tag.
			if ( $before ) {
				$last = end( $before );
				if ( false === strpos( substr( $head, $last[1], $pos_b - $last[1] ), '>' ) ) {
					array_pop( $before );
				}
			}
			$external = array();
			$inline   = array();
			foreach ( $before as $tag ) {
				$snippet = trim( preg_replace( '/\s+/', ' ', substr( $head, $tag[1], 140 ) ) );
				if ( preg_match( '#\ssrc\s*=#i', $tag[0] ) ) {
					$external[] = $snippet;
				} elseif ( ! preg_match( '#type\s*=\s*["\']?(application/(ld\+)?json|text/template|text/x-template)#i', $tag[0] ) ) {
					$inline[] = $snippet;
				}
			}
			if ( $external ) {
				$add( 'error', 'Il blocker NON è il primo script: prima ci sono ' . count( $external ) . ' script esterni. Primo: ' . $external[0] );
			} elseif ( $inline ) {
				$add( 'warn', 'Prima del blocker ci sono ' . count( $inline ) . ' script inline (di solito innocui: non caricano risorse esterne). Primo: ' . $inline[0] );
			} else {
				$add( 'ok', 'Il blocker GetTerms è il primo script dell\'head.' );
			}
		}

		// GTM.
		preg_match_all( '#GTM-[A-Z0-9]{4,10}#', $html, $ids );
		$ids     = array_values( array_unique( $ids[0] ) );
		$loaders = preg_match_all( '#googletagmanager\.com/gtm\.js#', $html );
		if ( ! $ids && ! $loaders ) {
			$add( mb_gt_gtm_id() ? 'error' : 'info', 'Nessun Google Tag Manager trovato.' );
		} else {
			$add( 1 === $loaders && count( $ids ) === 1 ? 'ok' : 'warn', 'GTM trovati: ' . ( $ids ? implode( ', ', $ids ) : 'ID non leggibile' ) . ' — loader gtm.js: ' . $loaders . '.' );
			if ( $blockers ) {
				$pos_blocker = stripos( $html, 'gettermscmp.com/cookie-consent/blocker/' );
				$pos_gtm     = stripos( $html, 'googletagmanager.com/gtm.js' );
				if ( false !== $pos_gtm ) {
					$add( $pos_gtm > $pos_blocker ? 'ok' : 'error', $pos_gtm > $pos_blocker ? 'GTM viene caricato dopo il banner.' : 'GTM viene caricato PRIMA del banner GetTerms.' );
				}
			}
		}
		$expected = mb_gt_expected_gtag_ids();
		foreach ( mb_gt_gtag_ids( $html ) as $gid ) {
			if ( isset( $expected[ $gid ] ) ) {
				$add( 'info', 'gtag.js ' . $gid . ' inserito da ' . $expected[ $gid ] . ' (previsto): in GTM non deve esserci la stessa conversione, altrimenti viene contata due volte.' );
			} else {
				$add( 'warn', 'gtag.js ' . $gid . ' inserito fuori da GTM: va spostato in GTM, oppure dichiarato con il filtro mb_gt_expected_gtag_ids se è voluto.' );
			}
		}

		// Altri CMP attivi: cerca solo dentro i tag <script> (src o contenuto),
		// così testi, immagini o CSS che citano il nome di un CMP non contano.
		$signatures = array(
			'#complianz[^"\'\s]*\.js|var\s+complianz\s*=|cmplz-cookiebanner#i' => 'Complianz',
			'#consent(cdn)?\.cookiebot\.(com|eu)#i'                                => 'Cookiebot',
			'#cdn-cookieyes\.com|cookie-law-info[^"\'\s]*\.js#i'                     => 'CookieYes',
			'#(cdn|cs)\.iubenda\.com|_iub\s*=#i'                                      => 'iubenda',
			'#borlabs-cookie[^"\'\s]*\.js|BorlabsCookie#i'                            => 'Borlabs Cookie',
			'#real-cookie-banner[^"\'\s]*\.js|realCookieBanner#i'                     => 'Real Cookie Banner',
		);
		preg_match_all( '#<script\b[^>]*>.*?</script>#is', $html, $scripts );
		$scripts = implode( "\n", $scripts[0] );
		$found   = array();
		foreach ( $signatures as $pattern => $label ) {
			if ( preg_match( $pattern, $scripts ) ) {
				$found[ $label ] = $label;
			}
		}
		$add( $found ? 'error' : 'ok', $found ? 'Script di altri CMP attivi nella pagina: ' . implode( ', ', $found ) . '.' : 'Nessun altro CMP attivo nella pagina.' );

		$scan = 200 === $code ? mb_gt_home_gtm_status( $html ) : null;
		foreach ( mb_gt_conflict_messages( $scan ) as $msg ) {
			$add( 'warn', $msg );
		}

		wp_send_json_success( $checks );
	}
);
