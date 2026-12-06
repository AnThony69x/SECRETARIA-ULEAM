<?php
// En el editor, los bloques "Shortcode" del tema se ven dibujados como en la web, con controles en vez de código
// (assets/admin/bloques.js). El contenido guardado sigue siendo el mismo shortcode.

const ULEAM_AUTOMATICOS = array( // shortcode => nombre al insertarlo
	'equipo'      => 'Equipo (carrusel)',
	'organigrama' => 'Personal por áreas',
	'accesos'     => 'Accesos rápidos',
	'enlaces'     => 'Tarjetas de enlaces',
	'biblioteca'  => 'Biblioteca de archivos',
	'consejo'     => 'Lista de documentos',
	'horario'     => 'Horario y contacto',
	'rendicion'   => 'Informes de rendición de cuentas',
	'ficha'       => 'Ficha de requerimiento',
);

// Vista previa: un solo shortcode de la lista, nada más. La ruta de WordPress que la dibuja exige poder editar.
add_action( 'init', function () {
	register_block_type( 'uleam/vista', array(
		'api_version'     => 3,
		'attributes'      => array( 'codigo' => array( 'type' => 'string', 'default' => '' ) ),
		'render_callback' => function ( $a ) {
			$re = '/^\s*\[(' . implode( '|', array_keys( ULEAM_AUTOMATICOS ) ) . ')\b[^\[\]]*\]\s*$/';
			return preg_match( $re, $a['codigo'] ?? '' ) ? do_shortcode( trim( $a['codigo'] ) ) : '';
		},
	) );
} );

add_filter( 'block_categories_all', fn( $c ) => array_merge( array( array( 'slug' => 'uleam', 'title' => 'Secciones ULEAM' ) ), $c ) );

function uleam_opciones( $lista, $valor, $nombre ) {
	return array_values( array_map( fn( $x ) => array( 'value' => $x->$valor, 'label' => html_entity_decode( $x->$nombre ) ), is_array( $lista ) ? $lista : array() ) );
}

add_action( 'enqueue_block_editor_assets', function () {
	$dir = get_template_directory() . '/assets/admin';
	$uri = get_template_directory_uri() . '/assets/admin';
	wp_enqueue_script( 'uleam-iconos', "$uri/iconos.js", array( 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose' ), filemtime( "$dir/iconos.js" ), true );
	$f = "$dir/bloques.js";
	wp_enqueue_script( 'uleam-bloques', get_template_directory_uri() . '/assets/admin/bloques.js',
		array( 'uleam-iconos', 'wp-blocks', 'wp-server-side-render', 'wp-shortcode' ), filemtime( $f ), true );
	$guia = array();
	foreach ( uleam_guia_bloques() as $sc => $g ) {
		$acciones = array();
		foreach ( $g[2] as $texto => $url ) {
			$acciones[] = array( 'texto' => $texto, 'url' => admin_url( $url ) );
		}
		$guia[ $sc ] = array( 'ayuda' => $g[1], 'acciones' => $acciones );
	}
	wp_localize_script( 'uleam-iconos', 'uleamIconosDatos', array( 'lista' => uleam_iconos_lista(), 'alias' => ULEAM_ICONO_ALIAS ) );
	wp_localize_script( 'uleam-bloques', 'uleamBloques', array(
		'nombres'   => ULEAM_AUTOMATICOS,
		'guia'      => $guia,
		'menus'     => uleam_opciones( wp_get_nav_menus(), 'slug', 'name' ),
		'areas'     => uleam_opciones( get_terms( array( 'taxonomy' => 'area', 'hide_empty' => false ) ), 'slug', 'name' ),
		'secciones' => uleam_opciones( get_terms( array( 'taxonomy' => 'seccion', 'hide_empty' => false ) ), 'slug', 'name' ),
		'paginas'   => uleam_opciones( get_pages( array( 'sort_column' => 'post_title' ) ), 'post_name', 'post_title' ),
	) );
} );

function uleam_iconos_lista() {
	$o = array();
	foreach ( ULEAM_ICONOS as $k => $l ) {
		$o[] = array( 'value' => $k, 'label' => $l, 'trazo' => uleam_trazo( $k ) );
	}
	return $o;
}
