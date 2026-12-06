<?php
// El editor de páginas con el diseño real: carga en el lienzo los mismos assets/css/*.css de la web (inc/recursos.php), así
// un archivo nuevo se ve en los dos sitios sin tocar nada. Solo las correcciones propias del editor van en assets/admin/editor.css.

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap' );
	// Sin colores ni tamaños libres: cada sección ya trae los de la línea gráfica.
	add_theme_support( 'disable-custom-colors' );
	add_theme_support( 'disable-custom-gradients' );
	add_theme_support( 'disable-custom-font-sizes' );
	add_theme_support( 'editor-color-palette', array() );
	add_theme_support( 'editor-gradient-presets', array() );
	add_theme_support( 'editor-font-sizes', array() );
} );

// En la web el contenido va dentro de <main class="pagina-cont"> (y la portada, además, "inicio-cont"); en el editor, ese
// contenedor es .is-root-container.
function uleam_css_editor( $css, $portada ) {
	$css = preg_replace( '/\.pagina-cont(?![\w-])/', '.is-root-container', $css );
	return $portada ? preg_replace( '/\.inicio-cont(?![\w-])/', '.is-root-container', $css ) : $css;
}

add_filter( 'block_editor_settings_all', function ( $s, $ctx ) {
	$dir     = get_template_directory();
	$base    = get_template_directory_uri() . '/assets/css/';
	$portada = ! empty( $ctx->post ) && 'inicio-contenido' === $ctx->post->post_name;
	foreach ( glob( "$dir/assets/css/*.css" ) as $f ) {
		$s['styles'][] = array( 'css' => uleam_recolor( uleam_css_editor( file_get_contents( $f ), $portada ) ), 'baseURL' => $base . basename( $f ) );
	}
	$s['styles'][] = array( 'css' => uleam_iconos_css() ); // sus trazos van en blanco o negro: no se recolorean
	$s['styles'][] = array( 'css' => file_get_contents( "$dir/assets/admin/editor.css" ) );
	if ( $portada ) {
		$s['styles'][] = array( 'css' => '.editor-styles-wrapper .editor-visual-editor__post-title-wrapper,.editor-styles-wrapper .edit-post-visual-editor__post-title-wrapper{display:none}.editor-styles-wrapper .is-root-container{max-width:none;padding:0 5vw 64px}.editor-styles-wrapper .inicio-equipo{margin-inline:-5vw}' );
	}
	return $s;
}, 10, 2 );

add_action( 'enqueue_block_editor_assets', function () {
	$f = get_template_directory() . '/assets/admin/admin.css';
	wp_enqueue_style( 'uleam-admin', get_template_directory_uri() . '/assets/admin/admin.css', array(), filemtime( $f ) );
	// Sin la guía de bienvenida en inglés/ventana emergente al abrir el editor.
	wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/preferences").set("core/edit-post","welcomeGuide",false);});' );
} );

// Sin theme.json, WordPress añade al lienzo anchos y márgenes propios que pisan los de la web (todo a 840px, centrado).
add_action( 'wp_default_styles', function ( $styles ) {
	if ( is_admin() ) {
		$styles->remove( 'wp-editor-classic-layout-styles' );
		$styles->add( 'wp-editor-classic-layout-styles', false );
	}
}, 20 );
