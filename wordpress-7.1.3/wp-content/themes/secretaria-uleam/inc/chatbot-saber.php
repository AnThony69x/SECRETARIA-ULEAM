<?php
// Conocimiento del asistente: índice local de lo ya publicado (páginas, personal, horario y contacto, ficha, sistemas). Sin servicios
// externos: cb_saber_buscar() puntúa el mensaje contra cada ficha de conocimiento y devuelve las más útiles; chatbot.php arma la respuesta.
// Solo sale lo que está publicado en el sitio; nada se inventa. Si cambia el contenido, el índice se recalcula solo.

// Sinónimos: palabra del usuario → concepto que usan las fichas (campo "k").
const CB_SINONIMOS = array(
	'valor'     => array( 'cuesta', 'cuestan', 'costo', 'costos', 'cuanto', 'cuantos', 'precio', 'precios', 'tarifa', 'cobran', 'cobra', 'cobro', 'pagar', 'pago', 'paga', 'pagan', 'valores', 'gratis', 'gratuito' ),
	'horario'   => array( 'hora', 'horas', 'atienden', 'atencion', 'atender', 'abren', 'abierto', 'cierran', 'cierre', 'apertura', 'dias' ),
	'ubicacion' => array( 'donde', 'direccion', 'queda', 'estan', 'ubicados', 'llegar', 'mapa', 'ubican' ),
	'correo'    => array( 'email', 'mail', 'escribir', 'escribo', 'contactar', 'contacto', 'comunicar', 'comunico' ),
	'personal'  => array( 'quien', 'quienes', 'director', 'jefe', 'encargado', 'encargada', 'autoridad', 'funcionario', 'equipo' ),
	'sistema'   => array( 'sistemas', 'plataforma', 'portal', 'notas', 'matriculas' ),
	'requisito' => array( 'requisitos', 'presentar', 'adjuntar', 'adjunto', 'papeles' ),
	'enviar'    => array( 'envio', 'envia', 'envian', 'enviado', 'mando', 'mandar', 'mandan' ),
);
const CB_VACIAS = array( 'documento', 'documentos', 'archivo', 'archivos', 'informacion', 'del', 'las', 'los', 'una', 'uno', 'unos', 'unas', 'que', 'por', 'para', 'con', 'sin', 'mis', 'sus', 'hay', 'ser', 'soy', 'eres', 'son', 'fue', 'esta', 'este', 'esto', 'estoy', 'quiero', 'quisiera', 'necesito', 'puedo', 'puede', 'favor', 'hola', 'buenas', 'buenos', 'dias', 'tardes', 'noches', 'tengo', 'tiene', 'tienen', 'saber', 'gracias', 'algun', 'alguna', 'cual', 'cuales', 'como', 'cuando', 'sobre', 'desde', 'hasta', 'pero', 'muy', 'mas', 'menos' );

function cb_norm( $t ) {
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( wp_strip_all_tags( (string) $t ) ) ) ) );
}

// Raíz simple para que "certificados", "certificado" y "certificación" coincidan: sin plural ni vocal final.
function cb_raiz( $w ) {
	$w = strlen( $w ) > 4 && 'es' === substr( $w, -2 ) ? substr( $w, 0, -2 ) : ( strlen( $w ) > 3 && 's' === substr( $w, -1 ) ? substr( $w, 0, -1 ) : $w );
	return strlen( $w ) > 5 && false !== strpos( 'aeo', substr( $w, -1 ) ) ? substr( $w, 0, -1 ) : $w;
}

// Grupos de alternativas por palabra del mensaje: [ raíz de la palabra, raíz del concepto si es sinónimo ].
function cb_saber_grupos( $msg ) {
	$g = array();
	$n = preg_replace( '/\bcomo (se |puedo |hago el |realizo el )?(pago|pagar|paga)\b/', 'procedimiento pagar', cb_norm( $msg ) ); // «cómo pago» pide el procedimiento; «cuánto pago», el valor
	foreach ( array_slice( array_unique( explode( ' ', $n ) ), 0, 12 ) as $w ) {
		if ( strlen( $w ) < 3 || in_array( $w, CB_VACIAS, true ) ) {
			continue;
		}
		$alt = array( cb_raiz( $w ) );
		foreach ( CB_SINONIMOS as $concepto => $lista ) {
			if ( in_array( $w, $lista, true ) ) {
				$alt[] = $concepto;
			}
		}
		$g[] = $alt;
	}
	return $g;
}

// Respuestas con lista (HTML ya escapado): introducción, viñetas y cierre opcional; $antes = subtítulo en negrita sobre la lista.
function cb_html_lista( $intro, $li, $cola = '', $antes = '' ) {
	return '<p>' . esc_html( $intro ) . '</p>' . ( $antes ? '<p><strong>' . esc_html( $antes ) . '</strong></p>' : '' ) . '<ul>' . implode( '', array_map( fn( $i ) => '<li>' . esc_html( $i ) . '</li>', $li ) ) . '</ul>' . ( $cola ? '<p>' . esc_html( $cola ) . '</p>' : '' );
}
// Requisitos de la ficha: cada línea que termina en ":" es un grupo en negrita.
function cb_html_requisitos() {
	$h  = '';
	$ul = false;
	foreach ( ficha_requisitos() as $r ) {
		if ( $r[0] ) {
			$h .= ( $ul ? '</ul>' : '' ) . '<p><strong>' . esc_html( $r[1] ) . '</strong></p><ul>';
			$ul = true;
		} else {
			$h .= ( $ul ? '' : '<ul>' ) . '<li>' . esc_html( $r[1] ) . '</li>';
			$ul = true;
		}
	}
	return $h . ( $ul ? '</ul>' : '' );
}

function cb_ficha_k( $t, $x, $u, $k = '' ) {
	return array( 't' => $t, 'x' => $x, 'u' => $u, 'nt' => ' ' . cb_norm( $t ) . ' ', 'nk' => ' ' . cb_norm( $k ) . ' ', 'nx' => ' ' . cb_norm( $x ) . ' ' );
}

// Enlace a la página que contiene un shortcode ([horario], [organigrama]…); inicio si no existe.
function cb_url_con( $sc ) {
	$p = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 's' => "[$sc", 'fields' => 'ids' ) );
	return $p ? get_permalink( $p[0] ) : home_url( '/' );
}

// Etiqueta de origen ('f') de las fichas del índice desde la posición $desde; la pantalla «Asistente» las agrupa por ese origen.
function cb_marcar( $f, $desde, $fuente ) {
	for ( $i = $desde; $i < count( $f ); $i++ ) {
		$f[ $i ]['f'] = $fuente;
	}
	return $f;
}

function cb_saber_construir() {
	$f = array();
	$ini = count( $f );
	// 1. Páginas: título, extracto y texto sin shortcodes.
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200 ) ) as $p ) {
		if ( 'inicio-contenido' === $p->post_name ) {
			continue;
		}
		$txt = trim( $p->post_excerpt . ' ' . preg_replace( '/\s+/', ' ', html_entity_decode( preg_replace( '/<[^>]+>/', ' ', strip_shortcodes( $p->post_content ) ) ) ) ); // un espacio entre bloques
		$f[] = cb_ficha_k( $p->post_title, $txt ? html_entity_decode( wp_trim_words( $txt, 38 ), ENT_QUOTES, 'UTF-8' ) : $p->post_title, get_permalink( $p ) ) + array( 'p' => 1 );
	}
	$f = cb_marcar( $f, $ini, 'Páginas' ); // etiqueta de origen de lo que se acaba de indexar
	$ini = count( $f );
	// 2. Personal: solo nombre y área (el nombre ya trae el título académico).
	$org = cb_url_con( 'organigrama' );
	foreach ( get_posts( array( 'post_type' => 'persona', 'post_status' => 'publish', 'numberposts' => 300 ) ) as $p ) {
		$a  = '';
		$ar = get_the_terms( $p, 'area' );
		if ( $ar && ! is_wp_error( $ar ) ) {
			$a  = $ar[0]->name;
			$pp = $ar[0]->parent ? get_term( $ar[0]->parent, 'area' ) : null;
			$a  = $pp && ! is_wp_error( $pp ) ? $pp->name . ' · ' . $a : $a;
		}
		$f[] = cb_ficha_k( $p->post_title, $p->post_title . ( $a ? ' — ' . $a : '' ), $org, 'personal quien persona equipo ' . $a );
	}
	$f = cb_marcar( $f, $ini, 'Personal' ); // etiqueta de origen de lo que se acaba de indexar
	$ini = count( $f );
	// 3. Horario y contacto (Personalizar → Horario de atención).
	$hor  = cb_url_con( 'horario' );
	$mail = ha_mod( 'ha_correo', 'secretaria.general@uleam.edu.ec' );
	$f[]  = cb_ficha_k( 'Horario de atención', 'Atendemos ' . mb_strtolower( HA_DIAS[ (int) ha_mod( 'ha_dias', 5 ) ] ?? HA_DIAS[5] ) . ' de ' . ha_mod( 'ha_inicio', '08:00' ) . ' a ' . ha_mod( 'ha_fin', '17:00' ) . '.', $hor, 'horario atencion hora abren cierran dias' );
	$f[]  = cb_ficha_k( 'Correo de atención', 'Escríbenos a ' . $mail . '. ' . ha_mod( 'ha_nota', '' ), $hor, 'correo email escribir contacto comunicar' );
	$f[]  = cb_ficha_k( 'Dónde estamos', 'Estamos en ' . str_replace( "\n", ', ', trim( ha_mod( 'ha_direccion', "Av. Circunvalación – Vía a San Mateo\nManta – Manabí – Ecuador" ) ) ) . '.', $hor, 'ubicacion direccion donde mapa llegar' );
	$f = cb_marcar( $f, $ini, 'Horario y contacto' ); // etiqueta de origen de lo que se acaba de indexar
	$ini = count( $f );
	// 4. Ficha de requerimiento: valores, gratuidades, requisitos y flujo de pago.
	$u   = cb_url_ficha() ?: home_url( '/' );
	$est = ficha_lista_claves( 'ficha_exentos_est' );
	$bec = ficha_lista_claves( 'ficha_exentos_beca' );
	foreach ( ficha_lineas() as $n => $v ) {
		$c   = ficha_clave( $n );
		$x   = $n . ( null !== $v ? ': $' . number_format( $v, 2 ) . ' USD.' : '.' ) . ( in_array( $c, $est, true ) ? ' Si eres estudiante no tiene valor.' : '' ) . ( in_array( $c, $bec, true ) ? ' Si es para beca no tiene valor.' : '' ) . ' Con discapacidad no tiene valor. Se solicita en la ficha de requerimiento.';
		$f[] = cb_ficha_k( $n, $x, $u, 'valor costo precio cuesta pagar ficha solicitar certificado' ) + array( 'doc' => $n );
	}
	$items   = fn( $k ) => array_filter( array_map( 'trim', explode( "\n", ficha_mod( $k ) ) ) );
	$nombres = fn( $k ) => implode( '; ', $items( $k ) );
	$f[] = cb_ficha_k( 'Sin valor para estudiantes', 'Si eres estudiante no tienen valor: ' . $nombres( 'ficha_exentos_est' ) . '. Los demás documentos tienen su valor normal.', $u, 'valor gratis gratuito exento estudiante no paga pagar' ) + array( 'h' => cb_html_lista( 'Si eres estudiante, estos documentos no tienen valor:', $items( 'ficha_exentos_est' ), 'Los demás documentos tienen su valor normal.' ) );
	$f[] = cb_ficha_k( 'Sin valor con beca', 'Si el requerimiento es para beca no tienen valor: ' . $nombres( 'ficha_exentos_beca' ) . '. Los demás documentos tienen su valor normal.', $u, 'valor gratis gratuito exento beca becado no paga pagar' ) + array( 'h' => cb_html_lista( 'Si el requerimiento es para beca, estos documentos no tienen valor:', $items( 'ficha_exentos_beca' ), 'Los demás documentos tienen su valor normal.' ) );
	$f[] = cb_ficha_k( 'Sin valor con discapacidad', ficha_texto( 'ficha_disc_aviso' ), $u, 'valor gratis gratuito exento discapacidad carnet cedula no paga pagar' );
	$f[] = cb_ficha_k( 'Cómo pagar y enviar tu solicitud', ficha_texto( 'ficha_flujo' ) . ' ' . implode( '. ', array_map( fn( $m ) => $m[0] . ': cuenta ' . $m[2], ficha_pagos() ) ) . '.', $u, 'procedimiento pagar pago cuenta banco comprobante enviar correo financiero flujo transferencia deposito' ) + array( 'h' => cb_html_lista( ficha_texto( 'ficha_flujo' ), array_map( fn( $m ) => $m[0] . ': cuenta ' . $m[2], ficha_pagos() ), '', 'Cuentas para el pago:' ) );
	$f[] = cb_ficha_k( 'Requisitos de la ficha', implode( ' ', array_map( fn( $r ) => $r[1] . ( $r[0] ? '' : ';' ), ficha_requisitos() ) ), $u, 'requisito requisitos presentar adjuntar documentos ficha' ) + array( 'h' => cb_html_requisitos() );
	$f[] = cb_ficha_k( 'Ficha de requerimiento', 'Solicita certificados en línea: elige quién solicita, la razón, los documentos y su cantidad. Se genera un PDF con el valor a pagar.', $u, 'ficha requerimiento solicitar solicitud tramite certificado pedir' );
	$f = cb_marcar( $f, $ini, 'Ficha de requerimiento' ); // etiqueta de origen de lo que se acaba de indexar
	$ini = count( $f );
	// 5. Sistemas: los enlaces del menú "sistema-historico".
	$sis = array();
	foreach ( (array) wp_get_nav_menu_items( 'sistema-historico' ) as $i ) {
		$sis[] = $i->title;
		$f[]   = cb_ficha_k( $i->title, $i->title . ' — se abre en una pestaña nueva.', $i->url, 'sistema sistemas plataforma acceso ingresar' );
	}
	if ( $sis ) {
		$pg  = get_page_by_path( 'sistema-historico-de-gestion' );
		$f[] = cb_ficha_k( 'Sistemas disponibles', 'Sistemas de acceso: ' . implode( ', ', $sis ) . '.', $pg ? get_permalink( $pg ) : home_url( '/' ), 'sistema sistemas plataforma acceso ingresar' ) + array( 'h' => cb_html_lista( 'Estos son los sistemas de acceso:', $sis, 'Se abren en una pestaña nueva.' ) );
	}
	$f = cb_marcar( $f, $ini, 'Sistemas' );
	return $f;
}

function cb_saber_olvidar() {
	delete_transient( 'cb_saber_v8' );
}
// Índice en caché (subir el sufijo de versión al cambiar cb_saber_construir); se borra al cambiar contenido, personal, menús o ajustes del Personalizador.
function cb_saber() {
	$f = get_transient( 'cb_saber_v8' );
	if ( false === $f ) {
		$f = cb_saber_construir();
		set_transient( 'cb_saber_v8', $f, 12 * HOUR_IN_SECONDS );
	}
	return $f;
}
foreach ( array( 'save_post', 'deleted_post', 'created_term', 'edited_term', 'delete_term', 'wp_update_nav_menu', 'customize_save_after' ) as $h ) {
	add_action( $h, 'cb_saber_olvidar' );
}

// Las fichas que mejor responden al mensaje, de mayor a menor puntuación (título +4, palabras clave +3, texto +1).
function cb_saber_buscar( $msg, $max = 3 ) {
	$g = cb_saber_grupos( $msg );
	if ( ! $g ) {
		return array();
	}
	$res = array();
	foreach ( cb_saber() as $e ) {
		$pt = $ok = 0;
		foreach ( $g as $alt ) {
			$mejor = 0;
			foreach ( $alt as $w ) {
				$cor   = strlen( $w ) < 5; // palabras cortas: completas, con o sin "s" final ("hora" no es "Horacio", pero sí "horas"); las largas, por inicio de palabra
				$hit   = fn( $h ) => $cor ? false !== strpos( $h, " $w " ) || false !== strpos( $h, " {$w}s " ) : false !== strpos( $h, " $w" );
				$mejor = max( $mejor, $hit( $e['nt'] ) ? 4 : ( $hit( $e['nk'] ) ? 3 : ( $hit( $e['nx'] ) ? 1 : 0 ) ) );
			}
			$pt += $mejor;
			$ok += $mejor ? 1 : 0;
		}
		if ( $pt >= 3 && $ok * 2 >= count( $g ) ) { // debe cubrir al menos la mitad de lo que preguntó
			$res[] = array( $pt + ( isset( $e['p'] ) ? 0 : 2 ), strlen( $e['x'] ), $e ); // los datos exactos (horario, ficha, personal…) pesan más que el texto de una página
		}
	}
	usort( $res, fn( $a, $b ) => $b[0] <=> $a[0] ?: $a[1] <=> $b[1] );
	$res = array_filter( $res, fn( $r ) => $r[0] * 2 >= ( $res[0][0] ?? 0 ) ); // solo las que se acercan a la mejor: sin enlaces de relleno
	$emp = array_filter( $res, fn( $r ) => isset( $r[2]['doc'] ) && $r[0] === $res[0][0] );
	if ( count( $emp ) >= 3 ) { // pidió «un certificado» sin decir cuál: se ofrecen varios y se le pide precisar
		return array( array( 't' => 'Ficha de requerimiento', 'x' => '', 'u' => cb_url_ficha() ?: home_url( '/' ), 'h' => cb_html_lista( 'Puedes solicitar varios documentos, por ejemplo:', array_slice( array_column( array_column( $emp, 2 ), 't' ), 0, 5 ), 'Dime cuál necesitas (por ejemplo «certificado de matrícula») o pídelo en la ficha de requerimiento.' ) ) );
	}
	return array_column( array_slice( $res, 0, $max ), 2 );
}

// Texto de la respuesta: si el mensaje dice quién es o para qué lo pide (estudiante, beca, discapacidad…), el valor exacto de ese documento.
function cb_saber_texto( $e, $msg ) {
	if ( empty( $e['doc'] ) ) {
		return $e['x'];
	}
	$m     = ' ' . cb_norm( $msg ) . ' ';
	$tipo  = preg_match( '/ (estudiantes?|alumn[oa]s?) /', $m ) ? 'estudiante' : ( preg_match( '/ (graduad[oa]s?|egresad[oa]s?|profesional(es)?) /', $m ) ? 'graduado' : ( preg_match( '/ externa?s? /', $m ) ? 'externo' : '' ) );
	$razon = preg_match( '/ discapacidad /', $m ) ? 'discapacidad' : ( preg_match( '/ beca /', $m ) ? 'beca' : ( preg_match( '/ movilidad /', $m ) ? 'movilidad' : '' ) );
	if ( ! $tipo && ! $razon ) {
		return $e['x'];
	}
	$v   = ficha_valor( $e['doc'], $tipo, $razon );
	$para = $tipo && $razon ? mb_strtolower( FICHA_TIPOS[ $tipo ] . ' (' . FICHA_RAZONES[ $razon ] . ')' ) : mb_strtolower( FICHA_TIPOS[ $tipo ] ?? FICHA_RAZONES[ $razon ] );
	return $e['doc'] . ' para ' . $para . ': ' . ( null === $v ? 'sin valor definido' : ( $v > 0 ? '$' . number_format( $v, 2 ) . ' USD' : 'no tiene valor' ) ) . '. Se solicita en la ficha de requerimiento.';
}

// Respuesta en HTML: el dato exacto con negritas (valores, horas) o la lista armada al construir el índice.
function cb_saber_html( $e, $msg ) {
	if ( ! empty( $e['h'] ) ) {
		return wp_kses_post( $e['h'] );
	}
	$t = esc_html( cb_saber_texto( $e, $msg ) );
	$t = preg_replace( array( '/\$[0-9][0-9.,]*( USD)?/', '/\b(\d{2}:\d{2}) a (\d{2}:\d{2})\b/', '/\bno tienen? valor\b/' ), '<strong>$0</strong>', $t );
	return wp_kses_post( wpautop( $t ) );
}

// Intención común de mensajes cortos: saludo, quién eres, ayuda, gracias, adiós. Devuelve la clave de texto (cb_<clave>) o null.
function cb_intencion( $msg ) {
	$n = cb_norm( $msg );
	$p = '' === $n ? 0 : count( explode( ' ', $n ) );
	if ( ! $p || $p > 6 ) {
		return null; // las frases largas traen una pregunta de verdad
	}
	if ( preg_match( '/\b(quien|que) (eres|sos)\b|como te llamas|cual es tu nombre|\btu nombre\b|\beres (un |una )?(bot|robot|persona|humano|humana|ia)\b/', $n ) ) {
		return 'quien';
	}
	if ( preg_match( '/\b(que|en que) (puedes|sabes|haces)\b|^ayuda$|^ayudame$|puedes ayudar|me ayudas|necesito ayuda|quiero ayuda|como funcionas|para que sirves|\b(menu|opciones)$/', $n ) ) {
		return 'ayuda';
	}
	// «¿Dónde busco esto?» sin decir qué: si queda alguna palabra con contenido, es una pregunta concreta y se busca.
	if ( preg_match( '/^(donde|en donde|como) (busco|encuentro|puedo (buscar|encontrar|ver)|consigo|hay)\b/', $n ) && ! array_diff( explode( ' ', $n ), array( 'donde', 'en', 'como', 'busco', 'encuentro', 'puedo', 'buscar', 'encontrar', 'ver', 'consigo', 'hay', 'esto', 'eso', 'esa', 'ese', 'informacion', 'algo', 'cosas', 'cosa', 'mas', 'aqui', 'el', 'la', 'lo', 'un', 'una', 'las', 'los' ) ) ) {
		return 'donde';
	}
	if ( preg_match( '/\b(gracias|te agradezco)\b|^(ok|okay|vale|listo|perfecto|entendido|genial|excelente|bien)$/', $n ) ) {
		return 'gracias';
	}
	if ( preg_match( '/\b(adios|chao|chau|hasta luego|hasta pronto|nos vemos|bye)\b/', $n ) ) {
		return 'adios';
	}
	return $p <= 4 && preg_match( '/^(hola|buenas|buenos dias|buenas tardes|buenas noches|buen dia|saludos|hey|hi|que tal)\b/', $n ) ? 'hola' : null;
}

// «¿Dónde busco esto?» sin decir qué.
function cb_pide_donde( $msg ) {
	return (bool) preg_match( '/donde (busco|encuentro|puedo|consigo|esta|estan|hay)|como (busco|encuentro|consigo)|en donde|que busco/', cb_norm( $msg ) );
}

// Accesos a lo principal del sitio cuando no se entendió la pregunta.
function cb_atajos() {
	$o = array( array( 't' => 'Documentos: actas y resoluciones', 'u' => cb_url_con( 'consejo' ) ) );
	if ( $u = cb_url_ficha() ) {
		$o[] = array( 't' => cb_txt( 'cb_ficha' ), 'u' => $u );
	}
	$o[] = array( 't' => 'Horario y contacto', 'u' => cb_url_con( 'horario' ) );
	if ( $pg = get_page_by_path( 'sistema-historico-de-gestion' ) ) {
		$o[] = array( 't' => get_the_title( $pg ), 'u' => get_permalink( $pg ) );
	}
	return array_map( fn( $a ) => array( 't' => $a['t'], 'u' => esc_url_raw( $a['u'] ) ), $o );
}
