<?php
/**
 * Fiche Personnage.
 *
 * @package fdnp
 */
get_header();
while ( have_posts() ) :
	the_post();
	$perso_id = get_the_ID();
	$role     = get_post_meta( $perso_id, '_fdnp_role', true );
	$dates    = get_post_meta( $perso_id, '_fdnp_dates', true );
	$civility = get_post_meta( $perso_id, '_fdnp_title', true );
	$first    = get_post_meta( $perso_id, '_fdnp_first_name', true );
	$last     = get_post_meta( $perso_id, '_fdnp_last_name', true );
	$birth    = get_post_meta( $perso_id, '_fdnp_birth_date', true );
	$death    = get_post_meta( $perso_id, '_fdnp_death_date', true );
	$place    = get_post_meta( $perso_id, '_fdnp_place', true );
	if ( ! $dates && ( $birth || $death ) ) {
		$dates = trim( $birth . ( $death ? '–' . $death : '' ), '–' );
	}
	$group    = get_post_meta( $perso_id, '_fdnp_group', true );
	$color    = get_post_meta( $perso_id, '_fdnp_color', true );
	$color    = $color ? $color : 'paper';
	$photo    = get_post_meta( $perso_id, '_fdnp_photo', true );
	if ( ! $photo && has_post_thumbnail( $perso_id ) ) {
		$photo = get_the_post_thumbnail_url( $perso_id, 'fdnp-portrait' );
	}
	$letter_ids = fdnp_personnage_letter_ids( $perso_id );
	$others   = get_posts(
		array(
			'post_type'      => 'personnage',
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'post__not_in'   => array( $perso_id ),
		)
	);
	$others = array_slice( $others, 0, 4 );
	?>
	<article class="perso-single">
		<header class="perso-hero bg-<?php echo esc_attr( $color ); ?>">
			<div class="shell shell--wide">
				<a class="breadcrumb" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>"><span aria-hidden="true">←</span> Tous les personnages</a>
				<div class="perso-hero__grid">
					<div class="perso-hero__copy">
						<p class="kicker <?php echo in_array( $color, array( 'forest', 'flame' ), true ) ? 'kicker--light' : 'kicker--ink'; ?>" data-reveal><?php echo esc_html( $group ? $group : 'Personnage du recueil' ); ?></p>
						<h1 class="display display--hero" data-split="chars"><?php the_title(); ?></h1>
						<?php if ( $role ) : ?><p class="perso-hero__role" data-reveal><?php echo esc_html( $role ); ?></p><?php endif; ?>
						<?php if ( $dates ) : ?><p class="perso-hero__dates" data-reveal><?php echo esc_html( $dates ); ?></p><?php endif; ?>
						<?php if ( $place ) : ?><p class="perso-hero__place" data-reveal>Pays / lieu : <?php echo esc_html( $place ); ?></p><?php endif; ?>
					</div>
					<figure class="perso-hero__visual" data-reveal>
						<div class="perso-portrait perso-portrait--<?php echo esc_attr( $color ); ?>">
							<?php if ( $photo ) : ?>
								<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" decoding="async">
							<?php else : ?>
								<span aria-hidden="true"><?php echo esc_html( fdnp_initials( get_the_title() ) ); ?></span>
							<?php endif; ?>
						</div>
					</figure>
				</div>
			</div>
		</header>

		<section class="perso-body bg-paper">
			<div class="shell shell--wide">
				<div class="perso-body__grid">
					<aside class="perso-body__aside" data-reveal>
						<p class="kicker">Portrait</p>
						<dl class="perso-body__facts">
							<?php if ( $civility ) : ?><div><dt>Titre</dt><dd><?php echo esc_html( $civility ); ?></dd></div><?php endif; ?>
							<?php if ( $first ) : ?><div><dt>Prénom</dt><dd><?php echo esc_html( $first ); ?></dd></div><?php endif; ?>
							<?php if ( $last ) : ?><div><dt>Nom</dt><dd><?php echo esc_html( $last ); ?></dd></div><?php endif; ?>
							<?php if ( $role ) : ?><div><dt>Fonction</dt><dd><?php echo esc_html( $role ); ?></dd></div><?php endif; ?>
							<?php if ( $birth ) : ?><div><dt>Naissance</dt><dd><?php echo esc_html( $birth ); ?></dd></div><?php endif; ?>
							<?php if ( $death ) : ?><div><dt>Décès</dt><dd><?php echo esc_html( $death ); ?></dd></div><?php endif; ?>
							<?php if ( $place ) : ?><div><dt>Pays / lieu</dt><dd><?php echo esc_html( $place ); ?></dd></div><?php endif; ?>
							<?php if ( $group ) : ?><div><dt>Groupe</dt><dd><?php echo esc_html( $group ); ?></dd></div><?php endif; ?>
							<div><dt>Lettres liées</dt><dd><?php echo esc_html( count( $letter_ids ) ); ?></dd></div>
						</dl>
						<p class="perso-body__meta"><?php echo esc_html( count( $letter_ids ) ); ?> texte<?php echo count( $letter_ids ) > 1 ? 's' : ''; ?> lié<?php echo count( $letter_ids ) > 1 ? 's' : ''; ?> dans le recueil</p>
						<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Retrouver tout le sommaire</a>
					</aside>
					<div class="perso-body__text prose" data-reveal>
						<?php the_content(); ?>
					</div>
				</div>
			</div>
		</section>

		<?php if ( $letter_ids ) : ?>
			<section class="perso-letters bg-sand">
				<div class="shell shell--wide">
					<header class="section-head section-head--split">
						<div>
							<p class="kicker" data-reveal>Textes liés</p>
							<h2 class="display display--lg" data-split="chars">Les lettres qui s’y rattachent.</h2>
						</div>
						<p class="section-head__lead" data-reveal>Chaque notice ouvre le texte du document, sa présentation, ses notes et ses illustrations.</p>
					</header>
					<div class="letter-cards letter-cards--list">
						<?php
						foreach ( $letter_ids as $lid ) :
							$lp = get_post( $lid );
							if ( ! $lp || 'publish' !== $lp->post_status ) {
								continue;
							}
							?>
							<a class="letter-card" href="<?php echo esc_url( get_permalink( $lp ) ); ?>" data-reveal>
								<span class="letter-card__top"><span class="letter-card__ref"><?php echo esc_html( fdnp_ref_label( $lp ) ); ?></span><span class="letter-card__year"><?php echo esc_html( fdnp_letter_year( $lp ) ); ?></span></span>
								<span class="letter-card__title"><?php echo esc_html( get_the_title( $lp ) ); ?></span>
								<span class="letter-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $lp ), 24 ) ); ?></span>
								<span class="letter-card__more">Lire le texte <i aria-hidden="true">→</i></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $others ) : ?>
			<section class="perso-others bg-paper">
				<div class="shell shell--wide">
					<header class="section-head section-head--split">
						<div>
							<p class="kicker" data-reveal>Autres figures</p>
							<h2 class="display display--lg" data-split="chars">Poursuivre les rencontres.</h2>
						</div>
						<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>" data-reveal>Toute la galerie</a>
					</header>
					<div class="persos__grid persos__grid--four">
						<?php foreach ( $others as $other ) : ?>
							<?php fdnp_personnage_card( $other ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
