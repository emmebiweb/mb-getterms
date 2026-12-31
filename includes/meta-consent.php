<?php
/**
 * Consenso Marketing di GetTerms collegato a "Facebook for WooCommerce" (Meta).
 *
 * Facebook for WooCommerce sa trattenere gli eventi (pixel e Conversions API) finché
 * non arriva il consenso, ma non conosce GetTerms. Lo stato sta nel cookie
 * wc_facebook_signals_state (active | held). Qui:
 *
 * 1. lato server il filtro facebook_signals_held trattiene tutto finché il cookie non è "active";
 * 2. nel browser uno script in testa all'head scrive "held" se il cookie manca. Serve perché
 *    il plugin stampa sempre FacebookSignals.init({ held: false }): senza cookie il pixel
 *    partirebbe subito, qualunque cosa dica il filtro. Il cookie prevale sull'HTML, quindi
 *    la protezione vale anche per le pagine servite dalla cache;
 * 3. nel footer uno script allinea lo stato alla scelta fatta nel banner;
 * 4. le pagine generate per chi ha accettato non vengono salvate nella cache condivisa;
 * 5. il pixel <noscript> viene tolto: senza JavaScript il consenso non si può dare.
 *
 * @package mb-getterms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MB_GT_META_COOKIE', 'wc_facebook_signals_state' );

/**
 * Facebook for WooCommerce è attivo?
 *
 * @return bool
 */
function mb_gt_meta_plugin_active() {
	return function_exists( 'facebook_for_woocommerce' ) || class_exists( 'WC_Facebook_Loader', false );
}

/**
 * Collegamento in funzione? Non usa mb_gt_should_output(), che in AJAX e REST è false.
 *
 * @return bool
 */
function mb_gt_meta_enabled() {
	return mb_gt_get( 'enabled' ) && mb_gt_get( 'meta_consent' ) && mb_gt_meta_plugin_active();
}

/**
 * Il visitatore ha dato il consenso (cookie "active")?
 *
 * @return bool
 */
function mb_gt_meta_is_active() {
	return isset( $_COOKIE[ MB_GT_META_COOKIE ] ) && 'active' === $_COOKIE[ MB_GT_META_COOKIE ];
}

/**
 * Trattiene gli eventi Meta finché non c'è il consenso, anche in AJAX e REST.
 * Bacheca e cron restano esclusi.
 *
 * @param bool $held Stato attuale.
 * @return bool
 */
function mb_gt_meta_signals_held( $held ) {
	if ( ! mb_gt_meta_enabled() || ( is_admin() && ! wp_doing_ajax() ) || wp_doing_cron() ) {
		return $held;
	}
	return $held || ! mb_gt_meta_is_active();
}
add_filter( 'facebook_signals_held', 'mb_gt_meta_signals_held', 20 );

/**
 * Con il cookie "held" Facebook for WooCommerce lo riscrive con un Set-Cookie a ogni pagina:
 * la pagina non andrebbe più in cache, oppure la copia in cache riporterebbe a "held" chi ha
 * accettato. Nelle pagine del sito il valore si può ignorare: a trattenere gli eventi pensa già
 * il filtro qui sopra. In admin-ajax.php resta, perché lo sblocco lo controlla.
 */
function mb_gt_meta_skip_held_cookie() {
	if ( ! is_admin() && isset( $_COOKIE[ MB_GT_META_COOKIE ] ) && ! mb_gt_meta_is_active() && mb_gt_meta_enabled() ) {
		unset( $_COOKIE[ MB_GT_META_COOKIE ] );
	}
}
add_action( 'plugins_loaded', 'mb_gt_meta_skip_held_cookie', PHP_INT_MIN );

/**
 * La pagina generata per chi ha accettato contiene gli eventi già sbloccati: non va salvata
 * nella cache condivisa. Chi ha accettato continua comunque a ricevere le copie già in cache.
 */
function mb_gt_meta_no_store() {
	if ( ! mb_gt_meta_is_active() || ! mb_gt_meta_enabled() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( headers_sent() ) {
		return;
	}
	// Carrello, checkout e account mandano già intestazioni più restrittive: non si toccano.
	if ( ! preg_match( '/^cache-control:.*no-store/im', implode( "\n", headers_list() ) ) ) {
		header( 'Cache-Control: private, no-cache, must-revalidate, max-age=0' );
	}
	// Cache dinamica di SiteGround.
	if ( preg_match( '/^x-cache-enabled:/im', implode( "\n", headers_list() ) ) ) {
		header( 'X-Cache-Enabled: False' );
	}
}
add_action( 'template_redirect', 'mb_gt_meta_no_store', 0 );

/**
 * Script in testa all'head, prima del pixel: senza una scelta lo stato è "held".
 */
function mb_gt_meta_print_guard() {
	if ( ! mb_gt_meta_enabled() || ! mb_gt_should_output() ) {
		return;
	}
	echo '<script id="mb-gt-meta-guard" ' . mb_gt_no_optimize_attrs() . '>(function(d){' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributi fissi.
		. 'if(!/(?:^|;\s*)' . MB_GT_META_COOKIE . '=(?:active|held)(?:;|$)/.test(d.cookie))'
		. 'd.cookie="' . MB_GT_META_COOKIE . '=held;max-age=31536000;path=/;SameSite=Lax"+(location.protocol==="https:"?";Secure":"");'
		. '})(document);</script>' . "\n";
}
add_action( 'wp_head', 'mb_gt_meta_print_guard', PHP_INT_MIN );

/**
 * Script nel footer: allinea lo stato Meta al consenso Marketing di GetTerms.
 * Il catch su release() serve con le pagine in cache, dove il nonce può essere scaduto:
 * FacebookSignals.release() non usa il nonce.
 */
function mb_gt_meta_print_sync() {
	if ( ! mb_gt_meta_enabled() || ! mb_gt_should_output() ) {
		return;
	}
	?>
<script id="mb-gt-meta-consent" <?php echo mb_gt_no_optimize_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
(function () {
	function sync() {
		var g = window.GetTermsCMP, f = window.fbwcsignal;
		if (!g || !g.consent || !f || !f.release) { return false; }
		var ok = !!(g.consent.preferences && g.consent.preferences.Marketing), s = f.getState();
		if (ok && s !== 'active') {
			f.release().catch(function () {
				var p = window.FacebookSignals;
				if (p && p._held && f.getState() === 'active') { p.release().catch(function () {}); }
			});
		} else if (!ok && s === 'active') {
			f.hold().catch(function () {});
		}
		return true;
	}
	var n = 0;
	(function wait() { if (!sync() && ++n < 60) { setTimeout(wait, 250); } })();
	document.addEventListener('click', function () { setTimeout(sync, 400); }, true);
})();
</script>
	<?php
}
add_action( 'wp_footer', 'mb_gt_meta_print_sync', 120 );

/**
 * Toglie il pixel <noscript>: invierebbe un PageView a chi non può dare il consenso.
 */
function mb_gt_meta_skip_noscript() {
	if ( ! mb_gt_meta_enabled() || ! class_exists( 'WC_Facebookcommerce_Pixel', false ) ) {
		return;
	}
	if ( property_exists( 'WC_Facebookcommerce_Pixel', 'render_cache' ) && defined( 'WC_Facebookcommerce_Pixel::NO_SCRIPT_RENDER' ) ) {
		// Facebook for WooCommerce stampa il noscript una volta sola: risulta già stampato.
		WC_Facebookcommerce_Pixel::$render_cache[ WC_Facebookcommerce_Pixel::NO_SCRIPT_RENDER ] = true;
	}
}
add_action( 'wp_footer', 'mb_gt_meta_skip_noscript', 0 );

/**
 * Svuota la cache di pagina: le copie salvate prima del cambio non hanno la protezione.
 */
function mb_gt_meta_purge_cache() {
	if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
		sg_cachepress_purge_everything();
	} elseif ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' );
	}
}

add_action(
	'update_option_' . MB_GT_OPTION,
	function ( $old, $new ) {
		$state = function ( $s ) {
			return is_array( $s ) && ! empty( $s['enabled'] ) && ! empty( $s['meta_consent'] );
		};
		if ( $state( $old ) !== $state( $new ) ) {
			mb_gt_meta_purge_cache();
		}
	},
	10,
	2
);
