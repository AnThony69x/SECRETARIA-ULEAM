<?php
// Banner de las páginas internas: subtítulo (extracto) y hasta 3 etiquetas con icono. Se escriben en el propio banner del editor
// o en el panel lateral "Banner de la página" (assets/admin/banner.js). page.php los muestra.

const BANNER_ICONOS = array( 'target', 'shield', 'star' ); // si una etiqueta no tiene icono elegido

add_action( 'init', function () {
	add_post_type_support( 'page', 'excerpt' );
	add_post_type_support( 'page', 'custom-fields' ); // necesario para guardar las etiquetas desde el editor
	foreach ( array( 'etiquetas', 'etiquetas_iconos' ) as $k ) {
		register_post_meta( 'page', $k, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => fn( $ok, $meta, $id ) => current_user_can( 'edit_post', $id ),
		) );
	}
} );

// Etiquetas listas para pintar: [ [icono, texto], … ].
function uleam_banner_etiquetas( $id ) {
	$iconos = explode( ',', (string) get_post_meta( $id, 'etiquetas_iconos', true ) );
	$o      = array();
	foreach ( array_values( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, 'etiquetas', true ) ) ) ) ) as $i => $t ) {
		$ic  = trim( $iconos[ $i ] ?? '' );
		$o[] = array( isset( ULEAM_ICONOS[ $ic ] ) ? $ic : BANNER_ICONOS[ $i % 3 ], $t );
	}
	return $o;
}

add_action( 'enqueue_block_editor_assets', function () {
	$s = get_current_screen();
	$p = get_post();
	if ( ! $s || 'page' !== $s->post_type || ! $p || 'inicio-contenido' === $p->post_name ) {
		return;
	}
	$f = get_template_directory() . '/assets/admin/banner.js';
	wp_enqueue_script( 'uleam-banner', get_template_directory_uri() . '/assets/admin/banner.js',
		array( 'uleam-iconos', 'wp-plugins', 'wp-editor', 'wp-data', 'wp-element', 'wp-components' ), filemtime( $f ), true );
}, 20 );
