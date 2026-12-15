<?php
/**
 * Texte du recueil (article).
 *
 * @package fdnp
 */
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$year    = fdnp_letter_year( $post_id );
	$ref     = fdnp_ref_label( $post_id );
	$figures = fdnp_personnages_for_letter( $post_id );
	$year_cat = $year ? get_term_by( 'slug', (string) $year, 'category' ) : null;

	// Chapitre / partie d'appartenance (hors catégories Années).
	$chapter = null;
	$part    = null;
	$all_cats = get_the_category( $post_id );
	foreach ( $all_cats as $cat ) {
		if ( fdnp_is_year_term( $cat ) ) {
			continue;
		}
		if ( $cat->parent ) {
			$parent = get_term( $cat->parent, 'category' );
			if ( $parent && 'recueil-des-demandes' !== $parent->slug ) {
				$chapter = $cat;
				$part    = $parent;
			}
		}
	}

	// Textes associés : même année puis même chapitre.
	$related = array();
	foreach ( fdnp_get_parts() as $part_data ) {
		foreach ( $part_data['chapters'] as $chapter_data ) {
			foreach ( $chapter_data['letters'] as $letter ) {
				if ( (int) $letter->ID === (int) $post_id ) {
					continue;
				}
				$score = 0;
				if ( $year && fdnp_letter_year( $letter ) === $year ) {
					$score += 3;
				}
				if ( $chapter && in_array( $chapter->term_id, wp_get_post_categories( $letter->ID ), true ) ) {
					$score += 2;
				}
				if ( $score > 0 ) {
					$related[] = array( 'post' => $letter, 'score' => $score );
				}
			}
		}
	}
	usort(
		$related,
		function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);
	$related = array_slice( $related, 0, 8 );
	?>
	<div class="reading-progress" aria-hidden="true"><i data-reading-bar></i></div>
	<article class="letter-single">
		<header class="letter-hero bg-paper">
			<div class="shell shell--wide">
				<nav class="breadcrumb" aria-label="Fil d’Ariane">
					<a href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Sommaire des lettres</a>
					<?php if ( $part ) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url( get_category_link( $part ) ); ?>"><?php echo esc_html( wp_trim_words( $part->name, 3, '…' ) ); ?></a><?php endif; ?>
				</nav>
				<div class="letter-hero__top">
					<span class="letter-hero__ref" data-reveal><?php echo esc_html( $ref ); ?></span>
					<span class="letter-hero__meta" data-reveal>
						<?php if ( $year ) : ?><span><?php echo esc_html( $year ); ?></span><?php endif; ?>
						<span><?php echo esc_html( fdnp_reading_time( $post_id ) ); ?> min de lecture</span>
						<span>Texte, notes &amp; illustrations</span>
					</span>
				</div>
				<h1 class="display display--title" data-split="chars"><?php the_title(); ?></h1>
				<?php if ( $chapter ) : ?>
					<p class="letter-hero__chapter" data-reveal><?php echo esc_html( $chapter->name ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<div class="shell shell--wide letter-layout">
			<aside class="letter-side" data-reveal>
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
					<p class="letter-side__note"><?php echo fdnp_link_personnages( 'Texte reproduit d’après Michel Corteville, <em>Fêter notre Père et semer la joie</em>, volume II.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				</div>
			</aside>

			<div class="letter-main">
				<div class="letter-body" data-reveal>
					<?php the_content(); ?>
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
					<?php
					$prev = get_previous_post();
					$next = get_next_post();
					if ( $prev ) :
						?>
						<a class="letter-next__link letter-next__link--prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>">
							<span class="kicker">← Texte précédent</span>
							<span class="letter-next__title"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
						</a>
					<?php endif; ?>
					<?php if ( $next ) : ?>
						<a class="letter-next__link letter-next__link--next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
							<span class="kicker">Texte suivant →</span>
							<span class="letter-next__title"><?php echo esc_html( get_the_title( $next ) ); ?></span>
						</a>
					<?php endif; ?>
				</nav>
			</div>
		</div>

		<?php if ( $figures ) : ?>
			<section class="letter-related-figures bg-sand">
				<div class="shell shell--wide">
					<header class="section-head section-head--split">
						<div>
							<p class="kicker" data-reveal>Personnages</p>
							<h2 class="display display--lg" data-split="chars">Les visages de cette lettre.</h2>
						</div>
						<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>" data-reveal>Toute la galerie</a>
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
			<section class="letter-related bg-paper">
				<div class="shell shell--wide">
					<header class="section-head section-head--split">
						<div>
							<p class="kicker" data-reveal>Poursuivre</p>
							<h2 class="display display--lg" data-split="chars">Autres textes à découvrir.</h2>
						</div>
						<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>" data-reveal>Sommaire complet</a>
					</header>
					<div class="splide letter-slider" id="related-slider" data-slides="3">
						<div class="splide__track">
							<ul class="splide__list">
								<?php foreach ( $related as $rel ) : $rp = $rel['post']; ?>
									<li class="splide__slide">
										<a class="letter-card letter-card--slide" href="<?php echo esc_url( get_permalink( $rp ) ); ?>">
											<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( $rp ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( $rp ) ); ?></span></span>
											<span class="letter-card__title"><?php echo esc_html( get_the_title( $rp ) ); ?></span>
											<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $rp ), 20 ) ); ?></span>
											<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
