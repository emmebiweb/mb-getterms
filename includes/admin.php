<?php
/**
 * Pagina impostazioni, sincronizzazione col token GetTerms, link azione.
 *
 * @package mb-getterms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Voce di menu in Impostazioni.
 */
add_action(
	'admin_menu',
	function () {
		add_options_page(
			'mB GetTerms Consent',
			'GetTerms (mB)',
			'manage_options',
			MB_GT_SLUG,
			'mb_gt_render_settings_page'
		);
	}
);

/**
 * Link "Impostazioni" nella lista plugin.
 */
add_filter(
	'plugin_action_links_' . MB_GT_BASENAME,
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . MB_GT_SLUG ) ) . '">Impostazioni</a>' );
		return $links;
	}
);

/**
 * Registrazione opzione.
 */
add_action(
	'admin_init',
	function () {
		register_setting(
			'mb_gt_group',
			MB_GT_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'mb_gt_sanitize_settings',
				'default'           => mb_gt_defaults(),
			)
		);
	}
);

/**
 * Estrae UUID, lingua e auto-detect da un embed code GetTerms.
 *
 * @param string $code Embed code incollato.
 * @return array|null { slug, lang, auto }
 */
function mb_gt_parse_embed_code( $code ) {
	if ( preg_match( '#gettermscmp\.com/cookie-consent/(?:blocker|widget)/([a-f0-9-]{36})/([a-z]{2,3}(?:[-_][a-z0-9]{2,4})?)(\?auto=true)?#i', (string) $code, $m ) ) {
		return array(
			'slug' => strtolower( $m[1] ),
			'lang' => mb_gt_norm_lang( $m[2] ),
			'auto' => ! empty( $m[3] ),
		);
	}
	return null;
}

/**
 * Sanitizza il form, preservando i dati sincronizzati che non sono nel form.
 *
 * @param mixed $input Dati inviati.
 * @return array
 */
function mb_gt_sanitize_settings( $input ) {
	$current = mb_gt_get();
	$input   = is_array( $input ) ? $input : array();

	// Chiamate interne (mb_gt_update) passano l'array completo: lo accettiamo così com'è.
	if ( isset( $input['widget_slug'] ) && ! isset( $input['_form'] ) ) {
		return array_merge( mb_gt_defaults(), $input );
	}

	$out = $current;

	$out['enabled']      = empty( $input['enabled'] ) ? 0 : 1;
	$out['auto_detect']  = empty( $input['auto_detect'] ) ? 0 : 1;
	$out['lang_mode']    = ( isset( $input['lang_mode'] ) && 'site' === $input['lang_mode'] ) ? 'site' : 'fixed';
	$out['lang']         = isset( $input['lang'] ) ? mb_gt_norm_lang( sanitize_text_field( $input['lang'] ) ) : $current['lang'];
	$out['gtm_enabled']  = empty( $input['gtm_enabled'] ) ? 0 : 1;
	$out['gtm_noscript'] = empty( $input['gtm_noscript'] ) ? 0 : 1;
	$out['gtm4wp_lists'] = empty( $input['gtm4wp_lists'] ) ? 0 : 1;
	// L'interruttore Meta si vede solo con Facebook for WooCommerce attivo: altrimenti il valore resta quello salvato.
	if ( isset( $input['_meta_consent_shown'] ) ) {
		$out['meta_consent'] = empty( $input['meta_consent'] ) ? 0 : 1;
	}
	$out['cookie_list']  = empty( $input['cookie_list'] ) ? 0 : 1;
	$out['btn_home_only'] = empty( $input['btn_home_only'] ) ? 0 : 1;

	// Pulsante preferenze cookie.
	$out['btn_style'] = ( isset( $input['btn_style'] ) && 'custom' === $input['btn_style'] ) ? 'custom' : 'original';
	$out['btn_shape'] = ( isset( $input['btn_shape'] ) && 'round' === $input['btn_shape'] ) ? 'round' : 'square';
	$out['btn_side']  = ( isset( $input['btn_side'] ) && 'right' === $input['btn_side'] ) ? 'right' : 'left';
	$out['btn_vside'] = ( isset( $input['btn_vside'] ) && 'top' === $input['btn_vside'] ) ? 'top' : 'bottom';
	foreach ( array( 'btn_bg', 'btn_bg_hover', 'btn_icon' ) as $key ) {
		$color       = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
		$out[ $key ] = $color ? $color : $current[ $key ];
	}
	$ranges = array(
		'btn_width'    => array( 20, 120 ),
		'btn_height'   => array( 20, 120 ),
		'btn_offset_x' => array( 0, 500 ),
		'btn_offset_y' => array( 0, 1000 ),
	);
	foreach ( array( 'policy_cookie_page', 'policy_privacy_page' ) as $key ) {
		$out[ $key ] = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : (int) $current[ $key ];
	}

	$radius             = isset( $input['btns_radius'] ) ? trim( (string) $input['btns_radius'] ) : (string) $current['btns_radius'];
	$out['btns_radius'] = ( '' === $radius ) ? '' : max( 0, min( 100, (int) $radius ) );
	// Numeri facoltativi: vuoto = valore originale o ereditato.
	$optional = array(
		'banner_max_width'  => array( 240, 1200 ),
		'banner_padding'    => array( 6, 60 ),
		'banner_btn_height' => array( 32, 80 ),
		'policy_h1'         => array( 12, 90 ),
		'policy_h2'         => array( 12, 90 ),
		'policy_h3'         => array( 12, 90 ),
		'policy_h4'         => array( 12, 90 ),
	);
	$choices  = array(
		'v' => array( 'top', 'bottom' ),
		'h' => array( 'left', 'center', 'right' ),
	);
	foreach ( array_keys( mb_gt_position_defaults() ) as $key ) {
		$type = substr( preg_replace( '/_[tm]$/', '', $key ), -1 );
		if ( isset( $choices[ $type ] ) ) {
			$val         = isset( $input[ $key ] ) ? (string) $input[ $key ] : (string) $current[ $key ];
			$out[ $key ] = in_array( $val, $choices[ $type ], true ) ? $val : '';
		} else {
			$optional[ $key ] = array( 0, 600 );
		}
	}
	foreach ( $optional as $key => $range ) {
		$val         = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : (string) $current[ $key ];
		$out[ $key ] = is_numeric( $val ) ? max( $range[0], min( $range[1], (int) $val ) ) : '';
	}
	foreach ( array( 'btn_phone_hide', 'alt_banner', 'alt_home', 'banner_btn_row', 'policy_theme_style', 'policy_hide_title' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}
	$out['alt_pages'] = isset( $input['alt_pages'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) $input['alt_pages'] ) ) ) ) : array();

	$bradius              = isset( $input['banner_radius'] ) ? trim( (string) $input['banner_radius'] ) : (string) $current['banner_radius'];
	$out['banner_radius'] = ( '' === $bradius ) ? '' : max( 0, min( 60, (int) $bradius ) );

	foreach ( $ranges as $key => $range ) {
		$val         = isset( $input[ $key ] ) ? (int) $input[ $key ] : (int) $current[ $key ];
		$out[ $key ] = max( $range[0], min( $range[1], $val ) );
	}

	$gtm_id = isset( $input['gtm_id'] ) ? strtoupper( trim( sanitize_text_field( $input['gtm_id'] ) ) ) : '';
	if ( '' !== $gtm_id && ! preg_match( '/^GTM-[A-Z0-9]+$/', $gtm_id ) ) {
		add_settings_error( MB_GT_OPTION, 'gtm', 'ID GTM non valido: deve avere il formato GTM-XXXXXXX.' );
		$gtm_id = $current['gtm_id'];
	}
	$out['gtm_id'] = $gtm_id;
	if ( $out['gtm_enabled'] && '' === $gtm_id ) {
		add_settings_error( MB_GT_OPTION, 'gtm_empty', 'GTM attivo ma senza ID: GTM non verrà stampato.', 'warning' );
	}

	// Token: se cambia, i dati sincronizzati vanno rifatti.
	$token = isset( $input['token'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['token'] ) : $current['token'];
	if ( $token !== $current['token'] ) {
		$out['token'] = $token;
		if ( 'token' === $current['source'] ) {
			$out['last_sync'] = 0;
		}
	}

	// Embed code incollato: ha la precedenza per UUID / lingua / auto-detect.
	if ( ! empty( $input['embed_code'] ) ) {
		$parsed = mb_gt_parse_embed_code( wp_unslash( $input['embed_code'] ) );
		if ( $parsed ) {
			$out['widget_slug'] = $parsed['slug'];
			$out['lang']        = $parsed['lang'];
			$out['auto_detect'] = $parsed['auto'] ? 1 : 0;
			$out['source']      = 'embed';
			if ( empty( $out['default_language'] ) ) {
				$out['default_language'] = $parsed['lang'];
			}
			add_settings_error( MB_GT_OPTION, 'embed_ok', 'Embed code letto: banner ' . $parsed['slug'] . ', lingua ' . $parsed['lang'] . '.', 'success' );
		} else {
			add_settings_error( MB_GT_OPTION, 'embed_ko', 'Embed code non riconosciuto: nessun URL gettermscmp.com/cookie-consent/... trovato.' );
		}
	}

	if ( $out['enabled'] && empty( $out['widget_slug'] ) ) {
		$out['enabled'] = 0;
		add_settings_error( MB_GT_OPTION, 'no_slug', 'Banner non attivato: prima collega il token GetTerms o incolla l\'embed code.' );
	}

	return $out;
}

/**
 * Template GTM inclusi nel plugin (cartella gtm-templates).
 *
 * @return array slug => [ file, label ]
 */
function mb_gt_gtm_templates() {
	return array(
		'sitoweb'   => array( 'mB-GTM-Template-SitoWeb.json', 'Sito web' ),
		'ecommerce' => array( 'mB-GTM-Template-Ecommerce.json', 'Sito web + E-commerce (GTM4WP)' ),
		'guida'     => array( 'LEGGIMI.md', 'Guida' ),
	);
}

/**
 * Download di un template GTM (forza il salvataggio del file).
 */
add_action(
	'admin_post_mb_gt_gtm_template',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permessi insufficienti.', 403 );
		}
		check_admin_referer( 'mb_gt_gtm_template' );
		$slug = isset( $_GET['tpl'] ) ? sanitize_key( wp_unslash( $_GET['tpl'] ) ) : '';
		$list = mb_gt_gtm_templates();
		if ( ! isset( $list[ $slug ] ) ) {
			wp_die( 'Template non trovato.', 404 );
		}
		$name = $list[ $slug ][0];

		// Prima l'ultima versione su GitHub (ramo main), anche se il plugin non è aggiornato.
		$body     = '';
		$response = wp_remote_get(
			'https://raw.githubusercontent.com/' . MB_GT_GITHUB_REPO . '/main/gtm-templates/' . rawurlencode( $name ),
			array( 'timeout' => 15 )
		);
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$body = (string) wp_remote_retrieve_body( $response );
			if ( '.json' === substr( $name, -5 ) && null === json_decode( $body ) ) {
				$body = ''; // JSON non valido: usa la copia inclusa.
			}
		}

		// In mancanza di rete, la copia inclusa nel plugin.
		if ( '' === $body ) {
			$file = MB_GT_DIR . 'gtm-templates/' . $name;
			if ( ! is_readable( $file ) ) {
				wp_die( 'Template non raggiungibile su GitHub e non presente nel plugin.', 404 );
			}
			$body = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}

		nocache_headers();
		header( 'Content-Type: ' . ( '.md' === substr( $name, -3 ) ? 'text/markdown' : 'application/json' ) . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . strlen( $body ) );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}
);

/**
 * AJAX: salva i dati ottenuti dal browser.
 */
add_action(
	'wp_ajax_mb_gt_save_sync',
	function () {
		check_ajax_referer( 'mb_gt_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permessi insufficienti.' );
		}
		$raw  = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = mb_gt_decode_api_response( $raw );
		if ( ! $data ) {
			wp_send_json_error( 'Risposta GetTerms non valida.' );
		}
		mb_gt_store_api_data( $data );
		wp_send_json_success( 'Collegato a GetTerms.' );
	}
);

/**
 * AJAX: sincronizzazione lato server (se la chiamata dal browser fallisce).
 */
add_action(
	'wp_ajax_mb_gt_sync_server',
	function () {
		check_ajax_referer( 'mb_gt_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permessi insufficienti.' );
		}
		$token = isset( $_POST['token'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! $token ) {
			wp_send_json_error( 'Token mancante.' );
		}
		$data = mb_gt_fetch_api_data( $token );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( $data->get_error_message() );
		}
		mb_gt_store_api_data( $data );
		wp_send_json_success( 'Collegato a GetTerms (lato server).' );
	}
);

/**
 * Asset admin solo sulla nostra pagina.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_' . MB_GT_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'mb-gt-admin', MB_GT_URL . 'assets/admin.css', array(), MB_GT_VERSION );
		wp_enqueue_script( 'mb-gt-admin', MB_GT_URL . 'assets/admin.js', array(), MB_GT_VERSION, true );
		wp_localize_script(
			'mb-gt-admin',
			'mbGtAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mb_gt_admin' ),
				'host'    => wp_parse_url( home_url(), PHP_URL_HOST ),
			)
		);
	}
);

/**
 * Riga di impostazione: etichetta e spiegazione a sinistra, controllo a destra.
 *
 * @param string $label   Etichetta (HTML già sicuro).
 * @param string $control HTML del controllo.
 * @param string $help    Testo di aiuto (HTML già sicuro).
 * @param string $class   Classe extra della riga.
 */
function mb_gt_row( $label, $control, $help = '', $class = '' ) {
	echo '<div class="mb-gt-row ' . esc_attr( $class ) . '"><div class="mb-gt-row__text"><div class="mb-gt-row__label">' . $label . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	if ( $help ) {
		echo '<p class="mb-gt-help">' . $help . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div><div class="mb-gt-row__control">' . $control . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Riga con interruttore on/off: anche l'etichetta è cliccabile.
 *
 * @param string $label  Etichetta (testo semplice).
 * @param string $field  Nome campo.
 * @param mixed  $value  Valore attuale.
 * @param string $help   Testo di aiuto (HTML già sicuro).
 * @param string $class  Classe extra della riga.
 * @param bool   $locked Disabilitato.
 */
function mb_gt_toggle_row( $label, $field, $value, $help = '', $class = '', $locked = false ) {
	$id     = 'mb-gt-t-' . str_replace( '_', '-', $field );
	$switch = '<label class="mb-gt-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( MB_GT_OPTION . '[' . $field . ']' ) . '" value="1"' . checked( (bool) $value, true, false ) . disabled( $locked, true, false ) . '><span class="mb-gt-switch__track" aria-hidden="true"></span></label>';
	mb_gt_row( '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>', $switch, $help, trim( 'mb-gt-row--toggle ' . $class ) );
}

/**
 * Campo numerico con unità di misura.
 *
 * @param string $field Nome campo.
 * @param mixed  $value Valore attuale.
 * @param int    $min   Minimo.
 * @param int    $max   Massimo.
 * @param string $label Etichetta breve accanto al campo (facoltativa).
 * @param string $attrs Attributi extra (HTML già sicuro).
 * @return string
 */
function mb_gt_number( $field, $value, $min, $max, $label = '', $attrs = '' ) {
	$input = '<span class="mb-gt-num"><input type="number" min="' . (int) $min . '" max="' . (int) $max . '" data-key="' . esc_attr( $field ) . '" name="' . esc_attr( MB_GT_OPTION . '[' . $field . ']' ) . '" value="' . esc_attr( $value ) . '" ' . $attrs . '><i aria-hidden="true">px</i></span>';
	return $label ? '<label class="mb-gt-field"><span class="mb-gt-field__label" data-label="' . esc_attr( $field ) . '">' . esc_html( $label ) . '</span>' . $input . '</label>' : $input;
}

/**
 * Campo colore: campione cliccabile e codice esadecimale.
 *
 * @param string $field Nome campo.
 * @param string $value Valore attuale.
 * @param string $label Etichetta.
 * @return string
 */
function mb_gt_color( $field, $value, $label ) {
	return '<div class="mb-gt-field"><span class="mb-gt-field__label">' . esc_html( $label ) . '</span><span class="mb-gt-color"><input type="color" value="' . esc_attr( $value ) . '" aria-label="' . esc_attr( 'Scegli il colore: ' . $label ) . '"><input type="text" class="mb-gt-colorhex" data-key="' . esc_attr( $field ) . '" name="' . esc_attr( MB_GT_OPTION . '[' . $field . ']' ) . '" value="' . esc_attr( $value ) . '" maxlength="7" spellcheck="false" aria-label="' . esc_attr( 'Codice colore: ' . $label ) . '"></span></div>';
}

/**
 * Gruppo di scelte a "pillole" (radio).
 *
 * @param string $field   Nome campo.
 * @param string $value   Valore attuale.
 * @param array  $choices valore => etichetta.
 * @param string $label   Nome del gruppo per i lettori di schermo.
 * @return string
 */
function mb_gt_segmented( $field, $value, array $choices, $label = '' ) {
	$html = '<div class="mb-gt-seg" role="radiogroup"' . ( $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>';
	foreach ( $choices as $val => $label ) {
		$html .= '<label><input type="radio" name="' . esc_attr( MB_GT_OPTION . '[' . $field . ']' ) . '" value="' . esc_attr( $val ) . '"' . checked( (string) $value, (string) $val, false ) . '><span>' . esc_html( $label ) . '</span></label>';
	}
	return $html . '</div>';
}

/**
 * Campi di posizione del banner, uno per dispositivo.
 *
 * @param string $prefix  banner | alt_banner.
 * @param array  $s       Impostazioni.
 * @param string $inherit Testo della scelta vuota su desktop.
 * @return string
 */
function mb_gt_position_fields( $prefix, array $s, $inherit ) {
	$devices = array(
		''   => 'Desktop',
		'_t' => 'Tablet',
		'_m' => 'Telefono',
	);
	$tabs    = '';
	$panels  = '';
	foreach ( $devices as $device => $name ) {
		$first   = '' === $device;
		$empty   = $first ? $inherit : 'Come desktop';
		$tabs   .= '<button type="button" data-device="' . esc_attr( $device ) . '" aria-pressed="' . ( $first ? 'true' : 'false' ) . '">' . esc_html( $name ) . '</button>';
		$panels .= '<div class="mb-gt-pos__grid" data-device-panel="' . esc_attr( $device ) . '"' . ( $first ? '' : ' hidden' ) . '>';
		foreach ( array(
			'v' => array( 'Verticale', array( 'top' => 'In alto', 'bottom' => 'In basso' ) ),
			'h' => array( 'Orizzontale', array( 'left' => 'A sinistra', 'center' => 'Al centro', 'right' => 'A destra' ) ),
		) as $key => $field ) {
			$full    = $prefix . '_' . $key . $device;
			$panels .= '<label class="mb-gt-field"><span class="mb-gt-field__label">' . esc_html( $field[0] ) . '</span><select data-key="' . esc_attr( $full ) . '" name="' . esc_attr( MB_GT_OPTION . '[' . $full . ']' ) . '"><option value="">' . esc_html( $empty ) . '</option>';
			foreach ( $field[1] as $val => $label ) {
				$panels .= '<option value="' . esc_attr( $val ) . '"' . selected( $s[ $full ], $val, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$panels .= '</select></label>';
		}
		$panels .= mb_gt_number( $prefix . '_y' . $device, $s[ $prefix . '_y' . $device ], 0, 600, 'Dal bordo', 'placeholder="auto"' );
		$panels .= mb_gt_number( $prefix . '_x' . $device, $s[ $prefix . '_x' . $device ], 0, 600, 'Dai lati', 'placeholder="auto"' );
		$panels .= '</div>';
	}
	return '<div class="mb-gt-pos" data-pos="' . esc_attr( $prefix ) . '"><div class="mb-gt-seg mb-gt-seg--buttons" role="group" aria-label="Dispositivo">' . $tabs . '</div>' . $panels . '</div>';
}

/**
 * Pagina impostazioni.
 */
function mb_gt_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s         = mb_gt_get();
	$name      = MB_GT_OPTION;
	$f         = function ( $key ) use ( $name ) {
		return esc_attr( $name . '[' . $key . ']' );
	};
	$languages = mb_gt_available_languages();
	$policies  = is_array( $s['policies'] ) ? $s['policies'] : array();
	$connected = ! empty( $s['widget_slug'] );
	$gtm       = mb_gt_gtm_id();
	$lang_now  = mb_gt_norm_lang( $s['lang'] ? $s['lang'] : $s['default_language'] );
	?>
	<div class="wrap mb-gt">
		<hr class="wp-header-end">
		<div class="mb-gt-header">
			<div>
				<h1>GetTerms <span>by mB</span></h1>
				<p class="mb-gt-header__sub">Banner cookie, Google Tag Manager e policy. Versione <?php echo esc_html( MB_GT_VERSION ); ?></p>
			</div>
			<div class="mb-gt-chips">
				<span class="mb-gt-chip <?php echo $s['enabled'] ? 'is-on' : 'is-off'; ?>"><?php echo $s['enabled'] ? 'Attivo sul sito' : 'Non attivo'; ?></span>
				<span class="mb-gt-chip <?php echo $connected ? 'is-ok' : 'is-warn'; ?>"><?php echo $connected ? 'GetTerms collegato' : 'GetTerms non collegato'; ?></span>
				<span class="mb-gt-chip <?php echo $gtm ? 'is-ok' : ''; ?>"><?php echo $gtm ? esc_html( $gtm ) : 'GTM non inserito'; ?></span>
				<?php if ( $lang_now ) : ?><span class="mb-gt-chip"><?php echo esc_html( strtoupper( $lang_now ) ); ?></span><?php endif; ?>
			</div>
		</div>

		<?php settings_errors( MB_GT_OPTION ); ?>

		<nav class="mb-gt-tabs" role="tablist">
			<button type="button" role="tab" data-tab="generale">Generale</button>
			<button type="button" role="tab" data-tab="gtm">Google Tag Manager</button>
			<button type="button" role="tab" data-tab="aspetto">Aspetto</button>
			<button type="button" role="tab" data-tab="policy">Policy</button>
			<button type="button" role="tab" data-tab="verifica">Verifica</button>
		</nav>

		<form method="post" action="options.php" class="mb-gt-form" novalidate>
			<?php settings_fields( 'mb_gt_group' ); ?>
			<input type="hidden" name="<?php echo $f( '_form' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="1">

			<!-- GENERALE -->
			<section class="mb-gt-panel" data-panel="generale">
				<div class="mb-gt-card">
					<h2>Collegamento a GetTerms</h2>
					<?php
					$token_html  = '<div class="mb-gt-inline"><input type="text" id="mb-gt-token" name="' . $f( 'token' ) . '" value="' . esc_attr( $s['token'] ) . '" class="mb-gt-code" autocomplete="off" placeholder="es. o7upf">';
					$token_html .= '<button type="button" class="mb-gt-btn" id="mb-gt-sync">' . ( $connected ? 'Sincronizza' : 'Collega' ) . '</button></div><p id="mb-gt-sync-msg" class="mb-gt-msg" hidden></p>';
					$token_help = 'In GetTerms: <em>Installation, WordPress plugin</em>. Importa banner, lingue e policy.';
					if ( $connected ) {
						$token_help .= '<br>Collegato al banner <code>' . esc_html( $s['widget_slug'] ) . '</code>';
						if ( $s['last_sync'] ) {
							$token_help .= ', sincronizzato il ' . esc_html( wp_date( 'd/m/Y H:i', (int) $s['last_sync'] ) ) . '.';
						}
					}
					mb_gt_row( '<label for="mb-gt-token">Token GetTerms</label>', $token_html, $token_help );
					?>
					<details class="mb-gt-details">
						<summary>Configurazione alternativa con embed code</summary>
						<?php mb_gt_row( '<label for="mb-gt-embed">Embed code</label>', '<textarea id="mb-gt-embed" name="' . $f( 'embed_code' ) . '" rows="3" class="mb-gt-code" placeholder="&lt;!-- GetTerms CMP --&gt; ..."></textarea>', 'Solo se il token non funziona: il plugin ricava UUID e lingua dallo snippet. Le policy richiedono comunque il token.', 'mb-gt-row--stack' ); ?>
					</details>
				</div>

				<div class="mb-gt-card">
					<h2>Banner</h2>
					<?php
					mb_gt_toggle_row( 'Banner attivo sul sito', 'enabled', $s['enabled'], 'Stampa il banner (e GTM) nell\'head. Prima di attivarlo spegni l\'altro CMP e togli GTM dal tema o da altri plugin.', '', ! $connected );

					if ( $languages ) {
						$sel = '<select name="' . $f( 'lang' ) . '">';
						foreach ( $languages as $code => $label ) {
							$sel .= '<option value="' . esc_attr( $code ) . '"' . selected( $lang_now, $code, false ) . '>' . esc_html( $label . ' (' . $code . ')' ) . '</option>';
						}
						$sel .= '</select>';
					} else {
						$sel = '<input type="text" name="' . $f( 'lang' ) . '" value="' . esc_attr( $s['lang'] ) . '" class="mb-gt-code mb-gt-short" placeholder="it">';
					}
					mb_gt_row(
						'Lingua',
						mb_gt_segmented( 'lang_mode', $s['lang_mode'], array( 'fixed' => 'Fissa', 'site' => 'Segue la pagina' ), 'Lingua del banner' ) . '<div data-show-if="lang_mode=fixed">' . $sel . '</div>',
						'«Segue la pagina» è per i siti multilingua (WPML, Polylang, TranslatePress).'
					);
					mb_gt_toggle_row( 'Lingua del browser', 'auto_detect', $s['auto_detect'], 'Se disponibile, mostra il banner nella lingua del browser del visitatore.' );
					?>
				</div>
			</section>

			<!-- GTM -->
			<section class="mb-gt-panel" data-panel="gtm">
				<div class="mb-gt-card">
					<h2>Google Tag Manager</h2>
					<?php
					mb_gt_toggle_row( 'Inserisci GTM', 'gtm_enabled', $s['gtm_enabled'], 'Lo stampa subito dopo il banner. Lascia spento se GTM è già nel tema o in un altro plugin, e verifica che si carichi dopo il banner.' );
					mb_gt_row( '<label for="mb-gt-gtm">ID contenitore</label>', '<input type="text" id="mb-gt-gtm" name="' . $f( 'gtm_id' ) . '" value="' . esc_attr( $s['gtm_id'] ) . '" class="mb-gt-code" placeholder="GTM-XXXXXXX">', '', 'mb-gt-dep-gtm' );
					mb_gt_toggle_row( 'Versione senza JavaScript', 'gtm_noscript', $s['gtm_noscript'], 'Aggiunge l\'iframe noscript dopo <code>&lt;body&gt;</code>. Richiede un tema con <code>wp_body_open</code>.', 'mb-gt-dep-gtm' );
					mb_gt_toggle_row( 'Liste prodotti', 'gtm4wp_lists', $s['gtm4wp_lists'], 'Completa <code>view_item_list</code> di GTM4WP nei temi con una griglia prodotti propria (Impreza, XStore…), senza doppioni. Vale per shop, categorie, tag e ricerca; richiede GTM4WP con e-commerce attivo.' );
					if ( mb_gt_meta_plugin_active() ) {
						echo '<input type="hidden" name="' . $f( '_meta_consent_shown' ) . '" value="1">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						mb_gt_toggle_row( 'Consenso per Facebook for WooCommerce', 'meta_consent', $s['meta_consent'], 'Trattieni gli eventi Meta fino al consenso Marketing: pixel e Conversions API partono solo dopo il consenso e si fermano se viene revocato. Quando cambi questa opzione la cache delle pagine viene svuotata (SiteGround, WP Rocket, LiteSpeed): con altri sistemi svuotala a mano.' );
					}
					?>
				</div>
				<div class="mb-gt-card mb-gt-card--note">
					<h2>Configurazione del contenitore</h2>
					<ul class="mb-gt-list">
						<li>Tag <strong>GetTerms CMP</strong> (Community Template Gallery) su <em>Consent Initialization – All Pages</em>, senza GetTerms ID.</li>
						<li>Google tag / GA4: <em>No additional consent required</em>, trigger <em>Initialization – All Pages</em>.</li>
						<li>Tag non Google (Clarity, Meta, Hotjar…): <em>Require additional consent</em>.</li>
					</ul>
				</div>
				<div class="mb-gt-card">
					<h2>Template GTM pronti</h2>
					<p class="mb-gt-intro">Container già configurato con GetTerms Consent Mode, GA4, Google Ads, Meta e i form Gravity Forms. Si importa in GTM (Amministrazione → Importa container → <em>Unisci</em>) e si compilano solo le costanti della cartella <strong>01 ⚙️ Configurazione</strong>; <code>-</code> = spento.</p>
					<ul class="mb-gt-files">
						<?php
						foreach ( mb_gt_gtm_templates() as $slug => $tpl ) {
							$url = wp_nonce_url( admin_url( 'admin-post.php?action=mb_gt_gtm_template&tpl=' . $slug ), 'mb_gt_gtm_template' );
							echo '<li><span><strong>' . esc_html( $tpl[1] ) . '</strong><small>' . esc_html( $tpl[0] ) . '</small></span><a class="mb-gt-btn" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( 'Scarica: ' . $tpl[1] ) . '">Scarica</a></li>';
						}
						?>
					</ul>
					<p class="mb-gt-help">Scarica sempre l'ultima versione da <a href="https://github.com/<?php echo esc_attr( MB_GT_GITHUB_REPO ); ?>/tree/main/gtm-templates" target="_blank" rel="noopener">GitHub</a>, anche se il plugin non è aggiornato. Senza connessione usa la copia inclusa nel plugin.</p>
				</div>
			</section>

			<!-- ASPETTO -->
			<section class="mb-gt-panel" data-panel="aspetto">
				<div class="mb-gt-card">
					<h2>Pulsante preferenze cookie</h2>
					<p class="mb-gt-intro">Il pulsante fisso che riapre il banner per cambiare le scelte.</p>
					<div class="mb-gt-split">
						<div class="mb-gt-split__main">
							<?php
							mb_gt_row( 'Stile', mb_gt_segmented( 'btn_style', $s['btn_style'], array( 'original' => 'Originale GetTerms', 'custom' => 'Personalizzato' ), 'Stile' ) );
							mb_gt_row( 'Forma', mb_gt_segmented( 'btn_shape', $s['btn_shape'], array( 'square' => 'Quadrata', 'round' => 'Tonda' ), 'Forma' ), '', 'mb-gt-dep-custom' );
							mb_gt_row( 'Colori', mb_gt_color( 'btn_bg', $s['btn_bg'], 'Sfondo' ) . mb_gt_color( 'btn_bg_hover', $s['btn_bg_hover'], 'Al passaggio' ) . mb_gt_color( 'btn_icon', $s['btn_icon'], 'Icona' ), '', 'mb-gt-dep-custom' );
							mb_gt_row( 'Dimensione', mb_gt_number( 'btn_width', $s['btn_width'], 20, 120, 'Larghezza' ) . mb_gt_number( 'btn_height', $s['btn_height'], 20, 120, 'Altezza' ), 'Con la forma tonda vale il lato maggiore.', 'mb-gt-dep-custom' );
							mb_gt_row(
								'Posizione',
								mb_gt_segmented( 'btn_vside', $s['btn_vside'], array( 'top' => 'Alto', 'bottom' => 'Basso' ), 'Posizione verticale' ) . mb_gt_segmented( 'btn_side', $s['btn_side'], array( 'left' => 'Sinistra', 'right' => 'Destra' ), 'Posizione orizzontale' ),
								'Puoi anche cliccare un angolo nell\'anteprima.',
								'mb-gt-dep-custom'
							);
							mb_gt_row(
								'Distanza dai bordi',
								mb_gt_number( 'btn_offset_y', $s['btn_offset_y'], 0, 1000, 'top' === $s['btn_vside'] ? 'Dall\'alto' : 'Dal basso' ) . mb_gt_number( 'btn_offset_x', $s['btn_offset_x'], 0, 500, 'right' === $s['btn_side'] ? 'Da destra' : 'Da sinistra' ),
								'Aumentala se in quell\'angolo c\'è già un altro pulsante fisso, ad esempio accessibilità o WhatsApp.',
								'mb-gt-dep-custom'
							);
							mb_gt_toggle_row( 'Solo in home', 'btn_home_only', $s['btn_home_only'], 'Nelle altre pagine la scelta si cambia da un link: aggiungi al menu un link personalizzato con URL <code>#preferenze-cookie</code>, oppure usa <code>[mb_getterms_preferences_link]</code>.' );
							mb_gt_toggle_row( 'Nascosto su telefono', 'btn_phone_hide', $s['btn_phone_hide'], 'Solo nelle pagine che contengono il link «Preferenze cookie», ad esempio nel menu. Dove manca, il pulsante resta visibile.' );
							?>
						</div>
						<div class="mb-gt-split__side mb-gt-dep-custom">
							<div class="mb-gt-preview">
								<div class="mb-gt-preview__stage">
									<?php
									foreach ( array(
										'top-left'     => 'In alto a sinistra',
										'top-right'    => 'In alto a destra',
										'bottom-left'  => 'In basso a sinistra',
										'bottom-right' => 'In basso a destra',
									) as $corner => $label ) {
										echo '<button type="button" class="mb-gt-corner is-' . esc_attr( $corner ) . '" data-corner="' . esc_attr( $corner ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"></button>';
									}
									?>
									<span class="mb-gt-preview__btn" aria-hidden="true"></span>
								</div>
								<p class="mb-gt-preview__label">Anteprima del pulsante a grandezza reale</p>
							</div>
						</div>
					</div>
				</div>
				<div class="mb-gt-card">
					<h2>Banner</h2>
					<p class="mb-gt-intro">I campi vuoti seguono le impostazioni di GetTerms.</p>
					<div class="mb-gt-split">
						<div class="mb-gt-split__main">
							<?php
							mb_gt_row( 'Posizione', mb_gt_position_fields( 'banner', $s, 'Come in GetTerms' ), 'Lo stile popup resta sempre al centro; quello a tutta larghezza segue solo alto o basso.', 'mb-gt-row--stack' );
							mb_gt_toggle_row( 'Posizione diversa in alcune pagine', 'alt_banner', $s['alt_banner'], 'Ad esempio in alto nella home, per non coprire foto e titolo.' );
							$pages = '<label><input type="checkbox" name="' . $f( 'alt_home' ) . '" value="1"' . checked( (bool) $s['alt_home'], true, false ) . '> <strong>Home</strong></label>';
							foreach ( get_pages( array( 'number' => 300 ) ) as $page ) {
								if ( (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
									continue;
								}
								$pages .= '<label><input type="checkbox" name="' . $f( 'alt_pages' ) . '[]" value="' . (int) $page->ID . '"' . checked( in_array( (int) $page->ID, array_map( 'intval', (array) $s['alt_pages'] ), true ), true, false ) . '> ' . esc_html( $page->post_title ? $page->post_title : '#' . $page->ID ) . '</label>';
							}
							mb_gt_row( 'Pagine e posizione', '<div class="mb-gt-pages">' . $pages . '</div>' . mb_gt_position_fields( 'alt_banner', $s, 'Come le altre' ), '', 'mb-gt-row--stack mb-gt-dep-alt' );
							mb_gt_row( '<label for="mb-gt-banner-max">Larghezza massima</label>', mb_gt_number( 'banner_max_width', $s['banner_max_width'], 240, 1200, '', 'id="mb-gt-banner-max" placeholder="auto"' ), 'Su telefono il banner occupa sempre tutta la larghezza disponibile.' );
							mb_gt_row( '<label for="mb-gt-banner-pad">Spazio interno</label>', mb_gt_number( 'banner_padding', $s['banner_padding'], 6, 60, '', 'id="mb-gt-banner-pad" placeholder="auto"' ) );
							mb_gt_row( '<label for="mb-gt-banner-btnh">Altezza dei pulsanti</label>', mb_gt_number( 'banner_btn_height', $s['banner_btn_height'], 32, 80, '', 'id="mb-gt-banner-btnh" placeholder="auto"' ), 'Uguale per Accetta, Rifiuta e Preferenze. Su telefono meglio almeno 40 px.' );
							mb_gt_toggle_row( 'Pulsanti su una riga', 'banner_btn_row', $s['banner_btn_row'], 'Larghi uguali, uno accanto all\'altro. Vanno a capo solo se il testo non ci sta.' );
							mb_gt_row( '<label for="mb-gt-banner-radius">Angoli del banner</label>', mb_gt_number( 'banner_radius', $s['banner_radius'], 0, 60, '', 'id="mb-gt-banner-radius" placeholder="auto"' ), 'Vale anche per la finestra preferenze. 0 = squadrati.' );
							mb_gt_row( '<label for="mb-gt-btns-radius">Angoli dei pulsanti</label>', mb_gt_number( 'btns_radius', $s['btns_radius'], 0, 100, '', 'id="mb-gt-btns-radius" placeholder="auto"' ), 'Nel banner e nella finestra preferenze. 0 = squadrati.' );
							?>
						</div>
						<div class="mb-gt-split__side">
							<div class="mb-gt-preview">
								<div class="mb-gt-preview__screen"><div class="mb-gt-preview__banner" aria-hidden="true"><i></i><i></i><span></span><span></span><span></span></div></div>
								<p class="mb-gt-preview__label" id="mb-gt-banner-caption"></p>
							</div>
						</div>
					</div>
				</div>
			</section>

			<!-- POLICY -->
			<section class="mb-gt-panel" data-panel="policy">
				<div class="mb-gt-card">
					<h2>Link alle policy nel banner</h2>
					<p class="mb-gt-intro">Di default il banner apre le policy sul sito di GetTerms. Scegli le pagine del sito che contengono gli shortcode: i link del banner verranno indirizzati lì.</p>
					<?php
					foreach ( array(
						'policy_cookie_page'  => 'Cookie Policy',
						'policy_privacy_page' => 'Privacy Policy',
					) as $key => $label ) {
						$dropdown = wp_dropdown_pages(
							array(
								'name'              => $name . '[' . $key . ']',
								'id'                => 'mb-gt-' . $key,
								'selected'          => (int) $s[ $key ],
								'show_option_none'  => '— Pagina GetTerms (predefinito) —',
								'option_none_value' => '0',
								'echo'              => 0,
								'post_status'       => array( 'publish', 'private' ),
							)
						);
						mb_gt_row( '<label for="mb-gt-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>', $dropdown );
					}
					mb_gt_toggle_row( 'Elenco cookie sotto la Cookie Policy', 'cookie_list', $s['cookie_list'], 'Tabella dei cookie rilevati da GetTerms, divisi per categoria, con il pulsante «Gestisci le preferenze sui cookie». Si aggiorna a ogni scansione. Per metterlo altrove: <code>[mb_getterms_cookie_list]</code>.' );
					?>
				</div>
				<div class="mb-gt-card">
					<h2>Testi legali</h2>
					<?php
					mb_gt_toggle_row( 'Carattere e titoli del tema', 'policy_theme_style', $s['policy_theme_style'], 'GetTerms impone un carattere generico e titoli molto grandi: acceso, le policy seguono lo stile del sito.' );
					mb_gt_toggle_row( 'Nascondi il titolo della policy', 'policy_hide_title', $s['policy_hide_title'], 'Evita il doppio titolo quando la pagina ha già il suo. Vale per Privacy e Cookie Policy; i Termini lo tengono. Per decidere caso per caso: <code>titolo="no"</code> o <code>titolo="si"</code> nello shortcode.' );
					$sizes = '';
					foreach ( array( 1, 2, 3, 4 ) as $n ) {
						$sizes .= mb_gt_number( 'policy_h' . $n, $s[ 'policy_h' . $n ], 12, 90, 'H' . $n, 'placeholder="auto"' );
					}
					mb_gt_row( 'Dimensione dei titoli', $sizes, 'Facoltativa. Vuoto = come nel tema.' );
					?>
				</div>
				<div class="mb-gt-card">
					<h2>Shortcode</h2>
					<?php if ( ! $s['token'] ) : ?>
						<p>Collega il token GetTerms per usare le policy.</p>
					<?php else : ?>
						<table class="mb-gt-codes">
							<tr><td>Privacy Policy</td><td><code class="mb-gt-copy">[mb_getterms_policy type="privacy"]</code></td></tr>
							<tr><td>Cookie Policy</td><td><code class="mb-gt-copy">[mb_getterms_policy type="cookie"]</code></td></tr>
							<tr><td>Termini e condizioni</td><td><code class="mb-gt-copy">[mb_getterms_policy type="terms"]</code></td></tr>
							<tr><td>Elenco cookie + pulsante preferenze</td><td><code class="mb-gt-copy">[mb_getterms_cookie_list]</code></td></tr>
							<tr><td>Link «Preferenze cookie»</td><td><code class="mb-gt-copy">[mb_getterms_preferences_link]</code></td></tr>
						</table>
						<p class="mb-gt-help">Senza <code>lang</code> usa la lingua del banner; per forzarla: <code>[mb_getterms_policy type="privacy" lang="en"]</code>. Clic sul codice per copiarlo.</p>
						<?php if ( $policies && $languages ) : ?>
							<details class="mb-gt-details">
								<summary>Shortcode compatibili con il plugin ufficiale GetTerms</summary>
								<table class="widefat striped mb-gt-table">
									<thead><tr><th>Policy</th><?php foreach ( $languages as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead>
									<tbody>
										<?php foreach ( $policies as $policy ) : ?>
											<tr><td><?php echo esc_html( ucfirst( $policy ) ); ?></td>
												<?php foreach ( array_keys( (array) mb_gt_get( 'languages' ) ) as $lang_key ) : ?>
													<td><code>[getterms_<?php echo esc_html( $policy . '_' . $lang_key ); ?>]</code></td>
												<?php endforeach; ?>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</details>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</section>

			<div class="mb-gt-savebar">
				<span class="mb-gt-savebar__state" aria-live="polite"></span>
				<button type="submit" class="mb-gt-btn mb-gt-btn--primary">Salva impostazioni</button>
			</div>
		</form>

		<!-- VERIFICA (fuori dal form) -->
		<section class="mb-gt-panel" data-panel="verifica">
			<div class="mb-gt-card">
				<h2>Verifica installazione</h2>
				<p class="mb-gt-intro">Scarica la homepage e controlla: banner presente una volta e prima degli altri script, GTM presente una volta e dopo il banner, nessun altro CMP attivo.</p>
				<p><button type="button" class="mb-gt-btn mb-gt-btn--primary" id="mb-gt-check">Verifica homepage</button></p>
				<div id="mb-gt-check-result"></div>
				<p class="mb-gt-help">Il controllo vede la pagina come la serve il server, cache comprese: dopo una modifica svuota la cache del sito.</p>
			</div>
		</section>
	</div>
	<?php
}
