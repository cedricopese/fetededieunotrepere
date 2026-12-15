<?php
/**
 * En-tête FDNP.
 *
 * @package fdnp
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<noscript><style>.page-veil{display:none!important}.chrono{height:auto!important}.chrono__stage{position:relative!important;height:auto!important}.chrono__track{display:block!important;transform:none!important}.chrono__step{position:relative!important;opacity:1!important;margin-bottom:40px}.chrono__progress{display:none!important}</style></noscript>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Aller au contenu</a>

<!-- Barre de défilement personnalisée -->
<div class="fdnp-scrollbar" aria-hidden="true"><span class="fdnp-scrollbar__thumb"></span></div>

<!-- Voile de transition entre les pages -->
<div class="page-veil" aria-hidden="true"><span class="page-veil__mark"><i class="page-veil__bar page-veil__bar--v"></i><i class="page-veil__bar page-veil__bar--h"></i></span></div>

<header class="site-head" id="site-head">
	<div class="site-head__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — Accueil' ); ?>">
			<span class="brand__cross"><?php fdnp_cross(); ?></span>
			<span class="brand__name">Fête de Dieu <em>Notre Père</em></span>
		</a>
		<p class="site-head__note">Recueil documentaire <span>·</span> Vol. II</p>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-menu">
			<span class="menu-toggle__label" data-open="Menu" data-close="Fermer"><span class="menu-toggle__label-in">Menu</span></span>
			<span class="menu-toggle__icon" aria-hidden="true"><i></i><i></i></span>
		</button>
	</div>
</header>

<!-- Menu plein écran -->
<div class="site-menu" id="site-menu" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Navigation principale">
	<div class="site-menu__bg" aria-hidden="true"></div>
	<div class="site-menu__inner">
		<nav class="site-menu__nav" aria-label="Navigation principale">
			<ol class="site-menu__list">
				<?php foreach ( fdnp_get_nav_items() as $i => $item ) : ?>
					<li class="site-menu__item">
						<a class="site-menu__link" href="<?php echo esc_url( $item['url'] ); ?>">
							<span class="site-menu__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<span class="site-menu__label"><?php echo esc_html( $item['label'] ); ?></span>
							<span class="site-menu__arrow" aria-hidden="true">→</span>
						</a>
						<?php if ( ! empty( $item['desc'] ) ) : ?><p class="site-menu__desc"><?php echo esc_html( $item['desc'] ); ?></p><?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<aside class="site-menu__aside">
			<span class="site-menu__vrule" aria-hidden="true"></span>
			<div class="site-menu__mark" aria-hidden="true"><?php fdnp_cross( 'cross cross--menu' ); ?></div>
			<p class="site-menu__quote">«&nbsp;Courage et en avant&nbsp;!&nbsp;»</p>
			<p class="site-menu__cite">Mgr Felipe Arizmendi — T.77, 2024</p>
			<form class="search-line search-line--menu" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="menu-search">Rechercher dans le recueil</label>
				<input id="menu-search" type="search" name="s" placeholder="Rechercher un texte, un auteur, une année…" value="<?php echo esc_attr( get_search_query() ); ?>">
				<input type="hidden" name="post_type" value="post">
				<button type="submit" aria-label="Rechercher">→</button>
			</form>
			<div class="site-menu__parts">
				<?php foreach ( fdnp_get_parts() as $part ) : ?>
					<a href="<?php echo esc_url( $part['link'] ); ?>"><span><?php echo esc_html( $part['numeral'] ); ?></span> <?php echo esc_html( 'intro' === $part['type'] ? 'Introduction' : $part['short'] ); ?></a>
				<?php endforeach; ?>
			</div>
		</aside>
	</div>
</div>

<?php if ( is_singular( 'post' ) ) : ?>
<div class="reading-progress" aria-hidden="true"><i data-reading-bar></i></div>
<?php endif; ?>

<div class="fdnp-rolly-app" id="main">
	<div class="fdnp-rolly-scene" data-scene data-speed="1">
