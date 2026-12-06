<?php
// Personalizador ordenado: un panel "Configuración del sitio" con una sección por tema. Los nombres de los ajustes no cambian.

// Secciones del panel: id => [título, ayuda]. Las que ya existen se mueven al panel; "Colores" la crea inc/colores-panel.php.
const PER_SECCIONES = array(
	'title_tagline' => array( 'Logo, nombre y favicon', 'El favicon es el "Icono del sitio": el dibujo de la pestaña del navegador.' ),
	'uleam_colores' => array( 'Colores', 'Elija una paleta. Los colores institucionales son los de siempre.' ),
	'uleam'         => array( 'Contacto, redes y pie de página', 'Correo y redes de la barra superior, y textos del pie.' ),
	'uleam_horario' => array( 'Horario de atención', '' ),
	'uleam_ficha'   => array( 'Ficha de requerimiento', 'Documentos y valores, exenciones por tipo de solicitante, correos del flujo y textos.' ),
	'uleam_chat'    => array( 'Asistente (chat)', 'Las preguntas se editan en el menú «Preguntas frecuentes».' ),
);

add_action( 'customize_register', function ( $c ) {
	$c->add_panel( 'uleam_panel', array( 'title' => 'Configuración del sitio', 'priority' => 10 ) );
	$n = 10;
	foreach ( PER_SECCIONES as $id => $d ) {
		if ( $s = $c->get_section( $id ) ) {
			$s->panel       = 'uleam_panel';
			$s->title       = $d[0];
			$s->description = $d[1];
			$s->priority    = $n += 10;
		}
	}
	if ( $i = $c->get_control( 'site_icon' ) ) {
		$i->label       = 'Favicon (icono del sitio)';
		$i->description = 'Imagen cuadrada de 512 × 512 px o más. Si no sube ninguna, se usa el emblema de la Uleam.';
	}
}, 100 );
