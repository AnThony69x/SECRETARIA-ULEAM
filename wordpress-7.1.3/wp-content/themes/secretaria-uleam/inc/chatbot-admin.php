<?php
// Pantalla «Asistente» del menú de wp-admin (assets/admin/asistente-editor.js): mensajes, preguntas frecuentes, avatar y opciones del chat en un solo
// lugar, con vista previa. Lee y guarda los ajustes del tema (theme_mods cb_*) y las preguntas (tipo «faq»). Solo quien puede editar el diseño
// (edit_theme_options) y con el nonce de la API; la API del agente (URL y clave) solo para el administrador. Todo se valida aquí, nunca en el navegador.

const CB_ADM_MAX_FAQ = 100;
// Mensajes agrupados para la pestaña «Mensajes»: título del grupo → claves de CB_TEXTOS (lo que no esté aquí se añade a «Textos de la ventana»).
const CB_ADM_GRUPOS = array(
	'Saludos y ayuda'                    => array( 'cb_saludo', 'cb_hola', 'cb_quien', 'cb_ayuda', 'cb_donde', 'cb_gracias', 'cb_adios' ),
	'Respuestas con documentos y enlaces' => array( 'cb_archivos', 'cb_arch_n', 'cb_sin_arch', 'cb_docs', 'cb_enlaces', 'cb_ir', 'cb_nada', 'cb_mas' ),
	'Avisos'                             => array( 'cb_error', 'cb_limite' ),
	'Textos de la ventana'               => array( 'cb_boton', 'cb_titulo', 'cb_campo', 'cb_arch', 'cb_ficha' ),
);

add_action( 'admin_menu', function () {
	add_menu_page( 'Asistente virtual', 'Asistente', 'edit_theme_options', 'uleam-asistente', function () {
		echo '<div class="wrap uleam-asis-wrap"><div id="uleam-asistente-app" class="uleam-asis"><p>Cargando el editor del asistente…</p></div></div>';
	}, 'dashicons-format-chat', 27 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_uleam-asistente' !== $hook ) {
		return;
	}
	wp_enqueue_media(); // selector de imágenes de la biblioteca para el avatar
	wp_enqueue_style( 'wp-components' );
	$f = get_template_directory() . '/assets/admin/asistente-editor.js';
	wp_enqueue_script( 'uleam-asistente', get_template_directory_uri() . '/assets/admin/asistente-editor.js', array( 'wp-element', 'wp-components', 'wp-api-fetch' ), filemtime( $f ), true );
} );

// Respuesta de una pregunta frecuente como texto plano (párrafos separados por una línea en blanco).
function cb_adm_plano( $html ) {
	return trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#</p>\s*<p[^>]*>|<br\s*/?>#i', "\n\n", (string) $html ) ), ENT_QUOTES, 'UTF-8' ) );
}

function cb_adm_leer() {
	$textos = array();
	foreach ( CB_TEXTOS as $k => $d ) {
		$textos[ $k ] = array( 'etiqueta' => $d[0], 'valor' => cb_txt( $k ), 'defecto' => $d[1], 'largo' => mb_strlen( $d[1] ) > 80 );
	}
	$grupos = array();
	$usadas = array();
	foreach ( CB_ADM_GRUPOS as $t => $claves ) {
		$grupos[ $t ] = array_values( array_filter( $claves, fn( $k ) => isset( CB_TEXTOS[ $k ] ) ) );
		$usadas       = array_merge( $usadas, $grupos[ $t ] );
	}
	if ( $resto = array_diff( array_keys( CB_TEXTOS ), $usadas ) ) {
		$grupos['Textos de la ventana'] = array_merge( $grupos['Textos de la ventana'], array_values( $resto ) );
	}
	$gestos = array();
	foreach ( CB_GESTOS as $k => $d ) {
		$def           = get_theme_file_uri( $d[1] );
		$u             = (string) get_theme_mod( "cb_gesto_$k", '' );
		$gestos[ $k ]  = array( 'etiqueta' => $d[0], 'defecto' => $def, 'url' => $u ?: $def, 'propio' => $u && $u !== $def );
	}
	$def_c = get_theme_file_uri( CB_CABEZA );
	$raw_c = get_theme_mod( 'cb_cabeza', $def_c );
	$faqs  = array();
	foreach ( get_posts( array( 'post_type' => 'faq', 'post_status' => 'publish', 'numberposts' => CB_ADM_MAX_FAQ, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) ) ) as $f ) {
		$faqs[] = array( 'id' => $f->ID, 't' => $f->post_title, 'c' => cb_adm_plano( $f->post_content ) );
	}
	$admin = current_user_can( 'manage_options' );
	return array(
		'activo' => (bool) get_theme_mod( 'cb_activo', true ), 'textos' => $textos, 'grupos' => $grupos, 'gestos' => $gestos,
		'cabeza' => array( 'modo' => '' === $raw_c ? 'ninguna' : ( $raw_c === $def_c ? 'original' : 'propia' ), 'url' => $raw_c ?: $def_c, 'defecto' => $def_c ),
		'faqs'   => $faqs, 'puede_api' => $admin,
		'api'    => $admin ? array( 'url' => (string) get_theme_mod( 'cb_api_url', '' ), 'clave_guardada' => (bool) get_theme_mod( 'cb_api_key', '' ), 'clave_en_config' => defined( 'ULEAM_CB_KEY' ) ) : null,
		'nombre' => get_bloginfo( 'name' ),
	);
}

// Una imagen válida es del propio sitio (biblioteca de medios o archivos del tema); vacía = la original.
function cb_adm_imagen( $u ) {
	$u = esc_url_raw( trim( (string) $u ) );
	if ( '' === $u ) {
		return '';
	}
	$sitio = wp_parse_url( home_url(), PHP_URL_HOST );
	return wp_parse_url( $u, PHP_URL_HOST ) === $sitio && preg_match( '/\.(png|webp|jpe?g|gif|svg)$/i', wp_parse_url( $u, PHP_URL_PATH ) ?? '' ) ? $u : false;
}

// Valida lo recibido. Devuelve array( cambios, errores ).
function cb_adm_validar( $p ) {
	$e = array();
	$c = array( 'activo' => ! empty( $p['activo'] ), 'textos' => array(), 'gestos' => array(), 'faqs' => array() );
	foreach ( (array) ( $p['textos'] ?? array() ) as $k => $v ) {
		if ( ! isset( CB_TEXTOS[ $k ] ) || ! is_string( $v ) ) {
			continue;
		}
		$v = mb_substr( sanitize_textarea_field( $v ), 0, 400 );
		$c['textos'][ $k ] = $v;
	}
	foreach ( (array) ( $p['gestos'] ?? array() ) as $k => $u ) {
		if ( isset( CB_GESTOS[ $k ] ) ) {
			$i = cb_adm_imagen( $u );
			false === $i ? $e[] = 'Avatar «' . CB_GESTOS[ $k ][0] . '»: usa una imagen de la biblioteca del sitio (png, webp, jpg o svg).' : $c['gestos'][ $k ] = $i;
		}
	}
	$m = $p['cabeza']['modo'] ?? 'original';
	if ( 'propia' === $m ) {
		$i = cb_adm_imagen( $p['cabeza']['url'] ?? '' );
		false === $i || '' === $i ? $e[] = 'Imagen junto al botón: elige una imagen de la biblioteca.' : $c['cabeza'] = $i;
	} else {
		$c['cabeza'] = 'ninguna' === $m ? '' : null; // null = la original
	}
	foreach ( array_slice( (array) ( $p['faqs'] ?? array() ), 0, CB_ADM_MAX_FAQ ) as $i => $f ) {
		$t = mb_substr( trim( sanitize_text_field( $f['t'] ?? '' ) ), 0, 200 );
		$r = mb_substr( trim( wp_strip_all_tags( is_string( $f['c'] ?? null ) ? $f['c'] : '' ) ), 0, 3000 );
		if ( mb_strlen( $t ) < 3 || mb_strlen( $r ) < 3 ) {
			$e[] = 'Pregunta ' . ( $i + 1 ) . ': escribe la pregunta y su respuesta.';
			continue;
		}
		$c['faqs'][] = array( 'id' => (int) ( $f['id'] ?? 0 ), 't' => $t, 'c' => $r );
	}
	if ( current_user_can( 'manage_options' ) && isset( $p['api'] ) ) { // la conexión con el agente es solo del administrador
		$url = trim( (string) ( $p['api']['url'] ?? '' ) );
		if ( '' !== $url && ( ! wp_http_validate_url( $url ) || ! preg_match( '#^https://#i', $url ) ) ) {
			$e[] = 'API del agente: escribe una dirección https:// válida (no se aceptan http:// ni direcciones internas).';
		}
		$c['api'] = array( 'url' => esc_url_raw( $url ), 'clave' => isset( $p['api']['clave'] ) ? mb_substr( sanitize_text_field( (string) $p['api']['clave'] ), 0, 200 ) : null, 'borrar_clave' => ! empty( $p['api']['borrar_clave'] ) );
	}
	return array( $c, $e );
}

function cb_adm_guardar( $c ) {
	set_theme_mod( 'cb_activo', $c['activo'] );
	foreach ( $c['textos'] as $k => $v ) {
		'' === $v || $v === CB_TEXTOS[ $k ][1] ? remove_theme_mod( $k ) : set_theme_mod( $k, $v ); // vacío o igual al original = el texto original
	}
	foreach ( CB_GESTOS as $k => $d ) {
		$u = $c['gestos'][ $k ] ?? '';
		'' === $u ? remove_theme_mod( "cb_gesto_$k" ) : set_theme_mod( "cb_gesto_$k", $u );
	}
	if ( array_key_exists( 'cabeza', $c ) ) {
		null === $c['cabeza'] ? remove_theme_mod( 'cb_cabeza' ) : set_theme_mod( 'cb_cabeza', $c['cabeza'] );
	}
	if ( isset( $c['api'] ) ) {
		'' === $c['api']['url'] ? remove_theme_mod( 'cb_api_url' ) : set_theme_mod( 'cb_api_url', $c['api']['url'] );
		if ( $c['api']['borrar_clave'] ) {
			remove_theme_mod( 'cb_api_key' );
		} elseif ( '' !== (string) $c['api']['clave'] ) {
			set_theme_mod( 'cb_api_key', $c['api']['clave'] ); // la clave nunca se devuelve al navegador
		}
	}
	// Preguntas: se actualizan las que ya existen, se crean las nuevas y las que se quitaron van a la papelera (se pueden recuperar).
	$quedan = array();
	foreach ( $c['faqs'] as $i => $f ) {
		$datos = array( 'post_title' => wp_slash( $f['t'] ), 'post_content' => wp_slash( $f['c'] ), 'menu_order' => $i, 'post_type' => 'faq', 'post_status' => 'publish' );
		$id    = $f['id'] && 'faq' === get_post_type( $f['id'] ) ? wp_update_post( $datos + array( 'ID' => $f['id'] ) ) : wp_insert_post( $datos );
		if ( $id && ! is_wp_error( $id ) ) {
			$quedan[] = (int) $id;
		}
	}
	foreach ( get_posts( array( 'post_type' => 'faq', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		if ( ! in_array( (int) $id, $quedan, true ) ) {
			wp_trash_post( $id );
		}
	}
}

// Recorta en una palabra completa y añade «…» si se cortó.
function cb_adm_corto( $t, $max ) {
	$t = trim( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) );
	return mb_strlen( $t ) <= $max ? $t : rtrim( mb_substr( $t, 0, mb_strrpos( mb_substr( $t, 0, $max ), ' ' ) ?: $max ), ' ,;:.' ) . '…';
}

// Todo lo que el asistente sabe responder (su índice de conocimiento), por origen, con dónde se edita cada uno. Solo contenido público.
function cb_adm_saber() {
	$edicion = array(
		'Páginas' => 'edit.php?post_type=page', 'Personal' => 'edit.php?post_type=persona', 'Horario y contacto' => 'customize.php?autofocus[section]=uleam_horario',
		'Ficha de requerimiento' => FICHA_PANTALLA, 'Sistemas' => 'nav-menus.php',
	);
	$filas = array();
	$n     = array();
	foreach ( cb_saber() as $e ) {
		$f          = $e['f'] ?? 'Otros';
		$n[ $f ]    = ( $n[ $f ] ?? 0 ) + 1;
		$filas[]    = array( 'f' => $f, 't' => $e['t'], 'x' => cb_adm_corto( $e['x'], 260 ), 'u' => esc_url_raw( $e['u'] ) );
	}
	$fuentes = array();
	foreach ( $edicion as $k => $u ) {
		$fuentes[] = array( 'nombre' => $k, 'n' => $n[ $k ] ?? 0, 'editar' => admin_url( $u ) );
	}
	return array( 'filas' => $filas, 'fuentes' => $fuentes, 'archivos' => count( uleam_arch_indice() ), 'faqs' => (int) wp_count_posts( 'faq' )->publish );
}

add_action( 'rest_api_init', function () {
	$permiso = fn() => current_user_can( 'edit_theme_options' );
	register_rest_route( 'uleam/v1', '/asistente-saber', array( 'methods' => 'GET', 'permission_callback' => $permiso, 'callback' => 'cb_adm_saber' ) );
	// Prueba: la misma respuesta que vería un visitante (mismo código que el chat público, con su límite de uso).
	register_rest_route( 'uleam/v1', '/asistente-probar', array( 'methods' => 'POST', 'permission_callback' => $permiso, 'callback' => 'cb_responder' ) );
	register_rest_route( 'uleam/v1', '/asistente-config', array(
		array( 'methods' => 'GET', 'permission_callback' => $permiso, 'callback' => 'cb_adm_leer' ),
		array( 'methods' => 'POST', 'permission_callback' => $permiso, 'callback' => function ( $req ) {
			$p = (array) $req->get_json_params();
			if ( ! isset( $p['textos'], $p['faqs'], $p['gestos'], $p['cabeza'] ) ) { // un envío incompleto restablecería el avatar y mandaría las preguntas a la papelera
				return new WP_Error( 'asistente_datos', 'Faltan datos del asistente. Recarga la pantalla e inténtalo de nuevo.', array( 'status' => 400 ) );
			}
			list( $c, $e ) = cb_adm_validar( $p );
			if ( $e ) {
				return new WP_Error( 'asistente_datos', implode( ' ', array_slice( $e, 0, 4 ) ), array( 'status' => 400, 'errores' => $e ) );
			}
			cb_adm_guardar( $c );
			return cb_adm_leer();
		} ),
	) );
} );
