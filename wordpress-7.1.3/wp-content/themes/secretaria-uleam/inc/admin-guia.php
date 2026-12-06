<?php
// Ayudas de administración: panel de inicio con botones, aviso claro al editar páginas con contenido automático
// y columna "Qué muestra" en la lista de páginas.

// Shortcode → qué es y dónde se cambia su contenido (todo editable sin código).
function uleam_guia_bloques() {
	$doc = array( 'Documentos del Consejo', 'Esta lista se arma sola con los documentos subidos. Para agregar uno, súbalo desde Documentos.', array( 'Subir un documento' => 'post-new.php?post_type=documento', 'Subir varios' => 'edit.php?post_type=documento&page=doc-varios', 'Ver todos' => 'edit.php?post_type=documento' ) );
	$bib = array( 'Biblioteca de archivos', 'Busca y muestra los documentos ya subidos. Para agregar uno, súbalo desde Documentos; sus textos se cambian en las opciones del bloque.', $doc[2] );
	$rc  = array( 'Informes de rendición de cuentas', 'Se arma solo con los informes subidos en Documentos, sección «Informes anuales». Para agregar uno, súbalo desde Documentos.', array( 'Subir un informe' => 'post-new.php?post_type=documento', 'Ver todos' => 'edit.php?post_type=documento' ) );
	$fic = array( 'Ficha de requerimiento', 'La ficha se arma sola. Sus documentos, valores, cuentas de pago, correos y textos se editan en el menú «Ficha» (botón de abajo), y las solicitudes llegan a «Solicitudes».', array_merge( current_user_can( 'edit_theme_options' ) ? array( 'Editar la ficha' => FICHA_PANTALLA ) : array(), current_user_can( 'manage_options' ) ? array( 'Ver solicitudes' => 'edit.php?post_type=solicitud' ) : array() ) );
	$per = array( 'Equipo de personal', 'Se arma solo con las personas registradas. Agregue o edite personas desde Personal.', array( 'Añadir persona' => 'post-new.php?post_type=persona', 'Ver personal' => 'edit.php?post_type=persona' ) );
	$apa = array( 'Contenido automático', 'Los textos de esta sección se cambian en Apariencia → Personalizar (no en esta página).', array( 'Abrir el personalizador' => 'customize.php' ) );
	return array( 'consejo' => $doc, 'organigrama' => $per, 'equipo' => $per, 'horario' => $apa, 'ficha' => $fic, 'accesos' => $apa, 'rendicion' => $rc, 'biblioteca' => $bib, 'enlaces' => array( 'Tarjetas de enlaces', 'Las tarjetas salen del menú elegido. Cámbielas en Apariencia → Menús.', array( 'Editar menús' => 'nav-menus.php' ) ) );
}

function uleam_guia_de( $contenido ) {
	foreach ( uleam_guia_bloques() as $sc => $g ) {
		if ( has_shortcode( $contenido, $sc ) ) {
			return $g;
		}
	}
	return null;
}

// El editor con el diseño real de la web está en inc/editor.php.

// Aviso dentro del editor: aparece arriba, con botones, en lugar de dejar al usuario frente a "[consejo]".
add_action( 'enqueue_block_editor_assets', function () {
	$s = get_current_screen();
	$p = get_post();
	if ( ! $s || 'page' !== $s->post_type || ! $p ) {
		return;
	}
	if ( ! ( $g = uleam_guia_de( $p->post_content ) ) ) { // página de texto libre: explica dónde va cada dato del banner
		wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("info","Escriba el texto debajo del título. El título de la página es el encabezado del banner; su subtítulo está en Extracto y las etiquetas en el panel lateral (icono de la derecha, arriba). Para cambiar algo, haga clic sobre el texto y escriba.",{isDismissible:true});});' );
		return;
	}
	$acciones = array();
	foreach ( $g[2] as $l => $u ) {
		$acciones[] = array( 'label' => $l, 'url' => admin_url( $u ), 'variant' => $acciones ? 'secondary' : 'primary' );
	}
	wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("info",' . wp_json_encode( $g[0] . ': ' . $g[1] . ' No borre el recuadro azul punteado que verá más abajo.' ) . ',{isDismissible:false,actions:' . wp_json_encode( $acciones ) . '});});' );
} );

// Lista de páginas: sin Autor ni Comentarios (no se usan) y con "Qué muestra" junto al título.
add_filter( 'manage_pages_columns', fn( $c ) => array( 'cb' => $c['cb'], 'title' => $c['title'], 'uleam_guia' => 'Qué muestra', 'date' => $c['date'] ) );
add_action( 'manage_pages_custom_column', function ( $col, $id ) {
	if ( 'uleam_guia' !== $col ) {
		return;
	}
	$g = uleam_guia_de( get_post_field( 'post_content', $id ) );
	echo $g ? esc_html( $g[0] ) . ' <small>(se llena solo)</small>' : 'Texto e imágenes editables';
}, 10, 2 );

add_action( 'admin_init', fn() => remove_action( 'welcome_panel', 'wp_welcome_panel' ) ); // el panel de bienvenida de WordPress tapa las tareas habituales
add_filter( 'get_user_option_screen_layout_dashboard', fn() => 1 ); // una columna: la tarjeta de tareas usa todo el ancho

// Panel de inicio: una sola tarjeta con las tareas habituales.
add_action( 'wp_dashboard_setup', function () {
	global $wp_meta_boxes;
	$wp_meta_boxes['dashboard'] = array(); // quita widgets que no se usan (novedades de WordPress, borradores rápidos…)
	wp_add_dashboard_widget( 'uleam_inicio', '¿Qué desea hacer hoy?', function () {
		$t = array(
			array( 'Subir un documento', 'Un acta o resolución nueva', 'post-new.php?post_type=documento' ),
			array( 'Subir varios documentos', 'Muchos archivos de una vez', 'edit.php?post_type=documento&page=doc-varios' ),
			array( 'Editar una página', 'Cambiar textos e imágenes', 'edit.php?post_type=page' ),
			array( 'Personal', 'Añadir o editar personas', 'edit.php?post_type=persona' ),
			array( 'Horario y datos de contacto', 'Apariencia → Personalizar', 'customize.php' ),
			array( 'Imágenes del inicio', 'Slides de la portada', 'edit.php?post_type=slide' ),
			array( 'Solicitudes de ficha', 'Ver las fichas generadas', 'edit.php?post_type=solicitud', 'manage_options' ),
			array( 'Editar la ficha de requerimiento', 'Documentos, valores, pagos y textos', FICHA_PANTALLA, 'edit_theme_options' ),
			array( 'Asistente virtual', 'Mensajes, preguntas y avatar del chat', 'admin.php?page=uleam-asistente', 'edit_theme_options' ),
			array( 'Colores, logo y favicon', 'Paleta y emblema del sitio', 'customize.php?autofocus[section]=uleam_colores', 'edit_theme_options' ),
		);
		echo '<div class="dx-inicio">';
		foreach ( $t as $x ) {
			if ( ! current_user_can( $x[3] ?? 'edit_posts' ) ) {
				continue;
			}
			echo '<a href="' . esc_url( admin_url( $x[2] ) ) . '"><b>' . esc_html( $x[0] ) . '</b><span>' . esc_html( $x[1] ) . '</span></a>';
		}
		echo '</div>';
	} );
	// La tarjeta ocupa la parte principal del panel.
	$wp_meta_boxes['dashboard']['normal']['core'] = array( 'uleam_inicio' => $wp_meta_boxes['dashboard']['normal']['core']['uleam_inicio'] ?? array() );
} );

// Colores y tipografía institucionales en todo el administrador.
add_action( 'admin_enqueue_scripts', function () {
	$f = get_template_directory() . '/assets/admin/admin.css';
	wp_enqueue_style( 'uleam-admin', get_template_directory_uri() . '/assets/admin/admin.css', array(), filemtime( $f ) );
} );
// Textos de WordPress que la traducción al español deja en inglés en el menú.
add_filter( 'gettext', function ( $t, $o ) {
	return array( 'Add Page' => 'Añadir página', 'Collapse Menu' => 'Contraer menú', 'Add New Page' => 'Añadir página', 'Add Post' => 'Añadir entrada', 'Add New Post' => 'Añadir entrada', 'Library' => 'Biblioteca', 'Add Media File' => 'Añadir archivo', 'Add New Media File' => 'Añadir archivo' )[ $o ] ?? $t;
}, 10, 2 );
add_filter( 'gettext_with_context', function ( $t, $o ) {
	return array( 'Add Page' => 'Añadir página', 'Collapse Menu' => 'Contraer menú', 'Add Post' => 'Añadir entrada', 'Library' => 'Biblioteca', 'View' => 'Ver', 'Preview' => 'Vista previa' )[ $o ] ?? $t;
}, 10, 2 );
