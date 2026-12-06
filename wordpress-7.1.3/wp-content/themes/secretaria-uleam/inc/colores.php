<?php
// Colores del sitio (Personalizar → Configuración del sitio → Colores). "Institucional" no cambia nada. Las demás paletas, o un
// color propio, reemplazan el TONO de todos los azules y rojos del CSS conservando su luminosidad: así el contraste de cada
// texto sigue siendo el mismo del diseño aprobado y no se puede dejar el sitio ilegible.

const ULEAM_AZUL = '#005689';
const ULEAM_ROJO = '#db1d1f';
const ULEAM_PALETAS = array( // clave => [nombre, principal, acento]
	'institucional' => array( 'Institucional (azul y rojo Uleam)', ULEAM_AZUL, ULEAM_ROJO ),
	'marino'        => array( 'Azul rey', '#1b2a6b', ULEAM_ROJO ),
	'indigo'        => array( 'Índigo', '#3c4a93', ULEAM_ROJO ),
	'verde'         => array( 'Verde', '#309947', '#a73145' ),
	'vino'          => array( 'Vino', '#633252', ULEAM_ROJO ),
);

// [principal, acento] en uso, o null si es la institucional sin cambios.
function uleam_colores() {
	$p = ULEAM_PALETAS[ get_theme_mod( 'uleam_paleta', 'institucional' ) ] ?? ULEAM_PALETAS['institucional'];
	$a = sanitize_hex_color( get_theme_mod( 'uleam_color_principal', '' ) ) ?: $p[1];
	$b = sanitize_hex_color( get_theme_mod( 'uleam_color_acento', '' ) ) ?: $p[2];
	$c = array( strtolower( $a ), strtolower( $b ) );
	return array( ULEAM_AZUL, ULEAM_ROJO ) === $c ? null : $c;
}

function uleam_rgb( $hex ) {
	$h = ltrim( $hex, '#' );
	$h = 3 === strlen( $h ) ? $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2] : $h;
	return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
}
function uleam_luz( $rgb ) { // luminancia relativa (WCAG)
	$l = array_map( fn( $v ) => ( $v /= 255 ) <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4, $rgb );
	return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}
function uleam_hsl( $rgb ) {
	list( $r, $g, $b ) = array_map( fn( $v ) => $v / 255, $rgb );
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$l   = ( $max + $min ) / 2;
	$d   = $max - $min;
	if ( ! $d ) {
		return array( 0, 0, $l );
	}
	$h = $max === $r ? fmod( ( $g - $b ) / $d + 6, 6 ) : ( $max === $g ? ( $b - $r ) / $d + 2 : ( $r - $g ) / $d + 4 );
	return array( $h / 6, $d / ( 1 - abs( 2 * $l - 1 ) ), $l );
}
function uleam_de_hsl( $h, $s, $l ) {
	$c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
	$x = $c * ( 1 - abs( fmod( $h * 6, 2 ) - 1 ) );
	$t = array( array( $c, $x, 0 ), array( $x, $c, 0 ), array( 0, $c, $x ), array( 0, $x, $c ), array( $x, 0, $c ), array( $c, 0, $x ) )[ (int) floor( $h * 6 ) % 6 ];
	return array_map( fn( $v ) => (int) round( ( $v + $l - $c / 2 ) * 255 ), $t );
}

// Un color del diseño → su equivalente en la paleta. Solo toca azules y rojos con color (no blancos, grises, verdes ni naranjas).
function uleam_mapear( $rgb, $colores ) {
	list( $h, $s, $l ) = uleam_hsl( $rgb );
	if ( $s <= 0.25 || $l <= 0.03 || $l >= 0.99 ) {
		return $rgb;
	}
	if ( $h > 0.52 && $h < 0.70 ) {
		$i = 0;
	} elseif ( $h < 0.04 || $h > 0.93 ) {
		$i = 1;
	} else {
		return $rgb;
	}
	$base = array( ULEAM_AZUL, ULEAM_ROJO )[ $i ];
	if ( $colores[ $i ] === $base ) {
		return $rgb;
	}
	list( $hb, $sb )  = uleam_hsl( uleam_rgb( $base ) );
	list( $hn, $sn )  = uleam_hsl( uleam_rgb( $colores[ $i ] ) );
	$dif              = fmod( $h - $hb + 1.5, 1 ) - 0.5; // pequeñas diferencias de tono entre los azules del diseño
	$nh               = fmod( $hn + $dif * 0.4 + 1, 1 );
	$ns               = min( 1, $s * $sn / $sb );
	$objetivo         = uleam_luz( $rgb );
	$min              = 0.0;
	$max              = 1.0;
	for ( $k = 0; $k < 18; $k++ ) { // luminosidad que iguala la luminancia original
		$m = ( $min + $max ) / 2;
		uleam_luz( uleam_de_hsl( $nh, $ns, $m ) ) < $objetivo ? $min = $m : $max = $m;
	}
	return uleam_de_hsl( $nh, $ns, ( $min + $max ) / 2 );
}

// Aplica la paleta a un CSS: hex (también %23 dentro de SVG) y rgb()/rgba().
function uleam_recolor( $css, $colores = null ) {
	$colores = $colores ?: uleam_colores();
	if ( ! $colores ) {
		return $css;
	}
	$css = preg_replace_callback( '/(#|%23)([0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?![0-9a-zA-Z_-])/', function ( $m ) use ( $colores ) {
		$a = uleam_rgb( $m[2] );
		$b = uleam_mapear( $a, $colores );
		return $a === $b ? $m[0] : $m[1] . sprintf( '%02x%02x%02x', ...$b );
	}, $css );
	return preg_replace_callback( '/(rgba?\(\s*)(\d+)(\s*[, ]\s*)(\d+)(\s*[, ]\s*)(\d+)/', function ( $m ) use ( $colores ) {
		$b = uleam_mapear( array( (int) $m[2], (int) $m[4], (int) $m[6] ), $colores );
		return $m[1] . $b[0] . $m[3] . $b[1] . $m[5] . $b[2];
	}, $css );
}

// Web: con otra paleta se sirve una sola hoja ya recoloreada (se genera una vez en uploads). '' = no se pudo o no hace falta.
function uleam_hoja_colores( $archivos ) {
	if ( ! $c = uleam_colores() ) {
		return '';
	}
	$u      = wp_upload_dir();
	$nombre = 'uleam-colores-' . md5( wp_json_encode( array( $c, array_map( 'filemtime', $archivos ), filemtime( __FILE__ ) ) ) ) . '.css';
	$ruta   = $u['basedir'] . '/' . $nombre;
	if ( ! file_exists( $ruta ) ) { // las pruebas de color del Personalizador no se acumulan: fuera las de más de un día
		foreach ( glob( $u['basedir'] . '/uleam-colores-*.css' ) as $vieja ) {
			if ( filemtime( $vieja ) < time() - DAY_IN_SECONDS ) {
				wp_delete_file( $vieja );
			}
		}
	}
	if ( ! file_exists( $ruta ) && false === file_put_contents( $ruta, uleam_recolor( implode( "\n", array_map( 'file_get_contents', $archivos ) ), $c ) ) ) {
		return '';
	}
	return $u['baseurl'] . '/' . $nombre;
}

// Administrador con los mismos colores.
add_action( 'admin_enqueue_scripts', function () {
	if ( uleam_colores() ) {
		foreach ( array( 'uleam-admin' => 'admin.css', 'uleam-slides-admin' => 'slides.css' ) as $h => $f ) {
			if ( wp_style_is( $h, 'enqueued' ) ) {
				wp_add_inline_style( $h, uleam_recolor( preg_replace( '/@import[^;]+;[^\n]*\n/', '', file_get_contents( get_template_directory() . "/assets/admin/$f" ) ) ) );
			}
		}
	}
}, 99 );

require get_template_directory() . '/inc/colores-panel.php';
