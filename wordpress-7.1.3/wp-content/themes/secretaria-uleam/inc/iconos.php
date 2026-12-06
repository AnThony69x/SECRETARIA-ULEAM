<?php
// Biblioteca de iconos del sitio y su selector visual. Para añadir uno: su trazo en uleam_trazo() y su nombre en ULEAM_ICONOS.

// Los que se pueden elegir en el administrador: nombre => etiqueta.
const ULEAM_ICONOS = array(
	'users' => 'Personas', 'graduation-cap' => 'Birrete', 'file-text' => 'Documento', 'folder' => 'Carpeta', 'archive' => 'Archivo',
	'copy' => 'Copias', 'download' => 'Descarga', 'calendar' => 'Calendario', 'mail' => 'Correo', 'message-circle' => 'Mensaje',
	'map-pin' => 'Ubicación', 'landmark' => 'Institución', 'edificio' => 'Edificio', 'maletin' => 'Maletín', 'bar-chart' => 'Gráfico',
	'gestion' => 'Tendencia', 'target' => 'Objetivo', 'brujula' => 'Brújula', 'eye' => 'Ojo', 'search' => 'Lupa',
	'scale' => 'Balanza', 'shield' => 'Escudo', 'star' => 'Estrella', 'corazon' => 'Corazón', 'globo' => 'Mundo',
	'enlace' => 'Enlace', 'capas' => 'Capas', 'monitor' => 'Pantalla', 'chip' => 'Tecnología', 'engranaje' => 'Engranaje',
	'herramienta' => 'Herramienta', 'bandeja' => 'Bandeja', 'lapiz' => 'Lápiz', 'ayuda' => 'Ayuda',
);
// Nombres antiguos de las clases ico-* de las tarjetas (20-objetivos.css).
const ULEAM_ICONO_ALIAS = array( 'diana' => 'target', 'personas' => 'users', 'birrete' => 'graduation-cap', 'lupa' => 'search' );

// Trazos tipo Lucide.
function uleam_trazo( $name ) {
	static $p = array(
		'landmark'       => '<path d="M3 22h18M6 18v-7M10 18v-7M14 18v-7M18 18v-7"/><path d="m12 2 8 5H4z"/>',
		'copy'           => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
		'mail'           => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'map-pin'        => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
		'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'cerrar'         => '<path d="M18 6 6 18M6 6l12 12"/>',
		'recargar'       => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'send'           => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
		'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'chevron-left'   => '<path d="m15 18-6-6 6-6"/>',
		'chevron-right'  => '<path d="m9 18 6-6-6-6"/>',
		'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'pause'          => '<rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/>',
		'play'           => '<polygon points="6 3 20 12 6 21 6 3"/>',
		'menu'           => '<path d="M4 12h16M4 6h16M4 18h16"/>',
		'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'graduation-cap' => '<path d="M21.42 10.92a1 1 0 0 0 0-1.84L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.83l8.57 3.91a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
		'monitor'        => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8M12 17v4"/>',
		'archive'        => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
		'bar-chart'      => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
		'file-text'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M10 9H8M16 13H8M16 17H8"/>',
		'scale'          => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1zM2 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1zM7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
		'target'         => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
		'eye'            => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
		'x'              => '<path d="M4 4l11.7 16H20L8.3 4z"/><path d="M4 20l6.8-6.8M13.2 10.8L20 4"/>',
		'youtube'        => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
		'shield'         => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
		'star'           => '<path d="M11.5 2.3a.5.5 0 0 1 1 0l2.3 4.7 5.2.8a.5.5 0 0 1 .3.85l-3.8 3.7.9 5.2a.5.5 0 0 1-.73.53L12 15.6l-4.65 2.45a.5.5 0 0 1-.73-.53l.9-5.2-3.8-3.7a.5.5 0 0 1 .3-.85l5.2-.8z"/>',
		'facebook'       => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
		'instagram'      => '<rect width="20" height="20" x="2" y="2" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/>',
			'download'       => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
			'chevron-down'   => '<path d="m6 9 6 6 6-6"/>',
			'folder'         => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2z"/>',
			'calendar'       => '<path d="M8 2v4M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
		'tiktok'         => '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>',
		// Organigrama (áreas)
		'edificio'       => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
		'maletin'        => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
		'chip'           => '<rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2"/>',
		'herramienta'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>',
		'engranaje'      => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
		'bandeja'        => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
		'lapiz'          => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"/>',
		'ayuda'          => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m4.93 4.93 4.24 4.24M14.83 14.83l4.24 4.24M14.83 9.17l4.24-4.24M4.93 19.07l4.24-4.24"/>',
		// Tarjetas de contenido
		'brujula'        => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36z"/>',
		'gestion'        => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
		'enlace'         => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'capas'          => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
		'globo'          => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
		'corazon'        => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
	);
	return $p[ $name ] ?? '';
}

function uleam_icon( $name ) {
	$t = uleam_trazo( $name );
	return $t ? '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . $t . '</svg>' : '';
}

// Selector en formularios de WordPress: una rejilla de dibujos (radios), sin escribir nombres.
function uleam_selector_icono( $campo, $actual ) {
	$o = '<details class="u-ico"><summary><span class="u-ico-actual">' . uleam_icon( $actual ) . '<b>' . esc_html( ULEAM_ICONOS[ $actual ] ?? 'Elegir' ) . '</b></span> <span class="u-ico-cambiar">Cambiar icono</span></summary><span class="u-ico-rejilla">';
	foreach ( ULEAM_ICONOS as $k => $l ) {
		$o .= '<label><input type="radio" name="' . esc_attr( $campo ) . '" value="' . esc_attr( $k ) . '"' . checked( $actual, $k, false ) . '>' . uleam_icon( $k ) . '<span>' . esc_html( $l ) . '</span></label>';
	}
	return $o . '</span></details>';
}
add_action( 'admin_footer', function () { // el resumen muestra al momento lo elegido
	echo '<script>document.addEventListener("change",function(e){var d=e.target.closest&&e.target.closest(".u-ico");if(!d)return;var l=e.target.parentNode,a=d.querySelector(".u-ico-actual");a.innerHTML="";a.appendChild(l.querySelector("svg").cloneNode(true));var b=document.createElement("b");b.textContent=l.querySelector("span").textContent;a.appendChild(b);d.open=false;});</script>';
} );

// CSS de la clase ico-* para cualquier icono de la biblioteca (tarjetas de contenido y Misión/Visión).
function uleam_iconos_css() {
	$css = '';
	foreach ( ULEAM_ICONOS + ULEAM_ICONO_ALIAS as $k => $v ) {
		$t = uleam_trazo( ULEAM_ICONO_ALIAS[ $k ] ?? $k );
		foreach ( array( ':where(.obj)' => 'black', '.mv-tarjeta' => 'white' ) as $sel => $color ) {
			$svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='$color' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'>" . str_replace( '"', "'", $t ) . '</svg>';
			$css .= "$sel.ico-$k{--ic:url(\"data:image/svg+xml," . rawurlencode( $svg ) . '")}';
		}
	}
	return $css;
}
