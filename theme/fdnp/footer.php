<?php
/**
 * Pied de page FDNP.
 *
 * @package fdnp
 */
$fdnp_status = isset( $_GET['fdnp_newsletter'] ) ? sanitize_key( wp_unslash( $_GET['fdnp_newsletter'] ) ) : '';
$fdnp_share_url  = rawurlencode( fdnp_current_url() );
$fdnp_share_text = rawurlencode( 'Fête de Dieu Notre Père — recueil de lettres' );
?>
<?php if ( ! is_front_page() ) : ?></div><!-- /.site-content --><?php endif; ?>

<footer class="site-foot" id="footer">
	<div class="site-foot__marquee" aria-hidden="true">
		<div class="site-foot__marquee-track">
			<span>Fêter notre Père</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>Semer la joie</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>74 lettres &amp; documents</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i>
			<span>Fêter notre Père</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>Semer la joie</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>74 lettres &amp; documents</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i>
		</div>
	</div>

	<div class="site-foot__inner">
		<div class="site-foot__brand">
			<a class="brand brand--foot" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="brand__cross"><?php fdnp_cross(); ?></span>
				<span class="brand__name">Fête de Dieu <em>Notre Père</em></span>
			</a>
			<p class="site-foot__statement">Un recueil de lettres et de documents rassemblés par Michel Corteville, mis librement à la disposition de tous pour redécouvrir la demande d’une fête en l’honneur de Dieu le Père.</p>
			<p class="site-foot__edition">Volume II · <em>Fêter notre Père et semer la joie</em><br>Textes reproduits d’après le recueil. Illustrations issues de l’ouvrage.</p>
		</div>

		<nav class="site-foot__nav" aria-label="Navigation pied de page">
			<h2 class="site-foot__title">Explorer</h2>
			<ul>
				<li><a class="text-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">Accueil</a></li>
				<li><a class="text-link" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Sommaire des lettres</a></li>
				<li><a class="text-link" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>">Personnages</a></li>
				<li><a class="text-link" href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>">À propos &amp; chronologie</a></li>
				<li><a class="text-link" href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>">Questions fréquentes</a></li>
			</ul>
		</nav>

		<div class="site-foot__social">
			<h2 class="site-foot__title">Réseaux &amp; partage</h2>
			<p class="site-foot__small">Faites circuler ces lettres autour de vous.</p>
			<div class="share-row">
				<a class="share-btn" href="mailto:?subject=<?php echo esc_attr( $fdnp_share_text ); ?>&amp;body=<?php echo esc_attr( rawurlencode( 'À découvrir : ' ) . $fdnp_share_url ); ?>" aria-label="Partager par e-mail"><?php echo fdnp_icon( 'mail' ); // phpcs:ignore ?><span>E-mail</span></a>
				<a class="share-btn" href="https://wa.me/?text=<?php echo esc_attr( $fdnp_share_text . '%20' . $fdnp_share_url ); ?>" target="_blank" rel="noopener" aria-label="Partager sur WhatsApp"><?php echo fdnp_icon( 'whatsapp' ); // phpcs:ignore ?><span>WhatsApp</span></a>
				<a class="share-btn" href="https://twitter.com/intent/tweet?text=<?php echo esc_attr( $fdnp_share_text ); ?>&amp;url=<?php echo esc_attr( $fdnp_share_url ); ?>" target="_blank" rel="noopener" aria-label="Partager sur X"><?php echo fdnp_icon( 'x' ); // phpcs:ignore ?><span>X</span></a>
				<button class="share-btn js-copy-link" type="button" aria-label="Copier le lien de la page"><?php echo fdnp_icon( 'link' ); // phpcs:ignore ?><span class="js-copy-label">Copier le lien</span></button>
				<a class="share-btn" href="https://github.com/cedricopese/fetededieunotrepere" target="_blank" rel="noopener"><?php echo fdnp_icon( 'github' ); // phpcs:ignore ?><span>GitHub</span></a>
			</div>
			<p class="site-foot__social-note">Site documentaire indépendant, sans lien officiel avec le Saint-Siège ou une institution ecclésiale.</p>
		</div>
	</div>

	<div class="site-foot__newsletter" id="footer-newsletter">
		<div class="site-foot__newsletter-head">
			<p class="site-foot__kicker">Lettre d’information</p>
			<h2>Recevez les nouvelles du recueil.</h2>
			<p>Nouvelles publications, mises en ligne et repères de lecture — avec sobriété, jamais plus d’un message par trimestre.</p>
		</div>
		<form class="newsletter-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="fdnp_newsletter">
			<label class="screen-reader-text" for="newsletter-email">Votre adresse e-mail</label>
			<input id="newsletter-email" type="email" name="email" placeholder="prenom@exemple.fr" required autocomplete="email">
			<button class="btn btn--newsletter" type="submit"><span>Je m’inscris</span><span class="btn__icon" aria-hidden="true">→</span></button>
		</form>
		<?php if ( 'ok' === $fdnp_status ) : ?>
			<p class="newsletter-note newsletter-note--ok" role="status">Merci, votre adresse est bien enregistrée.</p>
		<?php elseif ( 'error' === $fdnp_status ) : ?>
			<p class="newsletter-note newsletter-note--error" role="status">L’adresse saisie ne semble pas valide. Merci de réessayer.</p>
		<?php else : ?>
			<p class="newsletter-note">Désinscription possible à tout moment. Aucune donnée n’est cédée à des tiers.</p>
		<?php endif; ?>
	</div>

	<div class="site-foot__bottom">
		<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Fête de Dieu Notre Père — Recueil documentaire mis à disposition de tous.</p>
		<p><a href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>">Questions fréquentes</a> <span>·</span> <a href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>">Sources &amp; indépendance</a></p>
	</div>
</footer>
<?php if ( is_front_page() ) : ?></div><!-- /.fdnp-rolly-scene --></div><!-- /.fdnp-rolly-app --><?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
