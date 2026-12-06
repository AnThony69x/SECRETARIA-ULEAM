<?php get_header(); the_post(); ?>
<section class="pag-hero">
  <div class="wrap">
    <?php $t = explode( ' ', get_the_title() ); $u = array_pop( $t ); ?>
    <h1><?php echo esc_html( implode( ' ', $t ) ); ?> <span><?php echo esc_html( $u ); ?></span></h1>
    <?php if ( has_excerpt() ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
    <?php if ( $e = uleam_banner_etiquetas( get_the_ID() ) ) : ?>
      <div class="chips"><?php foreach ( $e as $x ) echo '<span>' . uleam_icon( $x[0] ) . esc_html( $x[1] ) . '</span>'; ?></div>
    <?php endif; ?>
  </div>
</section>
<main class="pagina-cont"><?php the_content(); ?></main>
<?php get_footer();
