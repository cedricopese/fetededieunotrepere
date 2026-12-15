<?php
/**
 * Page 404.
 *
 * @package fdnp
 */
get_header();
?>
<section class="error-page bg-flame">
	<div class="shell shell--wide">
		<p class="error-page__code" aria-hidden="true" data-reveal>404</p>
		<p class="kicker kicker--light" data-reveal>Page introuvable</p>
		<h1 class="display display--hero" data-split="chars">Cette page n’existe pas ou a été déplacée.</h1>
		<p class="lead" data-reveal>Le recueil reste à portée de main&nbsp;: explorez le sommaire des lettres, recherchez un texte ou revenez à l’accueil.</p>
		<div class="error-page__actions" data-reveal>
			<a class="btn btn--paper" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>"><span>Sommaire des lettres</span><span class="btn__icon" aria-hidden="true">→</span></a>
			<a class="btn btn--ghost-light" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span>Retour à l’accueil</span><span class="btn__icon" aria-hidden="true">↗</span></a>
		</div>
		<div class="error-page__search" data-reveal><?php get_search_form(); ?></div>
	</div>
</section>
<?php
get_footer();
