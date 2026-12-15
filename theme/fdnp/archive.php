<?php
/**
 * Archives (catégories, années, parties, chapitres, étiquettes, dates).
 *
 * @package fdnp
 */
get_header();
$term       = get_queried_object();
$is_year    = $term instanceof WP_Term && fdnp_is_year_term( $term );
$is_cat     = $term instanceof WP_Term && 'category' === $term->taxonomy;
$kicker     = 'Archives';
$title      = get_the_archive_title();
$desc       = get_the_archive_description();
$query      = $GLOBALS['wp_query'];
$ordered    = false;

if ( $is_cat ) {
	$kicker = 'Classement du recueil';
	$title  = $term->name;
	$desc   = $term->description;
	if ( $is_year ) {
		$kicker = 'Par année';
		$title  = 'Lettres de ' . $term->name;
		$desc   = $term->description;
	}
	$ids = fdnp_ordered_ids_for_category( $term->slug );
	if ( ! empty( $ids ) ) {
		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$query = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => 12,
				'paged'          => $paged,
			)
		);
		$ordered = true;
	}
}
?>
<header class="page-head page-head--archive">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal><?php echo esc_html( $kicker ); ?></p>
		<h1 class="display display--hero" data-split="chars"><?php echo esc_html( wp_strip_all_tags( $title ) ); ?></h1>
		<div class="page-head__row">
			<div class="lead" data-reveal><?php echo wp_kses_post( $desc ); ?></div>
			<p class="page-head__back" data-reveal><a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">← Tout le sommaire</a></p>
		</div>
		<?php if ( $is_year ) : ?>
			<nav class="archive-years" aria-label="Autres années" data-reveal>
				<?php foreach ( fdnp_get_years() as $y => $yd ) : ?>
					<a class="archive-years__item<?php echo (int) $y === (int) $term->name ? ' is-current' : ''; ?>" href="<?php echo esc_url( $yd['link'] ); ?>"><?php echo esc_html( $y ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</div>
</header>

<section class="archive-body bg-paper">
	<div class="shell shell--wide">
		<div class="archive-body__top">
			<p class="kicker"><?php echo esc_html( (int) $query->found_posts ); ?> texte<?php echo (int) $query->found_posts > 1 ? 's' : ''; ?></p>
			<p class="archive-body__count">Page <?php echo esc_html( max( 1, (int) get_query_var( 'paged' ) ) ); ?> / <?php echo esc_html( max( 1, (int) $query->max_num_pages ) ); ?></p>
		</div>
		<?php if ( $query->have_posts() ) : ?>
			<div class="letter-cards">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					?>
					<a class="letter-card" href="<?php the_permalink(); ?>" data-reveal>
						<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( get_post() ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( get_post() ) ); ?></span></span>
						<span class="letter-card__title"><?php the_title(); ?></span>
						<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></span>
						<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
					</a>
				<?php endwhile; ?>
			</div>
			<?php fdnp_pagination( $query ); ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="empty-state"><p class="display display--md">Aucun texte dans cette archive pour le moment.</p></div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
