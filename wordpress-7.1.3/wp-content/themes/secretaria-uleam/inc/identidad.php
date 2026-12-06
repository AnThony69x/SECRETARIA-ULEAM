<?php
// Identidad por defecto: favicon (emblema Uleam) y logo del tema mientras no se suba otro en Personalizar.

add_filter( 'get_site_icon_url', fn( $url ) => get_option( 'site_icon' ) ? $url : get_template_directory_uri() . '/assets/favicon.png' );

function uleam_logo() {
	if ( has_custom_logo() ) {
		return wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) );
	}
	return '<img src="' . esc_url( get_template_directory_uri() . '/assets/logo-uleam-azul.png' ) . '" width="912" height="278" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
}
