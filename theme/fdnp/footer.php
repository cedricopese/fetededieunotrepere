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
<footer class="site-foot" id="footer">
	<div class="site-foot__marquee" aria-hidden="true">
		<div class="site-foot__marquee-track" data-marquee>
			<div class="site-foot__marquee-group" data-marquee-group>
				<span>Fêter notre Père</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>Semer la joie</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i><span>74 lettres &amp; documents</span><i><?php fdnp_cross( 'cross cross--inline' ); ?></i>
			</div>
		</div>
	</div>

	<div class="site-foot__inner">
		<div class="site-foot__brand">
			<a class="brand brand--foot" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="brand__cross"><?php fdnp_cross(); ?></span>
				<span class="brand__name">Fête de Dieu <em>Notre Père</em></span>
			</a>
			<p class="site-foot__statement"><?php echo fdnp_link_personnages( 'Un recueil de lettres et de documents rassemblés par le père Michel Corteville, mis librement à la disposition de tous pour redécouvrir la demande d’une fête en l’honneur de Dieu le Père.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<p class="site-foot__edition">Volume II · <em>Fêter notre Père et semer la joie</em><br>Textes reproduits d’après le recueil. Illustrations issues de l’ouvrage.</p>
			<div class="site-foot__download">
				<a class="btn btn--foot-download" href="<?php echo esc_url( fdnp_recueil_pdf_url() ); ?>" download="Fete-de-Dieu-Notre-Pere-Recueil.pdf" target="_blank" rel="noopener"><span>Télécharger le recueil</span><span class="btn__icon" aria-hidden="true">↓</span></a>
				<p class="site-foot__download-note">Édition intégrale · PDF · 4,9 Mo</p>
			</div>
			<p class="site-foot__independence">Site documentaire indépendant, sans lien officiel avec le Saint-Siège ou une institution ecclésiale.</p>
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
				<a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo esc_attr( $fdnp_share_url ); ?>" target="_blank" rel="noopener" aria-label="Partager sur Facebook"><?php echo fdnp_icon( 'facebook' ); // phpcs:ignore ?><span>Facebook</span></a>
			</div>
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
		<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Fête de Dieu Notre Père</p>
		<p class="site-foot__legal"><a href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>">Questions fréquentes</a> <span>·</span> <a href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>">Sources &amp; indépendance</a> <span>·</span> <a href="<?php echo esc_url( fdnp_page_url( 'mentions-legales' ) ); ?>">Mentions légales</a> <span>·</span> <a href="<?php echo esc_url( fdnp_page_url( 'politique-de-confidentialite' ) ); ?>">Politique de confidentialité</a></p>
	</div>
</footer>
</div><!-- /.fdnp-rolly-scene -->
</div><!-- /.fdnp-rolly-app -->

<?php if ( is_singular( 'post' ) ) : ?>
	<?php $fdnp_arrows = fdnp_letter_nav_meta( get_queried_object_id() ); ?>
	<div class="letter-arrows" data-letter-arrows aria-label="Navigation entre les lettres">
		<a class="letter-arrows__btn letter-arrows__btn--prev<?php echo $fdnp_arrows['prev'] ? '' : ' is-disabled'; ?>" href="<?php echo esc_url( $fdnp_arrows['prev'] ? $fdnp_arrows['prev']['url'] : '#' ); ?>" data-letter-prev aria-label="<?php echo esc_attr( $fdnp_arrows['prev'] ? 'Lettre précédente : ' . $fdnp_arrows['prev']['title'] : 'Aucune lettre précédente' ); ?>"<?php echo $fdnp_arrows['prev'] ? '' : ' aria-disabled="true"'; ?>>
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4 7 12l8 8"/></svg>
		</a>
		<a class="letter-arrows__btn letter-arrows__btn--next<?php echo $fdnp_arrows['next'] ? '' : ' is-disabled'; ?>" href="<?php echo esc_url( $fdnp_arrows['next'] ? $fdnp_arrows['next']['url'] : '#' ); ?>" data-letter-next aria-label="<?php echo esc_attr( $fdnp_arrows['next'] ? 'Lettre suivante : ' . $fdnp_arrows['next']['title'] : 'Aucune lettre suivante' ); ?>"<?php echo $fdnp_arrows['next'] ? '' : ' aria-disabled="true"'; ?>>
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 4 8 8-8 8"/></svg>
		</a>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
