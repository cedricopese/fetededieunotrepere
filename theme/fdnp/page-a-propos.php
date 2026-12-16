<?php
/**
 * Template Name: À propos
 *
 * @package fdnp
 */
get_header();
$steps = array(
	array( 'year' => '1932', 'span' => '1932–1933', 'title' => 'Le « Message » du Père', 'text' => 'Les premiers cahiers du message reçu par Mère Eugenia Ravasio (T.1a) et la nouvelle demande de la fête du Père, le 28 mars 1933 (T.1b), ouvrent le dossier.' ),
	array( 'year' => '1934', 'span' => '1934–1943', 'title' => 'Études, suppliques et examen romain', 'text' => 'Les notes de Mgr Émile Guerry (T.2, T.3) accompagnent les premières demandes. En 1942-1943, le Saint-Office examine la proposition : rapport du consulteur Louis Romoli, minute de l’Assemblée des cardinaux du 27 janvier 1943, témoignage de Mgr Alexandre Caillot.' ),
	array( 'year' => '1937', 'span' => '1937–1968', 'title' => 'Les suppliques à la Congrégation des Rites', 'text' => 'La première partie du recueil rassemble 38 documents adressés à Rome, de Pie XI à Paul VI, par des fidèles, des religieux, des religieuses, des prêtres et des évêques.' ),
	array( 'year' => '1984', 'span' => '1984–1986', 'title' => 'L’homélie du Père Cantalamessa', 'text' => 'Le prédicateur de la Maison pontificale conclut sa méditation de la Passion, le 20 avril 1984, par le souhait d’une fête du Père (T.63). Tadeusz Styczen médite sur « Dieu est Père » (T.62) ; en 1986, Manfred Forderer propose une réorganisation de la période de Noël (T.64).' ),
	array( 'year' => '1998', 'span' => '1998–2019', 'title' => 'Théologiens et écrivains', 'text' => 'Jean Galot, Michael O’Carroll et Giovanni Giavini (1998), Mgr Joseph Arnaouti (2010), Thomas Petrisko (2012), Xavier Picaza et Janvier Likouai Medja (2019) prolongent le débat dans des essais, des articles et des interventions.' ),
	array( 'year' => '2024', 'span' => '2001–2024', 'title' => 'Nouvelles publications, nouveaux échanges', 'text' => 'La réflexion se poursuit avec Maureen Smiles (2001) et un texte sur la Fête des Pères et ses conséquences (2020). En 2024, le père Michel Corteville et Mgr Felipe Arizmendi échangent sur l’opportunité d’une fête de Dieu le Père (T.77).' ),
);
$steps_count = count( $steps );
?>
<header class="page-head page-head--about">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>À propos</p>
		<h1 class="display display--hero" data-split="chars">Un dossier ouvert sur la paternité de Dieu.</h1>
		<div class="page-head__row">
			<p class="lead" data-reveal><?php echo fdnp_link_personnages( 'Fête de Dieu Notre Père est un site documentaire consacré aux demandes d’une fête liturgique en l’honneur de Dieu le Père. Il donne librement accès aux 74 lettres et documents rassemblés dans le volume II de <em>Fêter notre Père et semer la joie</em>, recueil établi par le père Michel Corteville.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<dl class="page-head__facts" data-reveal>
				<div><dt>Documents</dt><dd>74</dd></div>
				<div><dt>Chapitres</dt><dd>15</dd></div>
				<div><dt>Période</dt><dd>1932–2024</dd></div>
				<div><dt>Accès</dt><dd>Libre</dd></div>
			</dl>
		</div>
	</div>
</header>

<section class="apropos-intro bg-paper">
	<div class="shell shell--wide">
		<div class="apropos-intro__grid">
			<div data-reveal>
				<p class="kicker">Le projet</p>
				<h2 class="display display--xl" data-split="chars">Rendre accessibles des sources dispersées, souvent citées mais rarement lues.</h2>
			</div>
			<div class="apropos-intro__text">
				<p class="lead" data-reveal>Entre les années 1930 et aujourd’hui, des fidèles, des religieuses, des prêtres, des évêques et des théologiens ont demandé à Rome qu’une place propre soit faite à Dieu le Père dans le calendrier liturgique.</p>
				<p data-reveal>Lettres, pétitions, rapports, homélies et études forment un dossier foisonnant, dispersé dans des archives et des publications difficiles d’accès. Le recueil <em>Fêter notre Père et semer la joie</em> en rassemble les pièces principales ; ce site reprend les documents du volume II et les donne à lire un par un, avec leur présentation, leurs notes et leurs illustrations.</p>
				<p data-reveal>L’objectif est documentaire et patrimonial : permettre à chacun de rencontrer les sources, de comprendre les arguments et de se faire une idée, sans intermédiaire.</p>
			</div>
		</div>
	</div>
</section>

<section class="chrono bg-sand" id="chronologie" data-chrono style="--steps:<?php echo esc_attr( $steps_count ); ?>">
	<div class="chrono__stage">
		<div class="chrono__bg" aria-hidden="true"></div>
		<div class="shell shell--wide chrono__shell">
			<header class="chrono__head">
				<p class="kicker">Chronologie</p>
				<p class="chrono__counter"><span class="chrono__counter-num"><span data-chrono-current>01</span></span><i>/</i><?php echo esc_html( str_pad( (string) $steps_count, 2, '0', STR_PAD_LEFT ) ); ?></p>
			</header>
			<div class="chrono__grid">
				<div class="chrono__year" data-chrono-year aria-hidden="true">1932</div>
				<div class="chrono__steps">
					<div class="chrono__track" data-chrono-track>
						<?php foreach ( $steps as $i => $step ) : ?>
							<article class="chrono__step<?php echo 0 === $i ? ' is-active' : ''; ?>" data-step="<?php echo esc_attr( $i ); ?>">
								<p class="chrono__span"><?php echo esc_html( $step['span'] ); ?></p>
								<h3 data-chrono-title data-split="chars"><?php echo fdnp_link_personnages( $step['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
								<p><?php echo fdnp_link_personnages( $step['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="chrono__progress">
				<div class="chrono__bar" data-chrono-bar-track>
					<i class="chrono__bar-fill" data-chrono-bar></i>
					<button type="button" class="chrono__handle" data-chrono-handle role="slider" aria-label="Faire défiler la chronologie" aria-valuemin="1" aria-valuemax="<?php echo esc_attr( $steps_count ); ?>" aria-valuenow="1" aria-valuetext="<?php echo esc_attr( $steps[0]['span'] ); ?>">
						<span class="chrono__handle-grip" aria-hidden="true"></span>
					</button>
				</div>
				<div class="chrono__marks">
					<?php foreach ( $steps as $i => $step ) : ?>
						<button type="button" class="chrono__mark<?php echo 0 === $i ? ' is-active' : ''; ?>" data-mark="<?php echo esc_attr( $i ); ?>" aria-label="Aller à <?php echo esc_attr( $step['span'] ); ?>"><span><?php echo esc_html( $step['year'] ); ?></span><i></i></button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="apropos-content bg-paper">
	<div class="shell shell--wide">
		<div class="apropos-content__grid">
			<div class="apropos-content__aside" data-reveal>
				<p class="kicker">Le contenu</p>
				<h2 class="display display--lg">Une introduction, trois parties, quinze chapitres.</h2>
				<p>Un classement fidèle à celui de l’ouvrage, que l’on peut parcourir depuis le sommaire ou depuis les catégories du site.</p>
				<a class="text-link text-link--bar" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">Ouvrir le sommaire des lettres</a>
			</div>
			<div class="apropos-content__body">
				<div class="stat-row" data-reveal>
					<div><span>Introduction</span><strong>02</strong><small>documents</small></div>
					<div><span>Suppliques à Rome</span><strong>38</strong><small>documents · 5 chapitres</small></div>
					<div><span>Religieuses étudiées à Rome</span><strong>15</strong><small>documents · 7 chapitres</small></div>
					<div><span>Évêques, écrivains, théologiens</span><strong>19</strong><small>documents · 3 chapitres</small></div>
				</div>
				<div class="quote-block" data-reveal>
					<p>« Le recueil ne remplace pas le discernement de l’Église : il rassemble les pièces d’un dossier historique et spirituel, pour que chacun puisse les lire et les comprendre. »</p>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="apropos-sources bg-forest" id="sources">
	<div class="shell shell--wide">
		<div class="apropos-sources__grid">
			<div data-reveal>
				<p class="kicker kicker--light">Sources &amp; indépendance</p>
				<h2 class="display display--xl" data-split="chars">Un site documentaire indépendant.</h2>
			</div>
			<div class="apropos-sources__text">
				<p class="lead" data-reveal><?php echo fdnp_link_personnages( 'Les textes sont reproduits d’après le père Michel Corteville, <em>Fêter notre Père et semer la joie</em>, volume II. Les illustrations sont issues de l’ouvrage. Chaque document conserve sa nature et son genre propres : lettre, pétition, rapport, homélie, article ou échange.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<div class="notice-box" data-reveal>
					<p><strong>Un site indépendant.</strong> Fête de Dieu Notre Père n’est pas une publication officielle du Saint-Siège, d’une conférence épiscopale ou d’une congrégation religieuse. Les documents reproduits ne relèvent pas d’un acte du magistère. Pour toute question de foi ou de discipline, il convient de se référer aux sources officielles de l’Église.</p>
				</div>
				<p data-reveal>Les liens vers les documents peuvent être partagés librement. Toute reproduction doit mentionner la source et respecter les droits des auteurs et des ayants droit, en particulier pour les illustrations. Pour aller plus loin, consultez les <a class="text-link text-link--light" href="<?php echo esc_url( fdnp_page_url( 'faq' ) ); ?>">questions fréquentes</a>.</p>
			</div>
		</div>
	</div>
</section>

<section class="page-cta bg-saffron">
	<div class="shell shell--wide">
		<div class="page-cta__inner">
			<div>
				<p class="kicker kicker--ink" data-reveal>Continuer</p>
				<h2 class="display display--lg" data-split="chars">Rencontrer celles et ceux qui ont porté la demande.</h2>
			</div>
			<div class="page-cta__actions" data-reveal>
				<a class="btn btn--ink" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>"><span>Voir les personnages</span><span class="btn__icon" aria-hidden="true">→</span></a>
				<a class="btn btn--ink-line" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>"><span>Explorer le sommaire</span><span class="btn__icon" aria-hidden="true">↗</span></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
