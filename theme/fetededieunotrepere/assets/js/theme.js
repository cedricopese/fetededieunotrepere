/**
 * Fête de Dieu Notre Père — interactions du thème.
 */
(function () {
	'use strict';

	// Recherche : limiter les résultats aux lettres (type de contenu « post »).
	document.querySelectorAll('form.wp-block-search').forEach(function (form) {
		if (!form.querySelector('input[name="post_type"]')) {
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = 'post_type';
			input.value = 'post';
			form.appendChild(input);
		}
	});

	// Si une recherche arrive sans le paramètre post_type, on redirige proprement.
	try {
		var url = new URL(window.location.href);
		if (url.searchParams.has('s') && url.searchParams.get('post_type') !== 'post' && url.pathname.indexOf('/wp-admin') === -1) {
			url.searchParams.set('post_type', 'post');
			window.location.replace(url.toString());
		}
	} catch (e) {}

	// Ombre légère sur l'en-tête au défilement.
	var header = document.querySelector('.site-header');
	if (header) {
		var onScroll = function () {
			header.classList.toggle('is-scrolled', window.scrollY > 8);
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	// Lien actif dans la navigation principale.
	try {
		var path = window.location.pathname.replace(/\/+$/, '') || '/';
		document.querySelectorAll('.site-nav .wp-block-navigation-item__content').forEach(function (link) {
			var href = link.getAttribute('href');
			if (!href) {
				return;
			}
			var target;
			try {
				target = new URL(href, window.location.href);
			} catch (e) {
				return;
			}
			if (target.origin !== window.location.origin) {
				return;
			}
			var clean = target.pathname.replace(/\/+$/, '') || '/';
			var isHome = clean === '/' || clean === '/index.php';
			var isSearch = new URLSearchParams(window.location.search).has('s');
			var active = isHome ? (!isSearch && (path === '/' || path === '/index.php')) : (path === clean || path.indexOf(clean + '/') === 0);
			if (active) {
				link.setAttribute('aria-current', 'page');
				var item = link.closest('.wp-block-navigation-item');
				if (item) {
					item.classList.add('is-current');
				}
			}
		});
	} catch (e) {}
})();
