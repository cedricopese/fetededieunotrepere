<?php
/**
 * Texte du recueil (article) : Splide géant avec préchargement des lettres voisines.
 *
 * @package fdnp
 */
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$nav     = fdnp_letter_nav_meta( $post_id );
	?>
	<article class="letter-single" data-letter-single data-letter-id="<?php echo esc_attr( $post_id ); ?>">
		<div class="splide letter-slider letter-slider--giant" id="letter-slider" role="region" aria-label="Lettres du recueil">
			<div class="splide__track">
				<ul class="splide__list">
					<li class="splide__slide" data-letter-id="<?php echo esc_attr( $post_id ); ?>">
						<?php get_template_part( 'template-parts/letter-slide', null, array( 'post' => get_post() ) ); ?>
					</li>
				</ul>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
