<?php // Solo para la vista previa del panel «Ficha» (inc/ficha-admin.php): el formulario, sin cabecera, banner, pie ni asistente. ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>>
<main class="pagina-cont"><?php echo do_shortcode( '[ficha]' ); ?></main>
<?php wp_footer(); ?>
</body>
</html>
