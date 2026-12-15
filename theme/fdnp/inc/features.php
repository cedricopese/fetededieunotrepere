<?php
/**
 * FDNP — fonctionnalités : mode maintenance, palette éditable en direct,
 * liens automatiques vers les fiches Personnages.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ==========================================================================
   Mode maintenance — page sobre hors thème pour le public
   ========================================================================== */

/**
 * Le mode maintenance est-il actif ?
 * À la première exécution de cette version, il est activé par défaut
 * (site en cours de mise au point) ; l’administrateur peut le désactiver
 * dans Réglages → FDNP.
 *
 * @return bool
 */
function fdnp_maintenance_is_enabled() {
	$value = get_option( 'fdnp_maintenance', null );
	if ( null === $value ) {
		add_option( 'fdnp_maintenance', '1' );
		return true;
	}
	return '1' === (string) $value;
}

/**
 * Intercepte les visiteurs non administrateurs quand le mode maintenance est actif.
 */
function fdnp_maintenance_gate() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	if ( ! fdnp_maintenance_is_enabled() ) {
		return;
	}
	// Les administrateurs connectés (et éditeurs du thème) voient le site normalement.
	if ( is_user_logged_in() && current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	status_header( 503 );
	header( 'Retry-After: 3600' );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	nocache_headers();
	include get_template_directory() . '/maintenance.php';
	exit;
}
add_action( 'template_redirect', 'fdnp_maintenance_gate', 0 );

/**
 * Enregistre l’option de maintenance.
 */
function fdnp_register_settings() {
	register_setting(
		'fdnp_settings',
		'fdnp_maintenance',
		array(
			'type'              => 'string',
			'sanitize_callback' => function ( $value ) {
				return empty( $value ) ? '0' : '1';
			},
			'default'           => '1',
		)
	);
}
add_action( 'admin_init', 'fdnp_register_settings' );

/**
 * Page de réglages Réglages → FDNP.
 */
function fdnp_add_settings_page() {
	add_options_page( 'FDNP — Réglages du thème', 'FDNP', 'edit_theme_options', 'fdnp-settings', 'fdnp_render_settings_page' );
}
add_action( 'admin_menu', 'fdnp_add_settings_page' );

/**
 * Contenu de la page Réglages → FDNP.
 */
function fdnp_render_settings_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$enabled   = fdnp_maintenance_is_enabled();
	$palette   = fdnp_get_palette();
	$defaults  = fdnp_default_palette();
	$is_custom = $palette !== $defaults;
	$reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=fdnp_reset_palette' ), 'fdnp_reset_palette' );
	?>
	<div class="wrap">
		<h1>FDNP — Réglages du thème</h1>
		<?php settings_errors(); ?>

		<h2 class="title">Mode maintenance</h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'fdnp_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Accès public</th>
					<td>
						<label for="fdnp_maintenance">
							<input type="checkbox" id="fdnp_maintenance" name="fdnp_maintenance" value="1" <?php checked( $enabled ); ?>>
							Activer le mode maintenance
						</label>
						<p class="description">
							Lorsqu’il est actif, les visiteurs non connectés voient une page d’attente simple et discrète (statut HTTP 503, hors apparence du thème). Les administrateurs connectés continuent de voir le site normalement.
							<?php if ( $enabled ) : ?>
								<br><strong>État actuel : le site est masqué au public.</strong>
							<?php else : ?>
								<br><strong>État actuel : le site est visible du public.</strong>
							<?php endif; ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Enregistrer les réglages' ); ?>
		</form>

		<h2 class="title" style="margin-top:2.4em;">Palette de couleurs</h2>
		<p>
			La palette se modifie en direct sur le site : une fois connecté en administrateur, cliquez sur le bouton <strong>DEV · Palette</strong> placé en bas à droite de chaque page publique, réglez les couleurs puis cliquez sur <strong>Enregistrer</strong>.
		</p>
		<p>
			État actuel : <strong><?php echo $is_custom ? 'palette personnalisée enregistrée' : 'palette d’origine'; ?></strong>.
		</p>
		<p>
			<a class="button" href="<?php echo esc_url( $reset_url ); ?>" onclick="return confirm('Revenir à la palette d’origine ?');">Réinitialiser la palette (réglages usine)</a>
		</p>
		<p class="description">Valeurs actuelles :</p>
		<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px;max-width:1100px;margin-top:10px;">
			<?php foreach ( $palette as $key => $hex ) : ?>
				<div style="display:flex;align-items:center;gap:10px;padding:8px 10px;background:#fff;border:1px solid #dcdcde;">
					<span style="display:inline-block;width:26px;height:26px;border:1px solid #8c8f94;background:<?php echo esc_attr( $hex ); ?>;"></span>
					<span><strong><?php echo esc_html( fdnp_palette_label( $key ) ); ?></strong><br><code><?php echo esc_html( $hex ); ?></code></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Réinitialise la palette depuis l’administration.
 */
function fdnp_admin_reset_palette() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Non autorisé.' );
	}
	check_admin_referer( 'fdnp_reset_palette' );
	delete_option( 'fdnp_palette' );
	wp_safe_redirect( add_query_arg( 'fdnp_palette_reset', '1', admin_url( 'options-general.php?page=fdnp-settings' ) ) );
	exit;
}
add_action( 'admin_post_fdnp_reset_palette', 'fdnp_admin_reset_palette' );

/* ==========================================================================
   Palette de couleurs éditable en direct
   ========================================================================== */

/**
 * Palette d’origine (réglages usine).
 *
 * @return array
 */
function fdnp_default_palette() {
	return array(
		'paper'        => '#f4efe4',
		'paper-2'      => '#ebe3d4',
		'sand'         => '#e5d9c3',
		'cream'        => '#fbf8f1',
		'ink'          => '#14201c',
		'ink-soft'     => '#2a3833',
		'muted'        => '#6a695e',
		'flame'        => '#dd4a2e',
		'flame-dark'   => '#c23c23',
		'saffron'      => '#e9b23c',
		'saffron-deep' => '#c58d1b',
		'forest'       => '#1d3a33',
	);
}

/**
 * Libellé français d’une couleur de la palette.
 *
 * @param string $key Clé.
 * @return string
 */
function fdnp_palette_label( $key ) {
	$labels = array(
		'paper'        => 'Parchemin',
		'paper-2'      => 'Parchemin ombré',
		'sand'         => 'Sable',
		'cream'        => 'Crème',
		'ink'          => 'Encre',
		'ink-soft'     => 'Encre douce',
		'muted'        => 'Gris texte',
		'flame'        => 'Vermillon',
		'flame-dark'   => 'Vermillon foncé',
		'saffron'      => 'Safran',
		'saffron-deep' => 'Safran foncé',
		'forest'       => 'Vert forêt',
	);
	return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
}

/**
 * Normalise une couleur hexadécimale.
 *
 * @param string $value   Valeur candidate.
 * @param string $default Valeur de repli.
 * @return string
 */
function fdnp_sanitize_hex( $value, $default ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^#([0-9a-fA-F]{3})$/', $value, $m ) ) {
		$value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
	}
	if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) {
		return strtolower( $value );
	}
	return $default;
}

/**
 * Convertit #rrggbb en [r, g, b].
 *
 * @param string $hex Couleur.
 * @return array
 */
function fdnp_hex_to_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return array( 0, 0, 0 );
	}
	return array(
		hexdec( substr( $hex, 0, 2 ) ),
		hexdec( substr( $hex, 2, 2 ) ),
		hexdec( substr( $hex, 4, 2 ) ),
	);
}

/**
 * Palette active (réglages enregistrés + repli sur les valeurs usine).
 *
 * @return array
 */
function fdnp_get_palette() {
	$defaults = fdnp_default_palette();
	$saved    = get_option( 'fdnp_palette', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$out = array();
	foreach ( $defaults as $key => $default ) {
		$out[ $key ] = isset( $saved[ $key ] ) ? fdnp_sanitize_hex( $saved[ $key ], $default ) : $default;
	}
	return $out;
}

/**
 * CSS des variables de palette.
 *
 * @param array $palette Palette.
 * @return string
 */
function fdnp_palette_css( $palette ) {
	$paper = fdnp_hex_to_rgb( $palette['paper'] );
	$ink   = fdnp_hex_to_rgb( $palette['ink'] );
	$rules = array();
	foreach ( $palette as $key => $hex ) {
		$rules[] = '--' . $key . ':' . $hex;
	}
	$rules[] = '--paper-rgb:' . implode( ',', $paper );
	$rules[] = '--ink-rgb:' . implode( ',', $ink );
	// Teintes dérivées (bordures, séparateurs).
	$rules[] = '--line:rgba(' . implode( ',', $ink ) . ',0.2)';
	$rules[] = '--line-strong:rgba(' . implode( ',', $ink ) . ',0.55)';
	$rules[] = '--line-light:rgba(' . implode( ',', $paper ) . ',0.26)';
	return ':root{' . implode( ';', $rules ) . ';}';
}

/**
 * Injecte les variables de palette dans le head public.
 */
function fdnp_print_palette_vars() {
	$palette = fdnp_get_palette();
	echo "<style id=\"fdnp-palette-vars\">" . fdnp_palette_css( $palette ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'fdnp_print_palette_vars', 100 );

/**
 * Enregistre la palette depuis l’éditeur en direct (AJAX, administrateurs uniquement).
 */
function fdnp_ajax_save_palette() {
	if ( ! check_ajax_referer( 'fdnp_palette', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Session expirée. Rechargez la page.' ), 403 );
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( array( 'message' => 'Action non autorisée.' ), 403 );
	}
	$defaults = fdnp_default_palette();

	// Réinitialisation : on supprime l’option pour revenir aux réglages usine.
	if ( ! empty( $_POST['reset'] ) ) {
		delete_option( 'fdnp_palette' );
		wp_send_json_success(
			array(
				'palette' => $defaults,
				'css'     => fdnp_palette_css( $defaults ),
				'reset'   => true,
				'message' => 'Palette d’origine restaurée.',
			)
		);
	}

	$raw  = isset( $_POST['palette'] ) ? wp_unslash( $_POST['palette'] ) : '';
	$data = json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	$palette = array();
	foreach ( $defaults as $key => $default ) {
		$candidate       = isset( $data[ $key ] ) ? (string) $data[ $key ] : $default;
		$palette[ $key ] = fdnp_sanitize_hex( $candidate, $default );
	}
	update_option( 'fdnp_palette', $palette, false );
	wp_send_json_success(
		array(
			'palette' => $palette,
			'css'     => fdnp_palette_css( $palette ),
			'message' => 'Palette enregistrée.',
		)
	);
}
add_action( 'wp_ajax_fdnp_save_palette', 'fdnp_ajax_save_palette' );

/* ==========================================================================
   Liens automatiques vers les fiches Personnages
   ========================================================================== */

/**
 * Transforme un nom en expression régulière tolérante
 * (apostrophes droites/courbes, espaces insécables, tirets, casse).
 *
 * @param string $name Nom.
 * @return string
 */
function fdnp_name_regex( $name ) {
	$chars = preg_split( '//u', $name, -1, PREG_SPLIT_NO_EMPTY );
	$out   = '';
	foreach ( $chars as $ch ) {
		if ( "'" === $ch || '’' === $ch || '‘' === $ch ) {
			$out .= "['’‘]";
		} elseif ( ' ' === $ch || "\xC2\xA0" === $ch ) {
			$out .= '\s+';
		} elseif ( '-' === $ch ) {
			$out .= '[-‐‑–]?';
		} else {
			$out .= preg_quote( $ch, '/' );
		}
	}
	return '/(?<![\p{L}\p{N}])' . $out . '(?![\p{L}\p{N}])/iu';
}

/**
 * Index des noms de personnages (nom affiché, alias, URL de la fiche).
 *
 * @return array
 */
function fdnp_personnages_links_index() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = array();
	$posts = get_posts(
		array(
			'post_type'      => 'personnage',
			'post_status'    => 'publish',
			'posts_per_page' => 120,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	if ( empty( $posts ) ) {
		return $index;
	}

	// Alias et variantes orthographiques rencontrés dans les textes du recueil.
	$aliases = array(
		'raniero-cantalamessa'      => array( 'Raniero Cantalamessa', 'Cantalamessa' ),
		'tadeusz-styczen'           => array( 'Tadeusz Styczeń', 'Tadeusz Styczen' ),
		'michael-o-carroll'         => array( 'Michael O’Carroll', "Michael O'Carroll" ),
		'hilda-walmesley'           => array( 'Hilda Walmesley', 'Hilda Rose Walmesley' ),
		'marie-de-saint-sebastien'  => array( 'Sœur Marie de Saint-Sébastien', 'Sour Marie de Saint-Sébastien', 'Marie de Saint-Sébastien' ),
		'louise-marguerite'         => array( 'Sœur Louise Marguerite', 'Sour Louise Marguerite', 'Louise Marguerite' ),
		'gervais-quenard'           => array( 'Père Gervais Quénard', 'Gervais Quénard' ),
		'eugenia-ravasio'           => array( 'Eugenia Ravasio', 'Eugenia' ),
		'emile-guerry'              => array( 'Émile Guerry', 'Emile Guerry' ),
		'marcelino-olaechea'        => array( 'Marcelino Olaechea Loizaga', 'Marcelino Olaechea' ),
		'rafael-gonzalez-moralejo'  => array( 'Rafael González Moralejo', 'Rafael Gonzalez Moralejo' ),
		'antonio-ferreira-gomes'    => array( 'António Ferreira Gomes', 'Antonio Ferreira Gomes' ),
		'malcolm-mac-eachern'       => array( 'Malcolm A. Mac Eachern', 'Malcolm Mac Eachern', 'Malcolm MacEachern' ),
		'janvier-likouai-medja'     => array( 'Janvier Likouai Medja', 'J. Likouai Medja' ),
		'francois-marie-picaud'     => array( 'François-Marie Picaud', 'Francois-Marie Picaud' ),
		'timothee-urquiri'          => array( 'Timothée Urquiri', 'Timothee Urquiri' ),
		'leticia-van-hissenhoven'   => array( 'Leticia Van Hissenhoven' ),
		'maria-van-der-aa'          => array( 'Maria van der Aa' ),
		'rosa-del-carmen-allende'   => array( 'Rosa del Carmen Allende' ),
		'joseph-arnaouti'           => array( 'Joseph Arnaouti' ),
		'alexandre-caillot'         => array( 'Alexandre Caillot' ),
		'paul-waldron'              => array( 'Paul Waldron' ),
		'albert-cousineau'          => array( 'Albert Cousineau' ),
		'delia-lyons'               => array( 'Délia Lyons', 'Delia Lyons' ),
		'maureen-smiles'            => array( 'Maureen Smiles' ),
		'xavier-picaza'             => array( 'Xavier Picaza' ),
		'giovanni-giavini'          => array( 'Giovanni Giavini' ),
		'manfred-forderer'          => array( 'Manfred Forderer' ),
		'thomas-petrisko'           => array( 'Thomas Petrisko' ),
		'jean-galot'                => array( 'Jean Galot' ),
		'felipe-arizmendi'          => array( 'Felipe Arizmendi' ),
		'pie-xii'                   => array( 'Pie XII' ),
	);

	$entries = array();
	foreach ( $posts as $post ) {
		$name = trim( html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $name || false !== strpos( $name, 'Minima' ) ) {
			continue;
		}
		$names = array( $name );
		// Retire un éventuel titre de civilité en tête pour permettre aussi le nom seul.
		$stripped = preg_replace( '/^(Mgr|Mère|Père|Sœur|Sour)\s+/iu', '', $name );
		if ( $stripped && $stripped !== $name ) {
			$names[] = $stripped;
		}
		if ( isset( $aliases[ $post->post_name ] ) ) {
			$names = array_merge( $aliases[ $post->post_name ], $names );
		}
		$names = array_values( array_unique( array_filter( $names ) ) );
		$url   = get_permalink( $post );
		foreach ( $names as $alias ) {
			$entries[] = array(
				'slug'  => $post->post_name,
				'name'  => $alias,
				'regex' => fdnp_name_regex( $alias ),
				'url'   => $url,
			);
		}
	}

	// Les noms les plus longs d’abord (ex. « Raniero Cantalamessa » avant « Cantalamessa »).
	usort(
		$entries,
		function ( $a, $b ) {
			return mb_strlen( $b['name'] ) <=> mb_strlen( $a['name'] );
		}
	);
	$index = $entries;
	return $index;
}

/**
 * Ajoute des liens vers les fiches Personnages dans un texte ou un fragment HTML.
 * Par défaut, chaque personnage n’est lié qu’à sa première mention dans le bloc.
 * Les liens déjà présents et les balises script/style/code/pre sont préservés.
 *
 * @param string $text         Texte ou HTML.
 * @param bool   $once         Une seule occurrence par personnage dans le bloc.
 * @param string $exclude_slug Slug d’une fiche à ne pas lier (ex. la fiche courante).
 * @return string
 */
function fdnp_link_personnages( $text, $once = true, $exclude_slug = '' ) {
	if ( ! is_string( $text ) || '' === $text ) {
		return $text;
	}
	$index = fdnp_personnages_links_index();
	if ( empty( $index ) ) {
		return $text;
	}
	$parts = preg_split( '/(<[^>]*>)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return $text;
	}

	$used     = array();
	$tokens   = array();
	$in_anchor = 0;
	$skip      = 0;

	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			if ( preg_match( '#^<a[\s>]#i', $part ) ) {
				$in_anchor++;
			} elseif ( preg_match( '#^</a\s*>#i', $part ) && $in_anchor > 0 ) {
				$in_anchor--;
			} elseif ( preg_match( '#^<(script|style|code|pre)[\s>]#i', $part ) ) {
				$skip++;
			} elseif ( preg_match( '#^</(script|style|code|pre)\s*>#i', $part ) && $skip > 0 ) {
				$skip--;
			}
			continue;
		}
		if ( $in_anchor > 0 || $skip > 0 ) {
			continue;
		}

		foreach ( $index as $entry ) {
			if ( isset( $used[ $entry['slug'] ] ) || ( '' !== $exclude_slug && $entry['slug'] === $exclude_slug ) ) {
				continue;
			}
			$part = preg_replace_callback(
				$entry['regex'],
				function ( $m ) use ( &$used, &$tokens, $entry ) {
					$used[ $entry['slug'] ] = true;
					$key                    = "\x01" . count( $tokens ) . "\x02";
					$tokens[ $key ]         = '<a class="personnage-link" href="' . esc_url( $entry['url'] ) . '">' . $m[0] . '</a>';
					return $key;
				},
				$part,
				1
			);
		}
		$parts[ $i ] = $part;
	}

	$out = implode( '', $parts );
	return $tokens ? strtr( $out, $tokens ) : $out;
}

/**
 * Applique les liens Personnages au contenu principal (lettres, fiches, pages).
 *
 * @param string $content Contenu.
 * @return string
 */
function fdnp_link_personnages_content( $content ) {
	if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$exclude = '';
	if ( 'personnage' === get_post_type() ) {
		$exclude = (string) get_post_field( 'post_name', get_the_ID() );
	}
	return fdnp_link_personnages( $content, true, $exclude );
}
add_filter( 'the_content', 'fdnp_link_personnages_content', 20 );

/* ==========================================================================
   Mise à niveau du contenu à la mise à jour du thème
   ========================================================================== */

/**
 * Complète les contenus structurants créés à l’activation (nouvelles fiches Personnages)
 * sans jamais modifier les fiches existantes.
 */
function fdnp_maybe_upgrade_content() {
	$version = (int) get_option( 'fdnp_content_version', 1 );
	if ( $version >= 2 ) {
		return;
	}
	if ( post_type_exists( 'personnage' ) && function_exists( 'fdnp_install_personnages' ) ) {
		fdnp_install_personnages();
	}
	update_option( 'fdnp_content_version', 2, false );
}
add_action( 'init', 'fdnp_maybe_upgrade_content', 30 );

/**
 * Masque la barre d’administration WordPress sur mobile côté public :
 * la barre de navigation du thème reste ainsi collée au bord supérieur.
 *
 * @param bool $show Afficher la barre.
 * @return bool
 */
function fdnp_hide_admin_bar_on_mobile( $show ) {
	if ( ! is_admin() && function_exists( 'wp_is_mobile' ) && wp_is_mobile() ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'fdnp_hide_admin_bar_on_mobile', 20 );
