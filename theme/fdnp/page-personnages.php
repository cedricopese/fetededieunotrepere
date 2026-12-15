<?php
/**
 * Template Name: Personnages
 *
 * @package fdnp
 */
get_header();
$persos = get_posts(
	array(
		'post_type'      => 'personnage',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);
$groups = array();
foreach ( $persos as $perso ) {
	$group = get_post_meta( $perso->ID, '_fdnp_group', true );
	$group = $group ? $group : 'Autres figures';
	$groups[ $group ][] = $perso;
}
$group_order = array( 'Théologiens & écrivains', 'Évêques & responsables', 'Religieuses & religieux', 'Laïcs & témoins' );
$ordered_keys = array();
foreach ( $group_order as $gk ) {
	if ( isset( $groups[ $gk ] ) ) {
		$ordered_keys[] = $gk;
	}
}
foreach ( array_keys( $groups ) as $gk ) {
	if ( ! in_array( $gk, $ordered_keys, true ) ) {
		$ordered_keys[] = $gk;
	}
}
?>
<header class="page-head page-head--persos">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Personnages</p>
		<h1 class="display display--hero" data-split="chars">Celles et ceux qui ont porté la demande.</h1>
		<div class="page-head__row">
			<p class="lead" data-reveal>Théologiens, évêques, religieuses, laïcs, papes : derrière chaque lettre, une voix, un itinéraire, une conviction. Parcourez les fiches et retrouvez les textes qui s’y rattachent.</p>
			<div class="page-head__count" data-reveal><strong><?php echo esc_html( count( $persos ) ); ?></strong><span>figures présentées</span></div>
		</div>
	</div>
</header>

<section class="persos bg-paper">
	<div class="shell shell--wide">
		<div class="persos__toolbar" data-reveal>
			<div class="persos__filters" role="tablist" aria-label="Filtrer les personnages par famille">
				<button type="button" class="filter-btn is-active" data-filter="all" aria-pressed="true">Tous <span><?php echo esc_html( count( $persos ) ); ?></span></button>
				<?php foreach ( $ordered_keys as $gk ) : ?>
					<button type="button" class="filter-btn" data-filter="<?php echo esc_attr( sanitize_title( $gk ) ); ?>" aria-pressed="false"><?php echo esc_html( $gk ); ?> <span><?php echo esc_html( count( $groups[ $gk ] ) ); ?></span></button>
				<?php endforeach; ?>
			</div>
			<p class="persos__hint">Chaque fiche est cliquable et renvoie vers les textes du recueil.</p>
		</div>

		<?php foreach ( $ordered_keys as $gk ) : ?>
			<div class="persos__group" data-group="<?php echo esc_attr( sanitize_title( $gk ) ); ?>">
				<header class="persos__group-head" data-reveal>
					<h2 class="display display--lg"><?php echo esc_html( $gk ); ?></h2>
					<span><?php echo esc_html( count( $groups[ $gk ] ) ); ?> figure<?php echo count( $groups[ $gk ] ) > 1 ? 's' : ''; ?></span>
				</header>
				<div class="persos__grid">
					<?php foreach ( $groups[ $gk ] as $perso ) : ?>
						<?php fdnp_personnage_card( $perso ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( empty( $persos ) ) : ?>
			<div class="empty-state"><p class="display display--md">Les fiches Personnages seront installées à l’activation du thème.</p></div>
		<?php endif; ?>
	</div>
</section>

<section class="page-cta bg-forest">
	<div class="shell shell--wide">
		<div class="page-cta__inner">
			<div>
				<p class="kicker kicker--light" data-reveal>Lire leurs lettres</p>
				<h2 class="display display--lg" data-split="chars">Chaque figure renvoie à des textes du recueil.</h2>
			</div>
			<div class="page-cta__actions" data-reveal>
				<a class="btn btn--paper" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>"><span>Ouvrir le sommaire</span><span class="btn__icon" aria-hidden="true">→</span></a>
				<a class="btn btn--ghost-light" href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>"><span>Comprendre le projet</span><span class="btn__icon" aria-hidden="true">↗</span></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
