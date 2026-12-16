<?php
/**
 * Slide complète d'une lettre du recueil (utilisée par le Splide géant et la route REST).
 *
 * @package fdnp
 */

$slide_post = isset( $args['post'] ) ? $args['post'] : get_post();
if ( ! $slide_post ) {
	return;
}
$ctx        = fdnp_letter_context( $slide_post->ID );
$post_id    = (int) $slide_post->ID;
$year       = $ctx['year'];
$ref        = $ctx['ref'];
$figures    = $ctx['figures'];
$year_cat   = $ctx['year_cat'];
$chapter    = $ctx['chapter'];
$part       = $ctx['part'];
$related    = $ctx['related'];
$nav        = fdnp_letter_nav_meta( $post_id );
$prev_letter = $nav['prev'];
$next_letter = $nav['next'];
?>
<div class="letter-slide" data-letter-id="<?php echo esc_attr( $post_id ); ?>" data-letter-ref="<?php echo esc_attr( $ref ); ?>" data-letter-url="<?php echo esc_url( get_permalink( $slide_post ) ); ?>" data-letter-title="<?php echo esc_attr( get_the_title( $slide_post ) ); ?>">
	<section class="letter-hero letter-section letter-section--hero bg-paper">
		<div class="shell shell--wide">
			<nav class="breadcrumb" aria-label="Fil d’Ariane">
				<a href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Sommaire des lettres</a>
				<?php if ( $part ) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url( get_category_link( $part ) ); ?>"><?php echo esc_html( wp_trim_words( $part->name, 3, '…' ) ); ?></a><?php endif; ?>
			</nav>
			<div class="letter-hero__top">
				<span class="letter-hero__ref"><?php echo esc_html( $ref ); ?></span>
				<span class="letter-hero__meta">
					<?php if ( $year ) : ?><span><?php echo esc_html( $year ); ?></span><?php endif; ?>
					<span><?php echo esc_html( fdnp_reading_time( $post_id ) ); ?> min de lecture</span>
					<span>Texte, notes &amp; illustrations</span>
				</span>
			</div>
			<h1 class="display display--title"><?php echo esc_html( get_the_title( $slide_post ) ); ?></h1>
			<?php if ( $chapter ) : ?>
				<p class="letter-hero__chapter"><?php echo esc_html( $chapter->name ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="letter-content letter-section letter-section--body bg-sand" aria-label="Texte de la lettre">
		<div class="shell shell--wide letter-layout">
			<aside class="letter-side">
				<div class="letter-side__sticky">
					<p class="kicker">Notice</p>
					<dl class="letter-side__facts">
						<div><dt>Référence</dt><dd><?php echo esc_html( $ref ); ?></dd></div>
						<?php if ( $year ) : ?><div><dt>Année</dt><dd><a class="text-link" href="<?php echo esc_url( $year_cat ? get_category_link( $year_cat ) : fdnp_page_url( 'sommaire-des-lettres' ) . '#par-annee' ); ?>"><?php echo esc_html( $year ); ?></a></dd></div><?php endif; ?>
						<div><dt>Recueil</dt><dd>Volume II</dd></div>
						<div><dt>Lecture</dt><dd><?php echo esc_html( fdnp_reading_time( $post_id ) ); ?> min</dd></div>
					</dl>
					<?php if ( $figures ) : ?>
						<div class="letter-side__figures">
							<p class="kicker">Figures liées</p>
							<div class="chip-row">
								<?php foreach ( $figures as $fig ) : ?>
									<a class="chip" href="<?php echo esc_url( get_permalink( $fig ) ); ?>"><?php echo esc_html( get_the_title( $fig ) ); ?> <span aria-hidden="true">→</span></a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
					<p class="letter-side__note"><?php echo fdnp_link_personnages( 'Texte reproduit d’après le père Michel Corteville, <em>Fêter notre Père et semer la joie</em>, volume II.', true, 'michel-corteville' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				</div>
			</aside>

			<div class="letter-main">
				<div class="letter-body">
					<?php
					$GLOBALS['post'] = $slide_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					setup_postdata( $slide_post );
					the_content();
					wp_reset_postdata();
					$GLOBALS['post'] = $slide_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					setup_postdata( $slide_post );
					?>
					<?php if ( $figures ) : ?>
						<div class="letter-figures-inline">
							<p class="letter-figures-inline__label">Figures de ce texte</p>
							<div class="chip-row">
								<?php foreach ( $figures as $fig ) : ?>
									<a class="chip chip--solid" href="<?php echo esc_url( get_permalink( $fig ) ); ?>"><?php echo esc_html( get_the_title( $fig ) ); ?> <span aria-hidden="true">→</span></a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<nav class="letter-next" aria-label="Navigation entre les textes">
					<?php if ( $prev_letter ) : ?>
						<a class="letter-next__link letter-next__link--prev" href="<?php echo esc_url( $prev_letter['url'] ); ?>">
							<span class="kicker">← Texte précédent</span>
							<span class="letter-next__title"><?php echo esc_html( $prev_letter['title'] ); ?></span>
						</a>
					<?php endif; ?>
					<?php if ( $next_letter ) : ?>
						<a class="letter-next__link letter-next__link--next" href="<?php echo esc_url( $next_letter['url'] ); ?>">
							<span class="kicker">Texte suivant →</span>
							<span class="letter-next__title"><?php echo esc_html( $next_letter['title'] ); ?></span>
						</a>
					<?php endif; ?>
				</nav>
			</div>
		</div>
	</section>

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
</div>
