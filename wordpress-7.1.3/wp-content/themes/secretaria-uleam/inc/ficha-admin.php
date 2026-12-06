<?php
// Edición de la ficha en su pantalla del menú «Ficha» (assets/admin/ficha-editor.js); el bloque [ficha] del editor solo enlaza a ella. Lee y guarda
// los ajustes del tema (theme_mods uleam_ficha_*, ya sin pantalla en el Personalizador): la lista de documentos con valor y exenciones, las cuentas de pago, los correos y los textos.
// Solo quien puede editar el diseño (edit_theme_options) y con el nonce de la API; todo se valida y se sanitiza aquí, nunca en el navegador.

const FICHA_ADM_MAX_DOCS  = 80;
const FICHA_ADM_MAX_PAGOS = 10;
// Claves que se editan como texto suelto (el resto —documentos, exenciones y cuentas— tiene su editor propio).
// Dónde y cómo se paga (cuentas, correos y textos del flujo): solo quien administra (manage_options); el «Editor de la dirección» los ve pero no los cambia.
const FICHA_ADM_SOLO_ADMIN = array( 'ficha_pagos', 'ficha_correo_fin', 'ficha_correo_cc', 'ficha_flujo', 'ficha_disc_aviso', 'ficha_pago_intro', 'ficha_pago_nota' );
const FICHA_ADM_PROPIAS = array( 'ficha_docs', 'ficha_exentos_est', 'ficha_exentos_beca', 'ficha_pagos' );

// Pantalla «Ficha» del menú de wp-admin (el mismo editor, sin ventana, ocupando la página; «Solicitudes» cuelga de ella, ver ficha-envio.php).
const FICHA_PANTALLA = 'admin.php?page=uleam-ficha';

add_action( 'admin_menu', function () {
	add_menu_page( 'Ficha de requerimiento', 'Ficha', 'edit_theme_options', 'uleam-ficha', function () {
		$sol = current_user_can( 'manage_options' ) ? ' data-solicitudes="' . esc_url( admin_url( 'edit.php?post_type=solicitud' ) ) . '"' : '';
		echo '<div class="wrap uleam-asis-wrap"><div id="uleam-ficha-app"' . $sol . '><p>Cargando el editor de la ficha…</p></div></div>';
	}, 'dashicons-media-spreadsheet', 25 );
}, 5 ); // antes que el menú de «Solicitudes», que cuelga de este

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_uleam-ficha' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-components' );
	$f = get_template_directory() . '/assets/admin/ficha-editor.js';
	wp_enqueue_script( 'uleam-ficha-editor', get_template_directory_uri() . '/assets/admin/ficha-editor.js', array( 'wp-element', 'wp-components', 'wp-api-fetch' ), filemtime( $f ), true );
} );

// Un texto de una línea para guardarlo dentro de "Nombre | valor": sin barras verticales ni saltos.
function ficha_adm_linea( $t, $max ) {
	return mb_substr( trim( preg_replace( '/\s+/', ' ', str_replace( '|', ' ', sanitize_text_field( is_scalar( $t ) ? (string) $t : '' ) ) ) ), 0, $max );
}

// Estado actual para el panel.
function ficha_adm_leer() {
	$est  = ficha_lista_claves( 'ficha_exentos_est' );
	$bec  = ficha_lista_claves( 'ficha_exentos_beca' );
	$docs = array();
	foreach ( ficha_lineas() as $n => $v ) {
		$c      = ficha_clave( $n );
		$docs[] = array( 'n' => $n, 'v' => $v, 'est' => in_array( $c, $est, true ), 'beca' => in_array( $c, $bec, true ) );
	}
	$pagos = array_map( fn( $p ) => array( 'banco' => $p[0], 'titular' => $p[1], 'cuenta' => $p[2] ), ficha_pagos() );
	$txt   = array();
	foreach ( FICHA_CAMPOS as $k => $d ) {
		if ( ! in_array( $k, FICHA_ADM_PROPIAS, true ) ) {
			$txt[ $k ] = array( 'etiqueta' => $d[0], 'tipo' => $d[2], 'valor' => ficha_mod( $k ) );
		}
	}
	return array( 'docs' => $docs, 'pagos' => $pagos, 'textos' => $txt, 'max' => ficha_max_cant(), 'admin' => current_user_can( 'manage_options' ) );
}

// Valida lo recibido. Devuelve array( ajustes a guardar, errores ).
function ficha_adm_validar( $p ) {
	$e   = array();
	$set = array();
	// Documentos: nombre único de 3 a 150 caracteres y valor numérico entre 0 y 1000 (vacío = sin valor definido).
	$lineas = $est = $bec = array();
	foreach ( array_slice( (array) ( $p['docs'] ?? array() ), 0, FICHA_ADM_MAX_DOCS ) as $i => $d ) {
		$n = ficha_adm_linea( $d['n'] ?? '', 150 );
		$v = $d['v'] ?? '';
		if ( mb_strlen( $n ) < 3 ) {
			$e[] = 'Documento ' . ( $i + 1 ) . ': escribe el nombre (mínimo 3 letras).';
			continue;
		}
		if ( isset( $lineas[ $n ] ) ) {
			$e[] = "«{$n}» está repetido.";
			continue;
		}
		if ( '' !== $v && null !== $v && ( ! is_numeric( $v ) || (float) $v < 0 || (float) $v > 1000 ) ) {
			$e[] = "«{$n}»: el valor debe ser un número entre 0 y 1000.";
			continue;
		}
		$lineas[ $n ] = '' === $v || null === $v ? $n : $n . ' | ' . number_format( (float) $v, 2, '.', '' );
		! empty( $d['est'] ) && $est[] = $n;
		! empty( $d['beca'] ) && $bec[] = $n;
	}
	if ( ! $lineas ) {
		$e[] = 'Debe haber al menos un documento.';
	}
	$set['ficha_docs']         = implode( "\n", $lineas );
	$set['ficha_exentos_est']  = implode( "\n", $est );
	$set['ficha_exentos_beca'] = implode( "\n", $bec );
	// Cuentas de pago: banco y titular de texto; cuenta solo letras, números y guiones.
	$pagos = array();
	foreach ( array_slice( (array) ( $p['pagos'] ?? array() ), 0, FICHA_ADM_MAX_PAGOS ) as $x ) {
		$b = ficha_adm_linea( $x['banco'] ?? '', 80 );
		$t = ficha_adm_linea( $x['titular'] ?? '', 200 );
		$c = ficha_adm_linea( $x['cuenta'] ?? '', 30 );
		if ( '' === $b && '' === $t && '' === $c ) {
			continue;
		}
		if ( '' === $b || ! preg_match( '/^[0-9A-Za-z][0-9A-Za-z\- ]{2,29}$/', $c ) ) {
			$e[] = 'Cuenta de pago: escribe el banco y un número de cuenta válido (letras, números y guiones).';
			continue;
		}
		$pagos[] = "$b | $t | $c";
	}
	$set['ficha_pagos'] = implode( "\n", $pagos );
	// Correos y textos: cada clave según su tipo; solo las que existen en FICHA_CAMPOS.
	foreach ( (array) ( $p['textos'] ?? array() ) as $k => $v ) {
		if ( ! isset( FICHA_CAMPOS[ $k ] ) || in_array( $k, FICHA_ADM_PROPIAS, true ) || ! is_string( $v ) ) {
			continue;
		}
		$tipo = FICHA_CAMPOS[ $k ][2];
		if ( 'email' === $tipo ) {
			$v = trim( $v );
			if ( '' !== $v && ! is_email( $v ) ) {
				$e[] = FICHA_CAMPOS[ $k ][0] . ': escribe un correo válido.';
				continue;
			}
			$set[ $k ] = sanitize_email( $v );
		} elseif ( 'textarea' === $tipo ) {
			$set[ $k ] = mb_substr( sanitize_textarea_field( $v ), 0, 2000 );
		} else {
			$set[ $k ] = mb_substr( sanitize_text_field( $v ), 0, 300 );
		}
	}
	if ( isset( $set['ficha_max_cant'] ) && ( ! ctype_digit( $set['ficha_max_cant'] ) || (int) $set['ficha_max_cant'] < 1 || (int) $set['ficha_max_cant'] > 50 ) ) {
		$e[] = 'Máximo por documento: un número entre 1 y 50.';
	}
	if ( isset( $set['ficha_visibles'] ) && ( ! ctype_digit( $set['ficha_visibles'] ) || (int) $set['ficha_visibles'] < 1 || (int) $set['ficha_visibles'] > 50 ) ) {
		$e[] = 'Documentos visibles al inicio: un número entre 1 y 50.';
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		$set = array_diff_key( $set, array_flip( FICHA_ADM_SOLO_ADMIN ) ); // se ignoran: lo guardado no cambia
		$e   = array_values( array_filter( $e, fn( $x ) => ! str_contains( $x, 'Cuenta de pago' ) && ! str_contains( $x, 'orreo' ) ) );
	}
	return array( $set, $e );
}

// Vista previa del PDF con lo que hay en el editor (sin guardar): se aplican los ajustes del borrador solo durante esta petición y se arma una
// solicitud de ejemplo (nunca datos reales). Devuelve el PDF en base64 para mostrarlo en la ventana.
function ficha_adm_vista( $req ) {
	$cuerpo = (array) $req->get_json_params();
	list( $set, $e ) = ficha_adm_validar( $cuerpo );
	if ( $e ) {
		return new WP_Error( 'ficha_datos', implode( ' ', array_slice( $e, 0, 3 ) ), array( 'status' => 400 ) );
	}
	foreach ( $set as $k => $v ) {
		add_filter( "theme_mod_uleam_$k", fn() => $v ); // solo vale en esta petición: no se guarda nada
	}
	$caso = array( 'graduado_tramite' => array( 'graduado', 'tramite' ), 'estudiante_beca' => array( 'estudiante', 'beca' ), 'externo_discapacidad' => array( 'externo', 'discapacidad' ) )[ sanitize_key( $cuerpo['ej'] ?? '' ) ] ?? array( 'graduado', 'tramite' );
	$docs = array_slice( ficha_docs(), 0, 3 );
	$d    = array(
		'tipo' => $caso[0], 'razon' => $caso[1], 'nombres' => 'Nombre Apellido de Ejemplo', 'cedula' => '0000000000', 'facultad' => 'Facultad de ejemplo', 'carrera' => 'Carrera de ejemplo',
		'ingreso' => (string) ( (int) wp_date( 'Y' ) - 5 ), 'egreso' => wp_date( 'Y' ), 'otros' => '', 'detalle' => 'Texto de ejemplo para ver cómo se imprime el detalle del requerimiento.',
		'docs' => $docs, 'cantidades' => array_slice( array( 1, 2, 1 ), 0, count( $docs ) ), 'valores' => array_map( fn( $n ) => ficha_valor( $n, $caso[0], $caso[1] ), $docs ),
	);
	$GLOBALS['ficha_pdf_prueba'] = true;
	$pdf = ficha_pdf( 0, $d, (int) ficha_num_proximo() );
	return array( 'pdf' => base64_encode( $pdf ) );
}

// Vista previa de la página: el borrador validado se guarda 10 min para quien lo creó y la página pública de la ficha lo usa solo cuando esa
// misma persona la abre con ?uleam_vista_ficha. Nada se guarda en los ajustes y la página no se indexa ni se envía ninguna solicitud desde ella.
function ficha_adm_borrador( $req ) {
	list( $set, $e ) = ficha_adm_validar( (array) $req->get_json_params() );
	if ( $e ) {
		return new WP_Error( 'ficha_datos', implode( ' ', array_slice( $e, 0, 3 ) ), array( 'status' => 400 ) );
	}
	$p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => '[ficha', 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( ! $p ) {
		return new WP_Error( 'ficha_sin_pagina', 'No encuentro la página publicada que lleva la ficha.', array( 'status' => 404 ) );
	}
	set_transient( 'uleam_ficha_borr_' . get_current_user_id(), $set, 10 * MINUTE_IN_SECONDS );
	return array( 'url' => add_query_arg( 'uleam_vista_ficha', time(), get_permalink( $p[0] ) ) );
}

add_action( 'wp', function () {
	$b = isset( $_GET['uleam_vista_ficha'] ) && current_user_can( 'edit_theme_options' ) ? get_transient( 'uleam_ficha_borr_' . get_current_user_id() ) : false;
	if ( ! is_array( $b ) ) {
		return;
	}
	foreach ( $b as $k => $v ) {
		add_filter( "theme_mod_uleam_$k", fn() => $v );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	add_filter( 'show_admin_bar', '__return_false' ); // dentro del panel no hace falta la barra de WordPress
	add_filter( 'theme_mod_cb_activo', '__return_false' ); // ni el asistente
	add_filter( 'template_include', fn() => get_template_directory() . '/ficha-vista.php' ); // solo la ficha, no toda la página
	add_filter( 'body_class', fn( $c ) => array_merge( $c, array( 'ficha-vista' ) ) );
	add_action( 'wp_footer', fn() => print( '<p class="ficha-vista-aviso">VISTA PREVIA con los cambios aún sin guardar. Aquí no se envía ninguna solicitud.</p>' ) );
} );

add_action( 'rest_api_init', function () {
	$permiso = fn() => current_user_can( 'edit_theme_options' );
	register_rest_route( 'uleam/v1', '/ficha-config/borrador', array( 'methods' => 'POST', 'permission_callback' => $permiso, 'callback' => 'ficha_adm_borrador' ) );
	register_rest_route( 'uleam/v1', '/ficha-config/vista', array( 'methods' => 'POST', 'permission_callback' => $permiso, 'callback' => 'ficha_adm_vista' ) );
	register_rest_route( 'uleam/v1', '/ficha-config', array(
		array( 'methods' => 'GET', 'permission_callback' => $permiso, 'callback' => 'ficha_adm_leer' ),
		array( 'methods' => 'POST', 'permission_callback' => $permiso, 'callback' => function ( $req ) {
			list( $set, $e ) = ficha_adm_validar( (array) $req->get_json_params() );
			if ( $e ) {
				return new WP_Error( 'ficha_datos', implode( ' ', array_slice( $e, 0, 4 ) ), array( 'status' => 400, 'errores' => $e ) );
			}
			foreach ( $set as $k => $v ) {
				if ( '' === $v && 'ficha_exentos_est' !== $k && 'ficha_exentos_beca' !== $k && 'ficha_pagos' !== $k ) {
					remove_theme_mod( "uleam_$k" ); // vacío = vuelve al texto por defecto
				} else {
					set_theme_mod( "uleam_$k", $v );
				}
			}
			cb_saber_olvidar(); // el asistente responde con estos datos
			return ficha_adm_leer();
		} ),
	) );
} );
