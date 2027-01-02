<?php
/**
 * Aspetto del banner (posizione, misure) e dei testi legali.
 *
 * Gli stili del banner hanno volutamente una specificità bassa e non usano !important:
 * il tema li supera con il filtro mb_gt_widget_css oppure, senza PHP, con le variabili CSS
 * --mb-gt-offset-bottom, --mb-gt-offset-top, --mb-gt-banner-y e --mb-gt-banner-x
 * (le variabili attraversano lo Shadow DOM del widget).
 *
 * @package mb-getterms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chiavi delle opzioni di posizione: prefisso x valore x dispositivo.
 * Valore vuoto = eredita (desktop: come in GetTerms; tablet e telefono: come desktop).
 *
 * @return array chiave => valore predefinito
 */
function mb_gt_position_defaults() {
	$out = array();
	foreach ( array( 'banner', 'alt_banner' ) as $prefix ) {
		foreach ( array( 'v', 'h', 'y', 'x' ) as $key ) {
			foreach ( array( '', '_t', '_m' ) as $device ) {
				$out[ $prefix . '_' . $key . $device ] = '';
			}
		}
	}
	return $out;
}

/**
 * Compatibilità: fino alla 1.5.0 c'era solo «Distanza dal basso» (banner_offset_y), che si sommava
 * al margine di GetTerms (30px, 15px su telefono). Finché non si salvano le nuove opzioni
 * il banner resta alla stessa altezza.
 *
 * @param array $saved Opzioni salvate.
 * @return array
 */
function mb_gt_migrate_settings( array $saved ) {
	if ( ! array_key_exists( 'banner_y', $saved ) && isset( $saved['banner_offset_y'] ) && '' !== $saved['banner_offset_y'] ) {
		$saved['banner_y']   = (int) $saved['banner_offset_y'] + 30;
		$saved['banner_y_m'] = (int) $saved['banner_offset_y'] + 15;
	}
	return $saved;
}

/**
 * La pagina corrente usa la posizione alternativa?
 *
 * @param array $s Impostazioni.
 * @return bool
 */
function mb_gt_is_alt_page( array $s ) {
	if ( empty( $s['alt_banner'] ) ) {
		return false;
	}
	if ( ! empty( $s['alt_home'] ) && is_front_page() ) {
		return true;
	}
	$pages = array_filter( array_map( 'absint', (array) $s['alt_pages'] ) );
	return $pages && is_page( $pages );
}

/**
 * Posizione del banner per dispositivo, con le eredità già risolte.
 *
 * @param array $s   Impostazioni.
 * @param bool  $alt Usa la posizione alternativa.
 * @return array dispositivo ('' | '_t' | '_m') => [ v, h, y, x ]
 */
function mb_gt_banner_position( array $s, $alt = false ) {
	$out = array();
	foreach ( array( '', '_t', '_m' ) as $device ) {
		foreach ( array( 'v', 'h', 'y', 'x' ) as $key ) {
			$chain = array();
			if ( $alt ) {
				$chain[] = 'alt_banner_' . $key . $device;
				$chain[] = 'alt_banner_' . $key;
			}
			$chain[] = 'banner_' . $key . $device;
			$chain[] = 'banner_' . $key;
			$value   = '';
			foreach ( $chain as $name ) {
				if ( isset( $s[ $name ] ) && '' !== $s[ $name ] ) {
					$value = $s[ $name ];
					break;
				}
			}
			$out[ $device ][ $key ] = $value;
		}
	}
	return $out;
}

/**
 * Regole CSS di una posizione. Gli stili popup e TCF restano al centro dello schermo.
 *
 * @param array $p     Posizione [ v, h, y, x ].
 * @param bool  $phone Telefono (margine originale GetTerms più piccolo).
 * @return string
 */
function mb_gt_banner_position_rules( array $p, $phone = false ) {
	$y = '' !== $p['y'] ? (int) $p['y'] . 'px' : ( '' !== $p['x'] ? ( $phone ? '15px' : '30px' ) : 'var(--gt-screen-margin)' );
	// Il margine di GetTerms resta e si sottrae dalla distanza: così i filtri che impostano solo «bottom» danno lo stesso risultato di prima.
	$shift = 'calc(var(--mb-gt-banner-y,' . $y . ') - var(--gt-screen-margin) + ';
	if ( 'top' === $p['v'] ) {
		$admin = 'var(--wp-admin--admin-bar--height,0px) + var(--mb-gt-offset-top,0px))';
		$card  = 'top:' . $shift . $admin . ';bottom:auto';
		$full  = 'top:calc(' . $admin . ';bottom:auto';
	} else {
		$auto = '' === $p['v'] ? '' : 'top:auto;';
		$card = $auto . 'bottom:' . $shift . 'var(--mb-gt-offset-bottom,0px))';
		$full = $auto . 'bottom:var(--mb-gt-offset-bottom,0px)';
	}
	if ( '' !== $p['x'] ) {
		// È la variabile che GetTerms usa per margini, larghezza e centratura.
		$card .= ';--gt-screen-margin:var(--mb-gt-banner-x,' . (int) $p['x'] . 'px)';
	}
	$sides = array(
		'left'   => ';left:0;right:auto;--translateX:0px;transform:none',
		'center' => ';left:calc(50% - var(--gt-screen-margin));right:auto;--translateX:-50%;transform:translate(-50%)',
		'right'  => ';left:auto;right:0;--translateX:0px;transform:none',
	);
	if ( isset( $sides[ $p['h'] ] ) ) {
		$card .= $sides[ $p['h'] ];
	}
	return '.gt-cookie-widget:where(.gt-cookie-widget--card,.gt-cookie-widget--pill){' . $card . '}'
		. '.gt-cookie-widget:where(.gt-cookie-widget--banner){' . $full . '}';
}

/**
 * CSS di posizione e misure del banner per la pagina corrente.
 *
 * @return string
 */
function mb_gt_banner_css() {
	$s       = mb_gt_get();
	$p       = mb_gt_banner_position( $s, mb_gt_is_alt_page( $s ) );
	$desktop = mb_gt_banner_position_rules( $p[''] );
	$tablet  = mb_gt_banner_position_rules( $p['_t'] );
	$phone   = mb_gt_banner_position_rules( $p['_m'], true );
	$css     = $desktop;
	if ( $tablet !== $desktop ) {
		// Intervallo chiuso: il telefono eredita dal desktop, non dal tablet.
		$css .= '@media (min-width:601px) and (max-width:1024px){' . $tablet . '}';
	}
	if ( $phone !== $desktop ) {
		$css .= '@media (max-width:600px){' . $phone . '}';
	}

	// Banner compatto (non per popup e TCF).
	$free = ':where(:not(.gt-cookie-widget--popup,.gt-cookie-widget--tcf))';
	if ( '' !== $s['banner_max_width'] ) {
		$css .= '@media (min-width:480px){.gt-cookie-widget:where(.gt-cookie-widget--card,.gt-cookie-widget--pill){max-width:min(' . (int) $s['banner_max_width'] . 'px,100% - var(--gt-screen-margin)*2)}}';
	}
	if ( '' !== $s['banner_padding'] ) {
		$pad  = (int) $s['banner_padding'];
		$css .= '.gt-cookie-widget' . $free . '{padding:' . $pad . 'px}'
			. '.gt-cookie-widget:where(.gt-cookie-widget--card) .gt-cookie-widget__actions{margin-top:' . min( 20, $pad ) . 'px}';
	}
	$button = '';
	if ( '' !== $s['banner_btn_height'] ) {
		$button .= 'min-height:' . (int) $s['banner_btn_height'] . 'px;padding-top:4px;padding-bottom:4px;';
	}
	if ( $s['banner_btn_row'] ) {
		// Tutti larghi uguali su una riga; vanno a capo solo se la parola più lunga non ci sta.
		$button .= 'flex:1 1 0;min-width:min-content;padding-left:6px;padding-right:6px;';
	}
	if ( $button ) {
		$css .= '.gt-cookie-widget' . $free . ' .gt-cookie-widget__button{' . $button . '}';
	}
	return $css;
}

/**
 * La policy va mostrata senza il suo titolo?
 * Con l'opzione attiva vale per Privacy e Cookie Policy, che di solito hanno già il titolo della pagina;
 * i Termini lo tengono perché stanno sotto i dati aziendali. L'attributo titolo="si|no" dello shortcode decide caso per caso.
 *
 * @param string $policy Tipo di policy normalizzato.
 * @param string $title  Attributo dello shortcode.
 * @return bool
 */
function mb_gt_hide_policy_title( $policy, $title = '' ) {
	$title = strtolower( trim( (string) $title ) );
	if ( in_array( $title, array( 'no', '0', 'false' ), true ) ) {
		return true;
	}
	if ( in_array( $title, array( 'si', 'sì', 'sÌ', 'yes', '1', 'true' ), true ) ) {
		return false;
	}
	return mb_gt_get( 'policy_hide_title' ) && in_array( $policy, array( 'privacy', 'cookie' ), true );
}

/**
 * Testi legali: carattere e titoli del tema, misure dei titoli, titolo nascosto.
 * embed.js aggiunge nell'head un foglio di stile che impone sans-serif: lo spegniamo, così vale il CSS del tema.
 * Classi e attributi del riquadro restano quelli di GetTerms (i CSS già scritti nei temi figli continuano a valere).
 */
function mb_gt_print_policy_style() {
	if ( is_admin() || ! mb_gt_get( 'token' ) ) {
		return;
	}
	$s   = mb_gt_get();
	$css = '.getterms-document-embed[data-mb-gt-title="no"] h1:first-of-type{display:none}';
	foreach ( array( 1, 2, 3, 4 ) as $n ) {
		if ( '' !== $s[ 'policy_h' . $n ] ) {
			$css .= '.getterms-document-embed.getterms-document-embed.getterms-document-embed h' . $n . '{font-size:' . (int) $s[ 'policy_h' . $n ] . 'px}';
		}
	}
	echo '<script id="mb-gt-policy-style" ' . mb_gt_no_optimize_attrs() . '>(function(d,css,theme){if(!d.querySelector(".getterms-document-embed"))return;' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributi fissi.
		. 'var s=d.createElement("style");s.id="mb-gt-policy-css";s.textContent=css;d.head.appendChild(s);if(!theme)return;'
		. 'function off(){var a=d.head.getElementsByTagName("style");for(var i=0;i<a.length;i++){if(a[i].textContent.indexOf(".getterms-document-embed[data-getterms-styles]{text-align")===0){a[i].media="not all";return true;}}return false;}'
		. 'if(!off()){var m=new MutationObserver(function(){if(off())m.disconnect();});m.observe(d.head,{childList:true});}'
		. '})(document,' . wp_json_encode( $css ) . ',' . ( $s['policy_theme_style'] ? 1 : 0 ) . ');</script>' . "\n";
}
add_action( 'wp_footer', 'mb_gt_print_policy_style', 5 );

/**
 * Le pagine in cache contengono lo stile vecchio: se cambia qualcosa che si vede sul sito, la cache va svuotata.
 */
add_action(
	'update_option_' . MB_GT_OPTION,
	function ( $old, $new ) {
		if ( ! is_array( $old ) || ! is_array( $new ) || ( empty( $old['enabled'] ) && empty( $new['enabled'] ) ) ) {
			return;
		}
		$visible = function ( $s ) {
			$s = array_intersect_key( array_merge( mb_gt_defaults(), mb_gt_migrate_settings( $s ) ), mb_gt_defaults() );
			unset( $s['last_sync'], $s['meta_consent'] );
			ksort( $s );
			// Confronto per valore: dal form arrivano stringhe, dalle chiamate interne numeri.
			return wp_json_encode( array_map( function ( $v ) { return is_array( $v ) ? $v : (string) $v; }, $s ) );
		};
		if ( $visible( $old ) !== $visible( $new ) ) {
			mb_gt_meta_purge_cache();
		}
	},
	10,
	2
);
