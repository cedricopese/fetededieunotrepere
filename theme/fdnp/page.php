<?php
/**
 * Page standard.
 *
 * @package fdnp
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<header class="page-head">
		<div class="shell shell--wide">
			<p class="kicker" data-reveal><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			<h1 class="display display--hero" data-split="chars"><?php the_title(); ?></h1>
		</div>
	</header>
	<section class="page-default bg-paper">
		<div class="shell shell--narrow prose" data-reveal>
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
