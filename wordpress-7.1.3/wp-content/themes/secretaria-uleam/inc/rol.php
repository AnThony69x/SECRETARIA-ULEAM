<?php
// Rol "Editor de la dirección": edita contenido, menús, logo, favicon, colores y datos del sitio, pero no toca temas, plugins,
// usuarios, código ni la clave del asistente. Es el rol para quien administra el sitio en cada dirección.

const ULEAM_ROL   = 'uleam_editor';
const ULEAM_ROL_V = 1; // subir al cambiar los permisos: se vuelven a aplicar solos

add_action( 'init', function () {
	if ( (int) get_option( 'uleam_rol_v' ) === ULEAM_ROL_V ) {
		return;
	}
	$caps = get_role( 'editor' )->capabilities;
	unset( $caps['unfiltered_html'] ); // sin HTML o JavaScript libre (tampoco "CSS adicional")
	$caps['edit_theme_options'] = true; // Menús y Personalizar
	remove_role( ULEAM_ROL );
	add_role( ULEAM_ROL, 'Editor de la dirección', $caps );
	update_option( 'uleam_rol_v', ULEAM_ROL_V );
} );

// Nombre y favicon pasan a quien puede personalizar; la conexión con la API del asistente queda solo para el administrador.
add_action( 'customize_register', function ( $c ) {
	foreach ( array( 'blogname' => 'edit_theme_options', 'blogdescription' => 'edit_theme_options', 'site_icon' => 'edit_theme_options', 'cb_api_url' => 'manage_options', 'cb_api_key' => 'manage_options' ) as $id => $cap ) {
		if ( $s = $c->get_setting( $id ) ) {
			$s->capability = $cap;
		}
	}
}, 200 );

// edit_theme_options abre además pantallas de diseño de WordPress: solo para quien puede cambiar de tema.
foreach ( array( 'themes.php', 'site-editor.php', 'font-library.php', 'widgets.php' ) as $uleam_p ) {
	add_action( "load-$uleam_p", function () use ( $uleam_p ) {
		// El Personalizador dispara "load-widgets.php" por dentro: solo se bloquea la pantalla en sí.
		if ( $GLOBALS['pagenow'] === $uleam_p && ! current_user_can( 'switch_themes' ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	} );
}
unset( $uleam_p );
add_action( 'admin_menu', function () {
	global $submenu;
	if ( current_user_can( 'switch_themes' ) ) {
		return;
	}
	foreach ( $submenu['themes.php'] ?? array() as $i => $s ) {
		if ( preg_match( '/^(themes|site-editor|font-library|widgets)\.php/', $s[2] ) ) {
			unset( $submenu['themes.php'][ $i ] );
		}
	}
}, 999 );
// Y sus escrituras por la API (este filtro también cubre las peticiones por lotes).
add_filter( 'rest_request_before_callbacks', function ( $r, $handler, $req ) {
	if ( ! in_array( $req->get_method(), array( 'GET', 'HEAD', 'OPTIONS' ), true )
		&& preg_match( '#^/wp/v2/(templates|template-parts|global-styles|font-families|navigation|widgets|sidebars)\b#i', $req->get_route() )
		&& ! current_user_can( 'switch_themes' ) ) {
		return new WP_Error( 'uleam_rol', 'No tiene permiso para cambiar el diseño del tema.', array( 'status' => 403 ) );
	}
	return $r;
}, 10, 3 );
