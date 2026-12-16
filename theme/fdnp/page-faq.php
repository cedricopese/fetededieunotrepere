<?php
/**
 * Template Name: FAQ
 *
 * @package fdnp
 */
get_header();
$groups = array(
	'site'   => array( 'title' => 'Le site et le recueil', 'items' => array() ),
	'lire'   => array( 'title' => 'Comprendre les documents', 'items' => array() ),
	'citer'  => array( 'title' => 'Lire, chercher, citer', 'items' => array() ),
);
$faq = array(
	array( 'site', 'Qu’est-ce que le site Fête de Dieu Notre Père&nbsp;?', 'C’est un site documentaire gratuit qui met à disposition <strong>74 lettres et documents</strong> autour de la demande d’une fête liturgique en l’honneur de Dieu le Père. Les textes sont issus du volume II du recueil <em>Fêter notre Père et semer la joie</em>, établi par le père Michel Corteville, et publiés avec leur présentation, leurs notes et leurs illustrations.' ),
	array( 'site', 'L’accès est-il vraiment gratuit&nbsp;?', 'Oui. Tous les documents sont consultables librement, sans compte ni abonnement. Le site n’affiche aucun contenu réservé aux membres et ne demande aucune inscription.' ),
	array( 'site', 'Qui a rassemblé ces documents&nbsp;?', 'Le recueil a été établi par <strong>le père Michel Corteville</strong>. Le site reprend les documents du volume II avec le classement de l’ouvrage en parties et en chapitres. Pour en savoir plus sur le projet et ses sources, consultez la page <a href="' . esc_url( fdnp_page_url( 'a-propos' ) ) . '">À propos</a>.' ),
	array( 'site', 'Le site est-il un site officiel de l’Église&nbsp;?', 'Non. C’est un site documentaire <strong>indépendant</strong>, sans lien officiel avec le Saint-Siège, une conférence épiscopale ou une congrégation religieuse. Les textes reproduits ne constituent pas un acte du magistère. Pour toute question de foi ou de discipline, il convient de se référer aux sources officielles de l’Église.' ),
	array( 'lire', 'Pourquoi demander une fête de Dieu le Père&nbsp;?', 'L’Église célèbre Dieu le Père à travers toute l’année liturgique, en particulier dans le mystère de la Très Sainte Trinité. Les auteurs du recueil estiment cependant qu’aucune fête ne lui est spécifiquement dédiée. Leurs lettres développent des arguments bibliques, théologiques et pastoraux&nbsp;; le site permet de les lire dans leur diversité, sans les résumer à une seule thèse.' ),
	array( 'lire', 'Une fête de Dieu le Père a-t-elle été instituée&nbsp;?', 'À ce jour, aucune fête de Dieu le Père n’a été instituée dans le calendrier liturgique universel de l’Église catholique. Le recueil documente les demandes, les études et les prises de position qui ont accompagné cette proposition, notamment l’examen du dossier par le Saint-Office en 1942-1943.' ),
	array( 'lire', 'Que signifie la référence « T.77 »&nbsp;?', 'C’est le numéro du document dans le recueil. Il permet de le retrouver facilement dans le sommaire, de le citer et de le distinguer des autres pièces. Les références vont de <strong>T.1a</strong> à <strong>T.77</strong>&nbsp;; 74 documents sont publiés sur le site.' ),
	array( 'lire', 'Les textes sont-ils publiés intégralement&nbsp;?', 'Chaque article reproduit le document tel qu’il figure dans le recueil, avec sa présentation, ses notes et ses illustrations. Certains documents sont des extraits, des journaux, des échanges ou des pièces d’archive&nbsp;: leur nature est précisée dans leur présentation.' ),
	array( 'lire', 'Les documents sont-ils tous de même nature&nbsp;?', 'Non, et c’est tout l’intérêt du recueil&nbsp;: lettres de fidèles, pétitions, télégrammes, rapports romains, minutes du Saint-Office, homélies, articles et études théologiques. Cette variété montre comment une même demande a circulé dans des milieux et des genres très différents.' ),
	array( 'lire', 'Que s’est-il passé en 1942-1943&nbsp;?', 'Le Saint-Office examine alors la proposition d’une fête de Dieu le Père. Le recueil en conserve des pièces rares&nbsp;: le rapport du consulteur Louis Romoli (7 décembre 1942, T.22), la minute de l’Assemblée des cardinaux du 27 janvier 1943 (T.23) et le témoignage de Mgr Alexandre Caillot sur Mère Eugenia (décembre 1943, T.24). Vous pouvez les lire dans la <a href="' . esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ) . '#partie-2">deuxième partie</a> du sommaire.' ),
	array( 'citer', 'Comment trouver un document précis&nbsp;?', 'Le <a href="' . esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ) . '">sommaire des lettres</a> classe les documents par partie, par chapitre et par année&nbsp;; son filtre permet de rechercher par référence, auteur, titre ou année. Vous pouvez aussi utiliser la recherche du site.' ),
	array( 'citer', 'Comment citer un document&nbsp;?', 'Par exemple&nbsp;: le père Michel Corteville, <em>Fêter notre Père et semer la joie</em>, volume II, document T.63, « Homélie du Père Raniero Cantalamessa pour l’Office de la Passion (20 avril 1984) », <em>Fête de Dieu Notre Père</em>, URL de la page (consulté le [date]). Adaptez ce modèle au style de citation demandé.' ),
	array( 'citer', 'Puis-je partager ou reproduire les documents&nbsp;?', 'Vous pouvez partager librement les liens vers les pages du site. Pour une reproduction ou une publication, mentionnez la source — le recueil et le site — et respectez les droits des auteurs et des ayants droit, en particulier pour les illustrations issues de l’ouvrage.' ),
);
foreach ( $faq as $item ) {
	$groups[ $item[0] ]['items'][] = array( 'q' => $item[1], 'a' => $item[2] );
}
$n = 0;
?>
<header class="page-head page-head--faq">
	<div class="shell shell--wide">
		<p class="kicker" data-reveal>Questions fréquentes</p>
		<h1 class="display display--hero" data-split="chars">Tout savoir, simplement.</h1>
		<p class="lead page-head__lead" data-reveal>Accès, organisation des documents, sources, citation&nbsp;: les réponses aux questions les plus courantes sur le recueil et son site.</p>
	</div>
</header>

<section class="faq bg-paper">
	<div class="shell shell--wide faq__layout">
		<aside class="faq__aside" data-reveal>
			<p class="kicker">Sur cette page</p>
			<nav class="faq__nav" aria-label="Sommaire de la FAQ">
				<?php $g = 0; foreach ( $groups as $slug => $group ) : $g++; ?>
					<a class="text-link text-link--bar" href="#faq-<?php echo esc_attr( $slug ); ?>"><span><?php echo esc_html( str_pad( (string) $g, 2, '0', STR_PAD_LEFT ) ); ?></span><?php echo esc_html( $group['title'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<p class="faq__aside-note">Vous ne trouvez pas votre réponse&nbsp;? Le <a href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>">sommaire des lettres</a> et la page <a href="<?php echo esc_url( fdnp_page_url( 'a-propos' ) ); ?>">À propos</a> donnent d’autres repères, ou <a href="<?php echo esc_url( fdnp_page_url( 'contact' ) ); ?>">écrivez-nous</a>.</p>
		</aside>

		<div class="faq__groups">
			<?php foreach ( $groups as $slug => $group ) : ?>
				<section class="faq-group" id="faq-<?php echo esc_attr( $slug ); ?>">
					<h2 class="display display--lg" data-reveal><?php echo esc_html( $group['title'] ); ?></h2>
					<div class="accordions">
						<?php foreach ( $group['items'] as $item ) : $n++; ?>
							<div class="acc<?php echo 1 === $n ? ' is-open' : ''; ?>">
								<h3 class="acc__heading">
									<button class="acc__trigger" type="button" id="acc-trigger-<?php echo esc_attr( $n ); ?>" aria-expanded="<?php echo 1 === $n ? 'true' : 'false'; ?>" aria-controls="acc-panel-<?php echo esc_attr( $n ); ?>">
										<span class="acc__num"><?php echo esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ); ?></span>
										<span class="acc__question"><?php echo wp_kses_post( $item['q'] ); ?></span>
										<span class="acc__icon" aria-hidden="true"><i></i><i></i></span>
									</button>
								</h3>
								<div class="acc__panel" id="acc-panel-<?php echo esc_attr( $n ); ?>" role="region" aria-labelledby="acc-trigger-<?php echo esc_attr( $n ); ?>">
									<div class="acc__content"><p><?php echo wp_kses_post( fdnp_link_personnages( $item['a'] ) ); ?></p></div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="page-cta bg-flame">
	<div class="shell shell--wide">
		<div class="page-cta__inner">
			<div>
				<p class="kicker kicker--light" data-reveal>Passer à la lecture</p>
				<h2 class="display display--lg" data-split="chars">74 textes vous attendent.</h2>
			</div>
			<div class="page-cta__actions" data-reveal>
				<a class="btn btn--paper" href="<?php echo esc_url( fdnp_page_url( 'sommaire-des-lettres' ) ); ?>"><span>Ouvrir le sommaire</span><span class="btn__icon" aria-hidden="true">→</span></a>
				<a class="btn btn--ghost-light" href="<?php echo esc_url( fdnp_page_url( 'personnages' ) ); ?>"><span>Voir les personnages</span><span class="btn__icon" aria-hidden="true">↗</span></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
