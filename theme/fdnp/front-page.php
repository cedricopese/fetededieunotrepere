<?php
/**
 * Accueil FDNP.
 *
 * @package fdnp
 */
get_header();
$by_ref   = fdnp_letters_by_ref();
$parts    = fdnp_get_parts();
$featured = array( 'T.1a', 'T.36', 'T.63', 'T.77' );
$icon_url = get_template_directory_uri() . '/assets/images/icone-deus-abba.jpg';
?>

<section class="hero" aria-labelledby="hero-title">
	<div class="hero__paper" aria-hidden="true"></div>
	<canvas class="hero__rays" aria-hidden="true"></canvas>
	<div class="hero__grid">
		<div class="hero__copy">
			<p class="kicker" data-reveal>Recueil de lettres &amp; de documents <span>1932—2024</span></p>
			<h1 class="hero__title display" id="hero-title" data-split="chars">Fêter Dieu<br><em>notre Père,</em><br>semer la joie.</h1>
			<p class="hero__lead" data-reveal><?php echo fdnp_link_personnages( '74 lettres et documents, rassemblés par Michel Corteville, qui retracent la demande d’une fête liturgique en l’honneur de Dieu le Père. Un patrimoine à lire, à étudier et à partager librement.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<div class="hero__actions" data-reveal>
				<a class="btn btn--solid" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>"><span>Explorer le sommaire</span><span class="btn__icon" aria-hidden="true">→</span></a>
				<a class="btn btn--line" href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>"><span>Découvrir le projet</span><span class="btn__icon" aria-hidden="true">↗</span></a>
			</div>
			<div class="hero__foot" data-reveal>
				<p class="hero__edition">Volume II — <em>Fêter notre Père et semer la joie</em></p>
				<a class="scroll-cue" href="#manifeste" aria-label="Faire défiler vers le manifeste">
					<span class="scroll-cue__label">Défiler</span>
					<span class="scroll-cue__line" aria-hidden="true"><i></i></span>
				</a>
			</div>
		</div>

		<figure class="hero__visual" data-reveal>
			<div class="hero__block" aria-hidden="true"></div>
			<div class="hero__frame" data-icon-3d>
				<img class="hero__icon" src="<?php echo esc_url( $icon_url ); ?>" width="400" height="588" alt="Icône de Dieu le Père bénissant, portant la légende « Deus Abba, Omnipotens Pater »." fetchpriority="high" decoding="async">
			</div>
			<figcaption class="hero__caption">
				<span class="hero__ref">T.1a · 1932</span>
				<span><em>Deus Abba, Omnipotens Pater</em> — icône reproduite dans le recueil.</span>
			</figcaption>
			<p class="hero__vertical" aria-hidden="true">Lettres · Évêques · Théologiens · Témoins</p>
		</figure>
	</div>
</section>

<section class="manifeste bg-paper" id="manifeste">
	<div class="shell">
		<div class="manifeste__grid">
			<div class="manifeste__aside" data-reveal>
				<p class="kicker">Le recueil</p>
				<p class="manifeste__dropcap" aria-hidden="true">D</p>
				<p class="manifeste__aside-note">Un dossier de lettres, ouvert à tous.</p>
			</div>
			<div class="manifeste__body">
				<h2 class="display display--xl" data-split="chars">Depuis les années 1930, des voix demandent une fête pour le Père.</h2>
				<div class="manifeste__cols">
					<p class="lead" data-reveal>Des fidèles, des religieuses, des prêtres, des évêques et des théologiens ont écrit à Rome pour qu’une place propre soit faite à Dieu le Père dans le calendrier liturgique.</p>
					<div data-reveal>
						<p>Le recueil rassemble ces voix, leurs arguments, les réponses et les études auxquelles elles ont donné lieu. Chaque document est reproduit avec sa présentation, ses notes et ses illustrations.</p>
						<p>Un accès libre, sans inscription : de quoi lire, étudier, citer et transmettre.</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="chiffres bg-forest" aria-label="Le recueil en chiffres">
	<div class="shell shell--wide">
		<div class="chiffres__top">
			<p class="kicker kicker--light" data-reveal>Le recueil en chiffres</p>
			<p class="chiffres__note" data-reveal>Un patrimoine documentaire, de 1932 à 2024.</p>
		</div>
		<div class="chiffres__grid">
			<div class="chiffre" data-reveal><span class="chiffre__num" data-count="74">74</span><span class="chiffre__label">lettres &amp; documents</span></div>
			<div class="chiffre" data-reveal><span class="chiffre__num" data-count="15">15</span><span class="chiffre__label">chapitres</span></div>
			<div class="chiffre" data-reveal><span class="chiffre__num" data-count="3">3</span><span class="chiffre__label">parties</span></div>
			<div class="chiffre chiffre--range" data-reveal><span class="chiffre__num">1932<br><i>—</i>2024</span><span class="chiffre__label">période couverte</span></div>
		</div>
	</div>
</section>

<section class="parties bg-sand" id="explorer">
	<div class="shell shell--wide">
		<header class="section-head">
			<p class="kicker" data-reveal>Explorer</p>
			<h2 class="display display--xl" data-split="chars">Trois parties, un même élan.</h2>
			<p class="section-head__lead" data-reveal>Le classement suit celui de l’ouvrage : des suppliques envoyées à Rome aux paroles d’évêques, d’écrivains et de théologiens.</p>
		</header>
	</div>
	<div class="parties__slider splide" id="parts-slider">
		<div class="splide__track">
			<ul class="splide__list">
				<?php foreach ( $parts as $part ) : ?>
					<li class="splide__slide">
						<a class="part-slide part-slide--<?php echo esc_attr( $part['color'] ); ?>" href="<?php echo esc_url( $part['link'] ); ?>">
							<span class="part-slide__num" aria-hidden="true"><?php echo esc_html( $part['numeral'] ); ?></span>
							<span class="part-slide__body">
								<span class="part-slide__eyebrow"><?php echo esc_html( 'intro' === $part['type'] ? 'Introduction' : $part['label'] ); ?> · <?php echo esc_html( $part['count'] ); ?> textes</span>
								<span class="part-slide__title"><?php echo esc_html( $part['type'] === 'intro' ? 'Un homme et six femmes au secours du monde' : $part['short'] ); ?></span>
								<span class="part-slide__desc"><?php echo esc_html( $part['description'] ); ?></span>
							</span>
							<span class="part-slide__cta">Parcourir <i aria-hidden="true">→</i></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>

<section class="commencer bg-paper" id="pour-commencer">
	<div class="shell">
		<header class="section-head section-head--split">
			<div>
				<p class="kicker" data-reveal>Pour commencer</p>
				<h2 class="display display--xl" data-split="chars">Quatre textes pour entrer.</h2>
			</div>
			<p class="section-head__lead" data-reveal>Un message fondateur, une supplique, une homélie et un échange contemporain : quatre portes d’entrée parmi les 74 pièces du recueil.</p>
		</header>
		<div class="doc-list">
			<?php
			$i = 0;
			foreach ( $featured as $ref ) :
				if ( ! isset( $by_ref[ $ref ] ) ) {
					continue;
				}
				$post = $by_ref[ $ref ];
				$i++;
				$year = fdnp_letter_year( $post );
				?>
				<a class="doc-row" href="<?php echo esc_url( get_permalink( $post ) ); ?>" data-reveal>
					<span class="doc-row__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) ); ?></span>
					<span class="doc-row__ref"><?php echo esc_html( fdnp_ref_label( $post ) ); ?> <i>·</i> <?php echo esc_html( $year ); ?></span>
					<span class="doc-row__title"><?php echo esc_html( get_the_title( $post ) ); ?></span>
					<span class="doc-row__excerpt"><?php echo esc_html( get_the_excerpt( $post ) ); ?></span>
					<span class="doc-row__arrow" aria-hidden="true">→</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="mission bg-flame" aria-label="Citation">
	<div class="shell shell--wide">
		<div class="mission__grid">
			<div class="mission__quote" data-reveal>
				<blockquote>«&nbsp;Courage et en<br>avant&nbsp;!&nbsp;»</blockquote>
				<p class="mission__cite"><?php echo fdnp_link_personnages( 'Mgr Felipe Arizmendi — échange avec Michel Corteville, 29 novembre 2024' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			</div>
			<div class="mission__side" data-reveal>
				<p class="mission__text">Ce recueil est mis gratuitement à la disposition de tous : croyants, chercheurs, pasteurs, curieux. Que ces lettres soient lues, étudiées et transmises.</p>
				<div class="mission__actions">
					<a class="btn btn--paper" href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>"><span>À propos du recueil</span><span class="btn__icon" aria-hidden="true">→</span></a>
					<a class="btn btn--ghost-light" href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>"><span>Questions fréquentes</span><span class="btn__icon" aria-hidden="true">↗</span></a>
					<a class="btn btn--ghost-light" href="<?php echo esc_url( fdnp_recueil_pdf_url() ); ?>" download="Fete-de-Dieu-Notre-Pere-Recueil.pdf" target="_blank" rel="noopener"><span>Télécharger le recueil</span><span class="btn__icon" aria-hidden="true">↓</span></a>
				</div>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
