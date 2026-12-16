<?php
/**
 * Sections complémentaires d'une lettre : personnages liés et autres lettres.
 * Mises à jour hors du Splide à chaque changement de lettre.
 *
 * @package fdnp
 */

$slide_post = isset( $args['post'] ) ? $args['post'] : get_post();
if ( ! $slide_post ) {
	return;
}
$ctx     = fdnp_letter_context( $slide_post->ID );
$figures = $ctx['figures'];
$related = $ctx['related'];
?>
<?php if ( $figures ) : ?>
	<section class="letter-related-figures letter-section letter-section--figures bg-forest" aria-label="Personnages de la lettre">
		<div class="shell shell--wide">
			<header class="section-head section-head--split">
				<div>
					<p class="kicker kicker--light">Personnages</p>
					<h2 class="display display--lg">Les visages de cette lettre.</h2>
				</div>
				<a class="text-link text-link--bar text-link--light" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>">Toute la galerie</a>
			</header>
			<div class="persos__grid persos__grid--three">
				<?php foreach ( $figures as $fig ) : ?>
					<?php fdnp_personnage_card( $fig ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( $related ) : ?>
	<section class="letter-related letter-section letter-section--related bg-flame" aria-label="Autres lettres à découvrir">
		<div class="shell shell--wide">
			<header class="section-head section-head--split">
				<div>
					<p class="kicker kicker--ink">Poursuivre</p>
					<h2 class="display display--lg">Autres textes à découvrir.</h2>
				</div>
				<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Sommaire complet</a>
			</header>
			<div class="letter-cards letter-cards--list letter-related__cards">
				<?php foreach ( $related as $rel ) : $rp = $rel['post']; ?>
					<a class="letter-card" href="<?php echo esc_url( get_permalink( $rp ) ); ?>">
						<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( $rp ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( $rp ) ); ?></span></span>
						<span class="letter-card__title"><?php echo esc_html( get_the_title( $rp ) ); ?></span>
						<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $rp ), 20 ) ); ?></span>
						<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
