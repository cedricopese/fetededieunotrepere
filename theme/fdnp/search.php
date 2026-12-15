<?php
/**
 * Résultats de recherche.
 *
 * @package fdnp
 */
get_header();
$query = $GLOBALS['wp_query'];
?>
<header class="page-head page-head--search">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Recherche</p>
		<h1 class="display display--hero" data-split="chars"><?php echo get_search_query() ? 'Résultats pour « ' . esc_html( get_search_query() ) . ' »' : 'Rechercher dans le recueil'; ?></h1>
		<div class="search-page__form" data-reveal>
			<?php get_search_form(); ?>
		</div>
	</div>
</header>

<section class="archive-body bg-paper">
	<div class="shell shell--wide">
		<div class="archive-body__top">
			<p class="kicker"><?php echo esc_html( (int) $query->found_posts ); ?> texte<?php echo (int) $query->found_posts > 1 ? 's' : ''; ?> trouvé<?php echo (int) $query->found_posts > 1 ? 's' : ''; ?></p>
			<?php if ( have_posts() ) : ?>
				<div class="search-view" role="group" aria-label="Mode d’affichage des résultats">
					<button type="button" class="search-view__btn is-active" data-search-view="grid" aria-pressed="true">Grille</button>
					<button type="button" class="search-view__btn" data-search-view="coverflow" aria-pressed="false">Coverflow 3D</button>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( have_posts() ) : ?>
			<div class="letter-cards" data-search-grid>
				<?php while ( have_posts() ) : the_post(); ?>
					<a class="letter-card" href="<?php the_permalink(); ?>" data-reveal>
						<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( get_post() ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( get_post() ) ); ?></span></span>
						<span class="letter-card__title"><?php the_title(); ?></span>
						<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></span>
						<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
					</a>
				<?php endwhile; ?>
			</div>
			<div class="search-coverflow" data-search-coverflow hidden>
				<div class="search-coverflow__stage" data-coverflow-stage>
					<canvas class="search-coverflow__canvas" data-coverflow-canvas aria-hidden="true"></canvas>
				</div>
				<div class="search-coverflow__hud">
					<button type="button" class="search-coverflow__btn" data-coverflow-prev aria-label="Texte précédent">←</button>
					<span class="search-coverflow__count" data-coverflow-count aria-live="polite"></span>
					<button type="button" class="search-coverflow__btn" data-coverflow-next aria-label="Texte suivant">→</button>
				</div>
				<p class="search-coverflow__hint">Glissez, utilisez la molette ou les flèches · cliquez la carte au centre pour ouvrir le texte</p>
			</div>
			<?php fdnp_pagination( $query ); ?>
		<?php else : ?>
			<div class="empty-state">
				<p class="display display--md">Aucun texte ne correspond à votre recherche.</p>
				<p>Essayez une référence (T.63), un nom d’auteur, un titre ou une année, ou parcourez le <a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">sommaire des lettres</a>.</p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
