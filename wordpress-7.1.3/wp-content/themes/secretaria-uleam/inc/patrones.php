<?php
// Secciones que se insertan con un clic (botón + → Patrones → "Secciones ULEAM") y plantillas al crear una página.
// El marcado es el de las páginas ya hechas; los textos van como "Contenido pendiente".

function pat_b( $nombre, $html, $atts = array() ) {
	return "<!-- wp:$nombre" . ( $atts ? ' ' . wp_json_encode( $atts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) . " -->\n$html\n<!-- /wp:$nombre -->";
}
function pat_grupo( $clase, $dentro ) {
	return pat_b( 'group', '<div class="wp-block-group ' . $clase . '">' . $dentro . '</div>', array( 'className' => $clase ) );
}
function pat_p( $texto, $clase = '' ) {
	return pat_b( 'paragraph', '<p' . ( $clase ? " class=\"$clase\"" : '' ) . ">$texto</p>", $clase ? array( 'className' => $clase ) : array() );
}
function pat_h( $texto, $nivel = 2, $clase = '' ) {
	$a = ( 2 === $nivel ? array() : array( 'level' => $nivel ) ) + ( $clase ? array( 'className' => $clase ) : array() );
	return pat_b( 'heading', "<h$nivel class=\"wp-block-heading" . ( $clase ? " $clase" : '' ) . "\">$texto</h$nivel>", $a );
}
function pat_lista( $items ) {
	$li = implode( "\n\n", array_map( fn( $x ) => pat_b( 'list-item', "<li>$x</li>" ), $items ) );
	return pat_b( 'list', "<ul class=\"wp-block-list\">$li</ul>" );
}
function pat_cabeza( $kicker, $titulo ) {
	return pat_p( $kicker, 'kicker' ) . "\n\n" . pat_h( $titulo, 2, 'titulo' );
}
function pat_auto( $tag ) { // sección que se llena sola: en el editor se dibuja con sus opciones (bloques.js)
	return pat_b( 'shortcode', "[$tag]" );
}
function pat_mv() {
	$t = '';
	foreach ( array( 'Propósito y compromiso' => 'Misión', 'Horizonte institucional' => 'Visión' ) as $k => $h ) {
		$t .= pat_grupo( 'mv-tarjeta', pat_p( $k, 'mv-kick' ) . pat_h( $h ) . pat_p( 'Contenido pendiente.' ) . pat_lista( array( 'Etiqueta' ) ) );
	}
	return pat_grupo( 'mv-pag', $t );
}

// slug => [título, ayuda, contenido]
function uleam_patrones() {
	return array(
		'texto'       => array( 'Texto con título', 'Antetítulo, título con raya roja y párrafo.', pat_cabeza( 'Antetítulo', 'Título de la sección' ) . "\n\n" . pat_p( 'Contenido pendiente.' ) ),
		'mision'      => array( 'Misión y Visión', 'Dos tarjetas con icono y etiquetas.', pat_mv() ),
		'archivos'    => array( 'Lista de archivos', 'Filas con Ver y Descargar: escriba cada archivo y enlácelo al documento subido.', pat_cabeza( 'Descargas', 'Archivos' ) . "\n\n" . pat_lista( array( 'Nombre del archivo — Contenido pendiente' ) ) ),
		'documentos'  => array( 'Lista de documentos', 'Se arma sola con los documentos subidos.', pat_auto( 'consejo' ) ),
		'personal'    => array( 'Personal por áreas', 'Se arma sola con las personas registradas.', pat_auto( 'organigrama' ) ),
		'horario'     => array( 'Horario y contacto', 'Datos de Apariencia → Personalizar.', pat_auto( 'horario' ) ),
		'rendicion'   => array( 'Rendición de cuentas', 'Informes por año, desde Documentos.', pat_auto( 'rendicion' ) ),
		'ficha'       => array( 'Ficha de requerimiento', 'Formulario para solicitar documentos.', pat_auto( 'ficha' ) ),
		'enlaces'     => array( 'Tarjetas de enlaces', 'Se arman desde un menú de Apariencia → Menús.', pat_auto( 'enlaces' ) ),
	);
}

add_action( 'init', function () {
	register_block_pattern_category( 'uleam', array( 'label' => 'Secciones ULEAM' ) );
	$todos = uleam_patrones();
	foreach ( $todos as $slug => $p ) {
		register_block_pattern( "uleam/$slug", array( 'title' => $p[0], 'description' => $p[1], 'content' => $p[2], 'categories' => array( 'uleam' ) ) );
	}
	$paginas = array( // plantillas al crear una página nueva
		'pagina-texto'    => array( 'Página de texto', array( 'texto' ) ),
		'pagina-archivos' => array( 'Página de descargas', array( 'archivos' ) ),
		'pagina-datos'    => array( 'Página de datos generales', array( 'mision', 'horario' ) ),
	);
	foreach ( $paginas as $slug => $p ) {
		register_block_pattern( "uleam/$slug", array( 'title' => $p[0], 'categories' => array( 'uleam' ), 'blockTypes' => array( 'core/post-content' ), 'postTypes' => array( 'page' ),
			'content' => implode( "\n\n", array_map( fn( $s ) => $todos[ $s ][2], $p[1] ) ) ) );
	}
} );
// Solo las secciones del sitio: sin los patrones genéricos de WordPress (otra línea gráfica).
add_action( 'after_setup_theme', fn() => remove_theme_support( 'core-block-patterns' ), 20 );
add_filter( 'should_load_remote_block_patterns', '__return_false' );
