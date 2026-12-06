<?php
// Carga de CSS y JS del tema. Cada componente tiene su archivo en assets/css y assets/js.

// Módulos JS en orden. El primero conserva el handle "secretaria-uleam" porque inc/documentos.php le añade datos (ULEAM_CI).
const ULEAM_JS = array( 'menu', 'slider', 'carrusel', 'documentos-sesiones', 'documentos-anios', 'documentos', 'consejo', 'horario', 'visor', 'organigrama', 'equipo', 'biblioteca', 'ficha', 'sistemas', 'busqueda', 'buscar-vivo', 'chatbot' );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'montserrat', 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap', array(), null );

	// CSS: todos los assets/css/NN-*.css por orden de nombre (NN fija la cascada). Un archivo nuevo se carga solo.
	$prev = 'montserrat';
	$css = glob( "$dir/assets/css/*.css" );
	if ( $hoja = uleam_hoja_colores( $css ) ) { // otra paleta: una sola hoja ya recoloreada
		wp_enqueue_style( 'uleam-colores', $hoja, array( 'montserrat' ), null );
		$prev = 'uleam-colores';
		$css  = array();
	}
	foreach ( $css as $f ) {
		$h = 'uleam-' . basename( $f, '.css' );
		wp_enqueue_style( $h, "$uri/assets/css/" . basename( $f ), array( $prev ), filemtime( $f ) );
		$prev = $h;
	}
	wp_add_inline_style( $prev, uleam_iconos_css() );

	$prev = array();
	foreach ( ULEAM_JS as $i => $n ) {
		$h = $i ? "uleam-$n" : 'secretaria-uleam';
		wp_enqueue_script( $h, "$uri/assets/js/$n.js", $prev, filemtime( "$dir/assets/js/$n.js" ), true );
		$prev = array( $h );
	}
} );
