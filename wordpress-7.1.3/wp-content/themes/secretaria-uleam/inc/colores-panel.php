<?php
// Controles de la sección "Colores" del Personalizador.

add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'uleam_colores', array( 'title' => 'Colores' ) );
	if ( ! class_exists( 'Uleam_Control_Paleta' ) ) {
		class Uleam_Control_Paleta extends WP_Customize_Control {
			public function render_content() {
				echo '<span class="customize-control-title">' . esc_html( $this->label ) . '</span>';
				foreach ( ULEAM_PALETAS as $k => $p ) {
					echo '<label style="display:flex;align-items:center;gap:8px;padding:6px 0"><input type="radio" name="_customize-paleta" value="' . esc_attr( $k ) . '" ';
					$this->link();
					checked( $this->value(), $k );
					echo '><span aria-hidden="true" style="display:inline-flex;border-radius:6px;overflow:hidden;border:1px solid #c3c4c7"><i style="width:28px;height:20px;background:' . esc_attr( $p[1] ) . '"></i><i style="width:12px;height:20px;background:' . esc_attr( $p[2] ) . '"></i></span> ' . esc_html( $p[0] ) . '</label>';
				}
				echo '<p><button type="button" class="button" data-uleam-institucional>Volver a los colores institucionales</button></p>';
			}
		}
	}
	$c->add_setting( 'uleam_paleta', array( 'default' => 'institucional', 'sanitize_callback' => fn( $v ) => isset( ULEAM_PALETAS[ $v ] ) ? $v : 'institucional' ) );
	$c->add_control( new Uleam_Control_Paleta( $c, 'uleam_paleta', array( 'section' => 'uleam_colores', 'label' => 'Paleta' ) ) );
	foreach ( array( 'uleam_color_principal' => 'Ajuste: color principal (opcional)', 'uleam_color_acento' => 'Ajuste: color de acento (opcional)' ) as $id => $t ) {
		$c->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$c->add_control( new WP_Customize_Color_Control( $c, $id, array( 'section' => 'uleam_colores', 'label' => $t, 'description' => 'Se toma el tono del color elegido; la claridad la pone el diseño para que todo se lea.' ) ) );
	}
} );

add_action( 'customize_controls_enqueue_scripts', function () {
	$f = get_template_directory() . '/assets/admin/colores.js';
	wp_enqueue_script( 'uleam-colores', get_template_directory_uri() . '/assets/admin/colores.js', array( 'customize-controls' ), filemtime( $f ), true );
} );
