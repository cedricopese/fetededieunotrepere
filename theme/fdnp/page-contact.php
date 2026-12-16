<?php
/**
 * Template Name: Contact
 *
 * @package fdnp
 */
get_header();

$fdnp_status = isset( $_GET['fdnp_contact'] ) ? sanitize_key( wp_unslash( $_GET['fdnp_contact'] ) ) : '';
$fdnp_reason = isset( $_GET['fdnp_reason'] ) ? sanitize_key( wp_unslash( $_GET['fdnp_reason'] ) ) : '';
$fdnp_email  = 'contact@fetededieunotrepere.fr';

$fdnp_status_class   = '';
$fdnp_status_message = '';
if ( 'ok' === $fdnp_status ) {
	$fdnp_status_class   = 'contact-status--ok';
	$fdnp_status_message = 'Merci, votre message a bien été envoyé. Nous vous répondrons par e-mail dès que possible.';
} elseif ( 'error' === $fdnp_status ) {
	$fdnp_status_class = 'contact-status--error';
	if ( 'email' === $fdnp_reason ) {
		$fdnp_status_message = 'L’adresse e-mail saisie ne semble pas valide. Merci de la vérifier puis de réessayer.';
	} elseif ( 'wait' === $fdnp_reason ) {
		$fdnp_status_message = 'Merci de patienter quelques instants avant d’envoyer un nouveau message.';
	} elseif ( 'send' === $fdnp_reason ) {
		$fdnp_status_message = 'L’envoi n’a pas abouti. Vous pouvez réessayer ou écrire directement à ' . $fdnp_email . '.';
	} else {
		$fdnp_status_message = 'Merci de remplir tous les champs obligatoires et d’accepter l’utilisation de vos données pour envoyer votre message.';
	}
}
?>
<header class="page-head page-head--contact">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Contact</p>
		<h1 class="display display--hero" data-split="chars">Une question, une remarque, un projet&nbsp;?</h1>
		<div class="page-head__row">
			<p class="lead" data-reveal>Pour toute demande concernant le recueil, les documents, une correction ou une reproduction, écrivez-nous à l’aide du formulaire ci-dessous. Vous pouvez aussi nous joindre directement à <a href="mailto:<?php echo esc_attr( $fdnp_email ); ?>"><?php echo esc_html( $fdnp_email ); ?></a>.</p>
		</div>
	</div>
</header>

<section class="contact bg-paper" id="contact-form">
	<div class="shell shell--wide contact__layout">
		<aside class="contact__aside" data-reveal>
			<p class="kicker">Écrire au site</p>
			<h2 class="display display--lg">Un dialogue simple et direct.</h2>
			<p class="contact__text">Les messages sont lus avec attention par l’équipe du site. Merci d’indiquer un objet clair et de préciser, le cas échéant, la référence du document concerné (par exemple T.63) afin de faciliter la réponse.</p>

			<div class="contact__card">
				<p class="contact__label">Adresse de contact</p>
				<p><a href="mailto:<?php echo esc_attr( $fdnp_email ); ?>"><?php echo esc_html( $fdnp_email ); ?></a></p>
				<p class="contact__small">Vous pouvez également nous écrire directement par e-mail.</p>
			</div>

			<p class="contact__links">Avant d’écrire, vous trouverez peut-être votre réponse dans les <a href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>">questions fréquentes</a>, le <a href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">sommaire des lettres</a> ou la page <a href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>">À propos</a>.</p>

			<div class="notice-box contact__notice">
				<p><strong>Vos données.</strong> Les informations saisies servent uniquement à répondre à votre message et ne sont ni cédées ni utilisées à des fins commerciales. Consultez la <a href="<?php echo esc_url( fdnp_page_url( 'politique-de-confidentialite' ) ); ?>">politique de confidentialité</a>.</p>
			</div>
		</aside>

		<div class="contact__form-wrap" data-reveal>
			<?php if ( $fdnp_status_message ) : ?>
				<p id="contact-status" class="contact-status <?php echo esc_attr( $fdnp_status_class ); ?>" role="status"><?php echo esc_html( $fdnp_status_message ); ?></p>
			<?php endif; ?>

			<form class="contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="fdnp_contact">
				<?php wp_nonce_field( 'fdnp_contact', 'fdnp_contact_nonce' ); ?>

				<div class="contact-form__row">
					<div class="contact-form__field">
						<label for="contact-name">Nom et prénom <span aria-hidden="true">*</span></label>
						<input id="contact-name" name="name" type="text" required maxlength="120" autocomplete="name" placeholder="Votre nom">
					</div>
					<div class="contact-form__field">
						<label for="contact-email">Adresse e-mail <span aria-hidden="true">*</span></label>
						<input id="contact-email" name="email" type="email" required maxlength="190" autocomplete="email" inputmode="email" placeholder="prenom@exemple.fr">
					</div>
				</div>

				<div class="contact-form__field">
					<label for="contact-subject">Objet <span aria-hidden="true">*</span></label>
					<input id="contact-subject" name="subject" type="text" required maxlength="160" placeholder="Question sur le recueil, un document, une correction…">
				</div>

				<div class="contact-form__field">
					<label for="contact-message">Message <span aria-hidden="true">*</span></label>
					<textarea id="contact-message" name="message" rows="7" required maxlength="5000" placeholder="Écrivez votre message ici…"></textarea>
				</div>

				<div class="contact-form__hp" aria-hidden="true">
					<label for="contact-website">Site web</label>
					<input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
				</div>

				<div class="contact-form__consent">
					<input id="contact-consent" name="consent" type="checkbox" value="1" required>
					<label for="contact-consent">J’accepte que mon nom, mon adresse e-mail et mon message soient utilisés pour répondre à ma demande. <a href="<?php echo esc_url( fdnp_page_url( 'politique-de-confidentialite' ) ); ?>">Politique de confidentialité</a>.</label>
				</div>

				<div class="contact-form__actions">
					<button class="btn btn--ink" type="submit"><span>Envoyer le message</span><span class="btn__icon" aria-hidden="true">→</span></button>
					<p class="contact-form__note">Champs obligatoires · réponse par e-mail</p>
				</div>
			</form>
		</div>
	</div>
</section>

<?php
get_footer();
