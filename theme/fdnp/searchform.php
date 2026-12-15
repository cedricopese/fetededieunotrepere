<?php
/**
 * Formulaire de recherche.
 *
 * @package fdnp
 */
$fdnp_search_id = wp_unique_id( 'search-' );
?>
<form class="search-line" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $fdnp_search_id ); ?>">Rechercher dans le recueil</label>
	<input id="<?php echo esc_attr( $fdnp_search_id ); ?>" type="search" name="s" placeholder="Rechercher un texte, un auteur, une année…" value="<?php echo esc_attr( get_search_query() ); ?>">
	<input type="hidden" name="post_type" value="post">
	<button type="submit" aria-label="Rechercher"><span>Rechercher</span><i aria-hidden="true">→</i></button>
</form>
