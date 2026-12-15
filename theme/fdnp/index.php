<?php
/**
 * Liste de secours des textes.
 *
 * @package fdnp
 */
get_header();
?>
<header class="page-head">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Le recueil</p>
		<h1 class="display display--hero" data-split="chars"><?php echo is_home() ? 'Toutes les lettres' : esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<div class="page-head__row">
			<p class="lead" data-reveal>Parcourez les lettres et documents publiés dans le recueil.</p>
			<p class="page-head__back" data-reveal><a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Sommaire par partie et par année →</a></p>
		</div>
	</div>
</header>
<section class="archive-body bg-paper">
	<div class="shell shell--wide">
		<?php if ( have_posts() ) : ?>
			<div class="letter-cards">
				<?php while ( have_posts() ) : the_post(); ?>
					<a class="letter-card" href="<?php the_permalink(); ?>" data-reveal>
						<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( get_post() ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( get_post() ) ); ?></span></span>
						<span class="letter-card__title"><?php the_title(); ?></span>
						<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></span>
						<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
					</a>
				<?php endwhile; ?>
			</div>
			<?php fdnp_pagination( $GLOBALS['wp_query'] ); ?>
		<?php else : ?>
			<div class="empty-state"><p class="display display--md">Aucun texte pour le moment.</p></div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
