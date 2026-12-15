<?php
/**
 * Template Name: Sommaire des lettres
 *
 * @package fdnp
 */
get_header();
$parts = fdnp_get_parts();
$years = fdnp_get_years();
$total = 0;
foreach ( $parts as $part ) {
	$total += $part['count'];
}
?>
<header class="page-head page-head--sommaire">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Répertoire du recueil</p>
		<h1 class="display display--hero" data-split="chars">Sommaire des lettres</h1>
		<div class="page-head__row">
			<p class="lead" data-reveal><?php echo esc_html( $total ); ?> lettres et documents, classés en trois parties et quinze chapitres, avec une introduction. Chaque notice renvoie vers le texte du document, sa présentation, ses notes et ses illustrations.</p>
			<nav class="page-head__anchors" aria-label="Accès direct" data-reveal>
				<a class="text-link text-link--bar" href="#par-annee">Par année</a>
				<a class="text-link text-link--bar" href="#par-partie">Par partie</a>
			</nav>
		</div>
	</div>
</header>

<section class="years bg-sand" id="par-annee">
	<div class="shell shell--wide">
		<div class="years__head">
			<div>
				<p class="kicker" data-reveal>Classement chronologique</p>
				<h2 class="display display--lg" data-split="chars">Les lettres, année par année.</h2>
			</div>
			<p class="years__intro" data-reveal>Chaque texte rejoint la catégorie de son année de rédaction. Sélectionnez une année pour parcourir les lettres correspondantes.</p>
		</div>
		<div class="years__grid">
			<?php foreach ( $years as $year => $data ) : ?>
				<a class="year-card" href="<?php echo esc_url( $data['link'] ? $data['link'] : '#' ); ?>" data-reveal>
					<span class="year-card__year"><?php echo esc_html( $year ); ?></span>
					<span class="year-card__count"><?php echo esc_html( $data['count'] ); ?> texte<?php echo $data['count'] > 1 ? 's' : ''; ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="toc bg-paper" id="par-partie">
	<div class="shell shell--wide">
		<div class="toc__head">
			<div>
				<p class="kicker" data-reveal>Classement du recueil</p>
				<h2 class="display display--lg" data-split="chars">Par partie et par chapitre.</h2>
			</div>
			<div class="toc__toolbar" data-reveal>
				<label class="screen-reader-text" for="toc-filter">Filtrer le sommaire</label>
				<input id="toc-filter" class="line-input" type="search" placeholder="Filtrer par référence, auteur, titre ou année…" autocomplete="off" aria-controls="toc-list">
				<p class="toc__count" id="toc-count" aria-live="polite"><?php echo esc_html( $total ); ?> documents affichés</p>
			</div>
		</div>

		<div class="toc__layout">
			<div class="toc__main">
				<div id="toc-list" class="toc__list">
					<?php foreach ( $parts as $p_index => $part ) : ?>
						<?php $part_anchor = 'intro' === $part['type'] ? 'introduction' : 'partie-' . $p_index; ?>
						<section class="toc-part toc-part--<?php echo esc_attr( $part['color'] ); ?>" id="<?php echo esc_attr( $part_anchor ); ?>">
							<header class="toc-part__head" data-reveal>
								<span class="toc-part__num" aria-hidden="true"><?php echo esc_html( $part['numeral'] ); ?></span>
								<div class="toc-part__intro">
									<p class="kicker"><?php echo esc_html( 'intro' === $part['type'] ? 'Ouverture' : $part['label'] ); ?> · <?php echo esc_html( $part['count'] ); ?> textes<?php echo ! empty( $part['chapters'] ) && 'part' === $part['type'] ? ' · ' . count( $part['chapters'] ) . ' chapitres' : ''; ?></p>
									<h3 class="display display--md"><?php echo esc_html( $part['name'] ); ?></h3>
									<p><?php echo esc_html( $part['description'] ); ?></p>
									<a class="text-link text-link--bar" href="<?php echo esc_url( $part['link'] ); ?>">Voir la catégorie</a>
								</div>
							</header>
							<div class="toc-part__chapters">
								<?php foreach ( $part['chapters'] as $c_index => $chapter ) : ?>
									<div class="toc-chapter" data-toc-chapter id="<?php echo esc_attr( 'chapitre-' . $p_index . '-' . $c_index ); ?>">
										<?php if ( $chapter['name'] ) : ?>
											<header class="toc-chapter__head">
												<div>
													<h4 class="toc-chapter__title"><?php echo esc_html( $chapter['name'] ); ?></h4>
													<?php if ( $chapter['description'] ) : ?><p class="toc-chapter__desc"><?php echo esc_html( $chapter['description'] ); ?></p><?php endif; ?>
												</div>
												<a class="text-link text-link--bar toc-chapter__link" href="<?php echo esc_url( get_category_link( $chapter['term'] ) ); ?>">Voir le chapitre</a>
											</header>
										<?php endif; ?>
										<ol class="toc-letters">
											<?php foreach ( $chapter['letters'] as $letter ) : ?>
												<li class="letter-row">
													<a href="<?php echo esc_url( get_permalink( $letter ) ); ?>">
														<span class="letter-row__ref"><?php echo esc_html( fdnp_ref_label( $letter ) ); ?></span>
														<span class="letter-row__year"><?php echo esc_html( fdnp_letter_year( $letter ) ); ?></span>
														<span class="letter-row__title"><?php echo esc_html( get_the_title( $letter ) ); ?></span>
														<span class="letter-row__arrow" aria-hidden="true">→</span>
													</a>
												</li>
											<?php endforeach; ?>
										</ol>
									</div>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
				<div class="toc-empty" id="toc-empty" hidden>
					<p class="display display--sm">Aucun texte ne correspond à cette recherche.</p>
					<p>Essayez une référence (T.63), un nom, un titre ou une année.</p>
				</div>
			</div>

			<aside class="toc__aside" data-reveal>
				<p class="kicker">Sur cette page</p>
				<nav class="toc__nav" aria-label="Sommaire de la page">
					<div class="toc__nav-group">
						<a class="text-link text-link--bar toc__nav-link" href="#par-annee"><span>00</span>Les lettres, année par année</a>
					</div>
					<?php $toc_i = 0; foreach ( $parts as $p_index => $part ) : $toc_i++; $part_anchor = 'intro' === $part['type'] ? 'introduction' : 'partie-' . $p_index; ?>
						<div class="toc__nav-group">
							<a class="text-link text-link--bar toc__nav-link" href="#<?php echo esc_attr( $part_anchor ); ?>"><span><?php echo esc_html( str_pad( (string) $toc_i, 2, '0', STR_PAD_LEFT ) ); ?></span><?php echo esc_html( 'intro' === $part['type'] ? 'Introduction' : $part['short'] ); ?></a>
							<?php if ( ! empty( $part['chapters'] ) && 'part' === $part['type'] ) : ?>
								<div class="toc__nav-sub">
									<?php foreach ( $part['chapters'] as $c_index => $chapter ) : ?>
										<?php if ( $chapter['name'] ) : ?>
											<a href="#<?php echo esc_attr( 'chapitre-' . $p_index . '-' . $c_index ); ?>" data-toc-nav-chapter><?php echo esc_html( $chapter['name'] ); ?></a>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</nav>
				<p class="toc__aside-note">Le filtre ci-contre réduit la liste en direct. Chaque notice ouvre le texte du document, sa présentation, ses notes et ses illustrations.</p>
			</aside>
		</div>
	</div>
</section>

<section class="page-cta bg-ink">
	<div class="shell shell--wide">
		<div class="page-cta__inner">
			<div>
				<p class="kicker kicker--light" data-reveal>Comprendre le recueil</p>
				<h2 class="display display--lg" data-split="chars">Des sources, un projet, une chronologie.</h2>
			</div>
			<div class="page-cta__actions" data-reveal>
				<a class="btn btn--paper" href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>"><span>À propos du recueil</span><span class="btn__icon" aria-hidden="true">→</span></a>
				<a class="btn btn--ghost-light" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>"><span>Rencontrer les personnages</span><span class="btn__icon" aria-hidden="true">↗</span></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
