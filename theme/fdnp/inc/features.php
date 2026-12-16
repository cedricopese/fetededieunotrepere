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
 * Les réglages DEV sont-ils masqués sur le site public ?
 * Option « Masquer les réglages DEV » dans Réglages → FDNP.
 *
 * @return bool
 */
function fdnp_dev_is_hidden() {
	return '1' === (string) get_option( 'fdnp_hide_dev', '0' );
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
	register_setting(
		'fdnp_settings',
		'fdnp_hide_dev',
		array(
			'type'              => 'string',
			'sanitize_callback' => function ( $value ) {
				return empty( $value ) ? '0' : '1';
			},
			'default'           => '0',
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
	$hide_dev  = fdnp_dev_is_hidden();
	$palette   = fdnp_get_palette();
	$defaults  = fdnp_default_palette();
	$is_custom = $palette !== $defaults;
	$reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=fdnp_reset_palette' ), 'fdnp_reset_palette' );
	?>
	<div class="wrap">
		<h1>FDNP — Réglages du thème</h1>
		<?php settings_errors(); ?>

		<h2 class="title">Site public et réglages DEV</h2>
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
				<tr>
					<th scope="row">Réglages DEV</th>
					<td>
						<label for="fdnp_hide_dev">
							<input type="checkbox" id="fdnp_hide_dev" name="fdnp_hide_dev" value="1" <?php checked( $hide_dev ); ?>>
							Masquer les réglages DEV sur le site public
						</label>
						<p class="description">
							Lorsque cette option est cochée, le bouton <strong>DEV · Réglages</strong> et le panneau de réglages en direct (palette, typographie, couleurs des sections, carrousel 3D) ne sont plus affichés sur le site public, même pour les administrateurs. Les réglages enregistrés restent actifs.
							<?php if ( $hide_dev ) : ?>
								<br><strong>État actuel : les réglages DEV sont masqués.</strong>
							<?php else : ?>
								<br><strong>État actuel : les réglages DEV sont visibles pour les administrateurs.</strong>
							<?php endif; ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Enregistrer les réglages' ); ?>
		</form>

		<h2 class="title" style="margin-top:2.4em;">Palette de couleurs</h2>
		<?php if ( $hide_dev ) : ?>
			<p><strong>Les réglages DEV sont actuellement masqués sur le site public.</strong> Décochez l’option « Masquer les réglages DEV » ci-dessus et enregistrez pour réafficher le bouton DEV.</p>
		<?php endif; ?>
		<p>
			La palette se modifie en direct sur le site : une fois connecté en administrateur, cliquez sur le bouton <strong>DEV · Réglages</strong> placé en bas à droite de chaque page publique, réglez les couleurs puis cliquez sur <strong>Enregistrer</strong>.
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
	// Libellés de repli : l’éditeur DEV affiche dynamiquement « Couleur #HEX ».
	$labels = array(
		'paper'        => 'Couleur 01',
		'paper-2'      => 'Couleur 02',
		'sand'         => 'Couleur 03',
		'cream'        => 'Couleur 04',
		'ink'          => 'Couleur 05',
		'ink-soft'     => 'Couleur 06',
		'muted'        => 'Couleur 07',
		'flame'        => 'Couleur 08',
		'flame-dark'   => 'Couleur 09',
		'saffron'      => 'Couleur 10',
		'saffron-deep' => 'Couleur 11',
		'forest'       => 'Couleur 12',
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

/* ==========================================================================
   Typographie éditable par élément (Google Fonts + Fontshare)
   ========================================================================== */

/**
 * Catalogue complet des polices (Google Fonts + Fontshare).
 *
 * @return array
 */
function fdnp_font_catalog() {
	static $catalog = null;
	if ( null === $catalog ) {
		$file = get_template_directory() . '/assets/data/fonts-catalog.json';
		$data = array();
		if ( file_exists( $file ) ) {
			$decoded = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_array( $decoded ) ) {
				$data = $decoded;
			}
		}
		$catalog = array(
			'google'    => isset( $data['google'] ) && is_array( $data['google'] ) ? $data['google'] : array(),
			'fontshare' => isset( $data['fontshare'] ) && is_array( $data['fontshare'] ) ? $data['fontshare'] : array(),
		);
	}
	return $catalog;
}

/**
 * Identifiants valides des familles de polices.
 *
 * @return array
 */
function fdnp_font_valid_ids() {
	static $valid = null;
	if ( null === $valid ) {
		$catalog = fdnp_font_catalog();
		$valid   = array();
		foreach ( array_keys( $catalog['google'] ) as $name ) {
			$valid[ 'g:' . $name ] = true;
		}
		foreach ( array_keys( $catalog['fontshare'] ) as $name ) {
			$valid[ 'f:' . $name ] = true;
		}
	}
	return $valid;
}

/**
 * Normalise un identifiant de police (compatibilité anciennes valeurs sans préfixe).
 *
 * @param string $id Identifiant ou nom.
 * @return string
 */
function fdnp_normalize_font_id( $id ) {
	$id = trim( (string) $id );
	if ( '' === $id ) {
		return '';
	}
	if ( false === strpos( $id, ':' ) ) {
		$id = 'g:' . $id;
	}
	$valid = fdnp_font_valid_ids();
	return isset( $valid[ $id ] ) ? $id : '';
}

/**
 * Pile CSS de repli pour une famille.
 *
 * @param string $id Identifiant (g:Nom ou f:Nom).
 * @return string
 */
function fdnp_font_stack( $id ) {
	$id = fdnp_normalize_font_id( $id );
	if ( '' === $id ) {
		return '"Poppins", system-ui, -apple-system, "Segoe UI", sans-serif';
	}
	list( $provider, $name ) = explode( ':', $id, 2 );
	$catalog = fdnp_font_catalog();
	$cat     = 'sans';
	if ( 'g' === $provider && isset( $catalog['google'][ $name ] ) ) {
		$cat = $catalog['google'][ $name ]['cat'];
	} elseif ( 'f' === $provider && isset( $catalog['fontshare'][ $name ] ) ) {
		$cat = $catalog['fontshare'][ $name ]['cat'];
	}
	$fallbacks = array(
		'serif'      => 'Georgia, "Times New Roman", serif',
		'sans'       => 'system-ui, -apple-system, "Segoe UI", sans-serif',
		'display'    => 'Georgia, "Times New Roman", serif',
		'handwriting'=> 'cursive',
		'mono'       => 'Consolas, "Courier New", monospace',
	);
	$fallback = isset( $fallbacks[ $cat ] ) ? $fallbacks[ $cat ] : $fallbacks['sans'];
	return '"' . addcslashes( $name, '"\\' ) . '", ' . $fallback;
}

/**
 * URL de la feuille de style d’une famille (Google Fonts ou Fontshare).
 *
 * @param string $id Identifiant.
 * @return string
 */
function fdnp_font_url( $id ) {
	$id = fdnp_normalize_font_id( $id );
	if ( '' === $id ) {
		return '';
	}
	list( $provider, $name ) = explode( ':', $id, 2 );
	$catalog = fdnp_font_catalog();
	if ( 'g' === $provider && isset( $catalog['google'][ $name ] ) ) {
		$entry = $catalog['google'][ $name ];
		return 'https://fonts.googleapis.com/css2?family=' . str_replace( '%20', '+', rawurlencode( $name ) ) . ':' . $entry['v'] . '&display=swap';
	}
	if ( 'f' === $provider && isset( $catalog['fontshare'][ $name ] ) ) {
		$entry = $catalog['fontshare'][ $name ];
		return 'https://api.fontshare.com/v2/css?f[]=' . rawurlencode( $entry['slug'] ) . '@' . $entry['w'] . '&display=swap';
	}
	return '';
}

/**
 * Valeurs avancées par défaut (vides = automatique / style du thème).
 *
 * @return array
 */
function fdnp_default_typography_advanced() {
	return array(
		'size'       => '',
		'weight'     => '',
		'lineHeight' => '',
		'variant'    => '',
		'style'      => '',
	);
}

/**
 * Typographie d’origine par élément.
 *
 * @return array
 */
function fdnp_default_typography() {
	$base = fdnp_default_typography_advanced();
	return array(
		'display' => array_merge( $base, array( 'family' => 'g:EB Garamond' ) ),
		'body'    => array_merge( $base, array( 'family' => 'g:Poppins' ) ),
		'letter'  => array_merge( $base, array( 'family' => 'g:Poppins' ) ),
		'quote'   => array_merge( $base, array( 'family' => 'g:EB Garamond' ) ),
		'button'  => array_merge( $base, array( 'family' => 'g:EB Garamond' ) ),
		'menu'    => array_merge( $base, array( 'family' => 'g:EB Garamond' ) ),
	);
}

/**
 * Libellés des groupes typographiques.
 *
 * @return array
 */
function fdnp_typography_labels() {
	return array(
		'display' => 'Titres & display',
		'body'    => 'Textes & interface',
		'letter'  => 'Textes des lettres',
		'quote'   => 'Citations',
		'button'  => 'Boutons',
		'menu'    => 'Menu & navigation',
	);
}

/**
 * Sélecteurs CSS ciblés par groupe pour les propriétés avancées.
 *
 * @return array
 */
function fdnp_typography_rules() {
	return array(
		'display' => '.display, h1, h2, h3, h4, h5, h6, .chiffre__num, .chrono__year, .toc-part__num, .chiffre--range .chiffre__num i',
		'body'    => '.lead, .kicker, .section-head__lead, .hero__lead, .site-foot__statement, .acc__content p, .toc-part__intro p:not(.kicker), .years__intro, .manifeste__cols p, .apropos-intro__text p, .apropos-sources__text p, .chrono__step > p:not(.chrono__span), .mission__text, .faq__aside-note, .letter-side__note, .letter-card__excerpt, .doc-row__excerpt, .site-foot__small, .site-foot__download-note, .site-foot__edition, .site-foot__bottom, .site-menu__desc, .site-menu__cite, .site-menu__parts a, .search-line input, .newsletter-form input, .site-foot__newsletter-head p, .perso-card__role, .letter-next__link .kicker, .archive-body__count, .letter-row__year, .p, p',
		'letter'  => '.letter-body, .letter-body p, .letter-body li, .letter-body h2, .letter-body h3, .letter-body h4, .letter-body ol.recueil-notes, .letter-body ol.recueil-notes li',
		'quote'   => '.letter-body .citation, .letter-body blockquote, .letter-body blockquote p, .letter-body q, .letter-intro, .quote-block p, .mission__quote blockquote, .site-menu__quote',
		'button'  => '.btn, .chip, .filter-btn, .pagination a, .pagination .current, .letter-next__link, .letter-next__title, .letter-next__link .kicker',
		'menu'    => '.site-menu__label, .site-menu__link, .site-menu__num, .site-menu__desc, .site-menu__cite, .site-menu__parts a, .site-menu__parts span, .menu-toggle__label, .brand__name, .site-head__note',
	);
}

/**
 * Nettoie une typographie reçue.
 *
 * @param mixed $data Données.
 * @return array
 */
function fdnp_sanitize_typography( $data ) {
	$defaults = fdnp_default_typography();
	$out      = array();
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	$variants = array( '', 'normal', 'small-caps', 'all-small-caps', 'unicase', 'titling-caps', 'oldstyle-nums', 'lining-nums' );
	$styles   = array( '', 'normal', 'italic', 'oblique' );
	foreach ( $defaults as $key => $default ) {
		$raw = isset( $data[ $key ] ) ? $data[ $key ] : array();
		if ( is_string( $raw ) ) {
			$raw = array( 'family' => $raw );
		}
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$family = isset( $raw['family'] ) ? fdnp_normalize_font_id( $raw['family'] ) : '';
		if ( '' === $family ) {
			$family = $default['family'];
		}
		$size = isset( $raw['size'] ) ? preg_replace( '/[^0-9.]/', '', (string) $raw['size'] ) : '';
		if ( '' !== $size ) {
			$size_num = (float) $size;
			$size     = ( $size_num >= 4 && $size_num <= 400 ) ? rtrim( rtrim( number_format( $size_num, 2, '.', '' ), '0' ), '.' ) : '';
		}
		$weight = isset( $raw['weight'] ) && '' !== $raw['weight'] ? (int) $raw['weight'] : 0;
		$weight = ( $weight >= 100 && $weight <= 900 && 0 === $weight % 100 ) ? (string) $weight : '';
		$lh     = isset( $raw['lineHeight'] ) ? (float) $raw['lineHeight'] : 0;
		$lh     = ( $lh >= 0.5 && $lh <= 3 ) ? rtrim( rtrim( number_format( $lh, 3, '.', '' ), '0' ), '.' ) : '';
		$variant = isset( $raw['variant'] ) ? (string) $raw['variant'] : '';
		$variant = in_array( $variant, $variants, true ) ? $variant : '';
		$style   = isset( $raw['style'] ) ? (string) $raw['style'] : '';
		$style   = in_array( $style, $styles, true ) ? $style : '';
		$out[ $key ] = array(
			'family'     => $family,
			'size'       => $size,
			'weight'     => $weight,
			'lineHeight' => $lh,
			'variant'    => $variant,
			'style'      => $style,
		);
	}
	return $out;
}

/**
 * Typographie active (option enregistrée + repli sur les valeurs d’origine).
 *
 * @return array
 */
function fdnp_get_typography() {
	$saved = get_option( 'fdnp_typography', array() );
	return fdnp_sanitize_typography( is_array( $saved ) ? $saved : array() );
}

/**
 * CSS des variables de polices.
 *
 * @param array $typography Typographie.
 * @return string
 */
function fdnp_typography_css( $typography ) {
	$defaults = fdnp_default_typography();
	$rules    = array();
	foreach ( $defaults as $key => $default ) {
		$family  = isset( $typography[ $key ]['family'] ) ? $typography[ $key ]['family'] : $default['family'];
		$rules[] = '--font-' . $key . ':' . fdnp_font_stack( $family );
	}
	return ':root{' . implode( ';', $rules ) . ';}';
}

/**
 * CSS des propriétés typographiques avancées (taille, graisse, interlignage, variante, style).
 *
 * @param array $typography Typographie.
 * @return string
 */
function fdnp_typography_override_css( $typography ) {
	$rules_map = fdnp_typography_rules();
	$css       = '';
	foreach ( $rules_map as $key => $selectors ) {
		if ( ! isset( $typography[ $key ] ) || ! is_array( $typography[ $key ] ) ) {
			continue;
		}
		$item  = $typography[ $key ];
		$decls = array();
		if ( ! empty( $item['size'] ) ) {
			$decls[] = 'font-size:' . $item['size'] . 'px !important';
		}
		if ( ! empty( $item['weight'] ) ) {
			$decls[] = 'font-weight:' . $item['weight'] . ' !important';
		}
		if ( ! empty( $item['lineHeight'] ) ) {
			$decls[] = 'line-height:' . $item['lineHeight'] . ' !important';
		}
		if ( ! empty( $item['variant'] ) ) {
			$decls[] = 'font-variant:' . $item['variant'] . ' !important';
		}
		if ( ! empty( $item['style'] ) ) {
			$decls[] = 'font-style:' . $item['style'] . ' !important';
		}
		if ( $decls ) {
			$css .= $selectors . '{' . implode( ';', $decls ) . '}';
		}
	}
	return $css;
}

/* ==========================================================================
   Presets de réglages (palette + typographie + couleurs de sections)
   ========================================================================== */

/**
 * Presets enregistrés.
 *
 * @return array
 */
function fdnp_get_palette_presets() {
	$presets = get_option( 'fdnp_palette_presets', array() );
	return is_array( $presets ) ? array_values( $presets ) : array();
}

/**
 * Nettoie une palette reçue (JSON ou tableau).
 *
 * @param mixed $raw Données brutes.
 * @return array
 */
function fdnp_sanitize_palette_input( $raw ) {
	if ( is_string( $raw ) ) {
		$raw = json_decode( wp_unslash( $raw ), true );
	}
	if ( ! is_array( $raw ) ) {
		$raw = array();
	}
	$defaults = fdnp_default_palette();
	$palette  = array();
	foreach ( $defaults as $key => $default ) {
		$candidate       = isset( $raw[ $key ] ) ? (string) $raw[ $key ] : $default;
		$palette[ $key ] = fdnp_sanitize_hex( $candidate, $default );
	}
	return $palette;
}

/**
 * Injecte les variables de palette, de typographie et les surcharges typographiques.
 */
function fdnp_print_palette_vars() {
	$palette = fdnp_get_palette();
	$typo    = fdnp_get_typography();
	echo "<style id=\"fdnp-palette-vars\">" . fdnp_palette_css( $palette ) . fdnp_typography_css( $typo ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	echo "<style id=\"fdnp-typo-overrides\">" . fdnp_typography_override_css( $typo ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'fdnp_print_palette_vars', 100 );

/**
 * Enregistre les réglages (palette, typographie, couleurs de sections) et les presets
 * depuis l’éditeur en direct (AJAX, administrateurs uniquement).
 */
function fdnp_ajax_save_palette() {
	if ( ! check_ajax_referer( 'fdnp_palette', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Session expirée. Rechargez la page.' ), 403 );
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( array( 'message' => 'Action non autorisée.' ), 403 );
	}
	$defaults      = fdnp_default_palette();
	$typo_defaults = fdnp_default_typography();
	$preset_action = isset( $_POST['preset_action'] ) ? sanitize_key( wp_unslash( $_POST['preset_action'] ) ) : '';

	// Enregistrement d’un preset complet (couleurs + typographie + couleurs de sections).
	if ( 'save' === $preset_action ) {
		$name = isset( $_POST['preset_name'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_name'] ) ) : '';
		if ( '' === trim( $name ) ) {
			wp_send_json_error( array( 'message' => 'Donnez un nom au preset.' ), 400 );
		}
		$name      = mb_substr( trim( $name ), 0, 60 );
		$palette   = fdnp_sanitize_palette_input( isset( $_POST['palette'] ) ? $_POST['palette'] : '' );
		$typo_data = isset( $_POST['typography'] ) ? json_decode( wp_unslash( $_POST['typography'] ), true ) : array();
		$typo      = fdnp_sanitize_typography( $typo_data );
		$sections  = fdnp_sanitize_section_colors( isset( $_POST['section_colors'] ) ? $_POST['section_colors'] : array() );
		$presets   = fdnp_get_palette_presets();
		$found     = false;
		foreach ( $presets as $index => $preset ) {
			if ( isset( $preset['name'] ) && mb_strtolower( $preset['name'] ) === mb_strtolower( $name ) ) {
				$presets[ $index ]['palette']       = $palette;
				$presets[ $index ]['typography']    = $typo;
				$presets[ $index ]['sectionColors'] = $sections;
				$presets[ $index ]['updated']       = time();
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			$presets[] = array(
				'id'            => 'p_' . substr( md5( $name . '|' . microtime( true ) ), 0, 10 ),
				'name'          => $name,
				'palette'       => $palette,
				'typography'    => $typo,
				'sectionColors' => $sections,
				'updated'       => time(),
			);
		}
		if ( count( $presets ) > 40 ) {
			$presets = array_slice( $presets, -40 );
		}
		update_option( 'fdnp_palette_presets', array_values( $presets ), false );
		wp_send_json_success(
			array(
				'presets' => array_values( $presets ),
				'message' => 'Preset « ' . $name . ' » enregistré.',
			)
		);
	}

	// Suppression d’un preset.
	if ( 'delete' === $preset_action ) {
		$id      = isset( $_POST['preset_id'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_id'] ) ) : '';
		$presets = array_values(
			array_filter(
				fdnp_get_palette_presets(),
				function ( $preset ) use ( $id ) {
					return ! isset( $preset['id'] ) || $preset['id'] !== $id;
				}
			)
		);
		update_option( 'fdnp_palette_presets', $presets, false );
		wp_send_json_success(
			array(
				'presets' => $presets,
				'message' => 'Preset supprimé.',
			)
		);
	}

	// Réinitialisation complète : palette, typographie et couleurs de sections.
	if ( ! empty( $_POST['reset'] ) ) {
		delete_option( 'fdnp_palette' );
		delete_option( 'fdnp_typography' );
		delete_option( 'fdnp_section_colors' );
		wp_send_json_success(
			array(
				'palette'       => $defaults,
				'typography'    => $typo_defaults,
				'sectionColors' => array(),
				'presets'       => fdnp_get_palette_presets(),
				'message'       => 'Réglages d’origine restaurés.',
			)
		);
	}

	// Enregistrement des réglages actifs.
	$palette = fdnp_sanitize_palette_input( isset( $_POST['palette'] ) ? $_POST['palette'] : '' );
	update_option( 'fdnp_palette', $palette, false );
	if ( isset( $_POST['typography'] ) ) {
		$typo_data = json_decode( wp_unslash( $_POST['typography'] ), true );
		$typography = fdnp_sanitize_typography( $typo_data );
		update_option( 'fdnp_typography', $typography, false );
	} else {
		$typography = fdnp_get_typography();
	}
	if ( isset( $_POST['section_colors'] ) ) {
		$section_colors = fdnp_sanitize_section_colors( wp_unslash( $_POST['section_colors'] ) );
		update_option( 'fdnp_section_colors', $section_colors, false );
	} else {
		$section_colors = fdnp_get_section_colors();
	}
	wp_send_json_success(
		array(
			'palette'       => $palette,
			'typography'    => $typography,
			'sectionColors' => $section_colors,
			'presets'       => fdnp_get_palette_presets(),
			'message'       => 'Réglages enregistrés.',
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
	$slide_render = function_exists( 'fdnp_is_rendering_letter_slide' ) && fdnp_is_rendering_letter_slide();
	if ( is_admin() || is_feed() || ( ! $slide_render && ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) ) ) {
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
 * Crée les pages légales si elles n’existent pas (ou les met à jour si $overwrite).
 *
 * @param bool $overwrite Mettre à jour les pages existantes.
 */
function fdnp_install_legal_pages( $overwrite = false ) {
	$email       = 'contact@fetededieunotrepere.fr';
	$email_html  = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	$privacy_url = home_url( '/politique-de-confidentialite/' );
	$updated     = date_i18n( 'j F Y' );
	$publisher      = 'Cédric Opese';
	$publisher_html = '<a href="https://cedricopese.com" target="_blank" rel="noopener">Cédric Opese</a>';
	$site_manager   = 'Olivier Tavano';

	$mentions = '<h2>Éditeur du site</h2>'
		. '<p>Le site <strong>fetededieunotrepere.fr</strong> est un site documentaire indépendant consacré aux demandes d’une fête liturgique en l’honneur de Dieu le Père. Il est édité à titre non professionnel par ' . esc_html( $site_manager ) . ', responsable du site, joignable à l’adresse suivante : ' . $email_html . '.</p>'
		. '<h2>Responsable de la publication</h2>'
		. '<p>Le responsable de la publication est ' . $publisher_html . '.</p>'
		. '<h2>Hébergement</h2>'
		. '<p>Le site est hébergé par OVH SAS (OVHcloud), 2 rue Kellermann, 59100 Roubaix, France.</p>'
		. '<h2>Propriété intellectuelle</h2>'
		. '<p>Les textes reproduits proviennent du recueil <em>Fêter notre Père et semer la joie</em>, volume II, établi par le père Michel Corteville. Les illustrations sont issues de l’ouvrage. Toute reproduction, même partielle, doit mentionner la source et respecter les droits des auteurs et des ayants droit, en particulier pour les illustrations.</p>'
		. '<p>Le site reproduit ces documents à des fins documentaires, patrimoniales et de recherche, sans but lucratif. Si vous êtes titulaire de droits sur un contenu reproduit et souhaitez une correction ou un retrait, vous pouvez écrire à l’adresse de contact ci-dessus.</p>'
		. '<h2>Responsabilité</h2>'
		. '<p>Fête de Dieu Notre Père est un site documentaire indépendant, sans lien officiel avec le Saint-Siège, une conférence épiscopale ou une congrégation religieuse. L’éditeur s’efforce d’assurer l’exactitude des informations diffusées mais ne peut garantir l’absence d’erreurs ou d’omissions. Les liens vers des sites externes ne sauraient engager sa responsabilité.</p>'
		. '<h2>Données personnelles et cookies</h2>'
		. '<p>Le traitement des données personnelles et l’usage des cookies sont décrits dans la <a href="' . esc_url( $privacy_url ) . '">politique de confidentialité</a>.</p>'
		. '<h2>Droit applicable</h2>'
		. '<p>Les présentes mentions légales sont soumises au droit français. Dernière mise à jour : ' . esc_html( $updated ) . '.</p>';

	$confidentialite = '<h2>Responsable du traitement</h2>'
		. '<p>Le responsable du traitement des données personnelles collectées sur le site <strong>fetededieunotrepere.fr</strong> est ' . esc_html( $site_manager ) . ', responsable du site, joignable à l’adresse suivante : ' . $email_html . '.</p>'
		. '<h2>Données collectées</h2>'
		. '<p>Le site ne collecte que les données strictement nécessaires à son fonctionnement :</p>'
		. '<ul><li><strong>Lettre d’information</strong> : l’adresse e-mail que vous saisissez volontairement dans le formulaire d’inscription situé en pied de page.</li><li><strong>Formulaire de contact</strong> : le nom et prénom, l’adresse e-mail, l’objet et le message que vous saisissez volontairement sur la page Contact.</li><li><strong>Journaux de connexion</strong> : les données techniques (adresse IP, date et heure, type de navigateur, pages consultées) générées automatiquement par le serveur de l’hébergeur pour assurer la sécurité et le bon fonctionnement du site.</li></ul>'
		. '<p>Aucune autre donnée personnelle n’est demandée : la lecture des lettres et documents ne nécessite ni compte ni inscription.</p>'
		. '<h2>Finalités et bases légales</h2>'
		. '<ul><li><strong>Envoi des nouvelles du recueil</strong> : votre adresse e-mail est utilisée pour vous informer des nouvelles publications et mises en ligne, avec votre consentement, que vous pouvez retirer à tout moment.</li><li><strong>Réponse aux messages du formulaire de contact</strong> : le nom, l’adresse e-mail, l’objet et le message sont utilisés uniquement pour vous répondre, sur la base du consentement que vous exprimez en cochant la case prévue avant l’envoi.</li><li><strong>Sécurité et bon fonctionnement du site</strong> : les journaux techniques sont traités sur la base de l’intérêt légitime de l’éditeur à protéger le site contre les abus et incidents.</li></ul>'
		. '<h2>Destinataires des données</h2>'
		. '<p>Les adresses e-mail inscrites à la lettre d’information sont conservées dans la base de données du site et ne sont accessibles qu’à l’éditeur. Les messages envoyés par le formulaire de contact sont transmis par e-mail à l’adresse de contact du site et ne sont pas enregistrés dans la base de données du site ; ils ne sont accessibles qu’à l’éditeur. Ces données ne sont ni vendues, ni louées, ni cédées à des tiers. L’hébergeur OVH agit en qualité de sous-traitant technique pour l’hébergement et la sécurité du site.</p>'
		. '<h2>Durée de conservation</h2>'
		. '<p>Les adresses e-mail sont conservées jusqu’à votre désinscription ou jusqu’à la suppression de votre adresse sur demande. Les messages reçus par le formulaire de contact sont conservés le temps nécessaire au traitement de votre demande, puis supprimés. Les journaux techniques sont conservés pour la durée strictement nécessaire à la sécurité du site.</p>'
		. '<h2>Vos droits</h2>'
		. '<p>Conformément au Règlement général sur la protection des données (RGPD) et à la loi française Informatique et Libertés, vous disposez d’un droit d’accès, de rectification, d’effacement, de limitation, d’opposition et de portabilité de vos données. Vous pouvez exercer ces droits en écrivant à l’adresse de contact indiquée ci-dessus. Vous avez également le droit d’introduire une réclamation auprès de la CNIL (www.cnil.fr).</p>'
		. '<h2>Cookies et traceurs</h2>'
		. '<p>Le site n’utilise aucun cookie publicitaire, aucun outil de mesure d’audience et aucun traceur de réseaux sociaux. Seuls des cookies techniques strictement nécessaires au fonctionnement de WordPress sont utilisés pour les personnes connectées à l’espace d’administration. Aucun consentement préalable n’est donc requis pour la navigation publique.</p>'
		. '<h2>Hébergement et transferts</h2>'
		. '<p>Le site est hébergé par OVH SAS (OVHcloud), 2 rue Kellermann, 59100 Roubaix, France. Les données ne font pas l’objet de transfert en dehors de l’Union européenne.</p>'
		. '<h2>Modifications</h2>'
		. '<p>La présente politique peut être mise à jour pour tenir compte de l’évolution du site ou de la réglementation. Dernière mise à jour : ' . esc_html( $updated ) . '.</p>';

	$pages = array(
		'mentions-legales'             => array(
			'title'   => 'Mentions légales',
			'content' => $mentions,
		),
		'politique-de-confidentialite' => array(
			'title'   => 'Politique de confidentialité',
			'content' => $confidentialite,
		),
	);
	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			if ( $overwrite ) {
				wp_update_post(
					array(
						'ID'           => (int) $existing->ID,
						'post_title'   => $page['title'],
						'post_content' => wp_slash( $page['content'] ),
					)
				);
			}
			continue;
		}
		wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $page['title'],
				'post_name'      => $slug,
				'post_content'   => wp_slash( $page['content'] ),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);
	}
}

/**
 * Complète les contenus structurants créés à l’activation (nouvelles fiches Personnages,
 * pages légales, champs des personnages) et met à jour les pages légales.
 */
function fdnp_maybe_upgrade_content() {
	$version = (int) get_option( 'fdnp_content_version', 1 );
	if ( $version >= 6 ) {
		return;
	}
	if ( $version < 2 && post_type_exists( 'personnage' ) && function_exists( 'fdnp_install_personnages' ) ) {
		fdnp_install_personnages();
	}
	if ( $version < 3 ) {
		fdnp_install_legal_pages();
	}
	if ( $version < 4 ) {
		fdnp_install_legal_pages( true );
		if ( function_exists( 'fdnp_upgrade_personnages_fields' ) ) {
			fdnp_upgrade_personnages_fields();
		}
	}
	if ( $version < 5 ) {
		fdnp_install_legal_pages( true );
	}
	if ( $version < 6 ) {
		if ( function_exists( 'fdnp_ensure_contact_page' ) ) {
			fdnp_ensure_contact_page();
		}
		if ( function_exists( 'fdnp_ensure_contact_menu_item' ) ) {
			fdnp_ensure_contact_menu_item();
		}
		fdnp_install_legal_pages( true );
	}
	update_option( 'fdnp_content_version', 6, false );
}
add_action( 'init', 'fdnp_maybe_upgrade_content', 30 );

/**
 * Remplace « Michel Corteville » par « le père Michel Corteville » dans les contenus
 * et titres affichés (sans doubler la mention lorsqu’elle est déjà présente).
 *
 * @param string $text Texte ou HTML.
 * @return string
 */
function fdnp_pere_corteville_text( $text ) {
	if ( ! is_string( $text ) || false === strpos( $text, 'Corteville' ) ) {
		return $text;
	}
	if ( false !== strpos( $text, 'père Michel Corteville' ) && false === strpos( $text, 'Michel Corteville' ) ) {
		return $text;
	}
	// Tournures avec préposition « de » : « du père Michel Corteville ».
	$text = preg_replace( '/\bde\s+Michel\s+Corteville\b/u', 'du père Michel Corteville', $text );
	// Formes déjà précédées de « père » ou « Père » : ne pas toucher.
	$text = preg_replace( '/(?<!père )(?<!Père )\bMichel\s+Corteville\b/u', 'le père Michel Corteville', $text );
	// Accords résiduels éventuels.
	$text = str_replace( array( 'de le père Michel Corteville', 'à le père Michel Corteville' ), array( 'du père Michel Corteville', 'au père Michel Corteville' ), $text );
	return $text;
}
add_filter( 'the_title', 'fdnp_pere_corteville_text', 5 );
add_filter( 'the_content', 'fdnp_pere_corteville_text', 4 );
add_filter( 'get_the_excerpt', 'fdnp_pere_corteville_text', 5 );
add_filter( 'comment_text', 'fdnp_pere_corteville_text', 5 );
add_filter( 'widget_text', 'fdnp_pere_corteville_text', 5 );

/**
 * URL de téléchargement du recueil (PDF).
 *
 * @return string
 */
function fdnp_recueil_pdf_url() {
	$url = get_option( 'fdnp_recueil_pdf', '' );
	if ( ! $url ) {
		$url = get_theme_mod( 'fdnp_recueil_pdf', '' );
	}
	if ( ! $url ) {
		$url = 'https://fetededieunotrepere.fr/wp-content/uploads/2026/12/Recueil-des-demandes-d-une-fete-de-Notre-divin-Pere-word.pdf';
	}
	return apply_filters( 'fdnp_recueil_pdf_url', $url );
}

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
