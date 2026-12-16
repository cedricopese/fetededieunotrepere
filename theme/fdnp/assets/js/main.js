/**
 * FDNP — interactions, GSAP, Rolly, Splide, Three.js, palette en direct.
 */
(function () {
	'use strict';

	var data = window.fdnpData || {};
	var doc = document;
	var root = doc.documentElement;
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var hasGSAP = typeof window.gsap !== 'undefined';
	var isFront = !!data.isFront;
	var rollyInstance = null;
	var scrollMax = 1;
	var rollyCurrent = 0;
	var scrollProgress = 0;
	var chronoState = null;
	var chronoEl = null;
	var veilBusy = false;
	var marqueeTween = null;
	var postRollyFns = [];
	var postRollyPending = false;
	var contactStatusPending = false;

	function onPostRolly(fn) {
		if (typeof fn === 'function') {
			postRollyFns.push(fn);
		}
	}

	// Exécuté dans une microtâche juste après la mise à jour des scènes par Rolly,
	// avant le rendu du navigateur : les sections épinglées restent parfaitement fixes.
	function triggerPostRolly() {
		if (postRollyPending) {
			return;
		}
		postRollyPending = true;
		var run = function () {
			postRollyPending = false;
			for (var i = 0; i < postRollyFns.length; i++) {
				try { postRollyFns[i](); } catch (err) {}
			}
		};
		if (typeof queueMicrotask === 'function') {
			queueMicrotask(run);
		} else {
			Promise.resolve().then(run);
		}
	}
	window.fdnpTriggerPostRolly = triggerPostRolly;

	function clamp(value, min, max) {
		return Math.min(max, Math.max(min, value));
	}

	function slice(list) {
		return Array.prototype.slice.call(list || []);
	}

	/* --------------------------------------------------------------
	   Split de texte en caractères (apparition séquentielle)
	   -------------------------------------------------------------- */
	function splitChars(el) {
		if (!el || el.dataset.splitDone === '1') {
			return [];
		}
		var chars = [];

		function walk(node) {
			slice(node.childNodes).forEach(function (child) {
				if (child.nodeType === 3) {
					var text = child.textContent;
					var frag = doc.createDocumentFragment();
					var word = doc.createElement('span');
					word.className = 'split-word';
					Array.from(text).forEach(function (ch) {
						if (ch === ' ') {
							if (word.childNodes.length) {
								frag.appendChild(word);
								word = doc.createElement('span');
								word.className = 'split-word';
							}
							frag.appendChild(doc.createTextNode(' '));
						} else if (ch === '\n') {
							if (word.childNodes.length) {
								frag.appendChild(word);
								word = doc.createElement('span');
								word.className = 'split-word';
							}
							frag.appendChild(doc.createElement('br'));
						} else {
							var span = doc.createElement('span');
							span.className = 'split-char';
							span.textContent = ch;
							word.appendChild(span);
							chars.push(span);
						}
					});
					if (word.childNodes.length) {
						frag.appendChild(word);
					}
					node.replaceChild(frag, child);
				} else if (child.nodeType === 1) {
					if (child.tagName === 'BR') {
						return;
					}
					if (child.classList && child.classList.contains('split-char')) {
						chars.push(child);
						return;
					}
					walk(child);
				}
			});
		}

		walk(el);
		el.dataset.splitDone = '1';
		return chars;
	}

	function prepareSplits() {
		var splits = slice(doc.querySelectorAll('[data-split="chars"]'));
		splits.forEach(function (el) {
			var chars = splitChars(el);
			if (!chars.length || !hasGSAP || reduceMotion) {
				return;
			}
			// Les titres de la chronologie sont animés par initChrono, carte par carte.
			if (el.closest('[data-chrono]')) {
				return;
			}
			gsap.set(chars, { opacity: 0, y: 32 });
		});
	}

	function playSplit(el, delay, duration) {
		if (!el || !hasGSAP || reduceMotion) {
			return;
		}
		var chars = el.querySelectorAll('.split-char');
		if (!chars.length) {
			return;
		}
		gsap.to(chars, {
			opacity: 1,
			y: 0,
			duration: duration || 0.52,
			ease: 'power3.out',
			stagger: 0.008,
			delay: delay || 0,
			overwrite: 'auto'
		});
	}

	function animateSplit(el, delay, immediate) {
		if (!el || !hasGSAP || reduceMotion) {
			return;
		}
		var chars = el.querySelectorAll('.split-char');
		if (!chars.length) {
			return;
		}
		if (immediate) {
			playSplit(el, delay || 0);
			return;
		}
		var io = new IntersectionObserver(function (entries, observer) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					playSplit(el, 0);
					observer.disconnect();
				}
			});
		}, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });
		io.observe(el);
	}

	/* --------------------------------------------------------------
	   Révélations au scroll
	   -------------------------------------------------------------- */
	function initReveals() {
		if (!hasGSAP || reduceMotion) {
			return;
		}
		var items = slice(doc.querySelectorAll('[data-reveal]'));
		if (!items.length) {
			return;
		}
		gsap.set(items, { opacity: 0, y: 26 });
		var io = new IntersectionObserver(function (entries) {
			var visible = entries.filter(function (entry) { return entry.isIntersecting; });
			if (!visible.length) {
				return;
			}
			visible.forEach(function (entry, index) {
				gsap.to(entry.target, {
					opacity: 1,
					y: 0,
					duration: 0.58,
					ease: 'power3.out',
					delay: Math.min(index * 0.035, 0.18),
					overwrite: 'auto'
				});
				io.unobserve(entry.target);
			});
		}, { threshold: 0.06, rootMargin: '0px 0px -4% 0px' });
		items.forEach(function (item) {
			io.observe(item);
		});
	}

	/* --------------------------------------------------------------
	   Compteurs
	   -------------------------------------------------------------- */
	function initCounters() {
		var counters = slice(doc.querySelectorAll('[data-count]'));
		if (!counters.length || !hasGSAP || reduceMotion) {
			return;
		}
		var io = new IntersectionObserver(function (entries, observer) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) {
					return;
				}
				var el = entry.target;
				var target = parseInt(el.getAttribute('data-count'), 10) || 0;
				var obj = { val: 0 };
				gsap.to(obj, {
					val: target,
					duration: 0.9,
					ease: 'power2.out',
					onUpdate: function () {
						el.textContent = Math.round(obj.val);
					}
				});
				observer.unobserve(el);
			});
		}, { threshold: 0.4 });
		counters.forEach(function (c) { io.observe(c); });
	}

	/* --------------------------------------------------------------
	   Logo du site : animation d’entrée (barre verticale puis horizontale)
	   -------------------------------------------------------------- */
	function initBrandReveals() {
		var headBrand = doc.querySelector('.site-head .brand__cross');
		var footBrand = doc.querySelector('.site-foot .brand__cross');
		function parts(rootEl) {
			if (!rootEl) {
				return { v: [], h: [] };
			}
			return {
				v: rootEl.querySelectorAll('.cross__v'),
				h: rootEl.querySelectorAll('.cross__h')
			};
		}
		var headParts = parts(headBrand);
		var footParts = parts(footBrand);
		if (!hasGSAP || reduceMotion) {
			return;
		}
		function prep(p) {
			if (p.v.length) {
				gsap.set(p.v, { scaleY: 0, transformOrigin: '50% 0%' });
			}
			if (p.h.length) {
				gsap.set(p.h, { scaleX: 0, transformOrigin: '0% 50%' });
			}
		}
		function play(p) {
			if (!p.v.length && !p.h.length) {
				return;
			}
			var tl = gsap.timeline();
			if (p.v.length) {
				tl.to(p.v, { scaleY: 1, duration: 0.34, ease: 'power3.out', transformOrigin: '50% 0%', overwrite: 'auto' }, 0);
			}
			if (p.h.length) {
				tl.to(p.h, { scaleX: 1, duration: 0.34, ease: 'power3.out', transformOrigin: '0% 50%', overwrite: 'auto' }, 0.3);
			}
		}
		prep(headParts);
		prep(footParts);
		window.fdnpPlayBrandIntro = function () {
			play(headParts);
		};
		if (footBrand && 'IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						play(footParts);
						io.disconnect();
					}
				});
			}, { threshold: 0.2 });
			io.observe(footBrand);
		} else {
			play(footParts);
		}
	}

	/* --------------------------------------------------------------
	   Voile de transition : loader en croix, la page n’est jamais
	   visible avant la fermeture complète
	   -------------------------------------------------------------- */
	function initVeil() {
		var veil = doc.querySelector('.page-veil');
		if (!veil) {
			return;
		}
		var vBar = veil.querySelector('.page-veil__bar--v');
		var hBar = veil.querySelector('.page-veil__bar--h');
		if (!hasGSAP || reduceMotion) {
			veil.style.display = 'none';
		} else {
			// Le CSS couvre déjà l’écran (opacity 1, scaleX 1).
			gsap.set(veil, { transformOrigin: 'right center', scaleX: 1, opacity: 1 });
			if (vBar) {
				gsap.set(vBar, { scaleY: 0, transformOrigin: 'top center' });
			}
			if (hBar) {
				gsap.set(hBar, { scaleX: 0, transformOrigin: 'left center' });
			}
			var revealPage = function () {
				if (typeof window.fdnpPlayBrandIntro === 'function') {
					window.fdnpPlayBrandIntro();
				}
				gsap.to(veil, {
					scaleX: 0,
					duration: 0.46,
					ease: 'power4.inOut',
					onComplete: function () {
						gsap.set(veil, { opacity: 0, transformOrigin: 'left center' });
					}
				});
			};
			var tl = gsap.timeline();
			// Entrée : la barre verticale grandit du haut vers le bas,
			// puis l’horizontale grandit de gauche à droite.
			if (vBar) {
				tl.to(vBar, { scaleY: 1, duration: 0.24, ease: 'power3.out', transformOrigin: 'top center', overwrite: 'auto' }, 0);
			}
			if (hBar) {
				tl.to(hBar, { scaleX: 1, duration: 0.24, ease: 'power3.out', transformOrigin: 'left center', overwrite: 'auto' }, 0.24);
			}
			// Pause de 0,33 s après la formation complète de la croix.
			// Sortie : la verticale se réduit du haut vers le bas,
			// puis l’horizontale se réduit de gauche à droite.
			if (vBar) {
				tl.to(vBar, { scaleY: 0, duration: 0.24, ease: 'power3.in', transformOrigin: 'bottom center', overwrite: 'auto' }, 0.81);
			}
			if (hBar) {
				tl.to(hBar, { scaleX: 0, duration: 0.24, ease: 'power3.in', transformOrigin: 'right center', overwrite: 'auto' }, 1.05);
			}
			tl.add(revealPage, 1.29);
		}
		doc.addEventListener('click', function (e) {
			var link = e.target.closest ? e.target.closest('a') : null;
			if (!link) {
				return;
			}
			if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
				return;
			}
			var href = link.getAttribute('href');
			if (!href || link.target === '_blank' || link.hasAttribute('download')) {
				return;
			}
			if (href.charAt(0) === '#' || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) {
				return;
			}
			var url;
			try {
				url = new URL(link.href, window.location.href);
			} catch (err) {
				return;
			}
			if (url.origin !== window.location.origin) {
				return;
			}
			if (url.pathname.indexOf('/wp-admin') !== -1 || url.pathname.indexOf('/wp-login') !== -1) {
				return;
			}
			if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
				return;
			}
			if (!hasGSAP || reduceMotion || veilBusy) {
				return;
			}
			e.preventDefault();
			veilBusy = true;
			gsap.killTweensOf(veil);
			if (vBar) { gsap.killTweensOf(vBar); gsap.set(vBar, { scaleY: 0 }); }
			if (hBar) { gsap.killTweensOf(hBar); gsap.set(hBar, { scaleX: 0 }); }
			gsap.set(veil, { transformOrigin: 'left center', opacity: 1, scaleX: 0 });
			gsap.to(veil, {
				scaleX: 1,
				duration: 0.36,
				ease: 'power3.inOut',
				onComplete: function () {
					window.location.href = link.href;
				}
			});
		});
		window.addEventListener('pageshow', function (e) {
			veilBusy = false;
			if (e.persisted) {
				// Page restaurée depuis le cache : on repart proprement (voile + Rolly).
				window.location.reload();
			}
		});
	}

	/* --------------------------------------------------------------
	   Ancres
	   -------------------------------------------------------------- */
	function initAnchors() {
		doc.addEventListener('click', function (e) {
			var link = e.target.closest ? e.target.closest('a[href^="#"]') : null;
			if (!link) {
				return;
			}
			var hash = link.getAttribute('href');
			if (!hash || hash === '#') {
				return;
			}
			var target = doc.querySelector(hash);
			if (!target) {
				return;
			}
			e.preventDefault();
			if (link.closest('.site-menu') && typeof window.fdnpCloseMenu === 'function') {
				window.fdnpCloseMenu(function () { scrollToTarget(target); });
			} else {
				scrollToTarget(target);
			}
		});
	}

	function scrollToTarget(target) {
		var top = target.getBoundingClientRect().top + window.pageYOffset - 128;
		window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
	}

	// Après envoi du formulaire de contact, amener le message de statut dans la vue
	// une fois les polices, la page et Rolly prêts (position calculée hors transformations).
	function initContactStatusScroll() {
		var statusEl = doc.getElementById('contact-status');
		if (!statusEl) {
			return;
		}
		var hasStatus = false;
		try {
			hasStatus = new URLSearchParams( window.location.search ).has( 'fdnp_contact' );
		} catch ( err ) {
			hasStatus = /[?&]fdnp_contact=/.test( window.location.search );
		}
		if ( hasStatus ) {
			contactStatusPending = true;
		}
	}

	/* --------------------------------------------------------------
	   Menu plein écran (timeline GSAP, ouverture et fermeture animées)
	   -------------------------------------------------------------- */
	function initMenu() {
		var menu = doc.getElementById('site-menu');
		var toggle = doc.querySelector('.menu-toggle');
		var head = doc.getElementById('site-head');
		if (!menu || !toggle) {
			return;
		}
		var bg = menu.querySelector('.site-menu__bg');
		var items = slice(menu.querySelectorAll('.site-menu__item'));
		var aside = slice(menu.querySelectorAll('.site-menu__aside > *:not(.site-menu__vrule)'));
		var eyebrow = menu.querySelector('.site-menu__eyebrow');
		var vrule = menu.querySelector('.site-menu__vrule');
		var compact = window.matchMedia('(max-width: 1120px)');
		var open = false;
		var tl = null;
		var labelWrap = toggle.querySelector('.menu-toggle__label');
		var label = toggle.querySelector('.menu-toggle__label-in') || labelWrap;

		function setLabel(text, animate) {
			if (!label) {
				return;
			}
			var current = String(label.textContent || '').trim();
			if (current === text) {
				return;
			}
			if (!animate || !hasGSAP || reduceMotion) {
				label.textContent = text;
				if (hasGSAP) { gsap.set(label, { yPercent: 0, opacity: 1 }); }
				return;
			}
			gsap.killTweensOf(label);
			gsap.to(label, {
				yPercent: -118,
				duration: 0.15,
				ease: 'power2.in',
				onComplete: function () {
					label.textContent = text;
					gsap.fromTo(label, { yPercent: 118 }, { yPercent: 0, duration: 0.34, ease: 'power3.out' });
				}
			});
		}

		function setState(state) {
			open = state;
			menu.classList.toggle('is-open', open);
			menu.setAttribute('aria-hidden', open ? 'false' : 'true');
			toggle.classList.toggle('is-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			root.classList.toggle('menu-open', open);
			doc.body.classList.toggle('menu-open', open);
			if (head) {
				head.classList.toggle('is-menu', open);
				if (open) {
					head.classList.remove('is-hidden');
				}
			}
		}

		function openMenu() {
			if (open) {
				return;
			}
			setState(true);
			setLabel(labelWrap ? (labelWrap.dataset.close || 'Fermer') : 'Fermer', true);
			if (!hasGSAP || reduceMotion) {
				if (vrule) { vrule.style.transform = compact.matches ? 'scaleX(1)' : 'scaleY(1)'; }
				return;
			}
			if (tl) {
				tl.kill();
			}
			tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
			if (bg) { gsap.set(bg, { yPercent: -101, force3D: true, clearProps: 'clipPath' }); }
			gsap.set(items, { yPercent: 110, opacity: 0, force3D: true });
			gsap.set(aside, { y: 28, opacity: 0, force3D: true });
			if (eyebrow) {
				gsap.set(eyebrow, { y: 24, opacity: 0 });
			}
			if (vrule) {
				if (compact.matches) {
					gsap.set(vrule, { scaleY: 1, scaleX: 0, opacity: 1 });
				} else {
					gsap.set(vrule, { scaleX: 1, scaleY: 0, opacity: 1 });
				}
			}
			tl.to(bg, { yPercent: 0, duration: 0.64, ease: 'power4.inOut', force3D: true }, 0)
				.to(items, { yPercent: 0, opacity: 1, duration: 0.6, ease: 'power3.out', stagger: 0.045, force3D: true }, 0.13)
				.to(aside, { y: 0, opacity: 1, duration: 0.54, ease: 'power3.out', stagger: 0.05, force3D: true }, 0.22);
			if (eyebrow) {
				tl.to(eyebrow, { y: 0, opacity: 1, duration: 0.46, ease: 'power3.out' }, 0.16);
			}
			if (vrule) {
				tl.to(vrule, compact.matches ? { scaleX: 1 } : { scaleY: 1 }, 0.1);
			}
			var first = menu.querySelector('.site-menu__link');
			if (first) {
				window.setTimeout(function () {
					if (open) { first.focus({ preventScroll: true }); }
				}, 260);
			}
		}

		function closeMenu(callback) {
			if (!open) {
				if (typeof callback === 'function') { callback(); }
				return;
			}
			setLabel(labelWrap ? (labelWrap.dataset.open || 'Menu') : 'Menu', true);
			var finish = function () {
				setState(false);
				if (typeof callback === 'function') { callback(); }
				try { toggle.focus({ preventScroll: true }); } catch (err) {}
			};
			if (!hasGSAP || reduceMotion) {
				if (vrule) { vrule.style.transform = compact.matches ? 'scaleX(0)' : 'scaleY(0)'; }
				finish();
				return;
			}
			if (tl) {
				tl.kill();
			}
			// Le menu reste visible pendant toute la durée de l’animation de fermeture.
			tl = gsap.timeline({ defaults: { ease: 'power2.in' }, onComplete: finish });
			if (eyebrow) {
				tl.to(eyebrow, { y: 10, opacity: 0, duration: 0.18 }, 0);
			}
			tl.to(aside, { y: 16, opacity: 0, duration: 0.24, stagger: 0.018, force3D: true }, 0)
				.to(items, { yPercent: -82, opacity: 0, duration: 0.3, stagger: 0.02, force3D: true }, 0)
				.to(vrule, { opacity: 0, duration: 0.2 }, 0)
				.to(bg, { yPercent: -101, duration: 0.54, ease: 'power4.inOut', force3D: true }, 0.08);
		}

		window.fdnpCloseMenu = closeMenu;
		toggle.addEventListener('click', function () {
			if (open) { closeMenu(); } else { openMenu(); }
		});
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && open) {
				closeMenu();
			}
		});
		menu.addEventListener('keydown', function (e) {
			if (e.key !== 'Tab' || !open) {
				return;
			}
			var focusables = slice(menu.querySelectorAll('a[href], button, input')).filter(function (el) { return el.offsetParent !== null; });
			if (!focusables.length) {
				return;
			}
			var firstEl = focusables[0];
			var lastEl = focusables[focusables.length - 1];
			if (e.shiftKey && doc.activeElement === firstEl) {
				e.preventDefault();
				lastEl.focus();
			} else if (!e.shiftKey && doc.activeElement === lastEl) {
				e.preventDefault();
				firstEl.focus();
			}
		});
	}

	/* --------------------------------------------------------------
	   Sticky émulé pour les pages sous Rolly (lettres, FAQ, À propos…)
	   -------------------------------------------------------------- */
	var stickyItems = [];
	var stickyActive = false;

	function initStickyItems() {
		if (stickyItems.length) {
			return;
		}
		var defs = [
			{ sel: '.letter-side__sticky', container: '.letter-layout' },
			{ sel: '.faq__aside', container: '.faq__layout' },
			{ sel: '.apropos-content__aside', container: '.apropos-content__grid' },
			{ sel: '.perso-body__aside', container: '.perso-body__grid' },
			{ sel: '.toc__aside', container: '.toc__layout' }
		];
		defs.forEach(function (def) {
			slice(doc.querySelectorAll(def.sel)).forEach(function (el) {
				var container = el.closest(def.container) || el.parentElement;
				if (!container) {
					return;
				}
				var top = 0;
				try {
					top = parseFloat(getComputedStyle(el).top) || 0;
				} catch (err) {}
				stickyItems.push({ el: el, container: container, top: top });
			});
		});
	}

	function activateStickyEmulation(active) {
		if (active) {
			initStickyItems();
		}
		stickyActive = active;
		doc.body.classList.toggle('fdnp-rolly-active', active);
		if (!active) {
			stickyItems.forEach(function (item) {
				item.el.style.transform = '';
			});
		} else {
			updateStickies();
		}
	}

	function updateStickies() {
		if (!stickyActive || !stickyItems.length) {
			return;
		}
		var i;
		// Sur mobile et tablette, les colonnes latérales sont empilées : aucun sticky à émuler.
		if (window.innerWidth <= 1120) {
			for (i = 0; i < stickyItems.length; i++) {
				stickyItems[i].el.style.transform = '';
			}
			return;
		}
		for (i = 0; i < stickyItems.length; i++) {
			stickyItems[i].el.style.transform = 'none';
		}
		var metrics = stickyItems.map(function (item) {
			return {
				rect: item.el.getBoundingClientRect(),
				containerRect: item.container.getBoundingClientRect()
			};
		});
		for (i = 0; i < stickyItems.length; i++) {
			var item = stickyItems[i];
			var m = metrics[i];
			var maxDelta = m.containerRect.bottom - m.rect.height - m.rect.top;
			var delta = Math.min(Math.max(item.top - m.rect.top, 0), Math.max(0, maxDelta));
			if (delta > 0.5) {
				item.el.style.transform = 'translate3d(0,' + delta.toFixed(2) + 'px,0)';
			} else {
				item.el.style.transform = '';
			}
		}
	}

	/* --------------------------------------------------------------
	   Barre de défilement personnalisée (au-dessus de tout) + drag
	   -------------------------------------------------------------- */
	function initScrollUI() {
		var bar = doc.querySelector('.fdnp-scrollbar');
		var thumb = doc.querySelector('.fdnp-scrollbar__thumb');
		var head = doc.getElementById('site-head');
		var readBar = doc.querySelector('[data-reading-bar]');
		var ticking = false;
		var thumbHeight = 74;
		var dragging = false;
		var lastScroll = null;
		var hiddenUpDistance = 0;

		function update(current, max) {
			max = Math.max(1, max);
			current = clamp(current, 0, max);
			var progress = clamp(current / max, 0, 1);
			scrollProgress = progress;
			if (thumb) {
				var vh = window.innerHeight;
				var trackH = bar ? bar.clientHeight : vh;
				thumbHeight = clamp((vh / (max + vh)) * trackH, 74, trackH * 0.42);
				thumb.style.height = thumbHeight + 'px';
				thumb.style.transform = 'translate3d(0,' + (progress * (trackH - thumbHeight)).toFixed(2) + 'px,0)';
			}
			if (head) {
				head.classList.toggle('is-scrolled', current > 14);
				// Verrouillage de la chronologie : la navigation ne doit jamais réapparaître
				// tant que la section est épinglée, même en remontant.
				var chronoLocked = false;
				if (chronoEl) {
					var cr = chronoEl.getBoundingClientRect();
					chronoLocked = cr.top <= 0.5 && cr.bottom >= window.innerHeight - 1;
				}
				if (head.classList.contains('is-menu')) {
					head.classList.remove('is-hidden');
					hiddenUpDistance = 0;
				} else if (chronoLocked) {
					head.classList.add('is-hidden');
					hiddenUpDistance = 0;
				} else {
					var diff = lastScroll === null ? 0 : current - lastScroll;
					if (current <= 90) {
						head.classList.remove('is-hidden');
						hiddenUpDistance = 0;
					} else if (!head.classList.contains('is-hidden')) {
						if (diff > 1.2) {
							head.classList.add('is-hidden');
							hiddenUpDistance = 0;
						}
					} else if (diff > 1.2) {
						hiddenUpDistance = 0;
					} else if (diff < -1.2) {
						// La barre ne réapparaît qu'après une remontée suffisante (140 px).
						hiddenUpDistance += -diff;
						if (hiddenUpDistance >= 140) {
							head.classList.remove('is-hidden');
							hiddenUpDistance = 0;
						}
					}
				}
			}
			lastScroll = current;
			if (readBar) {
				var article = doc.querySelector('.letter-single');
				if (article) {
					var rect = article.getBoundingClientRect();
					var total = Math.max(1, article.offsetHeight - window.innerHeight);
					readBar.style.transform = 'scaleX(' + clamp((-rect.top) / total, 0, 1).toFixed(4) + ')';
				}
			}
			updateStickies();
		}

		function updateNative() {
			var max = Math.max(1, root.scrollHeight - window.innerHeight);
			update(window.pageYOffset || root.scrollTop || 0, max);
		}

		window.fdnpRollyChange = update;

		// Hors Rolly : le scroll natif pilote la poignée. Avec Rolly, seul le callback
		// Rolly (valeur lissée) la pilote, pour éviter toute oscillation de position.
		window.addEventListener('scroll', function () {
			if (rollyInstance) {
				return;
			}
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(function () {
					if (!rollyInstance) {
						updateNative();
					}
					ticking = false;
				});
			}
		}, { passive: true });
		window.addEventListener('resize', updateNative);
		updateNative();

		// Glisser la poignée (ou cliquer sur la piste) pour piloter le scroll.
		if (bar && thumb) {
			var progressFromEvent = function (e) {
				var rect = bar.getBoundingClientRect();
				var usable = Math.max(1, rect.height - thumbHeight);
				return clamp((e.clientY - rect.top - thumbHeight / 2) / usable, 0, 1);
			};
			var scrollToProgress = function (p) {
				var max = Math.max(1, root.scrollHeight - window.innerHeight);
				window.scrollTo({ top: Math.round(p * max), behavior: 'instant' });
			};
			var onMove = function (e) {
				if (!dragging) {
					return;
				}
				scrollToProgress(progressFromEvent(e));
				if (typeof e.preventDefault === 'function') {
					e.preventDefault();
				}
			};
			var onUp = function () {
				dragging = false;
				bar.classList.remove('is-dragging');
			};
			bar.addEventListener('pointerdown', function (e) {
				if (e.button !== undefined && e.button !== 0) {
					return;
				}
				e.preventDefault();
				dragging = true;
				bar.classList.add('is-dragging');
				if (bar.setPointerCapture) {
					try { bar.setPointerCapture(e.pointerId); } catch (err) {}
				}
				scrollToProgress(progressFromEvent(e));
			});
			bar.addEventListener('pointermove', onMove);
			bar.addEventListener('pointerup', onUp);
			bar.addEventListener('pointercancel', onUp);
		}
	}

	/* --------------------------------------------------------------
	   Rolly (toutes les pages, bureau) — initialisation robuste
	   -------------------------------------------------------------- */
	function initRolly() {
		if (!window.rolly || reduceMotion) {
			return false;
		}
		// Rolly est actif sur ordinateur, tablette et mobile (scroll natif lissé par Rolly).
		var view = doc.querySelector('.fdnp-rolly-app');
		if (!view) {
			return false;
		}
		if (rollyInstance) {
			try { rollyInstance.destroy(); } catch (err) {}
			rollyInstance = null;
		}
		try {
			// Mobile / tablette : lissage un peu plus réactif que sur ordinateur.
			var isTouch = window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 1000;
			rollyInstance = window.rolly({
				view: view,
				native: true,
				noScrollBar: true,
				preload: false,
				autoUpdate: true,
				ease: isTouch ? 0.135 : 0.082,
				scenes: {
					selector: '[data-scene]',
					speed: 1
				},
				change: function (state) {
					rollyCurrent = Math.abs(state.current);
					// Rolly native exprime « bounding » comme la hauteur totale de la vue ;
					// le maximum réel de défilement est scrollHeight - innerHeight.
					scrollMax = Math.max(1, root.scrollHeight - window.innerHeight);
					if (window.fdnpRollyChange) {
						window.fdnpRollyChange(rollyCurrent, scrollMax);
					}
					triggerPostRolly();
				},
				ready: function (state) {
					rollyCurrent = Math.abs(state.current || 0);
					scrollMax = Math.max(1, root.scrollHeight - window.innerHeight);
					if (window.fdnpRollyChange) {
						window.fdnpRollyChange(rollyCurrent, scrollMax);
					}
					triggerPostRolly();
				}
			});
			rollyInstance.init();
			activateStickyEmulation(true);
			// Re-mesure après stabilisation (polices, images, fin du voile).
			window.setTimeout(function () {
				if (!rollyInstance) {
					return;
				}
				try {
					if (rollyInstance.boundFns && typeof rollyInstance.boundFns.resize === 'function') {
						rollyInstance.boundFns.resize();
					}
				} catch (err) {}
				window.dispatchEvent(new Event('scroll'));
			}, 450);
			return true;
		} catch (err) {
			rollyInstance = null;
			activateStickyEmulation(false);
			return false;
		}
	}

	function initRollyScheduler() {
		var start = function () {
			if (initRolly()) {
				window.dispatchEvent(new Event('scroll'));
			}
		};
		var fontsReady = (doc.fonts && doc.fonts.ready) ? doc.fonts.ready : Promise.resolve();
		var loadReady = new Promise(function (resolve) {
			if (doc.readyState === 'complete') {
				resolve();
			} else {
				window.addEventListener('load', function () { resolve(); }, { once: true });
			}
		});
		Promise.all([fontsReady, loadReady]).then(function () {
			window.setTimeout(function () {
				start();
				window.setTimeout(function () {
					if (!contactStatusPending) {
						return;
					}
					contactStatusPending = false;
					var el = doc.getElementById('contact-status');
					if (!el) {
						return;
					}
					var y = 0;
					var node = el;
					while (node) {
						y += node.offsetTop || 0;
						node = node.offsetParent;
					}
					window.scrollTo(0, Math.max(0, y - 128));
				}, 140);
			}, 30);
		});
		// Sur redimensionnement, on rafraîchit les mesures (sans détruire Rolly).
		window.addEventListener('resize', function () {
			if (rollyInstance && rollyInstance.boundFns && typeof rollyInstance.boundFns.resize === 'function') {
				window.clearTimeout(window.__fdnpRollyResize);
				window.__fdnpRollyResize = window.setTimeout(function () {
					try { rollyInstance.boundFns.resize(); } catch (err) {}
				}, 120);
			}
		});
	}

	/**
	 * Recalcule les mesures Rolly après un changement de hauteur de page
	 * (slides de lettres, contenus dynamiques) sans perdre la position de scroll.
	 */
	function refreshRollyLayout() {
		scrollMax = Math.max(1, root.scrollHeight - window.innerHeight);
		if (rollyInstance) {
			try {
				if (rollyInstance.boundFns && typeof rollyInstance.boundFns.resize === 'function') {
					rollyInstance.boundFns.resize();
				}
			} catch (err) {}
		}
		updateStickies();
		if (window.fdnpRollyChange) {
			window.fdnpRollyChange(rollyCurrent, scrollMax);
		}
	}
	window.fdnpRefreshRolly = refreshRollyLayout;

	/* --------------------------------------------------------------
	   Chronologie (À propos) : compteur d’années, fondu des groupes,
	   curseur physique (accélération et décélération lentes)
	   -------------------------------------------------------------- */
	function smooth01(t) {
		t = clamp(t, 0, 1);
		return t * t * (3 - 2 * t);
	}

	function chronoInterpYear(keys, u) {
		var n = keys.length;
		if (n <= 1) {
			return keys[0] || 0;
		}
		u = clamp(u, 0, n - 1);
		var seg = Math.min(n - 2, Math.floor(u));
		var frac = u - seg;
		return Math.round(keys[seg] + frac * (keys[seg + 1] - keys[seg]));
	}

	function initChrono() {
		chronoEl = doc.querySelector('[data-chrono]');
		if (!chronoEl) {
			return;
		}
		var stage = chronoEl.querySelector('.chrono__stage');
		var steps = slice(chronoEl.querySelectorAll('.chrono__step'));
		var marks = slice(chronoEl.querySelectorAll('.chrono__mark'));
		var yearEl = chronoEl.querySelector('[data-chrono-year]');
		var currentEl = chronoEl.querySelector('[data-chrono-current]');
		var barEl = chronoEl.querySelector('[data-chrono-bar]');
		var barTrack = chronoEl.querySelector('[data-chrono-bar-track]');
		var handle = chronoEl.querySelector('[data-chrono-handle]');
		var progressEl = chronoEl.querySelector('.chrono__progress');
		if (!steps.length || !stage) {
			return;
		}
		var keyYears = marks.map(function (mark) {
			var sp = mark.querySelector('span');
			return parseInt((sp ? sp.textContent : '').trim(), 10) || 0;
		});
		if (keyYears.length !== steps.length || keyYears.some(function (y) { return !y; })) {
			keyYears = steps.map(function (step, i) {
				var mark = marks[i];
				var sp = mark ? mark.querySelector('span') : null;
				return parseInt((sp ? sp.textContent : '').trim(), 10) || (1932 + i);
			});
		}
		var count = steps.length;
		if (yearEl) {
			yearEl.textContent = String(keyYears[0]);
			yearEl.classList.add('is-key');
		}
		if (currentEl) {
			currentEl.textContent = '01';
		}
		if (reduceMotion) {
			steps.forEach(function (st) {
				st.style.opacity = '1';
				st.classList.add('is-active');
			});
			return;
		}

		// Découpage des titres en caractères et préparation des blocs révélés au scroll.
		var parts = steps.map(function (step) {
			var title = step.querySelector('[data-chrono-title]');
			var chars = title ? slice(title.querySelectorAll('.split-char')) : [];
			if (title && !chars.length) {
				chars = splitChars(title);
			}
			var paras = slice(step.querySelectorAll('.chrono__span, p:not(.chrono__span)'));
			step.style.opacity = '0';
			step.classList.remove('is-active');
			chars.forEach(function (ch) {
				ch.style.opacity = '0';
				ch.style.transform = 'translate3d(0,18px,0)';
			});
			paras.forEach(function (pa) {
				pa.style.opacity = '0';
				pa.style.transform = 'translate3d(0,12px,0)';
			});
			return { step: step, chars: chars, paras: paras };
		});

		var rawProgress = 0;
		var lastRevealKey = '';
		var lastIdx = -1;
		var lastYear = null;
		var lastKeyState = null;
		var lastCounter = '';
		var dragging = false;
		var pointerId = null;
		var dragStartX = 0;
		var dragStartRaw = 0;
		var dragDocTop = 0;
		var dragMaxDelta = 1;
		var dragRawOverride = null;
		var dragTargetRaw = 0;
		var dragSettleUntil = 0;

		chronoState = {
			el: chronoEl,
			stage: stage,
			steps: steps,
			marks: marks,
			keyYears: keyYears,
			count: count,
			progress: 0,
			raw: 0
		};

		function showFull(part) {
			part.step.style.opacity = '1';
			part.step.classList.add('is-active');
			part.chars.forEach(function (ch) {
				ch.style.opacity = '1';
				ch.style.transform = 'translate3d(0,0,0)';
			});
			part.paras.forEach(function (pa) {
				pa.style.opacity = '1';
				pa.style.transform = 'translate3d(0,0,0)';
			});
		}

		function applyReveal(fromIdx, toIdx, t) {
			for (var k = 0; k < parts.length; k++) {
				if (k !== fromIdx && k !== toIdx) {
					parts[k].step.style.opacity = '0';
					parts[k].step.classList.remove('is-active');
				}
			}
			if (fromIdx === toIdx) {
				showFull(parts[fromIdx]);
				return;
			}
			var fromP = parts[fromIdx];
			var toP = parts[toIdx];
			var fromOp = 1 - smooth01(t / 0.4);
			fromP.step.style.opacity = fromOp.toFixed(3);
			fromP.step.classList.toggle('is-active', t < 0.5);
			var toOp = smooth01((t - 0.2) / 0.26);
			toP.step.style.opacity = toOp.toFixed(3);
			toP.step.classList.toggle('is-active', t >= 0.5);
			var charT = clamp((t - 0.26) / 0.74, 0, 1);
			var nC = toP.chars.length;
			var spread = 0.44;
			for (var c = 0; c < nC; c++) {
				var delay = nC > 1 ? (c / (nC - 1)) * spread : 0;
				var local = smooth01(clamp((charT - delay) / (1 - spread), 0, 1));
				var ch = toP.chars[c];
				ch.style.opacity = local.toFixed(3);
				ch.style.transform = 'translate3d(0,' + ((1 - local) * 18).toFixed(2) + 'px,0)';
			}
			var paraT = clamp((t - 0.5) / 0.5, 0, 1);
			var nP = toP.paras.length;
			var pSpread = nP > 1 ? Math.min(0.3, 0.12 * (nP - 1)) : 0;
			for (var q = 0; q < nP; q++) {
				var pDelay = nP > 1 ? (q / (nP - 1)) * pSpread : 0;
				var pLocal = smooth01(clamp((paraT - pDelay) / (1 - pSpread), 0, 1));
				var pa = toP.paras[q];
				pa.style.opacity = pLocal.toFixed(3);
				pa.style.transform = 'translate3d(0,' + ((1 - pLocal) * 12).toFixed(2) + 'px,0)';
			}
		}

		// Progression strictement linéaire avec le scroll : aucun magnétisme, aucune inertie.
		function update() {
			var rect = chronoEl.getBoundingClientRect();
			var maxDelta = Math.max(0, chronoEl.offsetHeight - stage.offsetHeight);
			var delta = clamp(-rect.top, 0, maxDelta);
			stage.style.transform = 'translate3d(0,' + delta.toFixed(2) + 'px,0)';
			var scrollRaw = maxDelta > 0.5 ? clamp(-rect.top / maxDelta, 0, 1) : 0;
			var raw = scrollRaw;
			// Curseur de la barre de progression : déplacement libre et linéaire pendant la prise,
			// sans inertie ni retour en arrière pendant que Rolly rejoint la cible.
			if (dragRawOverride !== null) {
				if (dragging) {
					raw = dragRawOverride;
				} else if (performance.now() < dragSettleUntil && Math.abs(scrollRaw - dragTargetRaw) > 0.0015) {
					raw = dragRawOverride;
				} else {
					dragRawOverride = null;
					raw = scrollRaw;
				}
			}
			rawProgress = raw;
			var u = count > 1 ? raw * (count - 1) : 0;

			// Barre et poignée : position exacte du scroll, sans lissage ni magnétisme.
			if (barEl) {
				barEl.style.transform = 'scaleX(' + raw.toFixed(4) + ')';
			}
			if (handle) {
				handle.style.left = (raw * 100).toFixed(3) + '%';
			}
			chronoState.raw = raw;
			chronoState.progress = raw;

			var i = count > 1 ? Math.min(count - 2, Math.floor(u)) : 0;
			var f = count > 1 ? clamp(u - i, 0, 1) : 0;
			var fromIdx = count > 1 ? i : 0;
			var toIdx = count > 1 ? i + 1 : 0;
			var t = smooth01(f);
			var idx = clamp(Math.round(u), 0, count - 1);

			var revealKey = fromIdx + '|' + toIdx + '|' + t.toFixed(4);
			if (revealKey !== lastRevealKey) {
				lastRevealKey = revealKey;
				applyReveal(fromIdx, toIdx, t);
			}

			// Année géante : interpolation continue ; couleur accent quand la date clé est atteinte.
			var year = chronoInterpYear(keyYears, u);
			var isYearKey = year === keyYears[idx];
			if (yearEl) {
				if (lastYear !== year) {
					lastYear = year;
					yearEl.textContent = String(year);
				}
				if (lastKeyState !== isYearKey) {
					lastKeyState = isYearKey;
					yearEl.classList.toggle('is-key', isYearKey);
				}
			}

			if (idx !== lastIdx) {
				lastIdx = idx;
				marks.forEach(function (mark, mi) {
					mark.classList.toggle('is-active', mi === idx);
				});
				if (handle) {
					handle.setAttribute('aria-valuenow', String(idx + 1));
					var spanEl = parts[idx] ? parts[idx].step.querySelector('.chrono__span') : null;
					if (spanEl) {
						handle.setAttribute('aria-valuetext', spanEl.textContent.trim());
					}
				}
				var text = (idx + 1 < 10 ? '0' : '') + (idx + 1);
				if (currentEl && lastCounter !== text) {
					lastCounter = text;
					currentEl.textContent = text;
				}
			}
		}

		function scrollToRaw(rawTarget, smooth) {
			dragRawOverride = null;
			dragSettleUntil = 0;
			var rect = chronoEl.getBoundingClientRect();
			var maxDelta = Math.max(0, chronoEl.offsetHeight - stage.offsetHeight);
			var docTop = rect.top + (window.pageYOffset || 0);
			var y = Math.max(0, docTop + clamp(rawTarget, 0, 1) * maxDelta);
			if (smooth && !rollyInstance) {
				window.scrollTo({ top: y, behavior: 'smooth' });
			} else {
				window.scrollTo(0, y);
			}
		}

		function setupInteractions() {
			if (handle && barTrack) {
				handle.addEventListener('pointerdown', function (e) {
					if (e.button !== undefined && e.button !== 0) {
						return;
					}
					e.preventDefault();
					pointerId = e.pointerId;
					dragging = true;
					dragStartX = e.clientX;
					// Prise exactement là où se trouve le curseur : aucun saut, déplacement linéaire.
					dragStartRaw = rawProgress;
					dragRawOverride = dragStartRaw;
					dragTargetRaw = dragStartRaw;
					dragSettleUntil = 0;
					dragMaxDelta = Math.max(1, chronoEl.offsetHeight - stage.offsetHeight);
					dragDocTop = chronoEl.getBoundingClientRect().top + (window.pageYOffset || 0);
					handle.classList.add('is-dragging');
					barTrack.classList.add('is-dragging');
					try { handle.setPointerCapture(pointerId); } catch (err) {}
					update();
				});
				handle.addEventListener('pointermove', function (e) {
					if (!dragging || pointerId === null || e.pointerId !== pointerId) {
						return;
					}
					var br = barTrack.getBoundingClientRect();
					var targetRaw = clamp(dragStartRaw + (e.clientX - dragStartX) / Math.max(1, br.width), 0, 1);
					dragRawOverride = targetRaw;
					dragTargetRaw = targetRaw;
					// Mise à jour immédiate du curseur et de la chronologie, puis du scroll cible.
					update();
					window.scrollTo(0, Math.max(0, dragDocTop + targetRaw * dragMaxDelta));
				});
				function endDrag() {
					if (!dragging) {
						return;
					}
					dragging = false;
					if (dragRawOverride !== null) {
						dragTargetRaw = dragRawOverride;
						dragSettleUntil = performance.now() + 1800;
					}
					handle.classList.remove('is-dragging');
					barTrack.classList.remove('is-dragging');
					try {
						if (pointerId !== null && handle.releasePointerCapture) {
							handle.releasePointerCapture(pointerId);
						}
					} catch (err) {}
					pointerId = null;
					update();
				}
				handle.addEventListener('pointerup', endDrag);
				handle.addEventListener('pointercancel', endDrag);
				handle.addEventListener('lostpointercapture', endDrag);

				barTrack.addEventListener('pointerdown', function (e) {
					if (e.target === handle || (e.target.closest && e.target.closest('.chrono__handle'))) {
						return;
					}
					if (e.button !== undefined && e.button !== 0) {
						return;
					}
					e.preventDefault();
					var br = barTrack.getBoundingClientRect();
					scrollToRaw(clamp((e.clientX - br.left) / Math.max(1, br.width), 0, 1), true);
				});

				marks.forEach(function (mark, mi) {
					mark.addEventListener('click', function () {
						scrollToRaw(count > 1 ? mi / (count - 1) : 0, true);
					});
				});

				handle.addEventListener('keydown', function (e) {
					var key = e.key;
					if (key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End') {
						return;
					}
					e.preventDefault();
					var cur = Math.round(rawProgress * (count - 1));
					if (key === 'ArrowLeft') { cur = Math.max(0, cur - 1); }
					else if (key === 'ArrowRight') { cur = Math.min(count - 1, cur + 1); }
					else if (key === 'Home') { cur = 0; }
					else { cur = count - 1; }
					scrollToRaw(count > 1 ? cur / (count - 1) : 0, true);
				});
			}

			if (progressEl) {
				progressEl.addEventListener('wheel', function (e) {
					var rect = progressEl.getBoundingClientRect();
					if (e.clientY < rect.top - 10 || e.clientY > rect.bottom + 10) {
						return;
					}
					e.preventDefault();
					var raw = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
					if (e.deltaMode === 1) { raw *= 16; } else if (e.deltaMode === 2) { raw *= 120; }
					scrollToRaw(clamp(rawProgress + raw * 0.00055, 0, 1), false);
				}, { passive: false });
			}
		}

		setupInteractions();
		update();
		window.fdnpChronoUpdate = update;
		onPostRolly(update);

		function loop() {
			window.requestAnimationFrame(loop);
			if (doc.hidden) {
				return;
			}
			// Quand Rolly pilote la page, la mise à jour est faite dans la microtâche
			// post-Rolly (après transformation de la scène), gage d’une immobilité parfaite.
			if (!rollyInstance) {
				update();
			}
		}
		window.requestAnimationFrame(loop);
		window.addEventListener('resize', update);
	}

	/* --------------------------------------------------------------
	   Accordéons FAQ (ouverture / fermeture animées)
	   -------------------------------------------------------------- */
	function initAccordions() {
		var accs = slice(doc.querySelectorAll('.acc'));
		if (!accs.length) {
			return;
		}
		accs.forEach(function (acc) {
			var panel = acc.querySelector('.acc__panel');
			if (!panel) {
				return;
			}
			var isOpen = acc.classList.contains('is-open');
			if (hasGSAP && !reduceMotion) {
				if (isOpen) {
					gsap.set(panel, { height: 'auto', opacity: 1 });
				} else {
					gsap.set(panel, { height: 0, opacity: 0 });
				}
			} else if (!isOpen) {
				panel.style.height = '0px';
				panel.style.opacity = '0';
			}
		});

		function closeAcc(acc) {
			var btn = acc.querySelector('.acc__trigger');
			var panel = acc.querySelector('.acc__panel');
			acc.classList.remove('is-open');
			btn.setAttribute('aria-expanded', 'false');
			if (!hasGSAP || reduceMotion) {
				panel.style.height = '0px';
				panel.style.opacity = '0';
				panel.style.visibility = 'hidden';
				return;
			}
			gsap.to(panel, {
				height: 0,
				opacity: 0,
				duration: 0.39,
				ease: 'power3.inOut',
				overwrite: 'auto',
				onComplete: function () {
					panel.style.visibility = 'hidden';
				}
			});
		}

		function openAcc(acc) {
			var btn = acc.querySelector('.acc__trigger');
			var panel = acc.querySelector('.acc__panel');
			acc.classList.add('is-open');
			btn.setAttribute('aria-expanded', 'true');
			panel.style.visibility = 'visible';
			if (!hasGSAP || reduceMotion) {
				panel.style.height = 'auto';
				panel.style.opacity = '1';
				return;
			}
			panel.style.height = 'auto';
			var targetH = panel.offsetHeight;
			gsap.fromTo(panel, { height: 0, opacity: 0 }, {
				height: targetH,
				opacity: 1,
				duration: 0.48,
				ease: 'power3.inOut',
				overwrite: 'auto',
				onComplete: function () {
					panel.style.height = 'auto';
				}
			});
		}

		accs.forEach(function (acc) {
			var btn = acc.querySelector('.acc__trigger');
			if (!btn) {
				return;
			}
			btn.addEventListener('click', function () {
				var group = acc.closest('.accordions');
				var currentlyOpen = acc.classList.contains('is-open');
				if (group) {
					slice(group.querySelectorAll('.acc.is-open')).forEach(function (other) {
						if (other !== acc) {
							closeAcc(other);
						}
					});
				}
				if (currentlyOpen) {
					closeAcc(acc);
				} else {
					openAcc(acc);
				}
			});
		});
	}

	/* --------------------------------------------------------------
	   Filtre du sommaire
	   -------------------------------------------------------------- */
	function initTocFilter() {
		var input = doc.getElementById('toc-filter');
		if (!input) {
			return;
		}
		var rows = slice(doc.querySelectorAll('.letter-row'));
		var chapters = slice(doc.querySelectorAll('.toc-chapter'));
		var parts = slice(doc.querySelectorAll('.toc-part'));
		var count = doc.getElementById('toc-count');
		var empty = doc.getElementById('toc-empty');
		var norm = function (str) {
			return str.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
		};
		function apply() {
			var q = norm(input.value.trim());
			var n = 0;
			rows.forEach(function (row) {
				var ok = !q || norm(row.textContent + ' ' + (row.getAttribute('data-keywords') || '')).indexOf(q) !== -1;
				row.style.display = ok ? '' : 'none';
				if (ok) { n++; }
			});
			chapters.forEach(function (ch) {
				ch.style.display = ch.querySelector('.letter-row:not([style*="display: none"])') ? '' : 'none';
			});
			parts.forEach(function (p) {
				p.style.display = p.querySelector('.letter-row:not([style*="display: none"])') ? '' : 'none';
			});
			if (count) {
				count.textContent = n + (n > 1 ? ' documents affichés' : ' document affiché');
			}
			if (empty) {
				empty.hidden = n > 0;
			}
		}
		input.addEventListener('input', apply);
		input.addEventListener('search', apply);
	}

	/* --------------------------------------------------------------
	   Filtre des personnages
	   -------------------------------------------------------------- */
	function initPersoFilter() {
		var buttons = slice(doc.querySelectorAll('.filter-btn'));
		var groups = slice(doc.querySelectorAll('.persos__group'));
		if (!buttons.length || !groups.length) {
			return;
		}
		var busy = false;
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (busy || btn.classList.contains('is-active')) {
					return;
				}
				busy = true;
				var filter = btn.getAttribute('data-filter');
				buttons.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				var show = groups.filter(function (g) { return filter === 'all' || g.getAttribute('data-group') === filter; });
				var hide = groups.filter(function (g) { return show.indexOf(g) === -1 && g.style.display !== 'none'; });
				var run = function () {
					hide.forEach(function (g) { g.style.display = 'none'; });
					show.forEach(function (g) {
						g.style.display = 'block';
						if (hasGSAP && !reduceMotion) {
							gsap.fromTo(g, { opacity: 0, y: 24 }, { opacity: 1, y: 0, duration: 0.5, ease: 'power3.out', clearProps: 'transform' });
							gsap.fromTo(g.querySelectorAll('.perso-card'), { opacity: 0, y: 22 }, { opacity: 1, y: 0, duration: 0.45, ease: 'power3.out', stagger: 0.025, clearProps: 'transform' });
						}
					});
					busy = false;
				};
				if (hide.length && hasGSAP && !reduceMotion) {
					gsap.to(hide, {
						opacity: 0,
						y: 16,
						duration: 0.23,
						ease: 'power2.inOut',
						onComplete: function () {
							gsap.set(hide, { clearProps: 'opacity,transform' });
							run();
						}
					});
				} else {
					run();
				}
			});
		});
	}

	/* --------------------------------------------------------------
	   Splide
	   -------------------------------------------------------------- */
	function initSpliders() {
		if (typeof window.Splide === 'undefined') {
			return;
		}
		var parts = doc.getElementById('parts-slider');
		if (parts) {
			new Splide(parts, {
				type: 'slide',
				perPage: 1,
				perMove: 1,
				arrows: true,
				pagination: true,
				speed: 600,
				easing: 'cubic-bezier(0.65,0,0.35,1)',
				autoplay: false,
				drag: true,
				keyboard: 'global',
				waitForTransition: true
			}).mount();
		}
		var related = doc.getElementById('related-slider');
		if (related) {
			new Splide(related, {
				type: 'slide',
				perPage: 3,
				perMove: 1,
				gap: '24px',
				arrows: true,
				pagination: true,
				speed: 550,
				easing: 'cubic-bezier(0.65,0,0.35,1)',
				autoplay: false,
				drag: true,
				breakpoints: {
					1120: { perPage: 2, gap: '20px' },
					760: { perPage: 1, gap: '16px' }
				}
			}).mount();
		}
	}

	/* --------------------------------------------------------------
	   Bandeau défilant : physique réelle, lancer à la souris/au doigt
	   -------------------------------------------------------------- */
	function initMarquee() {
		var track = doc.querySelector('[data-marquee]');
		var group = track ? track.querySelector('[data-marquee-group]') : null;
		if (!track || !group) {
			return;
		}
		var wrap = track.closest('.site-foot__marquee') || track.parentElement;
		var originalHTML = group.innerHTML;
		var resizeTimer = null;
		var groupWidth = 1;
		var offset = 0;
		// Vitesse visuelle (px/s) : négatif = le contenu défile vers la gauche,
		// à l’opposé d’un glissement du pointeur vers la droite.
		var cruise = -95; // défilement automatique inversé par rapport au drag
		var velocity = cruise;
		var dragging = false;
		var pointerId = null;
		var lastX = 0;
		var lastMoveTime = 0;
		var dragVelocity = cruise;
		var lastFrame = window.performance.now();

		function applyTransform() {
			var wrapped = ((offset % groupWidth) + groupWidth) % groupWidth;
			track.style.transform = 'translate3d(' + (-wrapped).toFixed(2) + 'px,0,0)';
		}

		function build() {
			group.innerHTML = originalHTML;
			slice(track.querySelectorAll('[data-marquee-group]')).forEach(function (g, i) {
				if (i > 0) {
					g.remove();
				}
			});
			var minWidth = Math.max(window.innerWidth || 1440, 1200);
			var guard = 0;
			while (group.scrollWidth < minWidth && guard < 16) {
				group.insertAdjacentHTML('beforeend', originalHTML);
				guard++;
			}
			var clone = group.cloneNode(true);
			clone.setAttribute('aria-hidden', 'true');
			track.appendChild(clone);
			groupWidth = Math.max(1, group.getBoundingClientRect().width);
			applyTransform();
		}

		build();
		if (reduceMotion) {
			return;
		}

		window.addEventListener('resize', function () {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(build, 180);
		});

		function endDrag(e) {
			if (!dragging) {
				return;
			}
			dragging = false;
			wrap.classList.remove('is-dragging');
			try {
				if (pointerId !== null && wrap.releasePointerCapture) {
					wrap.releasePointerCapture(pointerId);
				}
			} catch (err) {}
			pointerId = null;
			var idle = (window.performance.now() - lastMoveTime) / 1000;
			var thrown = idle > 0.12 ? 0 : dragVelocity;
			velocity = clamp(thrown, -3200, 3200);
			if (Math.abs(velocity) < 45) {
				velocity = cruise;
			}
		}

		wrap.addEventListener('pointerdown', function (e) {
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			if (e.pointerType === 'mouse') {
				e.preventDefault();
			}
			dragging = true;
			pointerId = e.pointerId;
			lastX = e.clientX;
			lastMoveTime = window.performance.now();
			dragVelocity = 0;
			wrap.classList.add('is-dragging');
			try {
				if (wrap.setPointerCapture) {
					wrap.setPointerCapture(pointerId);
				}
			} catch (err) {}
		});
		wrap.addEventListener('pointermove', function (e) {
			if (!dragging || pointerId === null || e.pointerId !== pointerId) {
				return;
			}
			var now = window.performance.now();
			var dx = e.clientX - lastX;
			var dt = Math.max(0.001, (now - lastMoveTime) / 1000);
			offset -= dx;
			var inst = dx / dt;
			dragVelocity = dragVelocity * 0.55 + inst * 0.45;
			lastX = e.clientX;
			lastMoveTime = now;
			applyTransform();
		});
		wrap.addEventListener('pointerup', endDrag);
		wrap.addEventListener('pointercancel', endDrag);

		function tick(now) {
			window.requestAnimationFrame(tick);
			if (doc.hidden) {
				lastFrame = now;
				return;
			}
			var dt = Math.min(0.05, Math.max(0.001, (now - lastFrame) / 1000));
			lastFrame = now;
			if (!dragging) {
				offset -= velocity * dt;
				// L’élan du lancer s’estompe progressivement et revient au défilement automatique.
				var rate = Math.abs(velocity - cruise) > 300 ? 1.15 : 1.8;
				velocity += (cruise - velocity) * Math.min(1, dt * rate);
				if (Math.abs(velocity) > 600) {
					velocity *= Math.pow(0.985, dt * 60);
				}
				applyTransform();
			}
		}
		window.requestAnimationFrame(tick);
	}

	/* --------------------------------------------------------------
	   Petits éléments : boucles d’icônes
	   -------------------------------------------------------------- */
	function initUtilities() {
		// Direction des icônes-fleches des boutons : animation continue dans leur direction.
		var dirMap = {
			'→': 'right', '⟶': 'right', '➜': 'right',
			'←': 'left', '⟵': 'left',
			'↓': 'down', '↓': 'down',
			'↑': 'up',
			'↗': 'upright', '⇗': 'upright',
			'↘': 'downright', '⇘': 'downright',
			'↖': 'upleft', '⇖': 'upleft',
			'↙': 'downleft', '⇙': 'downleft'
		};
		slice(doc.querySelectorAll('.btn__icon')).forEach(function (icon) {
			var ch = String(icon.textContent || '').replace(/\s+/g, '');
			var dir = dirMap[ch] || dirMap[ch.charAt(0)] || '';
			if (dir) {
				icon.setAttribute('data-dir', dir);
			}
		});
		if (hasGSAP && !reduceMotion) {
			if (doc.querySelector('.scroll-cue__line i')) {
				gsap.to('.scroll-cue__line i', { y: 44, repeat: -1, yoyo: true, duration: 0.68, ease: 'sine.inOut' });
			}
			if (doc.querySelector('.brand__cross .cross')) {
				gsap.to('.brand__cross .cross', { opacity: 0.55, repeat: -1, yoyo: true, duration: 1.2, ease: 'sine.inOut', stagger: 0.2 });
			}
		}
	}

	/* --------------------------------------------------------------
	   Rayons pointillés animés dans tout le hero (Canvas 2D)
	   -------------------------------------------------------------- */
	function initHeroRays() {
		if (!isFront) {
			return;
		}
		var hero = doc.querySelector('.hero');
		var canvas = hero ? hero.querySelector('.hero__rays') : null;
		if (!hero || !canvas || !canvas.getContext) {
			return;
		}
		var ctx = canvas.getContext('2d');
		if (!ctx) {
			return;
		}
		var frame = hero.querySelector('[data-icon-3d]') || hero.querySelector('.hero__frame');
		var heroW = 0;
		var heroH = 0;
		var dpr = 1;
		var rayColors = [];

		function readColors() {
			var cs = getComputedStyle(root);
			var v = function (name, fallback) {
				var x = cs.getPropertyValue(name).trim();
				return x || fallback;
			};
			rayColors = [
				v('--flame', '#dd4a2e'),
				v('--saffron', '#e9b23c'),
				v('--saffron-deep', '#c58d1b'),
				v('--flame', '#dd4a2e'),
				v('--saffron', '#e9b23c')
			];
		}
		readColors();
		window.fdnpRefreshRays = readColors;

		var rays = [];
		var count = 26;
		var types = ['dots', 'dashes', 'mixed', 'dashes', 'dots', 'mixed'];
		var jitter = [0.00, 0.035, -0.028, 0.012, -0.04, 0.024, -0.012, 0.045, -0.02, 0.018, -0.035, 0.03];
		for (var i = 0; i < count; i++) {
			var type = types[i % types.length];
			var base = (i / count) * Math.PI * 2;
			var color = rayColors[i % rayColors.length];
			if (type === 'dots') {
				rays.push({
					angle: base + jitter[i % jitter.length],
					type: type,
					color: color,
					alpha: 0.5 + (i % 3) * 0.055,
					width: 6.5 + (i % 2) * 1.6,
					gap: 24 + (i % 4) * 4,
					speed: 16 + (i % 5) * 4.6,
					phase: i * 0.73,
					len: 0.88 + (i % 3) * 0.06,
					wobble: 0.012 + (i % 3) * 0.003
				});
			} else if (type === 'dashes') {
				rays.push({
					angle: base + jitter[(i + 3) % jitter.length],
					type: type,
					color: color,
					alpha: 0.46 + (i % 3) * 0.05,
					width: 2.4 + (i % 3) * 0.5,
					dash: 18 + (i % 4) * 7,
					gap: 16 + (i % 3) * 5,
					speed: 22 + (i % 4) * 6.5,
					phase: i * 0.91,
					len: 0.84 + (i % 4) * 0.045,
					wobble: 0.01 + (i % 3) * 0.003
				});
			} else {
				rays.push({
					angle: base + jitter[(i + 6) % jitter.length],
					type: type,
					color: color,
					alpha: 0.42 + (i % 3) * 0.05,
					width: 2.8 + (i % 2) * 0.7,
					dash: 20 + (i % 3) * 6,
					gap: 14 + (i % 2) * 4,
					dotGap: 18 + (i % 3) * 4,
					speed: 20 + (i % 5) * 5.2,
					phase: i * 0.67,
					len: 0.9 + (i % 3) * 0.05,
					wobble: 0.009 + (i % 3) * 0.003
				});
			}
		}

		function resizeCanvas() {
			heroW = hero.clientWidth;
			heroH = hero.clientHeight;
			dpr = Math.min(window.devicePixelRatio || 1, 2);
			canvas.width = Math.max(1, Math.round(heroW * dpr));
			canvas.height = Math.max(1, Math.round(heroH * dpr));
		}
		resizeCanvas();
		if ('ResizeObserver' in window) {
			new ResizeObserver(resizeCanvas).observe(hero);
		} else {
			window.addEventListener('resize', resizeCanvas);
		}

		var target = { x: 0, y: 0 };
		var cur = { x: 0, y: 0, scroll: 0 };
		var rayAngle = 0;
		var rayVel = 0.02;
		var baseSpin = 0.02;
		var lateralVel = 0;
		var lastPointerX = null;
		var lastPointerTime = 0;
		var heroVisible = true;
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) { heroVisible = entry.isIntersecting; });
			}, { threshold: 0.01 }).observe(hero);
		}
		window.addEventListener('pointermove', function (e) {
			var r = hero.getBoundingClientRect();
			if (!r.width || !r.height) {
				return;
			}
			target.x = clamp((e.clientX - (r.left + r.width / 2)) / (r.width * 0.5), -1, 1);
			target.y = clamp((e.clientY - (r.top + r.height / 2)) / (r.height * 0.5), -1, 1);
			if (e.pointerType !== 'touch') {
				var nowP = window.performance.now();
				if (lastPointerX !== null) {
					var pdt = (nowP - lastPointerTime) / 1000;
					if (pdt > 0.001 && pdt < 0.28) {
						var vx = (e.clientX - lastPointerX) / pdt;
						lateralVel = lateralVel * 0.62 + vx * 0.38;
					}
				}
				lastPointerX = e.clientX;
				lastPointerTime = nowP;
			}
		}, { passive: true });
		doc.addEventListener('mouseleave', function () {
			lastPointerX = null;
			lateralVel = 0;
		});

		function edgeDistance(cx, cy, dx, dy, w, h) {
			var tx = Math.abs(dx) < 1e-5 ? Infinity : ((dx > 0 ? (w - cx) : cx) / Math.abs(dx));
			var ty = Math.abs(dy) < 1e-5 ? Infinity : ((dy > 0 ? (h - cy) : cy) / Math.abs(dy));
			return Math.min(tx, ty);
		}

		function draw(now) {
			var t = now * 0.001;
			var heroRect = hero.getBoundingClientRect();
			var fr = frame ? frame.getBoundingClientRect() : null;
			var cx = fr && fr.width > 10 ? (fr.left - heroRect.left + fr.width / 2) : heroW * 0.76;
			var cy = fr && fr.height > 10 ? (fr.top - heroRect.top + fr.height / 2) : heroH * 0.5;
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			ctx.clearRect(0, 0, heroW, heroH);
			// Rotation : base lente dans le sens horaire, modulée par l’inertie latérale de la souris.
			var spin = rayAngle;
			var rot = spin + cur.x * 0.022 + cur.y * 0.008;
			for (var k = 0; k < rays.length; k++) {
				var r = rays[k];
				var ang = r.angle + rot + Math.sin(t * 0.22 + r.phase) * r.wobble;
				var dx = Math.cos(ang);
				var dy = Math.sin(ang);
				var edge = edgeDistance(cx, cy, dx, dy, heroW, heroH);
				if (edge < 40) {
					continue;
				}
				var breathe = 0.91 + 0.09 * Math.sin(t * (0.62 + (k % 3) * 0.13) + r.phase * 1.7);
				var len = edge * r.len * breathe;
				ctx.save();
				ctx.translate(cx, cy);
				ctx.rotate(ang);
				ctx.globalAlpha = r.alpha * (0.82 + 0.18 * Math.sin(t * 0.9 + r.phase * 1.3 + cur.x * 2));
				ctx.strokeStyle = r.color;
				ctx.lineWidth = r.width;
				ctx.lineCap = 'round';
				ctx.beginPath();
				ctx.moveTo(14, 0);
				ctx.lineTo(len, 0);
				if (r.type === 'dots') {
					ctx.setLineDash([0.01, r.gap]);
					ctx.lineDashOffset = -((t * r.speed + r.phase * r.gap) % r.gap);
				} else if (r.type === 'dashes') {
					var period = r.dash + r.gap;
					ctx.setLineDash([r.dash, r.gap]);
					ctx.lineDashOffset = -((t * r.speed + r.phase * period) % period);
				} else {
					var periodM = r.dash + r.gap + 0.01 + r.dotGap;
					ctx.setLineDash([r.dash, r.gap, 0.01, r.dotGap]);
					ctx.lineDashOffset = -((t * r.speed + r.phase * periodM) % periodM);
				}
				ctx.stroke();
				ctx.restore();
			}
		}

		if (reduceMotion) {
			draw(window.performance.now());
			window.addEventListener('resize', function () { draw(window.performance.now()); });
			return;
		}

		var lastTime = window.performance.now();
		draw(lastTime);
		function loop(now) {
			window.requestAnimationFrame(loop);
			if (!heroVisible || doc.hidden) {
				lastTime = now;
				return;
			}
			var dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
			lastTime = now;
			cur.x += (target.x - cur.x) * Math.min(1, dt * 3.2);
			cur.y += (target.y - cur.y) * Math.min(1, dt * 3.2);
			// Déplacement latéral de la souris : vers la gauche ralentit jusqu’à inverser,
			// l’arrêt restaure le sens normal, vers la droite accélère. Inertie par lissage.
			var idle = (now - lastPointerTime) / 1000;
			if (idle > 0.12) {
				lateralVel *= Math.exp(-dt * 7.5);
			}
			var influence = clamp(lateralVel / 1050, -1.25, 1.25);
			var targetVel = baseSpin * (1 + influence * 2.05);
			rayVel += (targetVel - rayVel) * Math.min(1, dt * 2.1);
			rayAngle += rayVel * dt;
			draw(now);
		}
		window.requestAnimationFrame(loop);
	}

	/* --------------------------------------------------------------
	   Carte 3D Three.js : icône Deus Abba dans son cadre blanc
	   -------------------------------------------------------------- */
	function initIcon3D() {
		if (!isFront || reduceMotion || typeof window.THREE === 'undefined') {
			return;
		}
		var frame = doc.querySelector('[data-icon-3d]');
		var img = frame ? frame.querySelector('.hero__icon') : null;
		if (!frame || !img) {
			return;
		}
		var THREE = window.THREE;
		var renderer;
		try {
			renderer = new THREE.WebGLRenderer({
				antialias: true,
				alpha: true,
				powerPreference: 'high-performance'
			});
		} catch (err) {
			return;
		}
		renderer.setClearColor(0x000000, 0);
		renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

		var canvas = renderer.domElement;
		canvas.className = 'hero__canvas';
		canvas.setAttribute('aria-hidden', 'true');
		canvas.style.visibility = 'hidden';
		frame.appendChild(canvas);

		var scene = new THREE.Scene();
		var camera = new THREE.PerspectiveCamera(30, 400 / 588, 0.1, 100);
		camera.position.set(0, 0, 5.95);

		var rootGroup = new THREE.Group();
		scene.add(rootGroup);

		var ratio = 588 / 400;
		var cardW = 2.0;
		var cardH = cardW * ratio;
		var thickness = 0.06;
		var border = 0.13;

		/* Cadre blanc épais : boîte blanche autour de l’icône. */
		var mat = new THREE.Mesh(
			new THREE.BoxGeometry(cardW, cardH, thickness),
			new THREE.MeshBasicMaterial({ color: 0xffffff })
		);
		rootGroup.add(mat);

		var uniforms = {
			uTex: { value: null },
			uTime: { value: 0 },
			uPointer: { value: new THREE.Vector2(0, 0) },
			uHover: { value: 0 }
		};
		var vertexShader = [
			'varying vec2 vUv;',
			'void main() {',
			'  vUv = uv;',
			'  gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);',
			'}'
		].join('\n');
		/* Effet holographique atténué de 20 % par rapport à la version précédente. */
		var fragmentShader = [
			'precision highp float;',
			'uniform sampler2D uTex;',
			'uniform float uTime;',
			'uniform vec2 uPointer;',
			'uniform float uHover;',
			'varying vec2 vUv;',
			'vec3 spectrum(float t) {',
			'  return 0.5 + 0.5 * cos(6.28318 * (vec3(0.0, 0.33, 0.67) + t));',
			'}',
			'void main() {',
			'  vec4 base = texture2D(uTex, vUv);',
			'  vec3 col = base.rgb;',
			'  float diag = vUv.x * 0.85 + vUv.y * 0.55;',
			'  float wave = sin(diag * 15.0 - uTime * 1.25 + uPointer.x * 2.4);',
			'  float band = smoothstep(0.55, 1.0, wave);',
			'  float sweepPos = fract(-uTime * 0.085 + 0.5);',
			'  float sweep = smoothstep(0.17, 0.0, abs((vUv.x + vUv.y * 0.35) - sweepPos * 1.35 + 0.15));',
			'  float glow = clamp(band * 0.5 + sweep, 0.0, 1.0);',
			'  vec3 tint = spectrum(diag * 1.35 + uTime * 0.07 + uPointer.y * 0.25);',
			'  float lum = dot(col, vec3(0.299, 0.587, 0.114));',
			'  vec3 holo = mix(col, tint, 0.38) * (0.55 + lum * 0.85);',
			'  col += holo * glow * (0.176 + 0.144 * uHover);',
			'  col = mix(col, col * (0.86 + tint * 0.42), 0.128 * uHover * (0.4 + 0.6 * glow));',
			'  col += vec3(1.0, 0.98, 0.94) * sweep * 0.12;',
			'  float edgeX = smoothstep(0.0, 0.035, vUv.x) * smoothstep(0.0, 0.035, 1.0 - vUv.x);',
			'  float edgeY = smoothstep(0.0, 0.025, vUv.y) * smoothstep(0.0, 0.025, 1.0 - vUv.y);',
			'  col *= 0.93 + 0.07 * edgeX * edgeY;',
			'  gl_FragColor = vec4(col, 1.0);',
			'}'
		].join('\n');
		var materialCard = new THREE.ShaderMaterial({
			uniforms: uniforms,
			vertexShader: vertexShader,
			fragmentShader: fragmentShader
		});
		var imgW = cardW - border * 2;
		var imgH = imgW * ratio;
		var card = new THREE.Mesh(new THREE.PlaneGeometry(imgW, imgH), materialCard);
		card.position.z = thickness / 2 + 0.002;
		card.visible = false;
		rootGroup.add(card);

		var textureLoader = new THREE.TextureLoader();
		textureLoader.load(img.currentSrc || img.src, function (tex) {
			tex.minFilter = THREE.LinearFilter;
			tex.magFilter = THREE.LinearFilter;
			tex.generateMipmaps = false;
			tex.anisotropy = renderer.capabilities.getMaxAnisotropy();
			uniforms.uTex.value = tex;
			card.visible = true;
			canvas.style.visibility = 'visible';
			frame.classList.add('is-3d');
		}, undefined, function () {
			if (canvas.parentNode) {
				canvas.parentNode.removeChild(canvas);
			}
			frame.classList.remove('is-3d');
		});

		function resize() {
			var w = img.clientWidth || frame.clientWidth;
			var h = img.clientHeight || frame.clientHeight;
			if (!w || !h) {
				return;
			}
			renderer.setSize(w, h, false);
			camera.aspect = w / h;
			camera.updateProjectionMatrix();
		}
		resize();
		if ('ResizeObserver' in window) {
			new ResizeObserver(resize).observe(frame);
		} else {
			window.addEventListener('resize', resize);
		}

		/* Réactivité souris + scroll : dynamique physique (accélération et décélération lentes). */
		var target = { x: 0, y: 0, zoom: 0 };
		var current = { x: 0, y: 0, scroll: 0, hover: 0, zoom: 0 };
		var velocity = { x: 0, y: 0, scroll: 0, hover: 0, zoom: 0 };
		function onPointerMove(e) {
			var rect = frame.getBoundingClientRect();
			var cx = rect.left + rect.width / 2;
			var cy = rect.top + rect.height / 2;
			target.x = clamp((e.clientX - cx) / Math.max(rect.width * 0.72, 240), -1, 1);
			target.y = clamp((e.clientY - cy) / Math.max(rect.height * 0.72, 320), -1, 1);
			// Zoom au centre plus prononcé, d'autant plus fort que le curseur est proche du centre.
			var nx = (e.clientX - cx) / Math.max(rect.width * 0.58, 200);
			var ny = (e.clientY - cy) / Math.max(rect.height * 0.58, 280);
			var prox = clamp(1 - Math.hypot(nx, ny), 0, 1);
			target.zoom = Math.pow(prox, 1.05);
		}
		function onPointerLeave() {
			target.x = 0;
			target.y = 0;
			target.zoom = 0;
		}
		window.addEventListener('pointermove', onPointerMove, { passive: true });
		doc.addEventListener('mouseleave', onPointerLeave);

		var frameVisible = true;
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) { frameVisible = entry.isIntersecting; });
			}, { threshold: 0.01 }).observe(frame);
		}
		var lastTime = window.performance.now();
		doc.addEventListener('visibilitychange', function () {
			if (!doc.hidden) {
				lastTime = window.performance.now();
			}
		});

		function springStep(key, targetValue, stiffness, damping, dt) {
			velocity[key] += ((targetValue - current[key]) * stiffness - velocity[key] * damping) * dt;
			current[key] += velocity[key] * dt;
		}

		function render(now) {
			window.requestAnimationFrame(render);
			if (!frameVisible || doc.hidden || !uniforms.uTex.value) {
				lastTime = now;
				return;
			}
			var dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
			lastTime = now;
			var t = now * 0.001;
			var sy = clamp((window.pageYOffset || 0) / Math.max(1, window.innerHeight * 1.15), 0, 1);
			var hoverTarget = Math.min(1, Math.hypot(target.x, target.y));
			// Ressorts critiques amortis : accélération lente, décélération lente.
			springStep('x', target.x, 13, 6.6, dt);
			springStep('y', target.y, 13, 6.6, dt);
			springStep('scroll', sy, 10, 5.8, dt);
			springStep('hover', hoverTarget, 14, 6.8, dt);
			springStep('zoom', target.zoom, 16, 7.4, dt);

			rootGroup.rotation.y = current.x * 0.24 + current.scroll * 0.1;
			rootGroup.rotation.x = -current.y * 0.16 - current.scroll * 0.035;
			rootGroup.rotation.z = current.x * -0.03;
			rootGroup.position.y = Math.sin(t * 0.6) * 0.016 - current.scroll * 0.1;
			rootGroup.position.x = current.x * 0.014;
			rootGroup.scale.setScalar(1 + current.zoom * 0.095);

			uniforms.uTime.value = t;
			uniforms.uPointer.value.set(current.x, current.y);
			uniforms.uHover.value = current.hover;
			renderer.render(scene, camera);
		}
		window.requestAnimationFrame(render);
	}

	/* --------------------------------------------------------------
	   Accueil · Manifeste : roue inertielle Three.js des figures
	   -------------------------------------------------------------- */
	function initManifesteWheel() {
		var wrap = doc.querySelector('[data-manifeste-wheel]');
		if (!wrap) {
			return;
		}
		var items = [];
		try {
			items = JSON.parse(wrap.getAttribute('data-wheel-items') || '[]');
		} catch (err) {
			items = [];
		}
		if (!items.length) {
			return;
		}
		var stage = wrap.querySelector('[data-wheel-stage]');
		var canvas = wrap.querySelector('[data-wheel-canvas]');
		var nameLink = wrap.querySelector('[data-wheel-link]');
		var roleEl = wrap.querySelector('[data-wheel-role]');
		var nameEl = wrap.querySelector('[data-wheel-name]');
		var hintEl = wrap.querySelector('.manifeste-wheel__hint');
		var section = wrap.closest('.manifeste');
		var pinEl = section ? section.querySelector('[data-manifeste-pin]') : null;
		var showcase = section ? section.querySelector('[data-manifeste-showcase]') : null;
		var colsEl = section ? section.querySelector('.manifeste__cols') : null;
		var moreEl = section ? section.querySelector('.manifeste__more') : null;
		var desktopMQ = window.matchMedia('(min-width: 1121px)');
		var activeIdx = -1;
		var labelTimer = null;

		// Paramètres 3D réglables dans le DEV (caméra + transformation de l'objet carrousel).
		var wheel3DKey = 'fdnpWheel3DDebugV1';
		var wheel3DDefaults = {
			camFov: 24.5, camX: 2.05, camY: -0.11, camZ: 8.05,
			camRotX: 16.5, camRotY: 14.5, camRotZ: 0,
			objRotX: -5, objRotY: 16.5, objRotZ: -65,
			objPosX: -0.23, objPosY: 1.59, objPosZ: 1.2,
			objScaleX: 1, objScaleY: 1, objScaleZ: 1,
			photoPosX: 0, photoPosY: 0, photoPosZ: 0.03,
			photoRotX: 0, photoRotY: 0, photoRotZ: 90,
			photoScaleX: 1, photoScaleY: 1, photoScaleZ: 1,
			layout: 'ring', radius: 2.14, dof: 0,
			ribbonTwist: -35, ribbonCurve: 0.75, turns: 0.5, layoutHeight: 0,
			nameX: 77.5, nameY: 38.5
		};
		function normalizeWheel3D(src) {
			var out = {};
			var obj = src && typeof src === 'object' ? src : {};
			Object.keys(wheel3DDefaults).forEach(function (key) {
				if (key === 'layout') {
					var lv = typeof obj.layout === 'string' ? obj.layout : '';
					out.layout = ['ring', 'ribbon', 'spiral', 'helix', 'coverflow'].indexOf(lv) >= 0 ? lv : 'ring';
					return;
				}
				if (key === 'camZ') {
					if (Object.prototype.hasOwnProperty.call(obj, 'camZ')) {
						if (obj.camZ === null || obj.camZ === '') {
							out.camZ = null;
						} else {
							var z = parseFloat(obj.camZ);
							out.camZ = isFinite(z) ? z : wheel3DDefaults.camZ;
						}
					} else {
						out.camZ = wheel3DDefaults.camZ;
					}
					return;
				}
				var val = Object.prototype.hasOwnProperty.call(obj, key) ? parseFloat(obj[key]) : NaN;
				out[key] = isFinite(val) ? val : wheel3DDefaults[key];
			});
			return out;
		}
		var wheel3D = normalizeWheel3D(null);
		if (data && data.canEditPalette) {
			try {
				var stored3D = window.localStorage.getItem(wheel3DKey);
				if (stored3D) {
					wheel3D = normalizeWheel3D(JSON.parse(stored3D));
				}
			} catch (err) {}
		}
		function applyNameCardPosition() {
			// Position en pixels calculée sur le centre de la carte (indépendante des transforms GSAP).
			var w = wrap.clientWidth || 1;
			var h = wrap.clientHeight || 1;
			var nw = nameLink && nameLink.offsetWidth ? nameLink.offsetWidth : 272;
			var nh = nameLink && nameLink.offsetHeight ? nameLink.offsetHeight : 81;
			var x = clamp(wheel3D.nameX, 0, 100) / 100 * w - nw / 2;
			var y = clamp(wheel3D.nameY, 0, 100) / 100 * h - nh / 2;
			wrap.style.setProperty('--wheel-name-x', x.toFixed(1) + 'px');
			wrap.style.setProperty('--wheel-name-y', y.toFixed(1) + 'px');
		}
		applyNameCardPosition();
		var WHEEL_REF_ASPECT = 1152 / 1323; // colonne carrousel du viewport de référence 2560x1323 (45 % de 2560)
		var autoCameraZ = 3.45;
		function round3D(v) {
			return Math.round((parseFloat(v) || 0) * 1000) / 1000;
		}
		function getWheel3DEffective() {
			var fov = clamp(wheel3D.camFov, 5, 150);
			var effectiveZ = wheel3D.camZ === null ? autoCameraZ : wheel3D.camZ;
			return {
				camera: {
					fov: round3D(fov),
					position: { x: round3D(wheel3D.camX), y: round3D(wheel3D.camY), z: round3D(effectiveZ) },
					rotationDeg: { x: round3D(wheel3D.camRotX), y: round3D(wheel3D.camRotY), z: round3D(wheel3D.camRotZ) }
				},
				object: {
					position: { x: round3D(wheel3D.objPosX), y: round3D(wheel3D.objPosY), z: round3D(wheel3D.objPosZ) },
					rotationDeg: { x: round3D(wheel3D.objRotX), y: round3D(wheel3D.objRotY), z: round3D(wheel3D.objRotZ) },
					scale: { x: round3D(wheel3D.objScaleX), y: round3D(wheel3D.objScaleY), z: round3D(wheel3D.objScaleZ) }
				},
				photos: {
					positionLocal: { x: round3D(wheel3D.photoPosX), y: round3D(wheel3D.photoPosY), z: round3D(wheel3D.photoPosZ) },
					rotationDegLocal: { x: round3D(wheel3D.photoRotX), y: round3D(wheel3D.photoRotY), z: round3D(wheel3D.photoRotZ) },
					scaleLocal: { x: round3D(wheel3D.photoScaleX), y: round3D(wheel3D.photoScaleY), z: round3D(wheel3D.photoScaleZ) }
				},
				carousel: {
					layout: wheel3D.layout,
					radius: round3D(clamp(wheel3D.radius, 0.2, 8)),
					depthOfField: round3D(clamp(wheel3D.dof, 0, 100)),
					ribbonTwistDeg: round3D(wheel3D.ribbonTwist),
					ribbonCurve: round3D(wheel3D.ribbonCurve),
					turns: round3D(wheel3D.turns),
					layoutHeight: round3D(wheel3D.layoutHeight)
				},
				nameCard: {
					xPct: round3D(clamp(wheel3D.nameX, 0, 100)),
					yPct: round3D(clamp(wheel3D.nameY, 0, 100))
				},
				meta: {
					viewport: (window.innerWidth || 0) + 'x' + (window.innerHeight || 0),
					mode: desktopMQ.matches ? 'desktop' : 'mobile',
					cameraZMode: wheel3D.camZ === null ? 'auto' : 'fixed',
					source: 'FDNP DEV — Carrousel 3D'
				}
			};
		}
		function exposeWheel3DDebug() {
			window.fdnpWheelDebug = {
				getEffective: getWheel3DEffective,
				getControls: function () { return JSON.parse(JSON.stringify(wheel3D)); },
				getAutoCameraZ: function () { return autoCameraZ; }
			};
		}
		function notifyWheel3DAuto() {
			try {
				window.dispatchEvent(new CustomEvent('fdnp:wheel-debug-auto', {
					detail: { autoCameraZ: autoCameraZ, effective: getWheel3DEffective() }
				}));
			} catch (err) {}
		}

		function buildFallback() {
			var fb = doc.createElement('div');
			fb.className = 'manifeste-wheel__fallback';
			items.forEach(function (person) {
				var item = doc.createElement('div');
				item.className = 'manifeste-wheel__fallback-item';
				if (person.photo) {
					var img = doc.createElement('img');
					img.src = person.photo;
					img.alt = person.name;
					img.loading = 'lazy';
					img.decoding = 'async';
					item.appendChild(img);
				} else {
					var sp = doc.createElement('span');
					sp.textContent = person.initials || '';
					sp.setAttribute('aria-hidden', 'true');
					item.appendChild(sp);
				}
				var nm = doc.createElement('a');
				nm.href = person.url || '#';
				nm.textContent = person.name;
				item.appendChild(nm);
				fb.appendChild(item);
			});
			wrap.insertBefore(fb, nameLink);
		}

		function setLabelContent(person) {
			if (roleEl) {
				roleEl.textContent = person.role || '';
			}
			if (nameEl) {
				nameEl.innerHTML = '';
				var words = String(person.name || '').split(/\s+/);
				words.forEach(function (word, wi) {
					if (wi) {
						nameEl.appendChild(doc.createTextNode(' '));
					}
					var w = doc.createElement('span');
					w.className = 'manifeste-wheel__word';
					Array.from(word).forEach(function (ch) {
						var sp = doc.createElement('span');
						sp.className = 'manifeste-wheel__char';
						sp.textContent = ch;
						w.appendChild(sp);
					});
					nameEl.appendChild(w);
				});
			}
			if (nameLink) {
				nameLink.setAttribute('href', person.url || '#');
				nameLink.setAttribute('aria-label', 'Voir la fiche de ' + person.name);
				nameLink.style.visibility = 'visible';
			}
			applyNameCardPosition();
		}

		function animateLabelIn() {
			if (!nameLink) {
				return;
			}
			nameLink.classList.remove('is-switching');
			if (hasGSAP && !reduceMotion) {
				var chars = nameEl ? nameEl.querySelectorAll('.manifeste-wheel__char') : [];
				gsap.killTweensOf([nameLink, roleEl, chars]);
				gsap.fromTo(nameLink, { opacity: 0, x: 18 }, { opacity: 1, x: 0, duration: 0.48, ease: 'power3.out' });
				if (roleEl) {
					gsap.fromTo(roleEl, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.45, delay: 0.07, ease: 'power3.out' });
				}
				if (chars.length) {
					gsap.fromTo(chars, { opacity: 0, y: 18, rotateX: -35 }, { opacity: 1, y: 0, rotateX: 0, duration: 0.55, stagger: 0.022, delay: 0.1, ease: 'power3.out' });
				}
			}
		}

		function switchLabel(idx, immediate) {
			var person = items[idx];
			if (!person || !nameLink) {
				return;
			}
			window.clearTimeout(labelTimer);
			var apply = function () {
				setLabelContent(person);
				animateLabelIn();
			};
			if (immediate || reduceMotion || !hasGSAP || nameLink.style.visibility === 'hidden') {
				apply();
				return;
			}
			var chars = nameEl ? nameEl.querySelectorAll('.manifeste-wheel__char') : [];
			gsap.killTweensOf([nameLink, roleEl, chars]);
			var tl = gsap.timeline();
			if (chars.length) {
				tl.to(chars, { opacity: 0, y: -12, duration: 0.16, stagger: 0.008, ease: 'power2.in' }, 0);
			}
			if (roleEl) {
				tl.to(roleEl, { opacity: 0, y: -6, duration: 0.16, ease: 'power2.in' }, 0);
			}
			labelTimer = window.setTimeout(apply, 165);
		}

		var THREE = window.THREE;
		var canWebGL = !!THREE;
		var renderer = null;
		if (canWebGL) {
			try {
				renderer = new THREE.WebGLRenderer({
					canvas: canvas,
					antialias: true,
					alpha: true,
					powerPreference: 'high-performance'
				});
			} catch (err) {
				renderer = null;
			}
		}
		if (!renderer || !stage || !canvas || reduceMotion) {
			wrap.classList.add('is-fallback');
			buildFallback();
			switchLabel(0, true);
			if (pinEl) { pinEl.style.height = 'auto'; }
			exposeWheel3DDebug();
			return;
		}

		renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
		renderer.setClearColor(0x000000, 0);

		var scene = new THREE.Scene();
		var camera = new THREE.PerspectiveCamera(32, 1, 0.1, 100);
		var objectGroup = new THREE.Group();
		var tiltGroup = new THREE.Group();
		var spinGroup = new THREE.Group();
		var photoGroup = new THREE.Group();
		tiltGroup.add(spinGroup);
		spinGroup.add(photoGroup);
		objectGroup.add(tiltGroup);
		scene.add(objectGroup);

		var cssRoot = getComputedStyle(root);
		function cssVar(name, fallback) {
			var v = cssRoot.getPropertyValue(name).trim();
			return v || fallback;
		}
		var fogColor = new THREE.Color();
		try { fogColor.setStyle(cssVar('--paper', '#f9f6f1')); } catch (err) { fogColor.setHex(0xf9f6f1); }

		var vertexShader = [
			'varying vec2 vUv;',
			'void main() {',
			'  vUv = uv;',
			'  gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);',
			'}'
		].join('\n');
		var fragmentShader = [
			'precision mediump float;',
			'uniform sampler2D uMap;',
			'uniform float uBlur;',
			'uniform float uFog;',
			'uniform float uOpacity;',
			'uniform vec3 uFogColor;',
			'varying vec2 vUv;',
			'void main() {',
			'  vec2 px = vec2(uBlur);',
			'  vec4 c = texture2D(uMap, vUv) * 0.2;',
			'  c += texture2D(uMap, vUv + vec2(px.x, 0.0)) * 0.12;',
			'  c += texture2D(uMap, vUv - vec2(px.x, 0.0)) * 0.12;',
			'  c += texture2D(uMap, vUv + vec2(0.0, px.y)) * 0.12;',
			'  c += texture2D(uMap, vUv - vec2(0.0, px.y)) * 0.12;',
			'  vec2 d = px * 0.7071;',
			'  c += texture2D(uMap, vUv + d) * 0.08;',
			'  c += texture2D(uMap, vUv - d) * 0.08;',
			'  c += texture2D(uMap, vUv + vec2(d.x, -d.y)) * 0.08;',
			'  c += texture2D(uMap, vUv + vec2(-d.x, d.y)) * 0.08;',
			'  vec3 col = mix(c.rgb, uFogColor, uFog);',
			'  gl_FragColor = vec4(col, c.a * uOpacity);',
			'}'
		].join('\n');

		// Photos au format 3/4.
		var TW = 480;
		var TH = 640;
		var paletteBg = {
			flame: cssVar('--flame', '#dd9f2c'),
			saffron: cssVar('--saffron', '#e9b23c'),
			forest: cssVar('--forest', '#164150'),
			paper: cssVar('--paper-2', '#ebe3d4'),
			ink: cssVar('--ink', '#29231a')
		};
		var paperLight = cssVar('--paper', '#f9f6f1');
		var inkDark = cssVar('--ink', '#29231a');

		function drawMonogram(ctx, person) {
			var bg = paletteBg[person.color] || paletteBg.paper;
			ctx.fillStyle = bg;
			ctx.fillRect(0, 0, TW, TH);
			ctx.save();
			ctx.globalAlpha = 0.16;
			ctx.strokeStyle = (person.color === 'forest' || person.color === 'ink') ? paperLight : inkDark;
			ctx.lineWidth = 2.4;
			ctx.beginPath();
			ctx.arc(TW / 2, TH * 0.42, TW * 0.33, 0, Math.PI * 2);
			ctx.stroke();
			ctx.beginPath();
			ctx.moveTo(TW / 2, TH * 0.12);
			ctx.lineTo(TW / 2, TH * 0.72);
			ctx.moveTo(TW * 0.22, TH * 0.36);
			ctx.lineTo(TW * 0.78, TH * 0.36);
			ctx.stroke();
			ctx.restore();
			ctx.fillStyle = (person.color === 'forest' || person.color === 'ink') ? paperLight : inkDark;
			ctx.textAlign = 'center';
			ctx.textBaseline = 'middle';
			ctx.font = '500 176px "EB Garamond", Georgia, "Times New Roman", serif';
			ctx.fillText(String(person.initials || ''), TW / 2, TH * 0.44);
			ctx.font = '500 19px Poppins, system-ui, sans-serif';
			ctx.globalAlpha = 0.7;
			ctx.fillText('FÊTE DE DIEU NOTRE PÈRE', TW / 2, TH * 0.78);
		}

		function drawPhoto(ctx, img) {
			var srcAspect = img.width / img.height;
			var dstAspect = TW / TH;
			ctx.fillStyle = paperLight;
			ctx.fillRect(0, 0, TW, TH);
			if (srcAspect > dstAspect) {
				var sw = img.height * dstAspect;
				var sx = (img.width - sw) * 0.5;
				ctx.drawImage(img, sx, 0, sw, img.height, 0, 0, TW, TH);
			} else {
				var sh = img.width / dstAspect;
				var sy = (img.height - sh) * 0.24;
				ctx.drawImage(img, 0, sy, img.width, sh, 0, 0, TW, TH);
			}
			ctx.strokeStyle = paperLight;
			ctx.lineWidth = 12;
			ctx.strokeRect(6, 6, TW - 12, TH - 12);
		}

		var cardW = 0.92;
		var cardH = cardW * 4 / 3; // format 3/4
		var cardGap = 0.05;
		// Tube vertical : les photos font le tour du cylindre, espacées régulièrement.
		var R_tube = Math.max(0.5, items.length * (cardW + cardGap) / (Math.PI * 2));
		var outerR = Math.sqrt(R_tube * R_tube + (cardW * cardW / 4));
		var geo = new THREE.PlaneGeometry(cardW, cardH);
		var cards = [];
		items.forEach(function (person, index) {
			var c = doc.createElement('canvas');
			c.width = TW;
			c.height = TH;
			var ctx = c.getContext('2d');
			drawMonogram(ctx, person);
			var tex = new THREE.CanvasTexture(c);
			tex.minFilter = THREE.LinearFilter;
			tex.magFilter = THREE.LinearFilter;
			tex.generateMipmaps = false;
			if (person.photo) {
				var img = new Image();
				img.crossOrigin = 'anonymous';
				img.onload = function () {
					drawPhoto(ctx, img);
					tex.needsUpdate = true;
				};
				img.src = person.photo;
			}
			var uniforms = {
				uMap: { value: tex },
				uBlur: { value: 0 },
				uFog: { value: 0 },
				uOpacity: { value: 1 },
				uFogColor: { value: fogColor }
			};
			var mat = new THREE.ShaderMaterial({
				uniforms: uniforms,
				vertexShader: vertexShader,
				fragmentShader: fragmentShader,
				transparent: true,
				depthWrite: false,
				depthTest: false
			});
			var mesh = new THREE.Mesh(geo, mat);
			photoGroup.add(mesh);
			cards.push({ mesh: mesh, mat: mat, uniforms: uniforms, person: person, base: (index / items.length) * Math.PI * 2 });
		});


		var mobile = !desktopMQ.matches;
		var spinOffset = Math.PI; // rotation à 180° du carrousel vers la droite (bureau)
		var theta = 0;
		var omega = 0;
		var autoOmega = 0.26;
		var autoEnabled = true;
		var dragging = false;
		var pointerId = null;
		var lastX = 0;
		var lastY = 0;
		var lastMoveTime = 0;
		var dragTargetOmega = 0;
		var moved = 0;
		var lastScrollY = window.pageYOffset || 0;
		var visible = true;
		var lastTime = window.performance.now();
		var R_horiz = Math.max(0.9, items.length * (cardW + 0.1) / (Math.PI * 2));
		var tiltTarget = { x: 0, y: 0 };
		var tiltNow = { x: 0, y: 0 };
		var tiltVel = { x: 0, y: 0 };
		var baseTiltX = 0.01;
		var baseTiltY = -0.045;
		var tmpVec = new THREE.Vector3();
		var baseEuler = new THREE.Euler();
		var localEuler = new THREE.Euler();
		var baseQuat = new THREE.Quaternion();
		var localQuat = new THREE.Quaternion();
		var localOffset = new THREE.Vector3();
		var pinState = {
			active: false,
			wasPinned: false,
			s: 0,
			lastS: 0,
			entryTheta: 0,
			autoAccum: 0,
			completed: false
		};

		function placeWheelForViewport() {
			if (!section) {
				return;
			}
			mobile = !desktopMQ.matches;
			if (mobile) {
				if (colsEl && moreEl && wrap.parentNode !== colsEl) {
					colsEl.insertBefore(wrap, moreEl);
				}
				if (showcase) {
					showcase.style.transform = '';
				}
			} else {
				if (showcase && wrap.parentNode !== showcase) {
					showcase.appendChild(wrap);
				}
			}
		}

		function layoutCards() {
			// Les positions sont recalculées chaque frame dans updateWheel selon la disposition choisie.
			spinGroup.rotation.set(0, 0, 0);
			if (mobile) {
				tiltGroup.rotation.set(0, 0, 0);
				objectGroup.position.set(0, 0, 0);
				objectGroup.rotation.set(0, 0, 0);
				objectGroup.scale.set(1, 1, 1);
			}
		}

		function getAutoCameraZ(fovDeg) {
			var tanV = Math.tan((fovDeg * Math.PI / 180) / 2);
			var tanH = tanV * Math.max(0.05, camera.aspect);
			var R = clamp(wheel3D.radius, 0.2, 8);
			var layout = wheel3D.layout || 'ring';
			var fitCardW = 1.28;
			var fitCardH = 1.42;
			var distCardW = (cardW / 2) * fitCardW / tanH;
			var distCardH = (cardH / 2) * fitCardH / tanV;
			if (layout === 'ribbon' || layout === 'coverflow') {
				var visibleCards = layout === 'coverflow' ? 2.15 : 1.72;
				var dHoriz = (cardW * visibleCards / 2) * 1.06 / tanH;
				return Math.max(dHoriz, distCardH, 0.5);
			}
			if (layout === 'helix') {
				var spanY = Math.abs(clamp(wheel3D.layoutHeight, 0, 3.5)) + cardH;
				var distHelix = (spanY / 2) * 1.18 / tanV;
				return Math.max(R + distCardW, distHelix);
			}
			// Anneau & spirale : la photo avant occupe la largeur / hauteur disponible.
			var dist = R + Math.max(distCardW, distCardH);
			if (camera.aspect >= 1.05) {
				var distRing = (R + cardW * 0.35) * 1.12 / tanH;
				dist = Math.max(dist, distRing);
			}
			return dist;
		}
		function applyDebugCamera() {
			if (mobile) {
				return;
			}
			var baseFov = clamp(wheel3D.camFov, 5, 150);
			var effectiveFov = baseFov;
			if (wheel3D.camZ !== null) {
				// Cadrage de référence (viewport utilisateur 2560x1323, colonne 45 % = 1152x1323) :
				// on met l'image 3D de référence à l'échelle uniformément sur la largeur du conteneur,
				// pour conserver exactement la même composition sur tous les écrans bureau.
				var aspectRatio = camera.aspect / WHEEL_REF_ASPECT;
				var tanBase = Math.tan((baseFov * Math.PI / 180) / 2);
				effectiveFov = 2 * Math.atan(tanBase / Math.max(0.05, aspectRatio)) * 180 / Math.PI;
				effectiveFov = clamp(effectiveFov, 5, 150);
			}
			camera.fov = effectiveFov;
			autoCameraZ = getAutoCameraZ(baseFov);
			var cz = wheel3D.camZ === null ? autoCameraZ : wheel3D.camZ;
			camera.position.set(wheel3D.camX, wheel3D.camY, cz);
			camera.rotation.set(
				wheel3D.camRotX * Math.PI / 180,
				wheel3D.camRotY * Math.PI / 180,
				wheel3D.camRotZ * Math.PI / 180
			);
			camera.updateProjectionMatrix();
			notifyWheel3DAuto();
		}
		function resize() {
			var w = Math.max(1, stage.clientWidth);
			var h = Math.max(1, stage.clientHeight);
			placeWheelForViewport();
			mobile = !desktopMQ.matches;
			renderer.setSize(w, h, false);
			camera.aspect = w / h;
			if (mobile) {
				// Roue horizontale mobile : cartes droites, format 3/4.
				camera.fov = 32;
				camera.updateProjectionMatrix();
				var tanVMob = Math.tan((32 * Math.PI / 180) / 2);
				var distFront = (cardH / 2) / (tanVMob * 0.76);
				camera.position.set(0, 0, distFront + R_horiz * 0.45);
				camera.rotation.set(0, 0, 0);
				camera.lookAt(0, 0, 0);
			} else {
				// Caméra pilotée par les réglages DEV (valeurs par défaut = cadrage plein cadre).
				applyDebugCamera();
			}
			layoutCards();
			applyNameCardPosition();
		}
		if (!desktopMQ.matches) {
			// Place la roue entre le chapeau et la suite sur mobile avant le premier rendu.
			placeWheelForViewport();
		} else {
			placeWheelForViewport();
		}
		resize();
		if ('ResizeObserver' in window) {
			new ResizeObserver(resize).observe(stage);
		} else {
			window.addEventListener('resize', resize);
		}
		if (desktopMQ.addEventListener) {
			desktopMQ.addEventListener('change', function () {
				placeWheelForViewport();
				resize();
				updatePin();
			});
		}
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) { visible = entry.isIntersecting; });
			}, { threshold: 0.02, rootMargin: '120px 0px' }).observe(wrap);
		}

		// Mouvement latéral de la souris : la roue vacille doucement sur ses axes (ressorts amortis).
		window.addEventListener('pointermove', function (e) {
			if (mobile || e.pointerType === 'touch') {
				return;
			}
			var nx = clamp((e.clientX - window.innerWidth / 2) / Math.max(320, window.innerWidth / 2), -1, 1);
			var ny = clamp((e.clientY - window.innerHeight / 2) / Math.max(260, window.innerHeight / 2), -1, 1);
			tiltTarget.y = nx * 0.18;
			tiltTarget.x = -ny * 0.05;
		}, { passive: true });
		doc.addEventListener('mouseleave', function () {
			tiltTarget.x = 0;
			tiltTarget.y = 0;
		});
		window.addEventListener('fdnp:wheel-debug', function (e) {
			if (!e || !e.detail) {
				return;
			}
			wheel3D = normalizeWheel3D(e.detail);
			applyNameCardPosition();
			if (!mobile) {
				applyDebugCamera();
			}
		});

		function updateLabelFor(idx, immediate) {
			if (idx === activeIdx) {
				return;
			}
			activeIdx = idx;
			switchLabel(idx, immediate);
		}

		function updatePin() {
			mobile = !desktopMQ.matches;
			if (!section || !pinEl || !showcase) {
				return;
			}
			// Section plein écran (100vh) : plus d'épinglage ni de translation au scroll.
			showcase.style.transform = '';
			pinState.active = false;
			pinState.wasPinned = false;
			pinState.completed = true;
			pinState.autoAccum = 0;
			pinState.s = 0;
			autoEnabled = !dragging;
		}
		onPostRolly(updatePin);
		updatePin();

		function updateWheel(dt) {
			var desktop = !mobile;
			var bestIdx = 0;
			var dofK = mobile ? 1 : clamp(wheel3D.dof, 0, 100) / 50;
			if (mobile) {
				// Roue horizontale mobile : cartes droites autour d'un axe vertical (réglages bureau non appliqués).
				var frontZ = R_horiz * 0.45;
				var backZ = -R_horiz * 1.55;
				var range = Math.max(0.001, frontZ - backZ);
				var bestCardZ = -Infinity;
				for (var i = 0; i < cards.length; i++) {
					var card = cards[i];
					var a = card.base + theta - Math.PI / 2;
					var z = Math.cos(a) * R_horiz - R_horiz * 0.55;
					card.mesh.position.set(Math.sin(a) * R_horiz, 0, z);
					card.mesh.quaternion.set(0, 0, 0, 1);
					var depth = clamp((frontZ - z) / range, 0, 1);
					var focus = 1 - depth;
					card.uniforms.uBlur.value = depth * depth * 0.015;
					card.uniforms.uFog.value = Math.pow(depth, 1.15) * 0.6;
					card.uniforms.uOpacity.value = clamp(0.26 + focus * 0.74, 0.26, 1);
					var baseS = 0.88 + focus * 0.12;
					card.mesh.scale.setScalar(baseS);
					card.mesh.renderOrder = Math.round((z - backZ) * 100);
					card.visible = depth < 0.965;
					if (z > bestCardZ) {
						bestCardZ = z;
						bestIdx = i;
					}
				}
			} else {
				// Objet carrousel (groupe entier) : réglages DEV appliqués autour du centre.
				objectGroup.position.set(wheel3D.objPosX, wheel3D.objPosY, wheel3D.objPosZ);
				objectGroup.rotation.set(
					wheel3D.objRotX * Math.PI / 180,
					wheel3D.objRotY * Math.PI / 180,
					wheel3D.objRotZ * Math.PI / 180
				);
				objectGroup.scale.set(wheel3D.objScaleX, wheel3D.objScaleY, wheel3D.objScaleZ);
				for (var k = 0; k < 2; k++) {
					var key = k === 0 ? 'x' : 'y';
					var target = k === 0 ? tiltTarget.x : tiltTarget.y;
					tiltVel[key] += ((target - tiltNow[key]) * 12 - tiltVel[key] * 6.6) * dt;
					tiltNow[key] += tiltVel[key] * dt;
				}
				tiltNow.x = clamp(tiltNow.x, -0.065, 0.065);
				tiltNow.y = clamp(tiltNow.y, -0.2, 0.2);
				tiltGroup.rotation.x = baseTiltX + tiltNow.x;
				tiltGroup.rotation.y = baseTiltY + tiltNow.y;

				var R = clamp(wheel3D.radius, 0.2, 8);
				var layout = wheel3D.layout || 'ring';
				var turns = clamp(wheel3D.turns, 0.25, 6);
				var layoutH = clamp(wheel3D.layoutHeight, 0, 5);
				var twistRad = wheel3D.ribbonTwist * Math.PI / 180;
				var curve = clamp(wheel3D.ribbonCurve, 0, 2);
				var spacing = cardW * 1.16;
				var N = cards.length;
				var bestScore = -Infinity;
				localEuler.set(wheel3D.photoRotX * Math.PI / 180, wheel3D.photoRotY * Math.PI / 180, wheel3D.photoRotZ * Math.PI / 180, 'XYZ');
				localQuat.setFromEuler(localEuler);
				for (var n = 0; n < N; n++) {
					var cd = cards[n];
					var px = 0, py = 0, pz = 0, bx = 0, by = 0, bz = 0;
					var score = -Infinity;
					if (layout === 'ribbon' || layout === 'coverflow') {
						var shift = theta * N / (Math.PI * 2);
						var raw = ((n + shift) % N + N) % N;
						if (raw > N / 2) { raw -= N; }
						score = -Math.abs(raw);
						if (layout === 'ribbon') {
							px = raw * spacing;
							var rq = clamp(px / (spacing * 2.4), -1.6, 1.6);
							pz = curve * Math.sin(rq * Math.PI * 0.9);
							py = -Math.abs(rq) * curve * 0.10;
							var slope = curve * Math.cos(rq * Math.PI * 0.9) * (Math.PI * 0.9) / (spacing * 2.4);
							by = -Math.atan(slope);
							bx = twistRad * clamp(rq / 0.9, -1.2, 1.2);
						} else {
							px = raw * spacing * 0.62;
							pz = -Math.abs(raw) * 0.26;
							by = -clamp(raw * 0.42, -1.05, 1.05);
						}
					} else if (layout === 'helix') {
						var th = N > 1 ? (n / (N - 1)) - 0.5 : 0;
						var ah = th * turns * Math.PI * 2 + theta + spinOffset;
						px = Math.sin(ah) * R;
						pz = Math.cos(ah) * R;
						py = th * layoutH;
						by = ah;
						score = Math.cos(ah);
					} else if (layout === 'spiral') {
						var ts = N > 1 ? n / (N - 1) : 0;
						var as = ts * turns * Math.PI * 2 + theta + spinOffset;
						var rs = R * (0.18 + 0.82 * ts);
						px = Math.sin(as) * rs;
						pz = Math.cos(as) * rs;
						by = as;
						score = pz;
					} else {
						var ar = cd.base + theta + spinOffset;
						px = Math.sin(ar) * R;
						pz = Math.cos(ar) * R;
						by = ar;
						score = Math.cos(ar);
					}
					baseEuler.set(bx, by, bz, 'YXZ');
					baseQuat.setFromEuler(baseEuler);
					// Position propre de chaque photo sur ses axes locaux (X largeur, Y hauteur, Z normale).
					localOffset.set(wheel3D.photoPosX, wheel3D.photoPosY, wheel3D.photoPosZ).applyQuaternion(baseQuat);
					cd.mesh.position.set(px + localOffset.x, py + localOffset.y, pz + localOffset.z);
					// Rotation propre de chaque photo autour de son centre, sur ses axes locaux.
					cd.mesh.quaternion.copy(baseQuat).multiply(localQuat);
					// Échelle propre de chaque photo autour de son centre.
					cd.mesh.scale.set(wheel3D.photoScaleX, wheel3D.photoScaleY, wheel3D.photoScaleZ);
					cd.mesh.visible = true;
					if (score > bestScore) {
						bestScore = score;
						bestIdx = n;
					}
				}
				tiltGroup.updateMatrixWorld(true);
				var minDist = Infinity;
				var maxDist = -Infinity;
				var dists = [];
				for (var j = 0; j < N; j++) {
					cards[j].mesh.getWorldPosition(tmpVec);
					var d = camera.position.z - tmpVec.z;
					dists.push({ d: d, z: tmpVec.z });
					if (d < minDist) { minDist = d; }
					if (d > maxDist) { maxDist = d; }
				}
				for (var m = 0; m < N; m++) {
					var cm = cards[m];
					var norm = (dists[m].d - minDist) / Math.max(0.001, maxDist - minDist);
					cm.uniforms.uBlur.value = norm * norm * 0.0095 * dofK;
					cm.uniforms.uFog.value = clamp(norm * 0.34 * dofK, 0, 0.85);
					cm.uniforms.uOpacity.value = clamp(1 - norm * 0.14 * dofK, 0.35, 1);
					cm.mesh.renderOrder = Math.round((dists[m].z + 20) * 100);
				}
			}
			updateLabelFor(bestIdx, false);
		}

		function tick(now) {
			window.requestAnimationFrame(tick);
			var dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
			lastTime = now;
			if (doc.hidden) {
				return;
			}
			if (rollyInstance) {
				// Rolly met à jour l'épinglage dans la microtâche post-Rolly.
			} else {
				updatePin();
			}
			if (!visible) {
				return;
			}
			var dy = 0;
			if (!rollyInstance) {
				var sy = window.pageYOffset || 0;
				dy = sy - lastScrollY;
				lastScrollY = sy;
			}
			var desktop = !mobile;
			var inPin = desktop && pinState.active;

			if (inPin && !pinState.completed) {
				var deltaS = pinState.s - pinState.lastS;
				pinState.lastS = pinState.s;
				if (!dragging) {
					theta += deltaS * Math.PI * 2;
					theta += omega * dt;
					pinState.autoAccum += clamp(omega, 0, autoOmega) * dt;
				} else {
					theta += omega * dt;
				}
				if (pinState.s + pinState.autoAccum / (Math.PI * 2) >= 0.999) {
					pinState.completed = true;
					theta = pinState.entryTheta + Math.PI * 2;
					omega = 0;
					dragTargetOmega = 0;
					autoEnabled = false;
					var rectNow = pinEl.getBoundingClientRect();
					var maxDelta = Math.max(0, pinEl.offsetHeight - showcase.offsetHeight);
					var docTop = rectNow.top + (window.pageYOffset || 0);
					var targetY = Math.round(docTop + maxDelta);
					if (targetY - (window.pageYOffset || 0) > 4) {
						window.scrollTo(0, targetY);
					}
				}
			} else {
				if (inPin) {
					pinState.lastS = pinState.s;
				}
				if (!dragging && Math.abs(dy) > 0.01) {
					if (!(desktop && pinState.completed)) {
						theta += -dy * (mobile ? 0.0029 : 0.0022);
					}
				}
				theta += omega * dt;
			}

			if (dragging) {
				var idle = (now - lastMoveTime) / 1000;
				if (idle > 0.09) {
					dragTargetOmega *= Math.exp(-dt * 8.5);
				}
				omega += (dragTargetOmega - omega) * Math.min(1, dt * 2.3);
			} else if (autoEnabled) {
				omega += (autoOmega - omega) * Math.min(1, dt * 0.2);
				omega *= Math.exp(-dt * 0.11);
			} else {
				omega *= Math.exp(-dt * 0.55);
				if (Math.abs(omega) < 0.008) {
					omega = 0;
				}
			}

			updateWheel(dt);
			renderer.render(scene, camera);
		}

		function angleFactor() {
			return mobile ? 0.0062 : 0.0086;
		}

		stage.addEventListener('pointerdown', function (e) {
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			dragging = true;
			pointerId = e.pointerId;
			lastX = e.clientX;
			lastY = e.clientY;
			moved = 0;
			lastMoveTime = window.performance.now();
			dragTargetOmega = 0;
			omega = 0;
			wrap.classList.add('is-dragging');
			try { stage.setPointerCapture(pointerId); } catch (err) {}
		});
		stage.addEventListener('pointermove', function (e) {
			if (!dragging || pointerId === null || e.pointerId !== pointerId) {
				return;
			}
			var now = window.performance.now();
			var dx = e.clientX - lastX;
			var dy = e.clientY - lastY;
			var dt = Math.max(0.001, (now - lastMoveTime) / 1000);
			var delta = dx;
			var target = clamp((delta / dt) * angleFactor(), -6.5, 6.5);
			dragTargetOmega = dragTargetOmega * 0.45 + target * 0.55;
			lastX = e.clientX;
			lastY = e.clientY;
			lastMoveTime = now;
			moved += Math.abs(dx) + Math.abs(dy);
			if (moved > 6 && e.pointerType === 'mouse' && e.cancelable) {
				e.preventDefault();
			}
		});
		function endDrag(e) {
			if (!dragging) {
				return;
			}
			dragging = false;
			wrap.classList.remove('is-dragging');
			dragTargetOmega = 0;
			// Aucun lien sur les images du carrousel : le clic ne déclenche aucune navigation.
			try {
				if (pointerId !== null && stage.releasePointerCapture) {
					stage.releasePointerCapture(pointerId);
				}
			} catch (err) {}
			pointerId = null;
		}
		stage.addEventListener('pointerup', endDrag);
		stage.addEventListener('pointercancel', endDrag);
		stage.addEventListener('lostpointercapture', function () {
			dragging = false;
			dragTargetOmega = 0;
			wrap.classList.remove('is-dragging');
		});

		if (hintEl) {
			hintEl.textContent = mobile ? 'Glisser' : 'Glisser ou faire défiler';
		}
		if (nameLink) {
			nameLink.style.visibility = 'hidden';
		}
		activeIdx = -1;
		updateWheel(0);
		renderer.render(scene, camera);
		exposeWheel3DDebug();
		notifyWheel3DAuto();
		window.requestAnimationFrame(tick);
	}

	/* --------------------------------------------------------------
	   Recherche : coverflow 3D Three.js pour les résultats de lettres
	   -------------------------------------------------------------- */
	function initSearchCoverflow() {
		var rootEl = doc.querySelector('[data-search-coverflow]');
		if (!rootEl) {
			return;
		}
		var section = rootEl.closest('.archive-body');
		var grid = section ? section.querySelector('[data-search-grid]') : null;
		var buttons = slice(doc.querySelectorAll('[data-search-view]'));
		var stage = rootEl.querySelector('[data-coverflow-stage]');
		var canvas = rootEl.querySelector('[data-coverflow-canvas]');
		var countEl = rootEl.querySelector('[data-coverflow-count]');
		var prevBtn = rootEl.querySelector('[data-coverflow-prev]');
		var nextBtn = rootEl.querySelector('[data-coverflow-next]');
		var cards = grid ? slice(grid.querySelectorAll('.letter-card')) : [];
		if (!cards.length) {
			return;
		}
		var items = cards.map(function (card) {
			var refEl = card.querySelector('.letter-card__ref');
			var yearEl = card.querySelector('.letter-card__year');
			var titleEl = card.querySelector('.letter-card__title');
			var exEl = card.querySelector('.letter-card__excerpt');
			return {
				href: card.getAttribute('href') || '#',
				ref: refEl ? refEl.textContent.trim() : '',
				year: yearEl ? yearEl.textContent.trim() : '',
				title: titleEl ? titleEl.textContent.trim() : '',
				excerpt: exEl ? exEl.textContent.trim() : ''
			};
		});
		var built = false;
		var THREE = window.THREE;
		var renderer = null;
		var scene = null;
		var camera = null;
		var meshes = [];
		var pos = 0;
		var targetPos = 0;
		var vel = 0;
		var dragging = false;
		var pointerId = null;
		var lastX = 0;
		var lastMoveTime = 0;
		var downX = 0;
		var downY = 0;
		var moved = 0;
		var lastTime = window.performance.now();
		var visible = true;

		if (!THREE) {
			buttons.forEach(function (b) {
				if (b.getAttribute('data-search-view') === 'coverflow') {
					b.disabled = true;
					b.title = 'Three.js indisponible';
				}
			});
			return;
		}

		function wrapText(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
			var words = String(text || '').split(/\s+/);
			var line = '';
			var lines = 0;
			for (var i = 0; i < words.length; i++) {
				var test = line ? line + ' ' + words[i] : words[i];
				if (ctx.measureText(test).width > maxWidth && line) {
					ctx.fillText(line, x, y);
					line = words[i];
					y += lineHeight;
					lines++;
					if (maxLines && lines >= maxLines) {
						return y;
					}
				} else {
					line = test;
				}
			}
			if (line && (!maxLines || lines < maxLines)) {
				ctx.fillText(line, x, y);
				y += lineHeight;
			}
			return y;
		}

		function makeCardTexture(item, index) {
			var W = 600;
			var H = 780;
			var c = doc.createElement('canvas');
			c.width = W;
			c.height = H;
			var ctx = c.getContext('2d');
			ctx.fillStyle = '#fbf8f1';
			ctx.fillRect(0, 0, W, H);
			ctx.strokeStyle = '#dcd3c2';
			ctx.lineWidth = 3;
			ctx.strokeRect(1.5, 1.5, W - 3, H - 3);
			ctx.fillStyle = '#dd9f2c';
			ctx.fillRect(0, 0, W, 8);
			// Référence et année.
			ctx.textBaseline = 'alphabetic';
			ctx.fillStyle = '#dd9f2c';
			ctx.font = '500 66px "EB Garamond", Georgia, serif';
			ctx.textAlign = 'left';
			ctx.fillText(item.ref, 54, 112);
			ctx.fillStyle = '#6a695e';
			ctx.font = '500 20px Poppins, system-ui, sans-serif';
			ctx.textAlign = 'right';
			ctx.fillText(item.year, W - 54, 104);
			ctx.textAlign = 'left';
			// Filet.
			ctx.strokeStyle = '#dcd3c2';
			ctx.lineWidth = 2;
			ctx.beginPath();
			ctx.moveTo(54, 148);
			ctx.lineTo(W - 54, 148);
			ctx.stroke();
			// Titre.
			ctx.fillStyle = '#29231a';
			ctx.font = '500 52px "EB Garamond", Georgia, serif';
			var ty = wrapText(ctx, item.title, 54, 222, W - 108, 60, 5);
			// Extrait.
			ctx.fillStyle = '#6a695e';
			ctx.font = '300 24px Poppins, system-ui, sans-serif';
			var ey = Math.max(ty + 24, 470);
			wrapText(ctx, item.excerpt, 54, ey, W - 108, 38, 4);
			// Pied de carte.
			ctx.strokeStyle = '#29231a';
			ctx.lineWidth = 2;
			ctx.beginPath();
			ctx.moveTo(54, H - 110);
			ctx.lineTo(W - 54, H - 110);
			ctx.stroke();
			ctx.fillStyle = '#29231a';
			ctx.font = '500 36px "EB Garamond", Georgia, serif';
			ctx.fillText('Lire le texte', 54, H - 58);
			ctx.textAlign = 'right';
			ctx.fillStyle = '#dd9f2c';
			ctx.fillText('→', W - 54, H - 58);
			ctx.textAlign = 'left';
			// Numéro discret.
			ctx.fillStyle = 'rgba(41,35,26,0.28)';
			ctx.font = '500 18px Poppins, system-ui, sans-serif';
			ctx.fillText((index + 1 < 10 ? '0' : '') + (index + 1), 54, 190);
			var tex = new THREE.CanvasTexture(c);
			tex.minFilter = THREE.LinearFilter;
			tex.magFilter = THREE.LinearFilter;
			tex.generateMipmaps = false;
			return tex;
		}

		function build() {
			if (built) {
				return;
			}
			built = true;
			try {
				renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
			} catch (err) {
				renderer = null;
			}
			if (!renderer) {
				buttons.forEach(function (b) {
					if (b.getAttribute('data-search-view') === 'coverflow') {
						b.disabled = true;
						b.title = 'WebGL indisponible';
					}
				});
				return;
			}
			renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
			renderer.setClearColor(0x000000, 0);
			scene = new THREE.Scene();
			camera = new THREE.PerspectiveCamera(34, 1, 0.1, 100);
			camera.position.set(0, 0, 5.6);
			camera.lookAt(0, 0, 0);
			var cardW = 2.05;
			var cardH = cardW * (780 / 600);
			var geo = new THREE.PlaneGeometry(cardW, cardH);
			var fog = new THREE.Color(0xf9f6f1);
			items.forEach(function (item, i) {
				var tex = makeCardTexture(item, i);
				var mat = new THREE.MeshBasicMaterial({ map: tex, transparent: true, opacity: 1, depthWrite: false, depthTest: false });
				var mesh = new THREE.Mesh(geo, mat);
				scene.add(mesh);
				meshes.push(mesh);
			});
			resize();
			if ('ResizeObserver' in window) {
				new ResizeObserver(resize).observe(stage);
			} else {
				window.addEventListener('resize', resize);
			}
			if ('IntersectionObserver' in window) {
				new IntersectionObserver(function (entries) {
					entries.forEach(function (entry) { visible = entry.isIntersecting; });
				}, { threshold: 0.02, rootMargin: '100px 0px' }).observe(stage);
			}
			update(0);
			window.requestAnimationFrame(tick);
		}

		function resize() {
			if (!renderer || !stage) {
				return;
			}
			var w = Math.max(1, stage.clientWidth);
			var h = Math.max(1, stage.clientHeight);
			renderer.setSize(w, h, false);
			camera.aspect = w / h;
			// Éloigne légèrement la caméra sur les écrans étroits pour garder la carte centrale lisible.
			camera.position.z = w < 720 ? 6.4 : 5.6;
			camera.updateProjectionMatrix();
		}

		function updateCount() {
			var idx = clamp(Math.round(targetPos), 0, items.length - 1);
			if (countEl) {
				countEl.textContent = (idx + 1 < 10 ? '0' : '') + (idx + 1) + ' / ' + (items.length < 10 ? '0' : '') + items.length;
			}
		}

		function update(dt) {
			if (!built || !renderer) {
				return;
			}
			if (!dragging) {
				if (Math.abs(vel) > 0.001) {
					targetPos += vel * dt;
					vel *= Math.exp(-dt * 4.2);
					if (targetPos < 0) { targetPos = 0; vel = 0; }
					if (targetPos > items.length - 1) { targetPos = items.length - 1; vel = 0; }
				}
				// Aimantation douce sur la carte la plus proche quand on est presque à l’arrêt.
				if (Math.abs(vel) < 0.25) {
					targetPos += (Math.round(targetPos) - targetPos) * Math.min(1, dt * 7);
				}
			}
			targetPos = clamp(targetPos, 0, items.length - 1);
			pos += (targetPos - pos) * Math.min(1, dt * 8.5);
			for (var i = 0; i < meshes.length; i++) {
				var mesh = meshes[i];
				var delta = i - pos;
				var abs = Math.abs(delta);
				var x = delta * 1.18;
				var z = -Math.min(abs, 4) * 0.82;
				var rotY = clamp(-delta * 0.58, -1.08, 1.08);
				mesh.position.set(x, 0, z);
				mesh.rotation.y = rotY;
				var focus = clamp(1 - abs * 0.55, 0, 1);
				mesh.material.opacity = abs > 3.4 ? 0 : clamp(0.22 + focus * 0.78, 0.22, 1);
				var sc = 0.86 + focus * 0.14;
				mesh.scale.setScalar(sc);
				mesh.renderOrder = Math.round(1000 - abs * 100);
				mesh.visible = abs < 3.8;
			}
			updateCount();
			renderer.render(scene, camera);
		}

		function tick(now) {
			window.requestAnimationFrame(tick);
			if (!built || !visible || doc.hidden) {
				lastTime = now;
				return;
			}
			var dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
			lastTime = now;
			update(dt);
		}

		function goTo(idx) {
			targetPos = clamp(idx, 0, items.length - 1);
			vel = 0;
			updateCount();
		}
		function setView(view) {
			var isCover = view === 'coverflow';
			if (section) {
				section.classList.toggle('is-coverflow', isCover);
			}
			rootEl.hidden = !isCover;
			buttons.forEach(function (b) {
				var on = b.getAttribute('data-search-view') === view;
				b.classList.toggle('is-active', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			if (isCover) {
				build();
				window.setTimeout(function () {
					if (built) {
						resize();
						window.requestAnimationFrame(function () { update(0.016); });
					}
				}, 60);
			}
		}
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				setView(btn.getAttribute('data-search-view'));
			});
		});
		if (prevBtn) { prevBtn.addEventListener('click', function () { goTo(Math.round(targetPos) - 1); }); }
		if (nextBtn) { nextBtn.addEventListener('click', function () { goTo(Math.round(targetPos) + 1); }); }

		stage.addEventListener('pointerdown', function (e) {
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			dragging = true;
			pointerId = e.pointerId;
			lastX = e.clientX;
			downX = e.clientX;
			downY = e.clientY;
			moved = 0;
			vel = 0;
			lastMoveTime = window.performance.now();
			rootEl.classList.add('is-dragging');
			try { stage.setPointerCapture(pointerId); } catch (err) {}
		});
		stage.addEventListener('pointermove', function (e) {
			if (!dragging || pointerId === null || e.pointerId !== pointerId) {
				return;
			}
			var now = window.performance.now();
			var dx = e.clientX - lastX;
			var dt = Math.max(0.001, (now - lastMoveTime) / 1000);
			var factor = stage.clientWidth < 720 ? 0.0075 : 0.0048;
			targetPos = clamp(targetPos - dx * factor, 0, items.length - 1);
			vel = clamp((-dx / dt) * factor, -9, 9);
			lastX = e.clientX;
			lastMoveTime = now;
			moved += Math.abs(dx) + Math.abs(e.movementY || 0);
			if (moved > 6 && e.pointerType === 'mouse' && e.cancelable) {
				e.preventDefault();
			}
		});
		function endDrag(e) {
			if (!dragging) {
				return;
			}
			dragging = false;
			rootEl.classList.remove('is-dragging');
			var idle = (window.performance.now() - lastMoveTime) / 1000;
			if (idle > 0.16) {
				vel = 0;
			}
			if (moved < 7 && e && e.type === 'pointerup') {
				var idx = clamp(Math.round(targetPos), 0, items.length - 1);
				if (items[idx] && items[idx].href && items[idx].href !== '#') {
					window.location.href = items[idx].href;
				}
			}
			try {
				if (pointerId !== null && stage.releasePointerCapture) {
					stage.releasePointerCapture(pointerId);
				}
			} catch (err) {}
			pointerId = null;
		}
		stage.addEventListener('pointerup', endDrag);
		stage.addEventListener('pointercancel', endDrag);
		stage.addEventListener('lostpointercapture', function () { dragging = false; rootEl.classList.remove('is-dragging'); });
		stage.addEventListener('wheel', function (e) {
			if (!built || rootEl.hidden) {
				return;
			}
			var raw = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
			if (e.deltaMode === 1) { raw *= 16; } else if (e.deltaMode === 2) { raw *= 120; }
			e.preventDefault();
			targetPos = clamp(targetPos + raw * 0.0042, 0, items.length - 1);
			vel = 0;
		}, { passive: false });
		stage.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(Math.round(targetPos) - 1); }
			else if (e.key === 'ArrowRight') { e.preventDefault(); goTo(Math.round(targetPos) + 1); }
			else if (e.key === 'Enter') {
				var idx = clamp(Math.round(targetPos), 0, items.length - 1);
				if (items[idx] && items[idx].href) { window.location.href = items[idx].href; }
			}
		});
		stage.setAttribute('tabindex', '0');
		stage.setAttribute('role', 'listbox');
		stage.setAttribute('aria-label', 'Résultats en coverflow 3D');
		updateCount();
	}

	/* --------------------------------------------------------------
	   Lettres : Splide géant avec préchargement intelligent des voisines
	   -------------------------------------------------------------- */
	function initLetterSlider() {
		var root = doc.getElementById('letter-slider');
		if (!root || !data.letterNav || typeof window.Splide === 'undefined') {
			return;
		}
		var list = root.querySelector('.splide__list');
		var arrows = doc.querySelector('[data-letter-arrows]');
		var sectionWrap = doc.querySelector('[data-letter-section]') || root;
		var extrasEl = doc.querySelector('[data-letter-extras]');
		// Les contrôles sont déplacés hors de la scène transformée par Rolly pour rester
		// centrés verticalement à la page tant que la section lettre est visible.
		if (arrows && arrows.parentNode !== doc.body) {
			doc.body.appendChild(arrows);
		}
		var prevBtn = arrows ? arrows.querySelector('[data-letter-prev]') : null;
		var nextBtn = arrows ? arrows.querySelector('[data-letter-next]') : null;
		var endpoint = data.letterEndpoint || '';
		var navMeta = data.letterNav;
		var currentId = String(navMeta.current.id);
		var currentMeta = navMeta;
		var slideMeta = {};
		var slideInfo = {};
		var slidePayloads = {};
		var loading = {};
		slideMeta[currentId] = navMeta;
		slideInfo[currentId] = { seq: navMeta.index };
		slidePayloads[currentId] = { meta: navMeta, html: '', extras: extrasEl ? extrasEl.innerHTML : '' };
		var splide = null;
		var transitioning = false;
		var suppressMoved = false;
		var SPEED = 1150;
		var EASING = 'cubic-bezier(0.65, 0, 0.35, 1)';
		var refreshTimers = [];
		var imgRefreshTimer = null;

		function refreshNow() {
			if (typeof window.fdnpRefreshRolly === 'function') {
				window.fdnpRefreshRolly();
			}
		}
		function scheduleRollyRefresh() {
			refreshTimers.forEach(function (t) { window.clearTimeout(t); });
			refreshTimers = [];
			[0, 60, 160, 320, 550, 850, 1300].forEach(function (ms) {
				refreshTimers.push(window.setTimeout(refreshNow, ms));
			});
		}
		function onImageLoad() {
			window.clearTimeout(imgRefreshTimer);
			imgRefreshTimer = window.setTimeout(function () {
				refreshNow();
				scheduleRollyRefresh();
			}, 120);
		}
		root.addEventListener('load', onImageLoad, true);
		if (extrasEl) {
			extrasEl.addEventListener('load', onImageLoad, true);
		}

		function updateArrowVisibility() {
			if (!arrows) {
				return;
			}
			var r = sectionWrap.getBoundingClientRect();
			var vh = window.innerHeight || 1;
			var inView = r.top < vh - 2 && r.bottom > 2;
			arrows.classList.toggle('is-inview', inView);
		}
		onPostRolly(updateArrowVisibility);
		window.addEventListener('scroll', updateArrowVisibility, { passive: true });
		window.addEventListener('resize', updateArrowVisibility);

		function slideEls() {
			return slice(list.children);
		}
		function slideIndexById(id) {
			var els = slideEls();
			for (var i = 0; i < els.length; i++) {
				if (els[i].getAttribute('data-letter-id') === String(id)) {
					return i;
				}
			}
			return -1;
		}
		function fetchLetter(id) {
			id = String(id);
			if (slidePayloads[id] && slidePayloads[id].extras !== undefined && list.querySelector('[data-letter-id="' + id + '"]')) {
				return Promise.resolve(slidePayloads[id]);
			}
			if (loading[id]) {
				return loading[id];
			}
			loading[id] = fetch(endpoint + encodeURIComponent(id), { credentials: 'same-origin' })
				.then(function (res) {
					if (!res.ok) {
						throw new Error('HTTP ' + res.status);
					}
					return res.json();
				})
				.then(function (payload) {
					if (!payload || !payload.html || !payload.meta) {
						throw new Error('Slide invalide');
					}
					slideMeta[id] = payload.meta;
					slideInfo[id] = { seq: payload.meta.index };
					slidePayloads[id] = payload;
					delete loading[id];
					return payload;
				})
				.catch(function (err) {
					delete loading[id];
					throw err;
				});
			return loading[id];
		}
		function fixCurrentIndex() {
			var idx = slideIndexById(currentId);
			if (idx < 0 || !splide) {
				return;
			}
			if (splide.index !== idx) {
				var oldSpeed = splide.options.speed;
				splide.options.speed = 0;
				splide.go(idx);
				splide.options.speed = oldSpeed;
			}
		}
		function addSlideSorted(id, payload) {
			id = String(id);
			if (slideIndexById(id) >= 0) {
				return false;
			}
			var seq = payload.meta.index;
			var els = slideEls();
			var insertAt = els.length;
			for (var i = 0; i < els.length; i++) {
				var eid = els[i].getAttribute('data-letter-id');
				if (slideInfo[eid] && slideInfo[eid].seq > seq) {
					insertAt = i;
					break;
				}
			}
			var li = doc.createElement('li');
			li.className = 'splide__slide';
			li.setAttribute('data-letter-id', id);
			li.innerHTML = payload.html;
			slideMeta[id] = payload.meta;
			slideInfo[id] = { seq: seq };
			slidePayloads[id] = payload;
			suppressMoved = true;
			splide.add(li, insertAt);
			fixCurrentIndex();
			window.setTimeout(function () { suppressMoved = false; }, 60);
			return true;
		}
		function pruneFarSlides() {
			if (!currentMeta) {
				return;
			}
			var curSeq = currentMeta.index;
			var els = slideEls();
			var removed = false;
			var i = els.length - 1;
			while (i >= 0) {
				var id = els[i].getAttribute('data-letter-id');
				var info = slideInfo[id];
				if (id !== currentId && info && Math.abs(info.seq - curSeq) > 1) {
					suppressMoved = true;
					var idxCur = slideIndexById(currentId);
					splide.remove(i);
					if (i < idxCur) {
						fixCurrentIndex();
					}
					removed = true;
					window.setTimeout(function () { suppressMoved = false; }, 60);
				}
				i--;
			}
			fixCurrentIndex();
			Object.keys(slideInfo).forEach(function (id) {
				var el = list.querySelector('[data-letter-id="' + id + '"]');
				if (!el) {
					delete slideInfo[id];
					delete slidePayloads[id];
				}
			});
			if (removed) {
				// La hauteur de la piste peut changer après déchargement d'une slide.
				window.requestAnimationFrame(scheduleRollyRefresh);
			}
		}
		function preloadNeighbors(callback) {
			if (!currentMeta) {
				if (callback) { callback(); }
				return;
			}
			var targets = [];
			if (currentMeta.prev) { targets.push(currentMeta.prev); }
			if (currentMeta.next) { targets.push(currentMeta.next); }
			Promise.all(targets.map(function (t) {
				return fetchLetter(t.id).catch(function () { return null; });
			})).then(function () {
				var missing = targets.filter(function (t) {
					return slideIndexById(t.id) < 0 && slidePayloads[t.id] && slidePayloads[t.id].html;
				});
				if (!missing.length) {
					fixCurrentIndex();
					if (callback) { callback(); }
					return;
				}
				suppressMoved = true;
				missing.forEach(function (t) {
					addSlideSorted(t.id, slidePayloads[t.id]);
				});
				fixCurrentIndex();
				window.setTimeout(function () { suppressMoved = false; }, 80);
				// Les slides voisines ajoutées peuvent modifier la hauteur de la piste : Rolly doit se recaler.
				window.requestAnimationFrame(scheduleRollyRefresh);
				if (callback) { callback(); }
			});
		}
		function setArrow(btn, target, dir) {
			if (!btn) {
				return;
			}
			if (target) {
				btn.classList.remove('is-disabled');
				btn.removeAttribute('aria-disabled');
				btn.setAttribute('href', target.url || '#');
				btn.setAttribute('aria-label', (dir < 0 ? 'Lettre précédente : ' : 'Lettre suivante : ') + (target.title || ''));
			} else {
				btn.classList.add('is-disabled');
				btn.setAttribute('aria-disabled', 'true');
				btn.setAttribute('href', '#');
				btn.setAttribute('aria-label', dir < 0 ? 'Aucune lettre précédente' : 'Aucune lettre suivante');
			}
		}
		function updateArrows() {
			if (!currentMeta) {
				return;
			}
			setArrow(prevBtn, currentMeta.prev, -1);
			setArrow(nextBtn, currentMeta.next, 1);
		}
		function refreshExtras(id) {
			if (!extrasEl) {
				return;
			}
			var payload = slidePayloads[id];
			if (payload && typeof payload.extras === 'string') {
				extrasEl.innerHTML = payload.extras;
			}
			// Nouvelle hauteur de page : on actualise immédiatement les paramètres Rolly.
			scheduleRollyRefresh();
		}
		function goToLetter(targetId, animate) {
			if (!targetId || transitioning || !splide) {
				return;
			}
			var id = String(targetId);
			var start = function () {
				var idx = slideIndexById(id);
				if (idx < 0) {
					transitioning = false;
					return;
				}
				transitioning = true;
				var top = root.getBoundingClientRect().top + (window.pageYOffset || 0);
				if (window.pageYOffset > top + 4) {
					window.scrollTo(0, Math.max(0, Math.round(top)));
				}
				scheduleRollyRefresh();
				if (animate === false) {
					var oldSpeed = splide.options.speed;
					splide.options.speed = 0;
					splide.go(idx);
					splide.options.speed = oldSpeed;
					onLetterShown(id);
				} else {
					splide.go(idx);
				}
			};
			if (slideIndexById(id) >= 0) {
				start();
			} else {
				transitioning = true;
				fetchLetter(id).then(function (payload) {
					suppressMoved = true;
					addSlideSorted(id, payload);
					suppressMoved = false;
					transitioning = false;
					start();
				}).catch(function () {
					transitioning = false;
				});
			}
		}
		function onLetterShown(id) {
			id = String(id);
			var previousId = currentId;
			currentId = id;
			currentMeta = slideMeta[id] || currentMeta;
			transitioning = false;
			updateArrows();
			if (previousId !== id) {
				refreshExtras(id);
				if (currentMeta && currentMeta.current && currentMeta.current.url) {
					try {
						history.pushState({ fdnpLetter: id }, '', currentMeta.current.url);
					} catch (err) {}
					document.title = currentMeta.current.title + ' – Fête de Dieu Notre Père';
				}
			}
			window.setTimeout(function () {
				pruneFarSlides();
				preloadNeighbors();
				scheduleRollyRefresh();
				updateArrowVisibility();
			}, 80);
		}

		function goRelative(dir) {
			if (!currentMeta) {
				return;
			}
			var target = dir < 0 ? currentMeta.prev : currentMeta.next;
			if (target) {
				goToLetter(target.id, true);
			}
		}

		splide = new window.Splide(root, {
			type: 'slide',
			perPage: 1,
			arrows: false,
			pagination: false,
			drag: false,
			speed: SPEED,
			easing: EASING,
			autoHeight: true,
			start: 0,
			omitEnd: false
		});
		window.fdnpLetterSlider = splide;
		splide.on('moved', function (idx) {
			if (suppressMoved) {
				return;
			}
			var els = slideEls();
			var li = els[idx];
			if (!li) {
				transitioning = false;
				return;
			}
			onLetterShown(li.getAttribute('data-letter-id'));
		});
		splide.on('resize', function () {
			window.requestAnimationFrame(scheduleRollyRefresh);
		});
		splide.mount();

		if (prevBtn) {
			prevBtn.addEventListener('click', function (e) {
				e.preventDefault();
				goRelative(-1);
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function (e) {
				e.preventDefault();
				goRelative(1);
			});
		}
		doc.addEventListener('keydown', function (e) {
			if (e.defaultPrevented || /INPUT|TEXTAREA|SELECT/.test((e.target && e.target.tagName) || '') || e.ctrlKey || e.metaKey || e.altKey) {
				return;
			}
			if (e.key === 'ArrowLeft') {
				e.preventDefault();
				goRelative(-1);
			} else if (e.key === 'ArrowRight') {
				e.preventDefault();
				goRelative(1);
			}
		});
		window.addEventListener('popstate', function () {
			window.location.reload();
		});

		updateArrows();
		updateArrowVisibility();
		preloadNeighbors(function () {
			pruneFarSlides();
			scheduleRollyRefresh();
			updateArrowVisibility();
		});
	}

	/* --------------------------------------------------------------
	   Éditeur DEV en direct : palette, presets, typographie par élément
	   -------------------------------------------------------------- */
	function hexToRgb(hex) {
		var h = String(hex || '').replace('#', '');
		if (h.length === 3) {
			h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		}
		if (h.length !== 6) {
			return [0, 0, 0];
		}
		return [parseInt(h.substr(0, 2), 16), parseInt(h.substr(2, 2), 16), parseInt(h.substr(4, 2), 16)];
	}

	function rgbToHex(r, g, b) {
		function part(n) {
			var v = Math.max(0, Math.min(255, Math.round(n))).toString(16);
			return v.length < 2 ? '0' + v : v;
		}
		return '#' + part(r) + part(g) + part(b);
	}

	function rgbToHsl(r, g, b) {
		r /= 255; g /= 255; b /= 255;
		var max = Math.max(r, g, b), min = Math.min(r, g, b);
		var h = 0, s = 0, l = (max + min) / 2;
		if (max !== min) {
			var d = max - min;
			s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
			if (max === r) {
				h = (g - b) / d + (g < b ? 6 : 0);
			} else if (max === g) {
				h = (b - r) / d + 2;
			} else {
				h = (r - g) / d + 4;
			}
			h /= 6;
		}
		return [Math.round(h * 360), Math.round(s * 100), Math.round(l * 100)];
	}

	function hslToRgb(h, s, l) {
		h = (((h % 360) + 360) % 360) / 360;
		s = Math.max(0, Math.min(100, s)) / 100;
		l = Math.max(0, Math.min(100, l)) / 100;
		if (s === 0) {
			var v = l * 255;
			return [v, v, v];
		}
		var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
		var p = 2 * l - q;
		function hue(t) {
			if (t < 0) { t += 1; }
			if (t > 1) { t -= 1; }
			if (t < 1 / 6) { return p + (q - p) * 6 * t; }
			if (t < 1 / 2) { return q; }
			if (t < 2 / 3) { return p + (q - p) * (2 / 3 - t) * 6; }
			return p;
		}
		return [hue(h + 1 / 3) * 255, hue(h) * 255, hue(h - 1 / 3) * 255];
	}

	function escapeHtml(str) {
		var div = doc.createElement('div');
		div.textContent = str === undefined || str === null ? '' : String(str);
		return div.innerHTML;
	}

	function hslToHex(h, s, l) {
		var rgb = hslToRgb(h, s, l);
		return rgbToHex(rgb[0], rgb[1], rgb[2]);
	}

	function clonePalette(p) {
		var out = {};
		Object.keys(p || {}).forEach(function (k) { out[k] = p[k]; });
		return out;
	}

	function escAttr(str) {
		return escapeHtml(str).replace(/"/g, '&quot;');
	}

	function cloneTypoState(t) {
		var out = {};
		Object.keys(t || {}).forEach(function (key) {
			var item = t[key];
			if (typeof item === 'string') {
				item = { family: item };
			}
			if (!item || typeof item !== 'object') {
				item = {};
			}
			out[key] = {
				family: item.family || '',
				size: item.size === undefined || item.size === null ? '' : String(item.size),
				weight: item.weight === undefined || item.weight === null ? '' : String(item.weight),
				lineHeight: item.lineHeight === undefined || item.lineHeight === null ? '' : String(item.lineHeight),
				variant: item.variant || '',
				style: item.style || ''
			};
		});
		return out;
	}

	function initPaletteEditor() {
		if (!data.canEditPalette || !data.palette || !data.paletteDefaults) {
			return;
		}
		var defaults = clonePalette(data.paletteDefaults);
		var labels = data.paletteLabels || {};
		var typoDefaults = cloneTypoState(data.typographyDefaults || {});
		var typoLabels = data.typographyLabels || {};
		var typoRules = data.typographyRules || {};
		var fontCatalog = data.fontCatalog || { google: {}, fontshare: {} };
		var sectionGroups = data.sectionGroups || {};
		var sectionGroupsAll = data.sectionGroupsAll || sectionGroups;
		var sectionTokens = data.sectionColorTokens || {};
		var typo = cloneTypoState(data.typography || typoDefaults);
		var sectionColors = {};
		var sectionColorDefaults = {};
		var sectionGroupCommon = {};
		Object.keys(sectionGroupsAll).forEach(function (gkey) {
			var group = sectionGroupsAll[gkey];
			sectionGroupCommon[gkey] = !!group.common;
			Object.keys(group.fields || {}).forEach(function (fkey) {
				sectionColorDefaults[gkey + '.' + fkey] = group.fields[fkey].default || '';
			});
		});
		var state = clonePalette(data.palette);
		var presets = Array.isArray(data.palettePresets) ? data.palettePresets.slice() : [];
		var hsl = {};
		var busy = false;
		var presetBusy = false;
		var loadedFonts = {};

		var contextNames = {
			front: 'Accueil',
			sommaire: 'Sommaire des lettres',
			about: 'À propos',
			faq: 'FAQ',
			contact: 'Contact',
			personnages: 'Personnages',
			personnage: 'Fiche personnage',
			letter: 'Lettre',
			legal: 'Page légale',
			search: 'Recherche',
			archive: 'Archive',
			'404': 'Page 404',
			default: 'Page'
		};
		var contextName = contextNames[data.context] || 'Page';

		function normalizePalette(palette) {
			var out = {};
			Object.keys(defaults).forEach(function (key) {
				out[key] = palette && typeof palette[key] === 'string' ? palette[key] : defaults[key];
			});
			return out;
		}

		function normalizeTypography(t) {
			var src = cloneTypoState(t || {});
			var out = cloneTypoState(typoDefaults);
			Object.keys(out).forEach(function (key) {
				if (src[key]) {
					out[key] = src[key];
					if (!out[key].family) {
						out[key].family = typoDefaults[key].family;
					}
				}
			});
			return out;
		}

		function hexLuminance(hex) {
			var rgb = hexToRgb(hex);
			return (0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]) / 255;
		}
		function contrastColor(hex) {
			return hexLuminance(hex) > 0.58 ? '#14201c' : '#ffffff';
		}
		function applyScSelectColor(sel) {
			if (!sel) {
				return;
			}
			if (!sel.value) {
				sel.style.backgroundColor = '';
				sel.style.color = '';
				return;
			}
			var pal = normalizePalette(state);
			var hex = pal[sel.value];
			if (!hex) {
				sel.style.backgroundColor = '';
				sel.style.color = '';
				return;
			}
			sel.style.backgroundColor = hex;
			sel.style.color = contrastColor(hex);
		}
		var scStyleRaf = 0;
		function updateScSelectStyles() {
			scStyleRaf = 0;
			var pal = normalizePalette(state);
			panel.querySelectorAll('.fdnp-dev-sc-select').forEach(function (sel) {
				Array.prototype.forEach.call(sel.options, function (opt) {
					if (!opt.value) {
						opt.textContent = 'Automatique (défaut)';
						opt.style.backgroundColor = 'transparent';
						opt.style.color = '#14201c';
						return;
					}
					var hex = pal[opt.value] || '#cccccc';
					opt.textContent = String(hex).toUpperCase();
					opt.style.backgroundColor = hex;
					opt.style.color = contrastColor(hex);
				});
				applyScSelectColor(sel);
			});
		}
		function scheduleScSelectStyles() {
			if (scStyleRaf) {
				return;
			}
			scStyleRaf = window.requestAnimationFrame(updateScSelectStyles);
		}

		function normalizeSectionColors(sc) {
			var out = {};
			var src = sc && typeof sc === 'object' ? sc : {};
			Object.keys(src).forEach(function (key) {
				var val = String(src[key] === undefined || src[key] === null ? '' : src[key]);
				if (Object.prototype.hasOwnProperty.call(sectionColorDefaults, key)) {
					out[key] = val;
					return;
				}
				if (key.indexOf('::') !== -1) {
					var parts = key.split('::');
					var base = parts[1];
					var gkey = base.split('.')[0];
					if (parts[0] && Object.prototype.hasOwnProperty.call(sectionColorDefaults, base) && sectionGroupCommon[gkey]) {
						out[key] = val;
					}
				}
			});
			return out;
		}

		function ensureFontLoaded(familyId) {
			if (!familyId || familyId.indexOf(':') === -1) {
				return;
			}
			var parts = familyId.split(':');
			var prov = parts.shift();
			var name = parts.join(':');
			var url = '';
			if (prov === 'g' && fontCatalog.google && fontCatalog.google[name]) {
				url = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name).replace(/%20/g, '+') + ':' + fontCatalog.google[name].v + '&display=swap';
			} else if (prov === 'f' && fontCatalog.fontshare && fontCatalog.fontshare[name]) {
				var e = fontCatalog.fontshare[name];
				url = 'https://api.fontshare.com/v2/css?f[]=' + encodeURIComponent(e.slug) + '@' + e.w + '&display=swap';
			}
			if (!url || loadedFonts[url]) {
				return;
			}
			loadedFonts[url] = true;
			var exists = slice(doc.querySelectorAll('link[rel="stylesheet"]')).some(function (link) {
				return link.href === url;
			});
			if (exists) {
				return;
			}
			var linkEl = doc.createElement('link');
			linkEl.rel = 'stylesheet';
			linkEl.href = url;
			linkEl.setAttribute('data-fdnp-live-font', familyId);
			doc.head.appendChild(linkEl);
		}

		function fontNameFromId(familyId) {
			var parts = String(familyId || '').split(':');
			if (parts.length < 2) {
				return String(familyId || '');
			}
			parts.shift();
			return parts.join(':');
		}

		function fontStackJS(familyId) {
			var parts = String(familyId || '').split(':');
			if (parts.length < 2) {
				return 'Georgia, "Times New Roman", serif';
			}
			var prov = parts.shift();
			var name = parts.join(':');
			var entry = null;
			if (prov === 'g' && fontCatalog.google) {
				entry = fontCatalog.google[name];
			} else if (prov === 'f' && fontCatalog.fontshare) {
				entry = fontCatalog.fontshare[name];
			}
			var cat = entry && entry.cat ? entry.cat : 'sans';
			var fb = {
				serif: 'Georgia, "Times New Roman", serif',
				sans: 'system-ui, -apple-system, "Segoe UI", sans-serif',
				display: 'Georgia, "Times New Roman", serif',
				handwriting: 'cursive',
				mono: 'Consolas, "Courier New", monospace'
			};
			return '"' + name.replace(/"/g, '') + '", ' + (fb[cat] || fb.sans);
		}

		var toggle = doc.createElement('button');
		toggle.type = 'button';
		toggle.className = 'fdnp-dev-toggle';
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-controls', 'fdnp-dev-panel');
		toggle.innerHTML = '<i aria-hidden="true"></i><span>DEV · Réglages</span>';

		var panel = doc.createElement('div');
		panel.id = 'fdnp-dev-panel';
		panel.className = 'fdnp-dev-panel';
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-label', 'Éditeur de réglages FDNP');
		panel.setAttribute('aria-hidden', 'true');

		var rowsHTML = Object.keys(defaults).map(function (key) {
			var label = escapeHtml(labels[key] || key);
			return '<div class="fdnp-dev-row" data-key="' + key + '">' +
				'<div class="fdnp-dev-row__top">' +
					'<span class="fdnp-dev-swatch" data-swatch></span>' +
					'<span class="fdnp-dev-row__name">' + label + '</span>' +
					'<input type="text" class="fdnp-dev-hex" data-hexinput maxlength="7" spellcheck="false" autocomplete="off" aria-label="Code hexadécimal pour ' + label + '">' +
				'</div>' +
				'<div class="fdnp-dev-row__sliders">' +
					'<div class="fdnp-dev-slider">' +
						'<div class="fdnp-dev-slider__head"><span>Teinte</span><label class="fdnp-dev-numwrap"><input type="number" class="fdnp-dev-num" data-num="h" min="0" max="100" step="1" inputmode="numeric" aria-label="Teinte en pourcentage"><i>%</i></label></div>' +
						'<input type="range" data-channel="h" min="0" max="100" step="1" aria-label="Teinte en pourcentage">' +
					'</div>' +
					'<div class="fdnp-dev-slider">' +
						'<div class="fdnp-dev-slider__head"><span>Saturation</span><label class="fdnp-dev-numwrap"><input type="number" class="fdnp-dev-num" data-num="s" min="0" max="100" step="1" inputmode="numeric" aria-label="Saturation en pourcentage"><i>%</i></label></div>' +
						'<input type="range" data-channel="s" min="0" max="100" step="1" aria-label="Saturation en pourcentage">' +
					'</div>' +
					'<div class="fdnp-dev-slider">' +
						'<div class="fdnp-dev-slider__head"><span>Lumière</span><label class="fdnp-dev-numwrap"><input type="number" class="fdnp-dev-num" data-num="l" min="0" max="100" step="1" inputmode="numeric" aria-label="Lumière en pourcentage"><i>%</i></label></div>' +
						'<input type="range" data-channel="l" min="0" max="100" step="1" aria-label="Lumière en pourcentage">' +
					'</div>' +
				'</div>' +
			'</div>';
		}).join('');

		// Toutes les polices Google Fonts + Fontshare.
		var googleNames = Object.keys(fontCatalog.google || {}).sort(function (a, b) { return a.localeCompare(b); });
		var fontshareNames = Object.keys(fontCatalog.fontshare || {}).sort(function (a, b) { return a.localeCompare(b); });
		var googleOptsHTML = googleNames.map(function (name) {
			return '<option value="' + escAttr('g:' + name) + '">' + escapeHtml(name) + '</option>';
		}).join('');
		var fontshareOptsHTML = fontshareNames.map(function (name) {
			return '<option value="' + escAttr('f:' + name) + '">' + escapeHtml(name) + '</option>';
		}).join('');
		var fontOptionsHTML = '<optgroup label="Google Fonts (' + googleNames.length + ')">' + googleOptsHTML + '</optgroup>' +
			'<optgroup label="Fontshare (' + fontshareNames.length + ')">' + fontshareOptsHTML + '</optgroup>';

		var weightNames = { 100: 'Thin', 200: 'Extra-light', 300: 'Light', 400: 'Normal', 500: 'Medium', 600: 'Semi-bold', 700: 'Bold', 800: 'Extra-bold', 900: 'Black' };
		var weightOptions = '<option value="">Auto</option>' + [100, 200, 300, 400, 500, 600, 700, 800, 900].map(function (w) {
			return '<option value="' + w + '">' + w + ' — ' + weightNames[w] + '</option>';
		}).join('');
		var variantList = [
			['normal', 'Normal'],
			['small-caps', 'Petites capitales'],
			['all-small-caps', 'Toutes petites capitales'],
			['unicase', 'Unicase'],
			['titling-caps', 'Capitales de titrage'],
			['oldstyle-nums', 'Chiffres elzéviriens'],
			['lining-nums', 'Chiffres alignés']
		];
		var variantOptions = '<option value="">Auto</option>' + variantList.map(function (v) {
			return '<option value="' + v[0] + '">' + v[1] + '</option>';
		}).join('');
		var styleOptions = '<option value="">Auto</option><option value="normal">Normal</option><option value="italic">Italique</option><option value="oblique">Oblique</option>';

		var fontGroupsHTML = Object.keys(typoDefaults).map(function (key) {
			var label = escapeHtml(typoLabels[key] || key);
			return '<details class="fdnp-dev-font-group" data-fontkey="' + escAttr(key) + '">' +
				'<summary><span class="fdnp-dev-font-summary-label">' + label + '</span><span class="fdnp-dev-font-summary-sep"> — </span><span class="fdnp-dev-font-summary-name" data-fontsummary></span></summary>' +
				'<div class="fdnp-dev-font-body">' +
					'<div class="fdnp-dev-font-row">' +
						'<label for="fdnp-font-' + escAttr(key) + '">Police</label>' +
						'<select id="fdnp-font-' + escAttr(key) + '" class="fdnp-dev-font-select" data-font="' + escAttr(key) + '">' + fontOptionsHTML + '</select>' +
					'</div>' +
					'<details class="fdnp-dev-adv">' +
						'<summary>Tailles, graisse, interlignage, variante, style</summary>' +
						'<div class="fdnp-dev-adv-grid">' +
							'<div class="fdnp-dev-field"><label>Taille</label><div class="fdnp-dev-inputwrap"><input type="number" class="fdnp-dev-advnum" data-adv="size" min="4" max="400" step="1" placeholder="Auto"><i>px</i></div></div>' +
							'<div class="fdnp-dev-field"><label>Graisse</label><select class="fdnp-dev-advselect" data-adv="weight">' + weightOptions + '</select></div>' +
							'<div class="fdnp-dev-field"><label>Interlignage</label><div class="fdnp-dev-inputwrap"><input type="number" class="fdnp-dev-advnum" data-adv="lineHeight" min="0.5" max="3" step="0.05" placeholder="Auto"><i>×</i></div></div>' +
							'<div class="fdnp-dev-field"><label>Variante</label><select class="fdnp-dev-advselect" data-adv="variant">' + variantOptions + '</select></div>' +
							'<div class="fdnp-dev-field"><label>Style</label><select class="fdnp-dev-advselect" data-adv="style">' + styleOptions + '</select></div>' +
						'</div>' +
					'</details>' +
				'</div>' +
			'</details>';
		}).join('');

		var sectionGroupsHTML = Object.keys(sectionGroups).map(function (gkey) {
			var group = sectionGroups[gkey];
			var isCommon = group.common ? '1' : '0';
			var fieldsHtml = Object.keys(group.fields || {}).map(function (fkey) {
				var field = group.fields[fkey];
				var key = gkey + '.' + fkey;
				var defVal = field.default === undefined || field.default === null ? '' : field.default;
				var opts = '<option value="">Automatique (défaut)</option>' + Object.keys(sectionTokens).map(function (tk) {
					return '<option value="' + escAttr(tk) + '">' + escapeHtml(sectionTokens[tk]) + '</option>';
				}).join('');
				return '<div class="fdnp-dev-sc-field">' +
					'<label>' + escapeHtml(field.label || fkey) + '</label>' +
					'<select class="fdnp-dev-sc-select" data-sckey="' + escAttr(key) + '" data-scgroup="' + escAttr(gkey) + '" data-sccommon="' + isCommon + '" data-scdefault="' + escAttr(defVal) + '">' + opts + '</select>' +
				'</div>';
			}).join('');
			return '<details class="fdnp-dev-sc-group" data-scgroup="' + escAttr(gkey) + '"' + (group.common ? ' data-sccommon-group="1"' : '') + '>' +
				'<summary><span>' + escapeHtml(group.label || gkey) + (group.common ? ' <em class="fdnp-dev-sc-common-tag">commun</em>' : '') + '</span></summary>' +
				'<div class="fdnp-dev-sc-fields">' + fieldsHtml + '</div>' +
			'</details>';
		}).join('');

		// --- Section DEV : paramètres caméra & objet du carrousel 3D (Manifeste) ---
		var hasWheel = !!doc.querySelector('[data-manifeste-wheel]');
		var wheelDebugKey = 'fdnpWheel3DDebugV1';
		var wheelDebugDefaults = {
			camFov: 24.5, camX: 2.05, camY: -0.11, camZ: 8.05,
			camRotX: 16.5, camRotY: 14.5, camRotZ: 0,
			objRotX: -5, objRotY: 16.5, objRotZ: -65,
			objPosX: -0.23, objPosY: 1.59, objPosZ: 1.2,
			objScaleX: 1, objScaleY: 1, objScaleZ: 1,
			photoPosX: 0, photoPosY: 0, photoPosZ: 0.03,
			photoRotX: 0, photoRotY: 0, photoRotZ: 90,
			photoScaleX: 1, photoScaleY: 1, photoScaleZ: 1,
			layout: 'ring', radius: 2.14, dof: 0,
			ribbonTwist: -35, ribbonCurve: 0.75, turns: 0.5, layoutHeight: 0,
			nameX: 77.5, nameY: 38.5
		};
		function wheelRound3D(v) {
			return Math.round((parseFloat(v) || 0) * 1000) / 1000;
		}
		function wheelNormalize3D(src) {
			var out = {};
			var obj = src && typeof src === 'object' ? src : {};
			Object.keys(wheelDebugDefaults).forEach(function (key) {
				if (key === 'layout') {
					var lv = typeof obj.layout === 'string' ? obj.layout : '';
					out.layout = ['ring', 'ribbon', 'spiral', 'helix', 'coverflow'].indexOf(lv) >= 0 ? lv : 'ring';
					return;
				}
				if (key === 'camZ') {
					if (Object.prototype.hasOwnProperty.call(obj, 'camZ')) {
						if (obj.camZ === null || obj.camZ === '') {
							out.camZ = null;
						} else {
							var z = parseFloat(obj.camZ);
							out.camZ = isFinite(z) ? z : wheelDebugDefaults.camZ;
						}
					} else {
						out.camZ = wheelDebugDefaults.camZ;
					}
					return;
				}
				var val = Object.prototype.hasOwnProperty.call(obj, key) ? parseFloat(obj[key]) : NaN;
				out[key] = isFinite(val) ? val : wheelDebugDefaults[key];
			});
			return out;
		}
		var wheelDebug = wheelNormalize3D(null);
		try {
			var storedWheelDebug = window.localStorage.getItem(wheelDebugKey);
			if (storedWheelDebug) {
				wheelDebug = wheelNormalize3D(JSON.parse(storedWheelDebug));
			}
		} catch (err) {}
		var wheelDebugRows = [
			{ group: 'camera', key: 'camFov', label: 'Champ de vision (FOV)', min: 10, max: 100, step: 0.5, unit: '°' },
			{ group: 'camera', key: 'camX', label: 'Position X', min: -20, max: 20, step: 0.01, unit: '' },
			{ group: 'camera', key: 'camY', label: 'Position Y', min: -20, max: 20, step: 0.01, unit: '' },
			{ group: 'camera', key: 'camZ', label: 'Position Z (auto si vide)', min: -5, max: 30, step: 0.01, unit: '', allowEmpty: true },
			{ group: 'camera', key: 'camRotX', label: 'Rotation X', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'camera', key: 'camRotY', label: 'Rotation Y', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'camera', key: 'camRotZ', label: 'Rotation Z', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'object', key: 'objPosX', label: 'Position X', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'object', key: 'objPosY', label: 'Position Y', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'object', key: 'objPosZ', label: 'Position Z', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'object', key: 'objRotX', label: 'Rotation X', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'object', key: 'objRotY', label: 'Rotation Y', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'object', key: 'objRotZ', label: 'Rotation Z', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'object', key: 'objScaleX', label: 'Échelle X', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'object', key: 'objScaleY', label: 'Échelle Y', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'object', key: 'objScaleZ', label: 'Échelle Z', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'photos', key: 'photoPosX', label: 'Position X', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'photos', key: 'photoPosY', label: 'Position Y', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'photos', key: 'photoPosZ', label: 'Position Z', min: -6, max: 6, step: 0.01, unit: '' },
			{ group: 'photos', key: 'photoRotX', label: 'Rotation X', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'photos', key: 'photoRotY', label: 'Rotation Y', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'photos', key: 'photoRotZ', label: 'Rotation Z', min: -180, max: 180, step: 0.5, unit: '°' },
			{ group: 'photos', key: 'photoScaleX', label: 'Échelle X', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'photos', key: 'photoScaleY', label: 'Échelle Y', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'photos', key: 'photoScaleZ', label: 'Échelle Z', min: 0.1, max: 3, step: 0.01, unit: '×' },
			{ group: 'layout', key: 'radius', label: 'Radius du carrousel', min: 0.4, max: 5, step: 0.01, unit: '' },
			{ group: 'layout', key: 'dof', label: 'Depth of field', min: 0, max: 100, step: 1, unit: '%' },
			{ group: 'layout', key: 'ribbonTwist', label: 'Torsion du ruban', min: -360, max: 360, step: 5, unit: '°' },
			{ group: 'layout', key: 'ribbonCurve', label: 'Courbure du ruban', min: 0, max: 2, step: 0.05, unit: '' },
			{ group: 'layout', key: 'turns', label: 'Tours (spirale / hélice)', min: 0.5, max: 4, step: 0.05, unit: '×' },
			{ group: 'layout', key: 'layoutHeight', label: 'Hauteur (hélice)', min: 0, max: 3.5, step: 0.05, unit: '' },
			{ group: 'name', key: 'nameX', label: 'Position horizontale', min: 0, max: 100, step: 0.5, unit: '%' },
			{ group: 'name', key: 'nameY', label: 'Position verticale', min: 0, max: 100, step: 0.5, unit: '%' }
		];
		function wheelRowHTML(row) {
			return '<div class="fdnp-dev-wheel__row" data-wheel-row="' + escAttr(row.key) + '">' +
				'<label>' + escapeHtml(row.label) + '</label>' +
				'<input type="range" data-wheel-range="' + escAttr(row.key) + '" min="' + row.min + '" max="' + row.max + '" step="' + row.step + '" aria-label="' + escAttr(row.label) + '">' +
				'<span class="fdnp-dev-wheel__numwrap"><input type="number" class="fdnp-dev-wheel__num" data-wheel-num="' + escAttr(row.key) + '" min="' + row.min + '" max="' + row.max + '" step="' + row.step + '" inputmode="decimal"' + (row.allowEmpty ? ' placeholder="Auto"' : '') + ' aria-label="' + escAttr(row.label) + '"><i>' + escapeHtml(row.unit) + '</i></span>' +
			'</div>';
		}
		var wheelCameraHTML = wheelDebugRows.filter(function (r) { return r.group === 'camera'; }).map(wheelRowHTML).join('');
		var wheelObjectHTML = wheelDebugRows.filter(function (r) { return r.group === 'object'; }).map(wheelRowHTML).join('');
		var wheelPhotosHTML = wheelDebugRows.filter(function (r) { return r.group === 'photos'; }).map(wheelRowHTML).join('');
		var wheelLayoutHTML = wheelDebugRows.filter(function (r) { return r.group === 'layout'; }).map(wheelRowHTML).join('');
		var wheelNameHTML = wheelDebugRows.filter(function (r) { return r.group === 'name'; }).map(wheelRowHTML).join('');
		var layoutSelectHTML = '<label class="fdnp-dev-wheel__selectrow"><span>Disposition géométrique</span><select data-wheel-select="layout">' +
			'<option value="ring">Anneau — cercle vertical</option>' +
			'<option value="ribbon">Ruban — S + torsion</option>' +
			'<option value="spiral">Spirale — vortex</option>' +
			'<option value="helix">Hélice — spirale verticale</option>' +
			'<option value="coverflow">Coverflow — plans inclinés</option>' +
		'</select></label>';
		var wheelSectionHTML = hasWheel ? (
			'<div class="fdnp-dev-section fdnp-dev-wheel" data-wheel-section>' +
				'<p class="fdnp-dev-section__title">Carrousel 3D — caméra, disposition, photos &amp; nom</p>' +
				'<p class="fdnp-dev-section__desc">Réglages en direct de la caméra, de l’objet carrousel, de la disposition géométrique (radius, depth of field, ruban, spirale, hélice, coverflow), des photos (chaque photo tourne sur ses propres axes) et de la carte des noms.</p>' +
				'<details class="fdnp-dev-wheel__group" open>' +
					'<summary>Caméra</summary>' +
					'<div class="fdnp-dev-wheel__rows">' + wheelCameraHTML + '</div>' +
					'<p class="fdnp-dev-wheel__auto"><span data-wheel-autoz>Z auto : —</span><button type="button" class="fdnp-dev-mini" data-wheel-camz-auto>Revenir en auto</button></p>' +
				'</details>' +
				'<details class="fdnp-dev-wheel__group" open>' +
					'<summary>Disposition &amp; géométrie</summary>' +
					layoutSelectHTML +
					'<div class="fdnp-dev-wheel__rows">' + wheelLayoutHTML + '</div>' +
				'</details>' +
				'<details class="fdnp-dev-wheel__group" open>' +
					'<summary>Objet carrousel — rotation, position, échelle</summary>' +
					'<div class="fdnp-dev-wheel__rows">' + wheelObjectHTML + '</div>' +
				'</details>' +
				'<details class="fdnp-dev-wheel__group" open>' +
					'<summary>Photos — réglages propres (toutes les photos)</summary>' +
					'<div class="fdnp-dev-wheel__rows">' + wheelPhotosHTML + '</div>' +
					'<p class="fdnp-dev-wheel__auto"><span>Chaque photo applique ce set sur ses propres axes et autour de son centre : une rotation fait tourner chaque photo sur elle-même.</span></p>' +
				'</details>' +
				'<details class="fdnp-dev-wheel__group" open>' +
					'<summary>Carte des noms — position</summary>' +
					'<div class="fdnp-dev-wheel__rows">' + wheelNameHTML + '</div>' +
				'</details>' +
				'<div class="fdnp-dev-wheel__copy">' +
					'<button type="button" class="fdnp-dev-btn fdnp-dev-btn--small" data-wheel-copy>Copier les paramètres</button>' +
					'<span class="fdnp-dev-wheel__copystatus" data-wheel-copystatus role="status" aria-live="polite"></span>' +
				'</div>' +
				'<textarea class="fdnp-dev-wheel__output" data-wheel-output readonly rows="5" hidden aria-label="Paramètres du carrousel 3D"></textarea>' +
			'</div>'
		) : '';

		panel.innerHTML =
			'<div class="fdnp-dev-panel__head">' +
				'<p class="fdnp-dev-panel__title">Réglages FDNP — presets, couleurs &amp; typographie</p>' +
				'<button type="button" class="fdnp-dev-close" aria-label="Fermer">×</button>' +
			'</div>' +
			'<div class="fdnp-dev-panel__body">' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Presets de réglages</p>' +
					'<p class="fdnp-dev-section__desc">Enregistrez tous les réglages (palette, typographie et couleurs des sections) pour les réappliquer plus tard.</p>' +
					'<div class="fdnp-dev-preset-form">' +
						'<input type="text" class="fdnp-dev-preset-name" placeholder="Nom du preset (ex. Automne)" maxlength="60" aria-label="Nom du preset">' +
						'<button type="button" class="fdnp-dev-btn fdnp-dev-btn--small" data-preset-save>Enregistrer le preset</button>' +
					'</div>' +
					'<ul class="fdnp-dev-preset-list" data-preset-list></ul>' +
				'</div>' +
				wheelSectionHTML +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Couleurs de la palette</p>' +
					'<p class="fdnp-dev-section__desc">Curseurs en pourcentage ou saisie directe du pourcentage / code hexadécimal.</p>' +
					rowsHTML +
				'</div>' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Couleurs des sections — ' + escapeHtml(contextName) + '</p>' +
					'<p class="fdnp-dev-section__desc">Chaque couleur référence une variable de la palette : elle reste dynamique quand la palette évolue ou qu’un preset est appliqué. Ouvrez un groupe pour régler les fonds, textes, accents, boutons et états de survol.</p>' +
					'<label class="fdnp-dev-scope"><input type="checkbox" data-scope-global checked><span><strong>Édition globale des parties communes</strong> (navigation, menu, pied de page, loader) sur tout le site.<br><em>Décoché : les parties communes sont modifiées uniquement pour la page « ' + escapeHtml(contextName) + ' ».</em></span></label>' +
					sectionGroupsHTML +
				'</div>' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Typographie par élément</p>' +
					'<p class="fdnp-dev-section__desc">Toutes les polices Google Fonts et Fontshare. Ouvrez un groupe pour choisir la police et les propriétés avancées (taille, graisse, interlignage, variante, style).</p>' +
					fontGroupsHTML +
				'</div>' +
			'</div>' +
			'<div class="fdnp-dev-panel__foot">' +
				'<p class="fdnp-dev-status" role="status" aria-live="polite">Réglez les paramètres puis enregistrez.</p>' +
				'<div class="fdnp-dev-actions">' +
					'<button type="button" class="fdnp-dev-btn fdnp-dev-btn--ghost" data-reset>Réinitialiser</button>' +
					'<button type="button" class="fdnp-dev-btn fdnp-dev-btn--primary" data-save>Enregistrer</button>' +
				'</div>' +
			'</div>';

		doc.body.appendChild(toggle);
		doc.body.appendChild(panel);

		var statusEl = panel.querySelector('.fdnp-dev-status');
		var saveBtn = panel.querySelector('[data-save]');
		var resetBtn = panel.querySelector('[data-reset]');
		var presetNameInput = panel.querySelector('.fdnp-dev-preset-name');
		var presetList = panel.querySelector('[data-preset-list]');

		// --- Pilotage du carrousel 3D (caméra + objet) ---
		function getWheelEffective() {
			if (window.fdnpWheelDebug && typeof window.fdnpWheelDebug.getEffective === 'function') {
				return window.fdnpWheelDebug.getEffective();
			}
			var autoZ = 3.45;
			return {
				camera: {
					fov: wheelRound3D(clamp(wheelDebug.camFov, 5, 150)),
					position: { x: wheelRound3D(wheelDebug.camX), y: wheelRound3D(wheelDebug.camY), z: wheelRound3D(wheelDebug.camZ === null ? autoZ : wheelDebug.camZ) },
					rotationDeg: { x: wheelRound3D(wheelDebug.camRotX), y: wheelRound3D(wheelDebug.camRotY), z: wheelRound3D(wheelDebug.camRotZ) }
				},
				object: {
					position: { x: wheelRound3D(wheelDebug.objPosX), y: wheelRound3D(wheelDebug.objPosY), z: wheelRound3D(wheelDebug.objPosZ) },
					rotationDeg: { x: wheelRound3D(wheelDebug.objRotX), y: wheelRound3D(wheelDebug.objRotY), z: wheelRound3D(wheelDebug.objRotZ) },
					scale: { x: wheelRound3D(wheelDebug.objScaleX), y: wheelRound3D(wheelDebug.objScaleY), z: wheelRound3D(wheelDebug.objScaleZ) }
				},
				photos: {
					positionLocal: { x: wheelRound3D(wheelDebug.photoPosX), y: wheelRound3D(wheelDebug.photoPosY), z: wheelRound3D(wheelDebug.photoPosZ) },
					rotationDegLocal: { x: wheelRound3D(wheelDebug.photoRotX), y: wheelRound3D(wheelDebug.photoRotY), z: wheelRound3D(wheelDebug.photoRotZ) },
					scaleLocal: { x: wheelRound3D(wheelDebug.photoScaleX), y: wheelRound3D(wheelDebug.photoScaleY), z: wheelRound3D(wheelDebug.photoScaleZ) }
				},
				carousel: {
					layout: wheelDebug.layout,
					radius: wheelRound3D(clamp(wheelDebug.radius, 0.2, 8)),
					depthOfField: wheelRound3D(clamp(wheelDebug.dof, 0, 100)),
					ribbonTwistDeg: wheelRound3D(wheelDebug.ribbonTwist),
					ribbonCurve: wheelRound3D(wheelDebug.ribbonCurve),
					turns: wheelRound3D(wheelDebug.turns),
					layoutHeight: wheelRound3D(wheelDebug.layoutHeight)
				},
				nameCard: {
					xPct: wheelRound3D(clamp(wheelDebug.nameX, 0, 100)),
					yPct: wheelRound3D(clamp(wheelDebug.nameY, 0, 100))
				},
				meta: {
					viewport: (window.innerWidth || 0) + 'x' + (window.innerHeight || 0),
					mode: desktopMQ_ ? (desktopMQ_.matches ? 'desktop' : 'mobile') : 'desktop',
					cameraZMode: wheelDebug.camZ === null ? 'auto' : 'fixed',
					source: 'FDNP DEV — Carrousel 3D'
				}
			};
		}
		var desktopMQ_ = window.matchMedia ? window.matchMedia('(min-width: 1121px)') : null;
		var wheelSection = panel.querySelector('[data-wheel-section]');
		function syncWheelDebugUI() {
			if (!wheelSection) {
				return;
			}
			var effective = getWheelEffective();
			var autoZ = (window.fdnpWheelDebug && typeof window.fdnpWheelDebug.getAutoCameraZ === 'function') ? window.fdnpWheelDebug.getAutoCameraZ() : 3.45;
			var autoEl = wheelSection.querySelector('[data-wheel-autoz]');
			if (autoEl) {
				autoEl.textContent = 'Z auto : ' + wheelRound3D(autoZ) + (wheelDebug.camZ === null ? ' (utilisé)' : '');
			}
			var layoutSelectEl = wheelSection.querySelector('[data-wheel-select="layout"]');
			if (layoutSelectEl) {
				layoutSelectEl.value = wheelDebug.layout;
			}
			wheelDebugRows.forEach(function (row) {
				var range = wheelSection.querySelector('[data-wheel-range="' + row.key + '"]');
				var num = wheelSection.querySelector('[data-wheel-num="' + row.key + '"]');
				var val = row.key === 'camZ' ? (wheelDebug.camZ === null ? effective.camera.position.z : wheelDebug.camZ) : wheelDebug[row.key];
				if (range) {
					range.value = String(wheelRound3D(val));
				}
				if (num) {
					if (row.key === 'camZ' && wheelDebug.camZ === null) {
						num.value = '';
					} else if (doc.activeElement !== num) {
						num.value = String(wheelRound3D(val));
					}
				}
			});
		}
		function pushWheelDebug() {
			try {
				window.localStorage.setItem(wheelDebugKey, JSON.stringify(wheelDebug));
			} catch (err) {}
			syncWheelDebugUI();
			try {
				window.dispatchEvent(new CustomEvent('fdnp:wheel-debug', { detail: JSON.parse(JSON.stringify(wheelDebug)) }));
			} catch (err) {}
		}
		function copyTextFallback(text) {
			var ta = doc.createElement('textarea');
			ta.value = text;
			ta.setAttribute('readonly', '');
			ta.style.position = 'fixed';
			ta.style.left = '-9999px';
			doc.body.appendChild(ta);
			ta.select();
			var ok = false;
			try { ok = doc.execCommand('copy'); } catch (err) {}
			ta.remove();
			return ok;
		}
		if (wheelSection) {
			wheelSection.addEventListener('input', function (e) {
				var target = e.target;
				if (!target || !target.matches || !target.matches('[data-wheel-range]')) {
					return;
				}
				var key = target.getAttribute('data-wheel-range');
				var val = parseFloat(target.value);
				if (!isFinite(val)) {
					return;
				}
				wheelDebug[key] = val;
				var num = wheelSection.querySelector('[data-wheel-num="' + key + '"]');
				if (num) {
					num.value = String(wheelRound3D(val));
				}
				pushWheelDebug();
			});
			wheelSection.addEventListener('change', function (e) {
				var target = e.target;
				if (target && target.matches && target.matches('[data-wheel-select]')) {
					if (target.getAttribute('data-wheel-select') === 'layout') {
						wheelDebug.layout = target.value;
						pushWheelDebug();
					}
					return;
				}
				if (!target || !target.matches || !target.matches('[data-wheel-num]')) {
					return;
				}
				var key = target.getAttribute('data-wheel-num');
				var raw = String(target.value || '').trim().replace(',', '.');
				if (key === 'camZ' && raw === '') {
					wheelDebug.camZ = null;
					pushWheelDebug();
					return;
				}
				var val = parseFloat(raw);
				if (!isFinite(val)) {
					syncWheelDebugUI();
					return;
				}
				wheelDebug[key] = val;
				pushWheelDebug();
			});
			var autoBtn = wheelSection.querySelector('[data-wheel-camz-auto]');
			if (autoBtn) {
				autoBtn.addEventListener('click', function () {
					wheelDebug.camZ = null;
					pushWheelDebug();
				});
			}
			var copyBtn = wheelSection.querySelector('[data-wheel-copy]');
			var copyStatus = wheelSection.querySelector('[data-wheel-copystatus]');
			var copyOutput = wheelSection.querySelector('[data-wheel-output]');
			if (copyBtn) {
				copyBtn.addEventListener('click', function () {
					var text = JSON.stringify(getWheelEffective(), null, 2);
					function done(ok) {
						if (copyOutput) {
							copyOutput.value = text;
							copyOutput.hidden = ok;
							if (!ok) {
								copyOutput.focus();
								try { copyOutput.select(); } catch (err) {}
							}
						}
						if (copyStatus) {
							copyStatus.textContent = ok ? 'Paramètres copiés !' : 'Copie impossible — texte sélectionné ci-dessous, faites Ctrl+C.';
						}
						setStatus(ok ? 'Paramètres du carrousel 3D copiés dans le presse-papiers.' : 'Copie automatique impossible : texte affiché ci-dessous à copier manuellement.', ok ? 'ok' : 'error');
						if (ok) {
							setTimeout(function () {
								if (copyStatus) { copyStatus.textContent = ''; }
							}, 3200);
						}
					}
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(copyTextFallback(text)); });
					} else {
						done(copyTextFallback(text));
					}
				});
			}
			window.addEventListener('fdnp:wheel-debug-auto', function () {
				syncWheelDebugUI();
			});
			syncWheelDebugUI();
		}

		function setStatus(text, kind) {
			if (!statusEl) {
				return;
			}
			statusEl.textContent = text;
			statusEl.classList.toggle('is-ok', kind === 'ok');
			statusEl.classList.toggle('is-error', kind === 'error');
		}

		function applyToRoot(palette) {
			var style = root.style;
			Object.keys(palette).forEach(function (key) {
				style.setProperty('--' + key, palette[key]);
			});
			var paper = hexToRgb(palette.paper);
			var ink = hexToRgb(palette.ink);
			style.setProperty('--paper-rgb', paper.join(', '));
			style.setProperty('--ink-rgb', ink.join(', '));
			style.setProperty('--line', 'rgba(' + ink.join(', ') + ', 0.2)');
			style.setProperty('--line-strong', 'rgba(' + ink.join(', ') + ', 0.55)');
			style.setProperty('--line-light', 'rgba(' + paper.join(', ') + ', 0.26)');
			if (typeof window.fdnpRefreshRays === 'function') {
				window.fdnpRefreshRays();
			}
		}

		function applyTypography(typography) {
			Object.keys(typography).forEach(function (key) {
				var item = typography[key];
				ensureFontLoaded(item.family);
				root.style.setProperty('--font-' + key, fontStackJS(item.family));
			});
			var css = '';
			Object.keys(typoRules).forEach(function (key) {
				var item = typography[key];
				if (!item || !typoRules[key]) {
					return;
				}
				var decls = [];
				if (item.size) { decls.push('font-size:' + item.size + 'px !important'); }
				if (item.weight) { decls.push('font-weight:' + item.weight + ' !important'); }
				if (item.lineHeight) { decls.push('line-height:' + item.lineHeight + ' !important'); }
				if (item.variant) { decls.push('font-variant:' + item.variant + ' !important'); }
				if (item.style) { decls.push('font-style:' + item.style + ' !important'); }
				if (decls.length) {
					css += typoRules[key] + '{' + decls.join(';') + '}';
				}
			});
			var styleEl = doc.getElementById('fdnp-typo-overrides');
			if (!styleEl) {
				styleEl = doc.createElement('style');
				styleEl.id = 'fdnp-typo-overrides';
				doc.head.appendChild(styleEl);
			}
			styleEl.textContent = css;
		}

		function applySectionColors() {
			var css = '';
			var ctx = data.context || 'default';
			Object.keys(sectionGroups).forEach(function (gkey) {
				var group = sectionGroups[gkey];
				var isCommon = !!group.common;
				Object.keys(group.fields || {}).forEach(function (fkey) {
					var field = group.fields[fkey];
					var key = gkey + '.' + fkey;
					var value = '';
					if (isCommon) {
						var overrideKey = ctx + '::' + key;
						if (Object.prototype.hasOwnProperty.call(sectionColors, overrideKey) && sectionColors[overrideKey] !== '') {
							value = sectionColors[overrideKey];
						} else if (Object.prototype.hasOwnProperty.call(sectionColors, key) && sectionColors[key] !== '') {
							value = sectionColors[key];
						}
					} else if (Object.prototype.hasOwnProperty.call(sectionColors, key) && sectionColors[key] !== '') {
						value = sectionColors[key];
					}
					if (!value) {
						value = field.default || '';
					}
					if (!value || !sectionTokens[value]) {
						return;
					}
					var token = 'var(--' + value + ') !important;';
					(field.rules || []).forEach(function (rule) {
						css += rule.sel + '{' + rule.prop + ':' + token + '}';
					});
				});
			});
			var styleEl = doc.getElementById('fdnp-section-colors');
			if (!styleEl) {
				styleEl = doc.createElement('style');
				styleEl.id = 'fdnp-section-colors';
				doc.head.appendChild(styleEl);
			}
			styleEl.textContent = css;
		}

		function sliderPct(channel, values) {
			if (channel === 'h') {
				return Math.round((values[0] / 360) * 100);
			}
			if (channel === 's') {
				return Math.round(values[1]);
			}
			return Math.round(values[2]);
		}

		function setRowUI(key) {
			var row = panel.querySelector('.fdnp-dev-row[data-key="' + key + '"]');
			if (!row) {
				return;
			}
			row.querySelector('[data-swatch]').style.backgroundColor = state[key];
			var nameEl = row.querySelector('.fdnp-dev-row__name');
			if (nameEl) {
				nameEl.textContent = 'Couleur ' + String(state[key] || '').toUpperCase();
			}
			var hexInput = row.querySelector('[data-hexinput]');
			if (hexInput && doc.activeElement !== hexInput) {
				hexInput.value = state[key].toUpperCase();
			}
			row.querySelectorAll('input[type="range"]').forEach(function (input) {
				input.value = sliderPct(input.getAttribute('data-channel'), hsl[key]);
			});
			row.querySelectorAll('.fdnp-dev-num').forEach(function (input) {
				if (doc.activeElement !== input) {
					input.value = sliderPct(input.getAttribute('data-num'), hsl[key]);
				}
			});
		}

		function syncPaletteUI() {
			state = normalizePalette(state);
			Object.keys(defaults).forEach(function (key) {
				var rgb = hexToRgb(state[key]);
				hsl[key] = rgbToHsl(rgb[0], rgb[1], rgb[2]);
				setRowUI(key);
			});
			updateScSelectStyles();
		}

		function updateFontSummary(key) {
			var group = panel.querySelector('.fdnp-dev-font-group[data-fontkey="' + key + '"]');
			if (!group) {
				return;
			}
			var nameEl = group.querySelector('[data-fontsummary]');
			if (nameEl) {
				nameEl.textContent = fontNameFromId(typo[key].family);
			}
		}

		function syncTypographyUI() {
			typo = normalizeTypography(typo);
			Object.keys(typoDefaults).forEach(function (key) {
				var group = panel.querySelector('.fdnp-dev-font-group[data-fontkey="' + key + '"]');
				if (!group) {
					return;
				}
				var select = group.querySelector('.fdnp-dev-font-select');
				if (select) {
					select.value = typo[key].family;
					if (select.value !== typo[key].family) {
						select.value = typoDefaults[key].family;
						typo[key].family = typoDefaults[key].family;
					}
				}
				['size', 'weight', 'lineHeight', 'variant', 'style'].forEach(function (field) {
					var input = group.querySelector('[data-adv="' + field + '"]');
					if (input) {
						input.value = typo[key][field] || '';
					}
				});
				updateFontSummary(key);
			});
		}

		function isGlobalScope() {
			var scopeEl = panel.querySelector('[data-scope-global]');
			return !scopeEl || scopeEl.checked;
		}

		function syncSectionColorsUI() {
			var global = isGlobalScope();
			var ctx = data.context || 'default';
			panel.querySelectorAll('.fdnp-dev-sc-select').forEach(function (select) {
				var baseKey = select.getAttribute('data-sckey');
				var isCommon = select.getAttribute('data-sccommon') === '1';
				var defVal = select.getAttribute('data-scdefault') || '';
				var val;
				if (isCommon && !global) {
					var storeKey = ctx + '::' + baseKey;
					val = Object.prototype.hasOwnProperty.call(sectionColors, storeKey) ? sectionColors[storeKey] : '';
				} else {
					val = Object.prototype.hasOwnProperty.call(sectionColors, baseKey) ? sectionColors[baseKey] : defVal;
				}
				select.value = val;
				if (select.value !== val) {
					select.value = '';
				}
				applyScSelectColor(select);
			});
		}

		function setChannel(key, channel, pct) {
			pct = clamp(pct, 0, 100);
			if (channel === 'h') {
				hsl[key][0] = pct * 3.6;
			} else if (channel === 's') {
				hsl[key][1] = pct;
			} else {
				hsl[key][2] = pct;
			}
			state[key] = hslToHex(hsl[key][0], hsl[key][1], hsl[key][2]);
			setRowUI(key);
			applyToRoot(state);
			scheduleScSelectStyles();
			setStatus('Modifications non enregistrées.', '');
		}

		function renderPresets() {
			if (!presetList) {
				return;
			}
			if (!presets.length) {
				presetList.innerHTML = '<li class="fdnp-dev-empty-presets">Aucun preset enregistré pour le moment.</li>';
				return;
			}
			presetList.innerHTML = presets.map(function (preset) {
				var pal = normalizePalette(preset.palette || {});
				var dots = ['paper', 'ink', 'flame', 'saffron', 'forest'].map(function (k) {
					return '<i style="background:' + escapeHtml(pal[k]) + '"></i>';
				}).join('');
				var id = escapeHtml(preset.id || '');
				return '<li class="fdnp-dev-preset-item" data-preset-id="' + id + '">' +
					'<span class="fdnp-dev-preset-item__name"><span class="fdnp-dev-preset-dots">' + dots + '</span><span>' + escapeHtml(preset.name || 'Preset') + '</span></span>' +
					'<span class="fdnp-dev-preset-item__actions">' +
						'<button type="button" class="fdnp-dev-mini" data-preset-apply="' + id + '">Appliquer</button>' +
						'<button type="button" class="fdnp-dev-mini fdnp-dev-mini--danger" data-preset-delete="' + id + '">Supprimer</button>' +
					'</span>' +
				'</li>';
			}).join('');
		}

		function setBusy(value) {
			busy = value;
			saveBtn.disabled = value;
			resetBtn.disabled = value;
		}

		function parseAjax(response) {
			return response.json().catch(function () {
				throw new Error('Réponse invalide du serveur.');
			}).then(function (result) {
				if (!result || !result.success) {
					throw new Error(result && result.data && result.data.message ? result.data.message : 'Enregistrement impossible.');
				}
				return result.data;
			});
		}

		function postPalette(reset) {
			var fd = new FormData();
			fd.append('action', 'fdnp_save_palette');
			fd.append('nonce', data.paletteNonce || '');
			if (reset) {
				fd.append('reset', '1');
			} else {
				fd.append('palette', JSON.stringify(state));
				fd.append('typography', JSON.stringify(typo));
				fd.append('section_colors', JSON.stringify(sectionColors));
			}
			setBusy(true);
			setStatus(reset ? 'Réinitialisation…' : 'Enregistrement…', '');
			fetch(data.ajaxUrl, {
				method: 'POST',
				body: fd,
				credentials: 'same-origin'
			}).then(parseAjax).then(function (result) {
				if (result.palette) {
					state = normalizePalette(result.palette);
				}
				if (result.typography) {
					typo = normalizeTypography(result.typography);
				}
				if (result.sectionColors) {
					sectionColors = normalizeSectionColors(result.sectionColors);
				} else if (reset) {
					sectionColors = normalizeSectionColors({});
				}
				if (Array.isArray(result.presets)) {
					presets = result.presets;
				}
				syncPaletteUI();
				syncTypographyUI();
				syncSectionColorsUI();
				applyToRoot(state);
				applyTypography(typo);
				applySectionColors();
				renderPresets();
				setStatus(result.message || 'Réglages enregistrés.', 'ok');
				setBusy(false);
			}).catch(function (err) {
				setStatus((err && err.message) || 'Enregistrement impossible.', 'error');
				setBusy(false);
			});
		}

		function postPreset(action, extra) {
			if (presetBusy || busy) {
				return;
			}
			presetBusy = true;
			var fd = new FormData();
			fd.append('action', 'fdnp_save_palette');
			fd.append('nonce', data.paletteNonce || '');
			fd.append('preset_action', action);
			Object.keys(extra || {}).forEach(function (key) {
				fd.append(key, extra[key]);
			});
			setStatus(action === 'save' ? 'Enregistrement du preset…' : 'Suppression du preset…', '');
			fetch(data.ajaxUrl, {
				method: 'POST',
				body: fd,
				credentials: 'same-origin'
			}).then(parseAjax).then(function (result) {
				if (Array.isArray(result.presets)) {
					presets = result.presets;
				}
				renderPresets();
				setStatus(result.message || 'Preset mis à jour.', 'ok');
				presetBusy = false;
			}).catch(function (err) {
				setStatus((err && err.message) || 'Action impossible.', 'error');
				presetBusy = false;
			});
		}

		// Curseurs et champs numériques de la palette.
		panel.addEventListener('input', function (e) {
			var target = e.target;
			if (!target || target.type !== 'range') {
				return;
			}
			var row = target.closest('.fdnp-dev-row');
			if (!row) {
				return;
			}
			setChannel(row.getAttribute('data-key'), target.getAttribute('data-channel'), parseFloat(target.value) || 0);
		});

		panel.addEventListener('change', function (e) {
			var target = e.target;
			if (!target) {
				return;
			}
			if (target.classList.contains('fdnp-dev-num')) {
				var rowNum = target.closest('.fdnp-dev-row');
				if (rowNum) {
					setChannel(rowNum.getAttribute('data-key'), target.getAttribute('data-num'), parseFloat(target.value) || 0);
				}
				return;
			}
			if (target.classList.contains('fdnp-dev-hex')) {
				var rowHex = target.closest('.fdnp-dev-row');
				if (!rowHex) {
					return;
				}
				var keyHex = rowHex.getAttribute('data-key');
				var raw = String(target.value || '').trim();
				if (raw.charAt(0) !== '#') {
					raw = '#' + raw;
				}
				if (/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(raw)) {
					var hex = raw.toLowerCase();
					if (hex.length === 4) {
						hex = '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
					}
					var rgb = hexToRgb(hex);
					hsl[keyHex] = rgbToHsl(rgb[0], rgb[1], rgb[2]);
					state[keyHex] = hex;
					target.value = hex.toUpperCase();
					setRowUI(keyHex);
					applyToRoot(state);
					scheduleScSelectStyles();
					setStatus('Modifications non enregistrées.', '');
				} else {
					target.value = state[keyHex].toUpperCase();
					setStatus('Code hexadécimal invalide.', 'error');
				}
				return;
			}
			if (target.matches && target.matches('[data-scope-global]')) {
				syncSectionColorsUI();
				setStatus(target.checked ? 'Édition globale des parties communes sur tout le site.' : 'Parties communes modifiées uniquement pour la page « ' + contextName + ' ».', '');
				return;
			}
			if (target.classList.contains('fdnp-dev-sc-select')) {
				var scBase = target.getAttribute('data-sckey');
				var scCommon = target.getAttribute('data-sccommon') === '1';
				var scKey = (scCommon && !isGlobalScope()) ? ((data.context || 'default') + '::' + scBase) : scBase;
				sectionColors[scKey] = target.value;
				applyScSelectColor(target);
				applySectionColors();
				setStatus('Modifications non enregistrées.', '');
				return;
			}
			if (target.classList.contains('fdnp-dev-font-select')) {
				var fkey = target.getAttribute('data-font');
				typo[fkey].family = target.value;
				ensureFontLoaded(target.value);
				applyTypography(typo);
				updateFontSummary(fkey);
				setStatus('Modifications non enregistrées.', '');
				return;
			}
			if (target.classList.contains('fdnp-dev-advnum') || target.classList.contains('fdnp-dev-advselect')) {
				var fg = target.closest('.fdnp-dev-font-group');
				if (!fg) {
					return;
				}
				var akey = fg.getAttribute('data-fontkey');
				var field = target.getAttribute('data-adv');
				var val = String(target.value || '').trim();
				if (field === 'size' || field === 'lineHeight') {
					if (val === '') {
						val = '';
					} else {
						var num = parseFloat(val.replace(',', '.'));
						if (isNaN(num)) {
							val = '';
						} else if (field === 'size') {
							val = String(Math.round(clamp(num, 4, 400)));
						} else {
							val = String(Math.round(clamp(num, 0.5, 3) * 100) / 100);
						}
					}
					target.value = val;
				}
				typo[akey][field] = val;
				applyTypography(typo);
				setStatus('Modifications non enregistrées.', '');
			}
		});

		panel.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target && (e.target.classList.contains('fdnp-dev-num') || e.target.classList.contains('fdnp-dev-hex') || e.target.classList.contains('fdnp-dev-preset-name') || e.target.classList.contains('fdnp-dev-advnum'))) {
				e.preventDefault();
				e.target.blur();
			}
		});

		// Presets complets.
		panel.querySelector('[data-preset-save]').addEventListener('click', function () {
			var name = presetNameInput ? presetNameInput.value.trim() : '';
			if (!name) {
				setStatus('Donnez un nom au preset.', 'error');
				if (presetNameInput) {
					presetNameInput.focus();
				}
				return;
			}
			postPreset('save', {
				preset_name: name,
				palette: JSON.stringify(state),
				typography: JSON.stringify(typo),
				section_colors: JSON.stringify(sectionColors)
			});
			if (presetNameInput) {
				presetNameInput.value = '';
			}
		});
		if (presetList) {
			presetList.addEventListener('click', function (e) {
				var applyBtn = e.target.closest ? e.target.closest('[data-preset-apply]') : null;
				if (applyBtn) {
					var id = applyBtn.getAttribute('data-preset-apply');
					var found = presets.filter(function (p) { return p.id === id; })[0];
					if (!found) {
						return;
					}
					if (!chronoState) {
						// Aucun impact sur la chronologie : simple précaution de portée.
					}
					state = normalizePalette(found.palette || {});
					typo = normalizeTypography(found.typography || {});
					sectionColors = normalizeSectionColors(found.sectionColors || {});
					syncPaletteUI();
					syncTypographyUI();
					syncSectionColorsUI();
					applyToRoot(state);
					applyTypography(typo);
					applySectionColors();
					renderPresets();
					postPalette(false);
					return;
				}
				var delBtn = e.target.closest ? e.target.closest('[data-preset-delete]') : null;
				if (delBtn) {
					postPreset('delete', { preset_id: delBtn.getAttribute('data-preset-delete') });
				}
			});
		}

		saveBtn.addEventListener('click', function () {
			if (!busy) {
				postPalette(false);
			}
		});
		resetBtn.addEventListener('click', function () {
			if (busy) {
				return;
			}
			// Réinitialisation en brouillon : les valeurs par défaut ne sont appliquées
			// et enregistrées qu’après un clic sur « Enregistrer ».
			state = clonePalette(defaults);
			typo = cloneTypoState(typoDefaults);
			sectionColors = normalizeSectionColors({});
			wheelDebug = wheelNormalize3D(null);
			syncPaletteUI();
			syncTypographyUI();
			syncSectionColorsUI();
			pushWheelDebug();
			setStatus('Valeurs par défaut prêtes. Cliquez sur Enregistrer pour les appliquer.', '');
		});

		function setOpen(open) {
			panel.classList.toggle('is-open', open);
			panel.setAttribute('aria-hidden', open ? 'false' : 'true');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
		panel.querySelector('.fdnp-dev-close').addEventListener('click', function () {
			setOpen(false);
		});
		toggle.addEventListener('click', function () {
			setOpen(!panel.classList.contains('is-open'));
		});
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && panel.classList.contains('is-open')) {
				setOpen(false);
				toggle.focus();
			}
		});
		doc.addEventListener('pointerdown', function (e) {
			if (!panel.classList.contains('is-open')) {
				return;
			}
			if (panel.contains(e.target) || toggle.contains(e.target)) {
				return;
			}
			setOpen(false);
		});

		sectionColors = normalizeSectionColors(data.sectionColors || {});
		syncPaletteUI();
		syncTypographyUI();
		syncSectionColorsUI();
		applyTypography(typo);
		applySectionColors();
		renderPresets();
	}

	/* --------------------------------------------------------------
	   Démarrage
	   -------------------------------------------------------------- */
	function boot() {
		prepareSplits();
		initMenu();
		initBrandReveals();
		initVeil();
		initAnchors();
		initContactStatusScroll();
		initAccordions();
		initTocFilter();
		initPersoFilter();
		initChrono();
		initSpliders();
		initCounters();
		initUtilities();
		initMarquee();
		initPaletteEditor();
		initHeroRays();
		initIcon3D();
		initManifesteWheel();
		initSearchCoverflow();
		initLetterSlider();

		// Scroll : natif d’abord, Rolly prend le relais sur l’accueil bureau.
		initScrollUI();
		initRollyScheduler();

		// Révélations : les titres découpés puis les blocs.
		if (hasGSAP && !reduceMotion) {
			var heroTitle = doc.querySelector('.hero__title');
			if (heroTitle) {
				animateSplit(heroTitle, 0.21, true);
			}
			slice(doc.querySelectorAll('[data-split="chars"]')).forEach(function (el) {
				if (el === heroTitle || el.closest('[data-chrono]')) {
					return;
				}
				animateSplit(el, 0, false);
			});
			initReveals();
			// Les éléments du hero sont visibles d’emblée : on force leur apparition.
			var heroReveals = slice(doc.querySelectorAll('.hero [data-reveal]'));
			if (heroReveals.length) {
				gsap.to(heroReveals, { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.045, delay: 0.14, overwrite: 'auto' });
			}
		}
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', function () {
			window.setTimeout(boot, 60);
		});
	} else {
		window.setTimeout(boot, 60);
	}
})();
