<?php
/**
 * FDNP — fiches Personnages installées à l'activation.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Données des personnages.
 *
 * @return array
 */
function fdnp_personnages_data() {
	return array(
		array(
			'name' => 'Jean Galot', 'slug' => 'jean-galot', 'role' => 'Jésuite et théologien belge', 'dates' => '1919–2008', 'group' => 'Théologiens & écrivains', 'color' => 'flame',
			'refs' => array( 'T.66', 'T.73', 'T.65' ),
			'bio' => array( 'Jésuite belge, longtemps professeur de christologie à l’Université grégorienne de Rome, Jean Galot est l’un des théologiens qui ont le plus travaillé à la fondation et à la promotion d’une fête du Père.', 'Son ouvrage Notre Père qui est Amour (1998) expose les raisons bibliques, liturgiques et pastorales de cette proposition. Le recueil en reproduit de larges extraits (T.66).' ),
		),
		array(
			'name' => 'Janvier Likouai Medja', 'slug' => 'janvier-likouai-medja', 'role' => 'Prêtre camerounais et théologien', 'dates' => 'né au XXe s.', 'group' => 'Théologiens & écrivains', 'color' => 'forest',
			'refs' => array( 'T.73' ),
			'bio' => array( 'Prêtre du Cameroun, Janvier Polycarpe Likouai Medja a soutenu en 2019 à l’Université catholique San Damaso de Madrid une thèse critique sur la théologie du Père de Jean Galot : Connaître le Père.', 'Il y reprend pas à pas la démarche de son aîné, prolonge son plaidoyer en faveur d’une fête du Père et formule six propositions pastorales (T.73).' ),
		),
		array(
			'name' => 'Raniero Cantalamessa', 'slug' => 'raniero-cantalamessa', 'role' => 'Prédicateur de la Maison pontificale', 'dates' => 'né en 1934', 'group' => 'Théologiens & écrivains', 'color' => 'saffron',
			'refs' => array( 'T.63' ),
			'bio' => array( 'Frère capucin et prédicateur de la Maison pontificale, le Père Raniero Cantalamessa a prononcé le 20 avril 1984, en basilique Saint-Pierre, devant le Pape et la Curie, l’homélie de l’Office de la Passion.', 'Il y formule le souhait qu’une fête du Père trouve sa place dans l’année liturgique (T.63).' ),
		),
		array(
			'name' => 'Thomas Petrisko', 'slug' => 'thomas-petrisko', 'role' => 'Écrivain religieux américain', 'dates' => 'XXe–XXIe s.', 'group' => 'Théologiens & écrivains', 'color' => 'flame',
			'refs' => array( 'T.71' ),
			'bio' => array( 'Écrivain religieux américain, Thomas W. Petrisko a été un pionnier de la dévotion au Cœur paternel de Dieu. Son livre The Divine Paternal Heart of God Our Father paraît en 2012.', 'Le recueil en donne de larges extraits (T.71) : la douleur du Père pour ses enfants y devient un appel à la consécration et à l’espérance.' ),
		),
		array(
			'name' => 'Tadeusz Styczeń', 'slug' => 'tadeusz-styczen', 'role' => 'Philosophe et prêtre polonais', 'dates' => '1931–2010', 'group' => 'Théologiens & écrivains', 'color' => 'forest',
			'refs' => array( 'T.62' ),
			'bio' => array( 'Prêtre polonais, philosophe et professeur à l’Université catholique de Lublin, Tadeusz Styczeń a été un proche collaborateur de Karol Wojtyła.', 'En 1984, il médite sur le titre « Dieu est Père » de l’encyclique Dives in misericordia (T.62).' ),
		),
		array(
			'name' => 'Manfred Forderer', 'slug' => 'manfred-forderer', 'role' => 'Auteur allemand', 'dates' => 'XXe s.', 'group' => 'Théologiens & écrivains', 'color' => 'saffron',
			'refs' => array( 'T.64' ),
			'bio' => array( 'Auteur allemand, Manfred Forderer publie en 1986 dans Theologisches une proposition de réorganisation de la période de Noël autour de la fête du Père (T.64).' ),
		),
		array(
			'name' => 'Michael O’Carroll', 'slug' => 'michael-o-carroll', 'role' => 'Prêtre spiritain et théologien irlandais', 'dates' => '1911–2004', 'group' => 'Théologiens & écrivains', 'color' => 'forest',
			'refs' => array( 'T.67' ),
			'bio' => array( 'Théologien irlandais de la congrégation des Missionnaires spiritains, spécialiste de la mariologie et de la pneumatologie, Michael O’Carroll espérait voir aboutir, dans le sillage du grand jubilé de l’an 2000, une fête du Père.', 'Son article « Dieu le Père » (1998) est reproduit en T.67.' ),
		),
		array(
			'name' => 'Xavier Picaza', 'slug' => 'xavier-picaza', 'role' => 'Théologien espagnol', 'dates' => 'né au XXe s.', 'group' => 'Théologiens & écrivains', 'color' => 'flame',
			'refs' => array( 'T.72' ),
			'bio' => array( 'Religieux retourné à l’état laïc, Xavier Picaza poursuit sa mission au Centre d’études théologiques d’Aragon. Son article de 2019, « Nouvel an 2019, fête du Soleil, jour de Dieu Père et de Marie Mère » (T.72), relie la paternité de Dieu et la maternité de Marie.' ),
		),
		array(
			'name' => 'Giovanni Giavini', 'slug' => 'giovanni-giavini', 'role' => 'Prêtre et catéchète italien', 'dates' => '1932–2023', 'group' => 'Théologiens & écrivains', 'color' => 'saffron',
			'refs' => array( 'T.65' ),
			'bio' => array( 'Professeur au grand séminaire de Milan et responsable diocésain de la catéchèse, Mgr Giovanni Giavini ouvre en 1998 dans l’hebdomadaire Settimana un débat sur la proposition de Jean Galot (T.65).' ),
		),
		array(
			'name' => 'Timothée Urquiri', 'slug' => 'timothee-urquiri', 'role' => 'Auteur et théologien', 'dates' => 'XXe s.', 'group' => 'Théologiens & écrivains', 'color' => 'forest',
			'refs' => array( 'T.58' ),
			'bio' => array( 'Auteur de l’étude Vers la fête liturgique de Dieu notre Père (1964, T.58), Timothée Urquiri part des Évangiles et de la dévotion au Père pour en montrer la convenance liturgique.' ),
		),
		array(
			'name' => 'Émile Guerry', 'slug' => 'emile-guerry', 'role' => 'Archevêque de Cambrai et théologien', 'dates' => '1891–1969', 'group' => 'Évêques & responsables', 'color' => 'flame',
			'refs' => array( 'T.2', 'T.3', 'T.24' ),
			'bio' => array( 'Vicaire général puis archevêque de Cambrai, Mgr Émile Guerry suit dès 1934 le dossier du « Message » du Père et de la fête demandée. Ses notes de 1934 et 1935 (T.2, T.3) en éclairent le contenu théologique et la légitimité.' ),
		),
		array(
			'name' => 'Alexandre Caillot', 'slug' => 'alexandre-caillot', 'role' => 'Archevêque de Grenoble', 'dates' => '1861–1946', 'group' => 'Évêques & responsables', 'color' => 'saffron',
			'refs' => array( 'T.24' ),
			'bio' => array( 'Archevêque de Grenoble, Mgr Alexandre Caillot conduit l’enquête canonique sur Mère Eugenia et son Message. Son témoignage de décembre 1943 (T.24) est l’une des pièces majeures du dossier romain.' ),
		),
		array(
			'name' => 'Felipe Arizmendi', 'slug' => 'felipe-arizmendi', 'role' => 'Archevêque émérite de San Cristóbal de Las Casas', 'dates' => 'né en 1940', 'group' => 'Évêques & responsables', 'color' => 'forest', 'photo' => 'theme:assets/images/felipe-arizmendi.jpg',
			'refs' => array( 'T.77' ),
			'bio' => array( 'Évêque émérite de San Cristóbal de Las Casas, au Chiapas (Mexique), Mgr Felipe Arizmendi échange par courriels avec le père Michel Corteville à la fin de novembre 2024.', 'De son bref encouragement — « Courage et en avant ! » — au discernement pastoral qu’il exprime sur la fête du Père, cet échange (T.77) clôt le recueil.' ),
		),
		array(
			'name' => 'Joseph Arnaouti', 'slug' => 'joseph-arnaouti', 'role' => 'Archevêque arménien-catholique de Damas', 'dates' => 'né en 1937', 'group' => 'Évêques & responsables', 'color' => 'flame',
			'refs' => array( 'T.70' ),
			'bio' => array( 'Exarque patriarcal de Damas des Arméniens, Mgr Joseph Arnaouti intervient au Synode sur le Moyen-Orient le 12 octobre 2010 (T.70) en faveur d’un rappel de la paternité de Dieu.' ),
		),
		array(
			'name' => 'Malcolm A. Mac Eachern', 'slug' => 'malcolm-mac-eachern', 'role' => 'Évêque de Charlottetown, Canada', 'dates' => 'XXe s.', 'group' => 'Évêques & responsables', 'color' => 'saffron',
			'refs' => array( 'T.45' ),
			'bio' => array( 'Évêque de Charlottetown, au Canada, Mgr Malcolm A. Mac Eachern suggère en 1959, à l’approche du concile Vatican II, l’institution d’une fête de Dieu le Père (T.45).' ),
		),
		array(
			'name' => 'Marcelino Olaechea Loizaga', 'slug' => 'marcelino-olaechea', 'role' => 'Archevêque de Valence, Espagne', 'dates' => '1888–1970', 'group' => 'Évêques & responsables', 'color' => 'forest',
			'refs' => array( 'T.46' ),
			'bio' => array( 'Archevêque de Valence, Mgr Marcelino Olaechea Loizaga adresse en 1959 aux évêques espagnols une proposition sur la liturgie qui inclut la fête du Père (T.46).' ),
		),
		array(
			'name' => 'Rafael González Moralejo', 'slug' => 'rafael-gonzalez-moralejo', 'role' => 'Évêque auxiliaire de Valence', 'dates' => '1918–2004', 'group' => 'Évêques & responsables', 'color' => 'flame',
			'refs' => array( 'T.47' ),
			'bio' => array( 'Évêque auxiliaire de Valence, Mgr Rafael González Moralejo présente en 1959 le calendrier liturgique comme marqué par un manque : aucune fête n’y est consacrée au Père (T.47).' ),
		),
		array(
			'name' => 'António Ferreira Gomes', 'slug' => 'antonio-ferreira-gomes', 'role' => 'Évêque de Porto, Portugal', 'dates' => '1906–1989', 'group' => 'Évêques & responsables', 'color' => 'saffron',
			'refs' => array( 'T.49' ),
			'bio' => array( 'Évêque de Porto, António Ferreira Gomes écrit le 27 avril 1960 à Rome pour demander une fête liturgique en l’honneur de Dieu le Père (T.49).' ),
		),
		array(
			'name' => 'Pie XII', 'slug' => 'pie-xii', 'role' => 'Pape de 1939 à 1958', 'dates' => '1876–1958', 'group' => 'Évêques & responsables', 'color' => 'forest',
			'refs' => array( 'T.23', 'T.19', 'T.27', 'T.35' ),
			'bio' => array( 'Élu pape en 1939, Pie XII reçoit une grande partie des suppliques rassemblées dans la première partie du recueil. En 1943, cinq des six cardinaux du Saint-Office lui demandent de faire étudier la proposition d’une fête du Père (T.23).' ),
		),
		array(
			'name' => 'Eugenia Ravasio', 'slug' => 'eugenia-ravasio', 'role' => 'Religieuse et missionnaire italienne', 'dates' => '1907–1990', 'group' => 'Religieuses & religieux', 'color' => 'flame',
			'refs' => array( 'T.1a', 'T.1b', 'T.24', 'T.77' ),
			'bio' => array( 'Religieuse italienne, missionnaire notamment en Afrique et en Asie, Mère Eugenia Ravasio est à l’origine du « Message » du Père dont les premiers cahiers sont rédigés en 1932 (T.1a).', 'Une nouvelle demande de la fête du Père suit en 1933 (T.1b). L’enquête canonique de Grenoble et le témoignage de Mgr Caillot (T.24) portent sur ce message.' ),
		),
		array(
			'name' => 'Marie du Carmel', 'slug' => 'marie-du-carmel', 'role' => 'Carmélite portugaise', 'dates' => '1903–1938', 'group' => 'Religieuses & religieux', 'color' => 'saffron',
			'refs' => array( 'T.4', 'T.37' ),
			'bio' => array( 'Marie du Carmel de Saint-Joseph et de la Sainte-Trinité, carmélite portugaise morte en 1938, écrit à Pie XI et à Pie XII entre 1935 et 1937 (T.4). Son message est présenté à Rome par Mgr Daniel Gomes Junqueira en 1950 (T.37).' ),
		),
		array(
			'name' => 'Sœur Marie de Saint-Sébastien', 'slug' => 'marie-de-saint-sebastien', 'role' => 'Religieuse et théologienne', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'forest',
			'refs' => array( 'T.15', 'T.21' ),
			'bio' => array( 'Religieuse canadienne, Sœur Marie de Saint-Sébastien écrit le 20 août 1939 au Père Albert Cousineau une longue lettre-pétition (T.15) qui fait d’elle une véritable théologienne de la fête du Père.' ),
		),
		array(
			'name' => 'Albert Cousineau', 'slug' => 'albert-cousineau', 'role' => 'Prêtre canadien', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'flame',
			'refs' => array( 'T.15', 'T.21' ),
			'bio' => array( 'Prêtre canadien, le Père Albert Cousineau reçoit la lettre-pétition de Sœur Marie de Saint-Sébastien (T.15) et porte lui-même la cause auprès de Mgr Amleto Cicognani en février 1942 (T.21).' ),
		),
		array(
			'name' => 'Sœur Louise Marguerite', 'slug' => 'louise-marguerite', 'role' => 'Fille de la Croix, Chênée-lez-Liège', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'saffron',
			'refs' => array( 'T.17', 'T.8' ),
			'bio' => array( 'Supérieure des Filles de la Croix à Chênée-lez-Liège, Sœur Louise Marguerite écrit à Pie XII en octobre 1939 (T.17). Les extraits de « L’Œuvre du Père » (T.8) éclairent le message porté par sa communauté.' ),
		),
		array(
			'name' => '« Minima »', 'slug' => 'minima', 'role' => 'Ursuline française anonyme', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'forest',
			'refs' => array( 'T.7', 'T.5' ),
			'bio' => array( 'Sous le pseudonyme de « Minima », une ursuline française tient en 1936-1937 un journal spirituel (T.7). Dom Marie Cambarou transmet ses pages à Mgr Picaud en juin 1937 (T.5).' ),
		),
		array(
			'name' => 'Père Gervais Quénard', 'slug' => 'gervais-quenard', 'role' => 'Supérieur général des Augustins de l’Assomption', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'flame',
			'refs' => array( 'T.13' ),
			'bio' => array( 'Supérieur général des Augustins de l’Assomption, le Père Gervais Quénard présente en février 1938 à la Sacrée Congrégation des Rites la supplique de deux religieuses (T.13).' ),
		),
		array(
			'name' => 'Paul Waldron', 'slug' => 'paul-waldron', 'role' => 'Prêtre américain', 'dates' => 'XXe s.', 'group' => 'Religieuses & religieux', 'color' => 'saffron',
			'refs' => array( 'T.9', 'T.16' ),
			'bio' => array( 'Prêtre américain, le Père Paul Waldron correspond entre 1937 et 1939 avec Mgr François-Marie Picaud au sujet du message d’une jeune religieuse américaine (T.9), dont l’évêque de Bayeux-Lisieux entretient le cardinal Maglione (T.16).' ),
		),
		array(
			'name' => 'François-Marie Picaud', 'slug' => 'francois-marie-picaud', 'role' => 'Évêque de Bayeux-Lisieux', 'dates' => '1878-1960', 'group' => 'Évêques & responsables', 'color' => 'forest', 'photo' => 'theme:assets/images/francois-marie-picaud.jpg',
			'refs' => array( 'T.16', 'T.9', 'T.5' ),
			'bio' => array( 'Évêque de Bayeux-Lisieux, Mgr François-Marie Picaud transmet à Rome en octobre 1939 les éléments du dossier américain (T.16) et suit avec attention les lettres du Père Waldron et de Dom Marie Cambarou.' ),
		),
		array(
			'name' => 'Rosa del Carmen Allende', 'slug' => 'rosa-del-carmen-allende', 'role' => 'Laïque argentine', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'flame',
			'refs' => array( 'T.12', 'T.19' ),
			'bio' => array( 'Laïque argentine, Rosa del Carmen Allende est à l’initiative de deux suppliques collectives adressées à Pie XI en 1938 (T.12) puis à Pie XII en 1940 (T.19), demandant au Père la paix pour l’Église et le monde.' ),
		),
		array(
			'name' => 'Hilda Walmesley', 'slug' => 'hilda-walmesley', 'role' => 'Enseignante et syndicaliste', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'forest',
			'refs' => array( 'T.36' ),
			'bio' => array( 'Enseignante engagée, liée à la Ligue des femmes pour la paix et la liberté, Hilda Rose Walmesley écrit à Pie XII le 4 juillet 1950 (T.36) pour que la fête du Père soit offerte « en cadeau » à l’humanité.' ),
		),
		array(
			'name' => 'Leticia Van Hissenhoven', 'slug' => 'leticia-van-hissenhoven', 'role' => 'Pionnière de l’éducation en Colombie', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'saffron', 'photo' => 'theme:assets/images/leticia-van-hissenhoven.jpg',
			'refs' => array( 'T.43' ),
			'bio' => array( 'Pionnière de l’éducation nationale colombienne, Leticia Van Hissenhoven signe avec Elisa Gutierrez la lettre adressée à Pie XII le 7 mai 1956 (T.43).' ),
		),
		array(
			'name' => 'Dorothy Stuart', 'slug' => 'dorothy-stuart', 'role' => 'Fidèle de San Antonio, États-Unis', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'forest',
			'refs' => array( 'T.35' ),
			'bio' => array( 'Dorothy Stuart, de San Antonio au Texas, écrit le 4 juin 1950 à Pie XII pour demander une fête du Père (T.35).' ),
		),
		array(
			'name' => 'Délia Lyons', 'slug' => 'delia-lyons', 'role' => 'Fidèle de New York', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'flame',
			'refs' => array( 'T.14' ),
			'bio' => array( 'Délia Lyons écrit de New York au pape Pie XI, le 20 octobre 1938, pour demander une fête en l’honneur de Dieu le Père (T.14).' ),
		),
		array(
			'name' => 'Gwendolyn Gilmore', 'slug' => 'gwendolyn-gilmore', 'role' => 'Apôtre laïque du Père', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'saffron',
			'refs' => array( 'T.50' ),
			'bio' => array( 'Figure de l’apostolat laïque, Gwendolyn Gilmore adresse le 8 mai 1960 au pape Jean XXIII une lettre intitulée « Retournez à votre Père ! » (T.50).' ),
		),
		array(
			'name' => 'Maria van der Aa', 'slug' => 'maria-van-der-aa', 'role' => 'Laïque, avocate et « prophète du Père »', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'forest',
			'refs' => array( 'T.40' ),
			'bio' => array( 'Présentée par le recueil comme une avocate et une prophète du Père, Maria van der Aa écrit le 16 octobre 1953 une lettre intitulée « Dieu le Père » (T.40).' ),
		),
		array(
			'name' => 'Lucile A. Gifford', 'slug' => 'lucile-gifford', 'role' => 'Fidèle de New York', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'flame',
			'refs' => array( 'T.34' ),
			'bio' => array( 'Lucile A. Gifford, de New York, adresse entre 1948 et 1950 plusieurs lettres à Pie XII pour demander la fête du Père (T.34).' ),
		),
		array(
			'name' => 'Francesca Palmieri', 'slug' => 'francesca-palmieri', 'role' => 'Fidèle italienne', 'dates' => 'XXe s.', 'group' => 'Laïcs & témoins', 'color' => 'flame',
			'refs' => array( 'T.41' ),
			'bio' => array( 'Francesca Palmieri écrit le 5 octobre 1955 à la Secrétairerie d’État pour demander la fête du Père et la représentation de la Sainte Trinité dans les églises (T.41).' ),
		),
		array(
			'name' => 'Maureen Smiles', 'slug' => 'maureen-smiles', 'role' => 'Auteure australienne', 'dates' => 'XXe–XXIe s.', 'group' => 'Laïcs & témoins', 'color' => 'saffron',
			'refs' => array( 'T.69' ),
			'bio' => array( 'Dans un article du 2 septembre 2001, Maureen Smiles propose de consacrer une « journée spéciale pour Dieu le Père » (T.69).' ),
		),
		array(
			'name' => 'Père Michel Corteville', 'slug' => 'michel-corteville', 'role' => 'Éditeur du recueil', 'dates' => 'XXe-XXIe s.', 'group' => 'Le recueil', 'color' => 'forest',
			'refs' => array( 'T.77' ),
			'bio' => array( 'Le père Michel Corteville a rassemblé et établi le recueil Fêter notre Père et semer la joie, dont les documents du volume II sont reproduits sur ce site.', 'Il en signe la présentation de chaque pièce et dialogue avec plusieurs auteurs, notamment Mgr Felipe Arizmendi à la fin de novembre 2024 (T.77).' ),
		),
	);
}

