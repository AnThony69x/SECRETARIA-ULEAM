<?php
// Administración de Documentos pensada para personas sin conocimientos técnicos:
// formulario guiado (sección, archivo, fecha → periodo y título) y pantalla "Subir varios".

// Lista de secciones agrupadas por su sección padre; $sel = slug elegido.
function doc_select_secciones( $sel, $name = 'seccion' ) {
	$o = '<select name="' . esc_attr( $name ) . '" id="dx-seccion"><option value="">Elija dónde se mostrará…</option>';
	foreach ( get_terms( array( 'taxonomy' => 'seccion', 'hide_empty' => false, 'parent' => 0 ) ) as $p ) {
		$hijas = get_terms( array( 'taxonomy' => 'seccion', 'hide_empty' => false, 'parent' => $p->term_id ) );
		$lista = $hijas ? $hijas : array( $p );
		$o    .= $hijas ? '<optgroup label="' . esc_attr( $p->name ) . '">' : '';
		foreach ( $lista as $t ) {
			$o .= '<option value="' . esc_attr( $t->slug ) . '"' . selected( $sel, $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>';
		}
		$o .= $hijas ? '</optgroup>' : '';
	}
	return $o . '</select>';
}

// Periodos ya usados (para sugerirlos al escribir).
function doc_periodos_usados() {
	global $wpdb;
	return $wpdb->get_col( "SELECT DISTINCT meta_value FROM $wpdb->postmeta WHERE meta_key = 'grupo' AND meta_value <> '' ORDER BY meta_value DESC LIMIT 200" );
}

function doc_datalist_periodos() {
	$o = '<datalist id="doc_grupos">';
	foreach ( doc_periodos_usados() as $g ) {
		$o .= '<option value="' . esc_attr( $g ) . '">';
	}
	return $o . '</datalist>';
}

// Sección elegida: la del documento, la de la URL (?seccion=) o la última que usó esta persona.
function doc_seccion_actual( $post_id ) {
	$t = get_the_terms( $post_id, 'seccion' );
	if ( $t && ! is_wp_error( $t ) ) {
		return $t[0]->slug;
	}
	return sanitize_key( $_GET['seccion'] ?? '' ) ?: (string) get_user_meta( get_current_user_id(), 'doc_ult_seccion', true );
}

add_filter( 'enter_title_here', fn( $t, $p ) => 'documento' === $p->post_type ? 'Nombre del documento (se sugiere solo al elegir la fecha)' : $t, 10, 2 );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'doc_datos', 'Datos del documento', function ( $post ) {
		wp_nonce_field( 'doc_datos', 'doc_nonce' );
		wp_enqueue_media();
		$nuevo = 'auto-draft' === $post->post_status;
		$url   = doc_url( $post->ID );
		$grupo = get_post_meta( $post->ID, 'grupo', true ) ?: ( $nuevo ? 'Año ' . wp_date( 'Y' ) : '' );
		$tipo  = get_post_meta( $post->ID, 'tipo', true );
		?>
		<div class="dx" id="dx" data-nuevo="<?php echo $nuevo ? 1 : 0; ?>">
			<div class="dx-error" id="dx-error" role="alert" hidden></div>

			<section class="dx-paso">
				<h3><span>1</span> ¿Dónde se mostrará?</h3>
				<?php echo doc_select_secciones( doc_seccion_actual( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- construido con esc_* arriba ?>
			</section>

			<section class="dx-paso">
				<h3><span>2</span> Archivo</h3>
				<input type="hidden" name="pdf_id" id="pdf_id" value="<?php echo esc_attr( (int) get_post_meta( $post->ID, 'pdf_id', true ) ); ?>">
				<div class="dx-archivo">
					<span class="dx-nombre" id="pdf_nombre"><?php echo $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( $url ) ) . '</a>' : 'Todavía no ha elegido ningún archivo'; ?></span>
					<button type="button" class="button button-primary button-hero" id="pdf_btn"><?php echo $url ? 'Cambiar archivo' : 'Subir o elegir archivo'; ?></button>
				</div>
				<p class="description">PDF, Word, Excel, PowerPoint o imagen. Puede arrastrar el archivo a la ventana que se abre.</p>
				<details class="dx-ext" <?php echo get_post_meta( $post->ID, 'pdf_url', true ) ? 'open' : ''; ?>>
					<summary>El archivo está en otra página web (enlace)</summary>
					<input type="url" name="pdf_url" id="pdf_url" class="widefat" placeholder="https://…" value="<?php echo esc_attr( get_post_meta( $post->ID, 'pdf_url', true ) ); ?>">
				</details>
			</section>

			<section class="dx-paso">
				<h3><span>3</span> Fecha y periodo</h3>
				<div class="dx-fila">
					<label>Fecha del documento o de la sesión
						<input type="date" id="dx-fecha" value="<?php echo $nuevo ? esc_attr( wp_date( 'Y-m-d' ) ) : ''; ?>">
					</label>
					<label>Periodo o año
						<input type="text" name="grupo" id="dx-grupo" list="doc_grupos" value="<?php echo esc_attr( $grupo ); ?>" required>
					</label>
					<label>Tipo
						<select name="tipo" id="dx-tipo">
							<?php foreach ( DOC_TIPOS as $k => $l ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $tipo, $k ); ?>><?php echo esc_html( $l ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>
				<p class="description">El periodo y el nombre se completan solos al elegir la fecha; puede corregirlos.</p>
				<?php echo doc_datalist_periodos(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>

			<p class="dx-vista" id="dx-vista" aria-live="polite"></p>
		</div>
		<?php
	}, 'documento', 'normal', 'high' );
} );

add_action( 'save_post_documento', function ( $id ) {
	if ( ! isset( $_POST['doc_nonce'] ) || ! wp_verify_nonce( $_POST['doc_nonce'], 'doc_datos' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'grupo', sanitize_text_field( wp_unslash( $_POST['grupo'] ?? '' ) ) );
	update_post_meta( $id, 'pdf_id', absint( $_POST['pdf_id'] ?? 0 ) );
	update_post_meta( $id, 'pdf_url', esc_url_raw( wp_unslash( $_POST['pdf_url'] ?? '' ) ) );
	$tipo = sanitize_key( $_POST['tipo'] ?? '' );
	update_post_meta( $id, 'tipo', isset( DOC_TIPOS[ $tipo ] ) ? $tipo : '' );
	$sec = sanitize_title( wp_unslash( $_POST['seccion'] ?? '' ) );
	if ( $sec && term_exists( $sec, 'seccion' ) ) {
		wp_set_object_terms( $id, $sec, 'seccion' );
		update_user_meta( get_current_user_id(), 'doc_ult_seccion', $sec );
	}
} );

// --- Listado: Sección, Periodo, Archivo con formato; lo último subido aparece primero (orden por fecha de alta). ---
add_filter( 'manage_documento_posts_columns', function ( $c ) {
	return array_slice( $c, 0, 2 ) + array( 'grupo' => 'Periodo / Año', 'pdf' => 'Archivo' ) + $c;
} );
add_action( 'manage_documento_posts_custom_column', function ( $col, $id ) {
	if ( 'grupo' === $col ) {
		echo esc_html( get_post_meta( $id, 'grupo', true ) );
	} elseif ( 'pdf' === $col ) {
		$u = doc_url( $id );
		echo $u ? '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">Ver ' . esc_html( strtoupper( doc_ext( $u ) ) ) . '</a>' : '<span class="dx-falta">Sin archivo</span>';
		// Las sesiones se ordenan por la fecha del título: avisar a quien deba corregirlo.
		$t = get_the_terms( $id, 'seccion' );
		if ( $t && ! is_wp_error( $t ) && 0 === strpos( $t[0]->slug, 'sesiones-' ) && ! preg_match( '/\d{1,2} de [a-zé]+ de \d{4}/iu', get_the_title( $id ) ) ) {
			echo '<br><span class="dx-falta">El título no lleva fecha: se ordena mal</span>';
		}
	}
}, 10, 2 );
add_action( 'restrict_manage_posts', function ( $tipo ) {
	if ( 'documento' === $tipo ) {
		wp_dropdown_categories( array( 'taxonomy' => 'seccion', 'name' => 'seccion', 'value_field' => 'slug', 'show_option_none' => 'Todas las secciones', 'option_none_value' => '', 'selected' => sanitize_key( $_GET['seccion'] ?? '' ), 'hide_empty' => false ) );
		echo '<input type="text" name="grupo" list="doc_grupos" placeholder="Periodo (ej. Año 2026)" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['grupo'] ?? '' ) ) ) . '">' . doc_datalist_periodos(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'documento' === $q->get( 'post_type' ) && ! empty( $_GET['grupo'] ) ) {
		$q->set( 'meta_query', array( array( 'key' => 'grupo', 'value' => sanitize_text_field( wp_unslash( $_GET['grupo'] ) ) ) ) );
	}
} );

// --- Subir varios: un documento por archivo, con sección, periodo y tipo elegidos una sola vez. ---
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=documento', 'Subir varios documentos', 'Subir varios', 'upload_files', 'doc-varios', function () {
		wp_enqueue_media();
		$hecho = absint( $_GET['creados'] ?? 0 );
		?>
		<div class="wrap dx-varios">
			<h1>Subir varios documentos</h1>
			<?php if ( $hecho ) : ?>
				<div class="notice notice-success"><p>Se crearon <?php echo (int) $hecho; ?> documentos. <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=documento' ) ); ?>">Ver la lista</a></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dx" id="dx-masivo">
				<input type="hidden" name="action" value="doc_varios">
				<?php wp_nonce_field( 'doc_varios', 'doc_varios_nonce' ); ?>
				<section class="dx-paso"><h3><span>1</span> ¿Dónde se mostrarán?</h3><?php echo doc_select_secciones( doc_seccion_actual( 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></section>
				<section class="dx-paso"><h3><span>2</span> Periodo y tipo</h3>
					<div class="dx-fila">
						<label>Periodo o año<input type="text" name="grupo" list="doc_grupos" value="<?php echo esc_attr( 'Año ' . wp_date( 'Y' ) ); ?>" required></label>
						<label>Tipo<select name="tipo"><?php foreach ( DOC_TIPOS as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; } ?></select></label>
					</div>
					<?php echo doc_datalist_periodos(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</section>
				<section class="dx-paso"><h3><span>3</span> Archivos</h3>
					<input type="hidden" name="ids" id="dx-ids">
					<button type="button" class="button button-primary button-hero" id="dx-elegir">Subir o elegir archivos</button>
					<p class="description">Seleccione todos los que necesite (mantenga Ctrl o Mayús). El título de cada documento sale del nombre del archivo; podrá corregirlo después.</p>
					<ul class="dx-lista" id="dx-lista"></ul>
				</section>
				<p><button type="submit" class="button button-primary button-large" id="dx-crear" disabled>Crear documentos</button></p>
			</form>
		</div>
		<?php
	} );
} );

add_action( 'admin_post_doc_varios', function () {
	if ( ! current_user_can( 'edit_posts' ) || ! current_user_can( 'upload_files' ) || ! isset( $_POST['doc_varios_nonce'] ) || ! wp_verify_nonce( $_POST['doc_varios_nonce'], 'doc_varios' ) ) {
		wp_die( 'No tiene permiso para hacer esto.', 403 );
	}
	$sec   = sanitize_title( wp_unslash( $_POST['seccion'] ?? '' ) );
	$grupo = sanitize_text_field( wp_unslash( $_POST['grupo'] ?? '' ) );
	$tipo  = sanitize_key( $_POST['tipo'] ?? '' );
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) wp_unslash( $_POST['ids'] ?? '' ) ) ) );
	$n     = 0;
	if ( $sec && term_exists( $sec, 'seccion' ) && $grupo ) {
		foreach ( $ids as $a ) {
			if ( 'attachment' !== get_post_type( $a ) || ! current_user_can( 'edit_post', $a ) ) {
				continue;
			}
			$titulo = trim( preg_replace( '/[_\s]+/', ' ', pathinfo( get_attached_file( $a ), PATHINFO_FILENAME ) ) );
			$d      = wp_insert_post( array( 'post_type' => 'documento', 'post_status' => 'publish', 'post_title' => $titulo ?: 'Documento' ) );
			if ( $d && ! is_wp_error( $d ) ) {
				update_post_meta( $d, 'pdf_id', $a );
				update_post_meta( $d, 'grupo', $grupo );
				update_post_meta( $d, 'tipo', isset( DOC_TIPOS[ $tipo ] ) ? $tipo : '' );
				wp_set_object_terms( $d, $sec, 'seccion' );
				++$n;
			}
		}
		update_user_meta( get_current_user_id(), 'doc_ult_seccion', $sec );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=documento&page=doc-varios&creados=' . $n ) );
	exit;
} );

// Estilos y script solo en las pantallas de Documentos.
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = get_current_screen();
	if ( ! $s || 'documento' !== $s->post_type ) {
		return;
	}
	$u = get_template_directory_uri() . '/assets/admin/';
	$d = get_template_directory() . '/assets/admin/';
	wp_enqueue_style( 'uleam-admin', $u . 'admin.css', array(), filemtime( $d . 'admin.css' ) );
	if ( 'post' === $s->base || 'documento_page_doc-varios' === $s->id ) {
		wp_enqueue_script( 'uleam-admin-doc', $u . 'documento.js', array(), filemtime( $d . 'documento.js' ), true );
	}
} );
