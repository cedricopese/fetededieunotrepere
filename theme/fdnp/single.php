<?php
/**
 * Texte du recueil (article) : Splide géant sur la partie lettre uniquement,
 * sections Personnages et Autres lettres hors du Splide, actualisées à chaque changement.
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
		<div class="letter-slider-wrap" data-letter-section>
			<div class="splide letter-slider letter-slider--giant" id="letter-slider" role="region" aria-label="Lettres du recueil">
				<div class="splide__track">
					<ul class="splide__list">
						<li class="splide__slide" data-letter-id="<?php echo esc_attr( $post_id ); ?>">
							<?php get_template_part( 'template-parts/letter-slide', null, array( 'post' => get_post() ) ); ?>
						</li>
					</ul>
				</div>
			</div>
			<div class="letter-arrows" data-letter-arrows aria-label="Navigation entre les lettres">
				<a class="letter-arrows__btn letter-arrows__btn--prev<?php echo $nav['prev'] ? '' : ' is-disabled'; ?>" href="<?php echo esc_url( $nav['prev'] ? $nav['prev']['url'] : '#' ); ?>" data-letter-prev aria-label="<?php echo esc_attr( $nav['prev'] ? 'Lettre précédente : ' . $nav['prev']['title'] : 'Aucune lettre précédente' ); ?>"<?php echo $nav['prev'] ? '' : ' aria-disabled="true"'; ?>>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4 7 12l8 8"/></svg>
				</a>
				<a class="letter-arrows__btn letter-arrows__btn--next<?php echo $nav['next'] ? '' : ' is-disabled'; ?>" href="<?php echo esc_url( $nav['next'] ? $nav['next']['url'] : '#' ); ?>" data-letter-next aria-label="<?php echo esc_attr( $nav['next'] ? 'Lettre suivante : ' . $nav['next']['title'] : 'Aucune lettre suivante' ); ?>"<?php echo $nav['next'] ? '' : ' aria-disabled="true"'; ?>>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 4 8 8-8 8"/></svg>
				</a>
			</div>
		</div>
		<div class="letter-extras" data-letter-extras>
			<?php get_template_part( 'template-parts/letter-extras', null, array( 'post' => get_post() ) ); ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
