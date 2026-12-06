<?php
// Arma las dos hojas del PDF de la ficha (inc/ficha-pdf.php) y lo entrega con un enlace firmado por solicitud.

function ficha_pdf_url( $id ) {
	$exp = time() + HOUR_IN_SECONDS; // el PDF lleva datos personales: el enlace caduca
	return add_query_arg( array( 'action' => 'uleam_ficha_pdf', 'id' => (int) $id, 'exp' => $exp, 'sig' => wp_hash( "ficha-pdf|$id|$exp" ) ), admin_url( 'admin-ajax.php' ) );
}

const FICHA_AZ = '#005689';
const FICHA_CL = '#e6f0f8';
const FICHA_GR = '#5f6b85';

// Membrete institucional (logo, universidad, dirección) y cuadro de control del formulario; devuelve la y donde sigue el contenido.
function ficha_pdf_cab( $p, $pag, $codigo ) {
	$logo = get_theme_mod( 'custom_logo' ) ? get_attached_file( get_theme_mod( 'custom_logo' ) ) : '';
	if ( $logo && ! $p->img ) {
		$p->logo( $logo );
	}
	$p->imagen( 40, 28, 133, 40.5 ); // proporción 912x278 del logo
	if ( ! empty( $GLOBALS['ficha_pdf_prueba'] ) ) { // vista previa del editor: no es una solicitud real
		$p->texto( 40, 18, 'VISTA PREVIA · DATOS DE EJEMPLO, NO ES UNA SOLICITUD', 7.5, true, '#DB1D1F' );
	}
	$p->texto( 555, 44, mb_strtoupper( ficha_mod( 'ficha_inst' ) ), 10.5, true, FICHA_AZ, true );
	$p->texto( 555, 59, get_bloginfo( 'name' ), 9, false, FICHA_GR, true );
	$p->linea( 40, 78, 555, 78, FICHA_AZ, 2 );
	$p->linea( 40, 81, 555, 81, '#DB1D1F', .8 );
	$y = 94;
	$p->caja( 40, $y, 515, 62, FICHA_AZ );
	$p->linea( 380, $y, 380, $y + 62, FICHA_AZ );
	$p->linea( 40, $y + 31, 380, $y + 31, FICHA_GR, .4 );
	$p->linea( 380, $y + 31, 555, $y + 31, FICHA_GR, .4 );
	$p->caja( 40, $y, 515, 62, FICHA_AZ );
	$p->texto( 48, $y + 12, 'NOMBRE DEL DOCUMENTO', 7, true, FICHA_GR );
	$p->texto( 48, $y + 25, mb_strtoupper( ficha_mod( 'ficha_nombre' ) ), 9, true, FICHA_AZ );
	$p->texto( 48, $y + 43, 'PROCEDIMIENTO', 7, true, FICHA_GR );
	$p->parrafo( 48, $y + 54, 324, ficha_mod( 'ficha_proc' ), 7.5, false, '#1e2a44', 1.15 );
	$p->texto( 388, $y + 12, 'CÓDIGO', 7, true, FICHA_GR );
	$p->texto( 388, $y + 25, $codigo, 9, true, FICHA_AZ );
	$p->texto( 388, $y + 43, 'REVISIÓN ' . ficha_mod( 'ficha_revision' ) . '  ·  PÁGINA ' . $pag . ' DE 2', 7.5, true, FICHA_AZ );
	return $y + 62;
}

// Pie de página: datos de contacto y fecha de emisión.
function ficha_pdf_pie( $p, $emitido ) {
	$dir = str_replace( array( "\r", "\n" ), ' · ', trim( ha_mod( 'ha_direccion', 'Av. Circunvalación – Vía a San Mateo, Manta – Manabí – Ecuador' ) ) );
	$p->linea( 40, 800, 555, 800, FICHA_AZ, .8 );
	$p->texto( 40, 813, $dir . ' · ' . ha_mod( 'ha_correo', 'secretaria.general@uleam.edu.ec' ), 7.5, false, FICHA_GR );
	$p->texto( 555, 824, 'Documento generado en línea · ' . $emitido, 7.5, false, FICHA_GR, true );
}

function ficha_pdf_centro( $p, $y, $s, $t, $color = '#1e2a44' ) {
	$p->texto( 297.5 - $p->ancho( $s, $t, true ) / 2, $y, $s, $t, true, $color );
}

// Fila de tabla: etiqueta sombreada y valor.
function ficha_pdf_fila( $p, $y, $etq, $val, $h = 22, $x = 40, $w = 515, $we = 190 ) {
	$p->caja( $x, $y, $we, $h, FICHA_GR, FICHA_CL );
	$p->caja( $x + $we, $y, $w - $we, $h, FICHA_GR );
	$p->texto( $x + 8, $y + $h / 2 + 3, $etq, 8.5, true, FICHA_AZ );
	$p->texto( $x + $we + 8, $y + $h / 2 + 3.5, $val, 10 );
}

// $datos y $num solo se pasan en la vista previa del editor (datos de ejemplo); una solicitud real los lee de su registro.
function ficha_pdf( $id, $datos = null, $num_n = null ) {
	$d      = $datos ?? ( get_post_meta( $id, 'ficha_datos', true ) ?: array() );
	$n      = $num_n ?? (int) get_post_meta( $id, 'ficha_n', true );
	$p      = new Ficha_PDF();
	$c      = ficha_mod( 'ficha_codigo' ); // el código es fijo; el consecutivo va solo en el No.
	$num    = ficha_num( $n );
	$emitido = wp_date( 'd/m/Y H:i' );

	// Hoja 1: la ficha con los datos del solicitante y los documentos pedidos.
	$y = ficha_pdf_cab( $p, 1, $c ) + 30;
	ficha_pdf_centro( $p, $y, mb_strtoupper( ficha_mod( 'ficha_titulo' ) ), 15, FICHA_AZ );
	ficha_pdf_centro( $p, $y + 20, ficha_subtitulo( $num ), 11.5 );
	$y += 36;
	$p->texto( 555, $y + 8, 'Fecha de emisión: ' . wp_date( 'd/m/Y' ), 8.5, false, FICHA_GR, true );
	$p->texto( 40, $y + 8, 'DATOS DEL SOLICITANTE', 9, true, FICHA_AZ );
	$y += 14;
	ficha_pdf_fila( $p, $y, 'Solicitud', ( FICHA_TIPOS[ $d['tipo'] ?? '' ] ?? '—' ) . ' · ' . ( FICHA_RAZONES[ $d['razon'] ?? '' ] ?? '—' ) );
	$y += 22;
	foreach ( array( 'nombres' => 'Apellidos y nombres', 'cedula' => 'Cédula y/o pasaporte', 'facultad' => 'Facultad', 'carrera' => 'Carrera', 'ingreso' => 'Año de ingreso', 'egreso' => 'Año de egreso' ) as $k => $e ) {
		ficha_pdf_fila( $p, $y, $e, $d[ $k ] ?? '' );
		$y += 22;
	}
	// Documentos: tabla con encabezado y total.
	$y += 16;
	$p->texto( 40, $y, 'DOCUMENTOS SOLICITADOS', 9, true, FICHA_AZ );
	$y += 8;
	$p->caja( 40, $y, 515, 20, FICHA_AZ, FICHA_AZ );
	$p->texto( 48, $y + 13.5, 'Documento', 8.5, true, '#ffffff' );
	$p->texto( 465, $y + 13.5, 'Cant.', 8.5, true, '#ffffff', true );
	$p->texto( 547, $y + 13.5, 'Valor (USD)', 8.5, true, '#ffffff', true );
	$y    += 20;
	$total = 0;
	$filas = (array) ( $d['docs'] ?? array() );
	if ( ! empty( $d['otros'] ) ) {
		$filas[] = 'Otros: ' . $d['otros'];
	}
	foreach ( $filas as $i => $nom ) {
		$v   = $d['valores'][ $i ] ?? null;
		$q   = (int) ( $d['cantidades'][ $i ] ?? 1 );
		$fin = $p->parrafo( 66, $y + 15, 380, $nom, 9.5, false, '#1e2a44', 1.25 );
		$h   = max( 22, $fin - $y + 4 );
		$p->caja( 40, $y, 515, $h, FICHA_GR );
		$p->caja( 48, $y + $h / 2 - 4.5, 9, 9, FICHA_AZ, FICHA_CL );
		$p->linea( 50, $y + $h / 2 - 2.5, 55, $y + $h / 2 + 2.5, FICHA_AZ, 1.2 );
		$p->linea( 55, $y + $h / 2 - 2.5, 50, $y + $h / 2 + 2.5, FICHA_AZ, 1.2 );
		$p->texto( 465, $y + $h / 2 + 3.5, (string) $q, 9.5, false, '#1e2a44', true );
		if ( null !== $v ) { // $v es el valor unitario; el de la fila es valor × cantidad
			$p->texto( 547, $y + $h / 2 + 3.5, $v > 0 ? number_format( $v * $q, 2 ) : 'Sin costo', 9.5, true, FICHA_AZ, true );
			$total += $v * $q;
		}
		$y += $h;
	}
	if ( $total ) {
		$p->caja( 40, $y, 515, 22, FICHA_GR, FICHA_CL );
		$p->texto( 480, $y + 15, 'TOTAL REFERENCIAL', 8.5, true, FICHA_AZ, true );
		$p->texto( 547, $y + 15, '$' . number_format( $total, 2 ), 10.5, true, FICHA_AZ, true );
		$y += 22;
	}
	$y += 16;
	$p->texto( 40, $y, 'DETALLE DE REQUERIMIENTO', 9, true, FICHA_AZ );
	$p->caja( 40, $y + 6, 515, 62, FICHA_GR );
	$p->parrafo( 48, $y + 20, 499, (string) ( $d['detalle'] ?? '' ), 9 );
	$y = max( $y + 90, 706 );
	foreach ( array( 'Nombre del/la solicitante', 'Nombre de quien recibe' ) as $i => $fila ) { // espacio para firmas
		$yy = $y + $i * 40;
		$p->caja( 40, $yy, 515, 40, FICHA_GR );
		$p->linea( 270, $yy, 270, $yy + 40, FICHA_GR, .4 );
		$p->linea( 420, $yy, 420, $yy + 40, FICHA_GR, .4 );
		$p->texto( 46, $yy + 11, $fila . ':', 7.5, true, FICHA_AZ );
		$p->texto( 276, $yy + 11, 'Firma:', 7.5, true, FICHA_AZ );
		$p->texto( 426, $yy + 11, 'Fecha:', 7.5, true, FICHA_AZ );
	}
	ficha_pdf_pie( $p, $emitido );
	$p->nueva();

	// Hoja 2: instrucciones de pago y entrega.
	$y = ficha_pdf_cab( $p, 2, $c ) + 30;
	ficha_pdf_centro( $p, $y, 'INSTRUCCIONES DE PAGO Y ENTREGA', 15, FICHA_AZ );
	$y += 28;
	ficha_pdf_fila( $p, $y, 'Ficha No.', $num );
	ficha_pdf_fila( $p, $y + 22, 'Solicitante', $d['nombres'] ?? '' );
	ficha_pdf_fila( $p, $y + 44, 'Cédula y/o pasaporte', $d['cedula'] ?? '' );
	$y += 66;
	if ( $total ) {
		$p->caja( 40, $y, 515, 30, FICHA_AZ, FICHA_AZ );
		$p->texto( 48, $y + 19, 'VALOR REFERENCIAL A PAGAR', 9.5, true, '#ffffff' );
		$p->texto( 547, $y + 20, '$' . number_format( $total, 2 ) . ' USD', 13, true, '#ffffff', true );
		$y += 30;
	}
	if ( 'discapacidad' === ( $d['razon'] ?? '' ) ) { // sin valor: qué enviar para validarlo
		$y = $p->parrafo( 40, $y + 20, 515, ficha_texto( 'ficha_disc_aviso' ), 10.5, true, FICHA_AZ, 1.25 );
	}
	$y += 24;
	$p->texto( 40, $y, 'CUENTAS PARA EL PAGO', 9, true, FICHA_AZ );
	foreach ( ficha_pago_intro() as $l ) {
		$y = $p->parrafo( 40, $y + 12, 515, $l, 9, false, '#1e2a44', 1.15 ) - 4;
	}
	$y += 4;
	$p->caja( 40, $y, 515, 20, FICHA_AZ, FICHA_AZ );
	foreach ( array( array( 48, 'Entidad bancaria' ), array( 170, 'Titular' ), array( 547, 'N.º de cuenta' ) ) as $i => $col ) {
		$p->texto( $col[0], $y + 13.5, $col[1], 8.5, true, '#ffffff', 2 === $i );
	}
	$y += 20;
	foreach ( ficha_pagos() as $m ) {
		$p->caja( 40, $y, 515, 30, FICHA_GR );
		$p->texto( 48, $y + 19, $m[0], 10, true, FICHA_AZ );
		$p->parrafo( 170, $y + 13, 290, $m[1], 8.5, false, '#1e2a44', 1.2 );
		$p->texto( 547, $y + 19, $m[2], 10, true, '#1e2a44', true );
		$y += 30;
	}
	$y += 24;
	$p->texto( 40, $y, 'ENTREGA DE DOCUMENTOS', 9, true, FICHA_AZ );
	// Requisitos que se adjuntan al enviar; en negrilla y más grandes para que no pasen desapercibidos.
	$top  = $y + 8;
	$nota = str_replace( '{correo}', ha_mod( 'ha_correo', 'secretaria.general@uleam.edu.ec' ), ficha_mod( 'ficha_pago_nota' ) );
	$y    = $p->parrafo( 48, $y + 26, 480, $nota, 12, true, FICHA_AZ, 1.3 ) + 2;
	$y    = $p->parrafo( 48, $y + 8, 480, ficha_texto( 'ficha_flujo' ), 11, true, '#1e2a44', 1.25 ) + 2; // flujo: comprobante y ficha a Financiero, con copia
	foreach ( ficha_requisitos() as $r ) {
		if ( $r[0] ) { // título de grupo
			$y += 4;
			$p->texto( 48, $y, $r[1], 11.5, true, FICHA_AZ );
			$y += 15;
		} else {
			$p->texto( 56, $y, '•', 11, true, FICHA_AZ );
			$y = $p->parrafo( 68, $y, 475, $r[1], 11, true, '#1e2a44', 1.25 );
		}
	}
	$p->caja( 40, $top, 515, $y - $top - 6, FICHA_AZ, '' );
	$p->linea( 41.5, $top + 1.5, 41.5, $y - 7.5, FICHA_AZ, 3 );
	ficha_pdf_pie( $p, $emitido );
	return $p->salida();
}

// Descarga del PDF: solo con el enlace firmado y vigente (24 h) que se entrega al enviar la solicitud.
function ficha_pdf_entregar() {
	$id = (int) ( $_GET['id'] ?? 0 );
	$exp = (int) ( $_GET['exp'] ?? 0 );
	if ( 'solicitud' !== get_post_type( $id ) || $exp < time() || ! hash_equals( wp_hash( "ficha-pdf|$id|$exp" ), (string) ( $_GET['sig'] ?? '' ) ) ) {
		wp_die( 'Enlace no válido o caducado.', '', array( 'response' => 403 ) );
	}
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="ficha-' . sprintf( '%03d', (int) get_post_meta( $id, 'ficha_n', true ) ) . '.pdf"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: no-referrer' );
	echo ficha_pdf( $id ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'wp_ajax_nopriv_uleam_ficha_pdf', 'ficha_pdf_entregar' );
add_action( 'wp_ajax_uleam_ficha_pdf', 'ficha_pdf_entregar' );
