<?php
// Motor único de búsqueda de archivos (documentos): lo usan el asistente (chatbot.php), la página de resultados (busqueda.php) y la
// búsqueda en vivo (REST uleam/v1/buscar). Entiende tildes, plurales, tipo (acta, resolución…), año o periodo, el nombre del órgano o la
// sección ("consejo de postgrado") y tolera una letra equivocada. Se apoya en doc_filas() (inc/documentos.php); no inventa nada.

// Tipo que se pide → palabras que lo nombran (ya normalizadas, sin plural).
const UA_TIPOS = array( 'acta' => array( 'acta', 'actas' ), 'resolucion' => array( 'resolucion', 'resoluciones', 'resolucione' ) );
// Palabras que no dicen qué archivo se busca.
const UA_VACIAS = array( 'busco', 'buscar', 'buscas', 'dame', 'dime', 'muestra', 'muestrame', 'mostrar', 'descargar', 'descarga', 'descargame', 'ver', 'quiero', 'necesito', 'encontrar', 'enviame', 'pdf', 'archivo', 'archivos', 'documento', 'documentos', 'sobre', 'del', 'las', 'los', 'una', 'uno', 'por', 'para', 'con', 'que', 'hay', 'tienen', 'tiene', 'todas', 'todos', 'todo' );

// Índice de todos los archivos con su texto normalizado; en caché hasta que cambie un documento o una sección.
function uleam_arch_indice() {
	$i = get_transient( 'uleam_arch_v1' );
	if ( false !== $i ) {
		return $i;
	}
	$et   = array(); // etiqueta por sección: "Órgano · Sección"
	$i    = array();
	$docs = get_posts( array( 'post_type' => 'documento', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true ) );
	_prime_post_caches( array_filter( array_map( fn( $d ) => (int) get_post_meta( $d->ID, 'pdf_id', true ), $docs ) ), false, true ); // los adjuntos de una sola vez: sin una consulta por archivo
	foreach ( $docs as $d ) {
		$u = doc_url( $d->ID );
		$s = get_the_terms( $d, 'seccion' );
		if ( ! $u || ! $s || is_wp_error( $s ) ) {
			continue;
		}
		$r = array( 's' => $s[0]->slug, 'g' => get_post_meta( $d->ID, 'grupo', true ) ?: 'Sin periodo', 't' => doc_tipo( $d ), 'ti' => html_entity_decode( get_the_title( $d ), ENT_QUOTES, 'UTF-8' ), 'u' => $u, 'e' => doc_ext( $u ) );
		if ( ! isset( $et[ $r['s'] ] ) ) {
			$t  = get_term_by( 'slug', $r['s'], 'seccion' );
			$p  = $t && $t->parent ? get_term( $t->parent, 'seccion' ) : null;
			$et[ $r['s'] ] = $t ? ( $p && ! is_wp_error( $p ) ? $p->name . ' · ' : '' ) . $t->name : '';
		}
		$i[] = $r + array( 'et' => $et[ $r['s'] ], 'nt' => ' ' . cb_norm( $r['ti'] ) . ' ', 'ns' => ' ' . cb_norm( $et[ $r['s'] ] ) . ' ', 'ng' => ' ' . cb_norm( $r['g'] ) . ' ' );
	}
	usort( $i, fn( $x, $y ) => strnatcasecmp( $y['g'], $x['g'] ) ?: strnatcasecmp( $x['ti'], $y['ti'] ) ); // más reciente primero
	set_transient( 'uleam_arch_v1', $i, DAY_IN_SECONDS );
	return $i;
}
foreach ( array( 'save_post_documento', 'deleted_post', 'trashed_post', 'untrashed_post', 'created_seccion', 'edited_seccion' ) as $h ) {
	add_action( $h, fn() => delete_transient( 'uleam_arch_v1' ) );
}

// Qué pide el mensaje: tipo, años y palabras con contenido (raíces).
function uleam_arch_consulta( $q ) {
	$n     = cb_norm( $q );
	$anios = preg_match_all( '/\b(?:19|20)\d{2}\b/', $n, $m ) ? array_values( array_unique( $m[0] ) ) : array();
	$tipo  = '';
	$pal   = array();
	foreach ( array_unique( explode( ' ', preg_replace( '/\b(?:19|20)\d{2}\b/', ' ', $n ) ) ) as $w ) {
		if ( strlen( $w ) < 3 || in_array( $w, UA_VACIAS, true ) || in_array( $w, CB_VACIAS, true ) ) {
			continue;
		}
		foreach ( UA_TIPOS as $t => $lista ) {
			if ( in_array( $w, $lista, true ) || ( strlen( $w ) >= 6 && levenshtein( $w, $lista[1] ) <= 2 ) ) { // también con una o dos letras mal ("resolusiones")
				$tipo = $t;
				continue 2;
			}
		}
		$pal[] = cb_raiz( $w );
	}
	return array( 'tipo' => $tipo, 'anios' => $anios, 'pal' => array_slice( $pal, 0, 8 ) );
}

// ¿Pide un archivo? (tipo, año o palabras de archivo) — el chat lo usa para decidir si responde con documentos.
function uleam_arch_pide( $q ) {
	$c = uleam_arch_consulta( $q );
	return $c['tipo'] || $c['anios'] || preg_match( '/\b(archivos?|documentos?|pdf|descargar|descarga|reglamentos?|informes?|miembros|nomina)\b/', cb_norm( $q ) );
}

// Una letra de diferencia con alguna palabra del texto (para "resolusiones", "postgardo"…). Solo palabras de 5 o más letras.
function uleam_arch_parecida( $w, $texto ) {
	if ( strlen( $w ) < 5 ) {
		return false;
	}
	foreach ( explode( ' ', trim( $texto ) ) as $x ) {
		if ( abs( strlen( $x ) - strlen( $w ) ) <= 1 && levenshtein( $w, substr( $x, 0, strlen( $w ) + 1 ) ) <= 1 ) {
			return true;
		}
	}
	return false;
}

/**
 * Busca archivos. $o: max (por defecto 50), sec (slug de sección u órgano), gr (periodo exacto).
 * Devuelve array( 'total' => n, 'filas' => [ { s, g, t, ti, u, e, et } ] ) de mayor a menor coincidencia.
 */
function uleam_buscar_archivos( $q, $o = array() ) {
	$c   = uleam_arch_consulta( $q );
	$sec = $o['sec'] ?? '';
	$gr  = $o['gr'] ?? '';
	if ( ! $c['pal'] && ! $c['tipo'] && ! $c['anios'] ) {
		return array( 'total' => 0, 'filas' => array() );
	}
	$hijas = array( $sec ); // un órgano completo vale también para cualquiera de sus secciones
	if ( $sec && ( $t = get_term_by( 'slug', $sec, 'seccion' ) ) ) {
		$hijas = array_merge( $hijas, wp_list_pluck( (array) get_terms( array( 'taxonomy' => 'seccion', 'parent' => $t->term_id, 'hide_empty' => false ) ), 'slug' ) );
	}
	$res = array();
	foreach ( uleam_arch_indice() as $r ) {
		if ( ( $sec && ! in_array( $r['s'], $hijas, true ) ) || ( $gr && $r['g'] !== $gr ) ) {
			continue;
		}
		$pt = 0;
		if ( $c['anios'] ) { // un año pedido es una condición: debe estar en el periodo o en el título
			$ok = false;
			foreach ( $c['anios'] as $a ) {
				if ( false !== strpos( $r['ng'], $a ) ) {
					$pt += 5;
					$ok  = true;
				} elseif ( false !== strpos( $r['nt'], $a ) ) {
					$pt += 3;
					$ok  = true;
				}
			}
			if ( ! $ok ) {
				continue;
			}
		}
		$cubre = 0;
		foreach ( $c['pal'] as $w ) {
			$cor  = strlen( $w ) < 5; // cortas ("ocs"): palabra completa, con o sin "s"; largas: por inicio de palabra
			$hit  = fn( $h ) => $cor ? false !== strpos( $h, " $w " ) || false !== strpos( $h, " {$w}s " ) : false !== strpos( $h, " $w" );
			$mejor = $hit( $r['nt'] ) ? 4 : ( $hit( $r['ns'] ) ? 3 : ( $hit( $r['ng'] ) ? 2 : ( uleam_arch_parecida( $w, $r['nt'] . $r['ns'] ) ? 2 : 0 ) ) );
			$pt   += $mejor;
			$cubre += $mejor ? 1 : 0;
		}
		if ( $c['pal'] && $cubre * 2 < count( $c['pal'] ) ) { // debe cubrir al menos la mitad de lo que pidió
			continue;
		}
		if ( $c['tipo'] ) {
			$pt += $r['t'] === $c['tipo'] ? 3 : -2;
		}
		if ( $pt > 0 ) {
			$res[] = array( $pt, $r, $cubre === count( $c['pal'] ) );
		}
	}
	if ( $c['tipo'] && array_filter( $res, fn( $x ) => $x[1]['t'] === $c['tipo'] ) ) { // pidió actas o resoluciones: solo de ese tipo (si hay)
		$res = array_values( array_filter( $res, fn( $x ) => $x[1]['t'] === $c['tipo'] ) );
	}
	if ( array_filter( array_column( $res, 2 ) ) ) { // si hay archivos que cubren todas las palabras, solo esos
		$res = array_values( array_filter( $res, fn( $x ) => $x[2] ) );
	}
	usort( $res, fn( $a, $b ) => $b[0] <=> $a[0] ?: strnatcasecmp( $b[1]['g'], $a[1]['g'] ) ?: strnatcasecmp( $a[1]['ti'], $b[1]['ti'] ) );
	$filas = array_map( function ( $x ) {
		unset( $x[1]['nt'], $x[1]['ns'], $x[1]['ng'] );
		return $x[1];
	}, $res );
	return array( 'total' => count( $filas ), 'filas' => array_slice( $filas, 0, min( 500, max( 1, (int) ( $o['max'] ?? 50 ) ) ) ) );
}

// GET /wp-json/uleam/v1/buscar?q=texto — sugerencias en vivo del buscador: 5 archivos y 3 páginas (solo contenido público).
add_action( 'rest_api_init', function () {
	register_rest_route( 'uleam/v1', '/buscar', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array( 'q' => array( 'sanitize_callback' => 'sanitize_text_field' ) ),
		'callback'            => function ( $req ) {
			if ( ! cb_cupo( 'bus_rl_' . md5( uleam_ip() ), 120 ) ) {
				return new WP_Error( 'bus_limite', 'Demasiadas búsquedas, espera un momento.', array( 'status' => 429 ) );
			}
			$q = mb_substr( trim( (string) $req['q'] ), 0, 80 );
			$o = array( 'q' => $q, 'total' => 0, 'docs' => array(), 'paginas' => array(), 'url' => home_url( '/?s=' . rawurlencode( $q ) ) );
			if ( mb_strlen( $q ) < 2 ) {
				return $o;
			}
			$a          = uleam_buscar_archivos( $q, array( 'max' => 5 ) );
			$o['total'] = $a['total'];
			$o['docs']  = array_map( fn( $f ) => array( 't' => $f['ti'], 'u' => esc_url_raw( $f['u'] ), 'e' => $f['e'], 'et' => $f['et'], 'g' => $f['g'] ), $a['filas'] );
			foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => $q, 'numberposts' => 3 ) ) as $p ) {
				$o['paginas'][] = array( 't' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), 'u' => get_permalink( $p ) );
			}
			return $o;
		},
	) );
} );
