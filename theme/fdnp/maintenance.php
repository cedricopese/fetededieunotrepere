<?php
/**
 * Page d’attente — mode maintenance.
 * Volontairement sobre et indépendante de l’apparence du thème.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Bientôt en ligne — Fête de Dieu Notre Père</title>
	<style>
		*, *::before, *::after { box-sizing: border-box; }
		html, body { height: 100%; }
		body {
			margin: 0;
			background: #f7f6f2;
			color: #262622;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
			font-size: 16px;
			line-height: 1.6;
			-webkit-font-smoothing: antialiased;
		}
		main {
			min-height: 100%;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			text-align: center;
			padding: 48px 24px;
		}
		.mark {
			width: 26px;
			height: 38px;
			margin-bottom: 34px;
			color: #8b8a80;
		}
		.mark path { fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: square; }
		.name {
			margin: 0 0 22px;
			font-size: 11px;
			font-weight: 600;
			letter-spacing: 0.24em;
			text-transform: uppercase;
			color: #7d7c73;
		}
		h1 {
			margin: 0 0 14px;
			max-width: 22ch;
			font-family: Georgia, "Times New Roman", serif;
			font-size: clamp(26px, 4vw, 38px);
			font-weight: 400;
			line-height: 1.2;
			color: #262622;
		}
		p {
			margin: 0;
			max-width: 44ch;
			color: #6f6e66;
		}
		.rule {
			width: 36px;
			height: 1px;
			margin: 30px 0 0;
			background: #c9c7bd;
		}
		a { color: #6f6e66; }
	</style>
</head>
<body>
	<main>
		<svg class="mark" viewBox="0 0 40 56" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path d="M20 3v50M5 18h30"/></svg>
		<p class="name">Fête de Dieu Notre Père</p>
		<h1>Le site est en cours de préparation.</h1>
		<p>Merci de revenir prochainement.</p>
		<span class="rule" aria-hidden="true"></span>
	</main>
</body>
</html>
