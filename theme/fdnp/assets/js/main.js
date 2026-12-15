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
			// Sortie : la verticale se réduit du haut vers le bas,
			// puis l’horizontale se réduit de gauche à droite.
			if (vBar) {
				tl.to(vBar, { scaleY: 0, duration: 0.24, ease: 'power3.in', transformOrigin: 'bottom center', overwrite: 'auto' }, 0.54);
			}
			if (hBar) {
				tl.to(hBar, { scaleX: 0, duration: 0.24, ease: 'power3.in', transformOrigin: 'right center', overwrite: 'auto' }, 0.78);
			}
			tl.add(revealPage, 1.02);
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
		var label = toggle.querySelector('.menu-toggle__label');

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
			if (label) {
				label.textContent = open ? (label.dataset.close || 'Fermer') : (label.dataset.open || 'Menu');
			}
		}

		function openMenu() {
			if (open) {
				return;
			}
			setState(true);
			if (!hasGSAP || reduceMotion) {
				if (vrule) { vrule.style.transform = compact.matches ? 'scaleX(1)' : 'scaleY(1)'; }
				return;
			}
			if (tl) {
				tl.kill();
			}
			tl = gsap.timeline({ defaults: { ease: 'power3.inOut' } });
			gsap.set(items, { yPercent: 110, opacity: 0 });
			gsap.set(aside, { y: 34, opacity: 0 });
			if (eyebrow) {
				gsap.set(eyebrow, { y: 34, opacity: 0 });
			}
			if (vrule) {
				if (compact.matches) {
					gsap.set(vrule, { scaleY: 1, scaleX: 0, opacity: 1 });
				} else {
					gsap.set(vrule, { scaleX: 1, scaleY: 0, opacity: 1 });
				}
			}
			tl.fromTo(bg, { clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0 0 0% 0)', duration: 0.52, ease: 'power4.inOut' }, 0)
				.to(items, { yPercent: 0, opacity: 1, duration: 0.52, ease: 'power4.out', stagger: 0.04 }, 0.14)
				.to(aside, { y: 0, opacity: 1, duration: 0.5, ease: 'power3.out', stagger: 0.045 }, 0.24);
			if (eyebrow) {
				tl.to(eyebrow, { y: 0, opacity: 1, duration: 0.45, ease: 'power3.out' }, 0.18);
			}
			if (vrule) {
				tl.to(vrule, compact.matches ? { scaleX: 1 } : { scaleY: 1 }, 0.04);
			}
			var first = menu.querySelector('.site-menu__link');
			if (first) {
				window.setTimeout(function () { first.focus({ preventScroll: true }); }, 210);
			}
		}

		function closeMenu(callback) {
			if (!open) {
				if (typeof callback === 'function') { callback(); }
				return;
			}
			var finish = function () {
				setState(false);
				if (typeof callback === 'function') { callback(); }
				toggle.focus({ preventScroll: true });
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
			tl = gsap.timeline({ defaults: { ease: 'power3.inOut' }, onComplete: finish });
			if (eyebrow) {
				tl.to(eyebrow, { y: 14, opacity: 0, duration: 0.22 }, 0);
			}
			tl.to(aside, { y: 22, opacity: 0, duration: 0.24, stagger: 0.018 }, 0)
				.to(items, { yPercent: -70, opacity: 0, duration: 0.28, stagger: 0.022 }, 0)
				.to(vrule, { opacity: 0, duration: 0.2 }, 0)
				.to(bg, { clipPath: 'inset(0 0 100% 0)', duration: 0.5, ease: 'power4.inOut' }, 0.1);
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
			{ sel: '.chrono__stage', container: '.chrono' }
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

		function update(current, max) {
			current = Math.max(0, current);
			max = Math.max(1, max);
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
				if (head.classList.contains('is-menu')) {
					head.classList.remove('is-hidden');
				} else {
					var diff = lastScroll === null ? 0 : current - lastScroll;
					if (current <= 90) {
						head.classList.remove('is-hidden');
					} else if (diff > 1.4) {
						head.classList.add('is-hidden');
					} else if (diff < -1.4) {
						head.classList.remove('is-hidden');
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
			updateChrono();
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
		if (!window.matchMedia('(min-width: 1000px)').matches) {
			return false;
		}
		var view = doc.querySelector('.fdnp-rolly-app');
		if (!view) {
			return false;
		}
		if (rollyInstance) {
			try { rollyInstance.destroy(); } catch (err) {}
			rollyInstance = null;
		}
		try {
			rollyInstance = window.rolly({
				view: view,
				native: true,
				noScrollBar: true,
				preload: false,
				autoUpdate: true,
				ease: 0.082,
				scenes: {
					selector: '[data-scene]',
					speed: 1
				},
				change: function (state) {
					rollyCurrent = Math.abs(state.current);
					scrollMax = Math.max(1, state.bounding);
					if (window.fdnpRollyChange) {
						window.fdnpRollyChange(rollyCurrent, scrollMax);
					}
				},
				ready: function (state) {
					rollyCurrent = Math.abs(state.current || 0);
					scrollMax = Math.max(1, state.bounding);
					if (window.fdnpRollyChange) {
						window.fdnpRollyChange(rollyCurrent, scrollMax);
					}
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
			window.setTimeout(start, 30);
		});
		// Bascule bureau / mobile sans rechargement.
		var mq = window.matchMedia('(min-width: 1000px)');
		var onChange = function () {
			if (mq.matches) {
				if (!rollyInstance) {
					initRolly();
				}
			} else if (rollyInstance) {
				try { rollyInstance.destroy(); } catch (err) {}
				rollyInstance = null;
				activateStickyEmulation(false);
				window.dispatchEvent(new Event('scroll'));
			}
		};
		if (mq.addEventListener) {
			mq.addEventListener('change', onChange);
		} else if (mq.addListener) {
			mq.addListener(onChange);
		}
	}

	/* --------------------------------------------------------------
	   Chronologie (À propos) : scrollytelling horizontal + poignée
	   -------------------------------------------------------------- */
	function chronoScrollSpan() {
		return Math.max(1, chronoEl.offsetHeight - window.innerHeight);
	}

	function chronoScrollTop() {
		return chronoEl.getBoundingClientRect().top + window.pageYOffset;
	}

	function chronoProgress() {
		var rect = chronoEl.getBoundingClientRect();
		return clamp(-rect.top / chronoScrollSpan(), 0, 1);
	}

	function scrollChronoTo(p, smooth) {
		var top = chronoScrollTop() + p * chronoScrollSpan();
		window.scrollTo({ top: top, behavior: smooth && !reduceMotion ? 'smooth' : 'instant' });
	}

	function prepareChronoYear(text, hidden) {
		if (!chronoState || !chronoState.yearEl) {
			return;
		}
		var el = chronoState.yearEl;
		el.textContent = text;
		el.setAttribute('data-year', text);
		el.dataset.splitDone = '';
		var chars = splitChars(el);
		if (hasGSAP && !reduceMotion && hidden && chars.length) {
			gsap.set(chars, { opacity: 0, y: 44 });
		}
	}

	function playChronoTitle(step) {
		if (!step || !hasGSAP || reduceMotion) {
			return;
		}
		var title = step.querySelector('[data-chrono-title]');
		if (!title) {
			return;
		}
		var chars = title.querySelectorAll('.split-char');
		if (!chars.length) {
			return;
		}
		gsap.killTweensOf(chars);
		gsap.fromTo(chars, { opacity: 0, y: 28 }, {
			opacity: 1,
			y: 0,
			duration: 0.52,
			ease: 'power3.out',
			stagger: 0.008,
			overwrite: 'auto'
		});
	}

	function playChronoYear() {
		if (!chronoState || !chronoState.yearEl || !hasGSAP || reduceMotion) {
			return;
		}
		var chars = chronoState.yearEl.querySelectorAll('.split-char');
		if (!chars.length) {
			return;
		}
		gsap.killTweensOf(chars);
		gsap.fromTo(chars, { opacity: 0, y: 46 }, {
			opacity: 1,
			y: 0,
			duration: 0.52,
			ease: 'power3.out',
			stagger: 0.05,
			overwrite: 'auto'
		});
	}

	function initChrono() {
		chronoEl = doc.querySelector('[data-chrono]');
		if (!chronoEl) {
			return;
		}
		var steps = slice(chronoEl.querySelectorAll('.chrono__step'));
		var marks = slice(chronoEl.querySelectorAll('.chrono__mark'));
		var track = chronoEl.querySelector('[data-chrono-track]');
		var yearEl = chronoEl.querySelector('[data-chrono-year]');
		var currentEl = chronoEl.querySelector('[data-chrono-current]');
		var barEl = chronoEl.querySelector('[data-chrono-bar]');
		var barTrack = chronoEl.querySelector('[data-chrono-bar-track]');
		var handle = chronoEl.querySelector('[data-chrono-handle]');
		if (!steps.length || !track) {
			return;
		}
		chronoState = {
			index: -1,
			steps: steps,
			marks: marks,
			track: track,
			yearEl: yearEl,
			currentEl: currentEl,
			barEl: barEl,
			barTrack: barTrack,
			handle: handle,
			count: steps.length,
			firstShown: false,
			dragging: false,
			dragProgress: null
		};

		// Titres découpés en caractères : masqués jusqu’à l’arrivée de leur carte.
		steps.forEach(function (step) {
			var title = step.querySelector('[data-chrono-title]');
			if (!title) {
				return;
			}
			// Le titre a déjà été découpé par prepareSplits : on récupère ses caractères.
			var chars = title.querySelectorAll('.split-char');
			if (!chars.length) {
				chars = splitChars(title);
			}
			if (chars.length && hasGSAP && !reduceMotion) {
				gsap.set(chars, { opacity: 0, y: 28 });
			}
		});
		if (yearEl) {
			prepareChronoYear(yearEl.textContent.trim() || '1932', true);
		}

		marks.forEach(function (mark) {
			mark.addEventListener('click', function () {
				var i = parseInt(mark.getAttribute('data-mark'), 10) || 0;
				var p = chronoState.count > 1 ? i / (chronoState.count - 1) : 0;
				chronoState.firstShown = true;
				scrollChronoTo(p, true);
			});
		});

		setupChronoDrag();

		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting && !chronoState.firstShown) {
						chronoState.firstShown = true;
						updateChrono(true);
						io.disconnect();
					}
				});
			}, { threshold: 0.01 });
			io.observe(chronoEl);
		} else {
			chronoState.firstShown = true;
		}

		updateChrono();
	}

	function setupChronoDrag() {
		var barTrack = chronoState.barTrack;
		var handle = chronoState.handle;
		if (!barTrack || !handle) {
			return;
		}
		var dragging = false;
		var pointerId = null;

		function progressFromEvent(e) {
			var rect = barTrack.getBoundingClientRect();
			return clamp((e.clientX - rect.left) / Math.max(1, rect.width), 0, 1);
		}

		function applyDrag(e) {
			var p = progressFromEvent(e);
			chronoState.dragProgress = p;
			scrollChronoTo(p, false);
			updateChrono(false, p);
		}

		handle.addEventListener('pointerdown', function (e) {
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			e.preventDefault();
			dragging = true;
			pointerId = e.pointerId;
			chronoState.dragging = true;
			handle.classList.add('is-dragging');
			barTrack.classList.add('is-dragging');
			try { handle.setPointerCapture(pointerId); } catch (err) {}
		});
		handle.addEventListener('pointermove', function (e) {
			if (!dragging || (pointerId !== null && e.pointerId !== pointerId)) {
				return;
			}
			applyDrag(e);
		});
		function endDrag() {
			if (!dragging) {
				return;
			}
			dragging = false;
			pointerId = null;
			chronoState.dragging = false;
			handle.classList.remove('is-dragging');
			barTrack.classList.remove('is-dragging');
			// Laisse Rolly rattraper sa position lissée avant de relire le scroll réel.
			window.setTimeout(function () {
				if (chronoState && !chronoState.dragging) {
					chronoState.dragProgress = null;
					updateChrono();
				}
			}, 520);
		}
		handle.addEventListener('pointerup', endDrag);
		handle.addEventListener('pointercancel', endDrag);
		handle.addEventListener('lostpointercapture', endDrag);

		// Clic sur la piste (hors poignée) : déplacement fluide.
		barTrack.addEventListener('pointerdown', function (e) {
			if (e.target === handle || (e.target.closest && e.target.closest('.chrono__handle'))) {
				return;
			}
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			e.preventDefault();
			chronoState.firstShown = true;
			scrollChronoTo(progressFromEvent(e), true);
		});

		// Accessibilité clavier.
		handle.addEventListener('keydown', function (e) {
			var key = e.key;
			if (key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End') {
				return;
			}
			e.preventDefault();
			var idx = Math.max(0, chronoState.index);
			if (key === 'ArrowLeft') {
				idx = Math.max(0, idx - 1);
			} else if (key === 'ArrowRight') {
				idx = Math.min(chronoState.count - 1, idx + 1);
			} else if (key === 'Home') {
				idx = 0;
			} else {
				idx = chronoState.count - 1;
			}
			chronoState.firstShown = true;
			var p = chronoState.count > 1 ? idx / (chronoState.count - 1) : 0;
			scrollChronoTo(p, true);
		});
	}

	function updateChrono(forceAnimate, forcedProgress) {
		if (!chronoEl || !chronoState) {
			return;
		}
		var p;
		if (typeof chronoState.dragProgress === 'number') {
			p = clamp(chronoState.dragProgress, 0, 1);
		} else if (typeof forcedProgress === 'number') {
			p = clamp(forcedProgress, 0, 1);
		} else {
			p = chronoProgress();
		}
		var seg = chronoState.count > 1 ? p * (chronoState.count - 1) : 0;
		var idx = clamp(Math.round(seg), 0, chronoState.count - 1);

		// Défilement horizontal des cartes : carte active centrée, glissement fluide
		// autour des seuils pour que chaque étape reste lisible en entier.
		var trackPos = seg;
		if (chronoState.count > 1) {
			var base = Math.floor(seg);
			var frac = seg - base;
			var tt = clamp((frac - 0.34) / 0.32, 0, 1);
			var eased = tt * tt * (3 - 2 * tt);
			trackPos = Math.min(chronoState.count - 1, base + eased);
		}
		chronoState.track.style.transform = 'translate3d(' + (-trackPos * 100).toFixed(4) + '%,0,0)';
		if (chronoState.barEl) {
			chronoState.barEl.style.transform = 'scaleX(' + p.toFixed(4) + ')';
		}
		if (chronoState.handle) {
			chronoState.handle.style.left = (p * 100).toFixed(3) + '%';
		}

		var indexChanged = idx !== chronoState.index;
		var previousIndex = chronoState.index;
		chronoState.index = idx;
		chronoState.marks.forEach(function (mark, i) {
			mark.classList.toggle('is-active', i === idx);
		});
		chronoState.steps.forEach(function (step, i) {
			step.classList.toggle('is-active', i === idx);
		});
		var yearText = '';
		if (chronoState.marks[idx]) {
			var yrSpan = chronoState.marks[idx].querySelector('span');
			yearText = yrSpan ? yrSpan.textContent.trim() : '';
		}
		if (chronoState.currentEl) {
			chronoState.currentEl.textContent = (idx + 1 < 10 ? '0' : '') + (idx + 1);
		}
		if (chronoState.handle) {
			chronoState.handle.setAttribute('aria-valuenow', String(idx + 1));
			var spanEl = chronoState.steps[idx] ? chronoState.steps[idx].querySelector('.chrono__span') : null;
			if (spanEl) {
				chronoState.handle.setAttribute('aria-valuetext', spanEl.textContent.trim());
			}
		}

		if (!chronoState.yearEl || !yearText) {
			return;
		}
		var yearEl = chronoState.yearEl;
		var yearChanged = yearEl.getAttribute('data-year') !== yearText;

		if (!chronoState.firstShown) {
			if (yearChanged) {
				prepareChronoYear(yearText, true);
			}
			return;
		}

		if (yearChanged) {
			prepareChronoYear(yearText, true);
			playChronoYear();
		} else if ((indexChanged || forceAnimate) && (previousIndex !== -1 || forceAnimate)) {
			playChronoYear();
		}
		if (indexChanged || forceAnimate) {
			playChronoTitle(chronoState.steps[idx]);
		}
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
		var cruise = -100; // vitesse de défilement automatique (px/s)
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
			offset += dx;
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
				offset += velocity * dt;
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
		}, { passive: true });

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
			var rot = cur.x * 0.04 + cur.y * 0.014;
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

		/* Réactivité souris + scroll, avec lissage. */
		var target = { x: 0, y: 0 };
		var current = { x: 0, y: 0, scroll: 0, hover: 0 };
		function onPointerMove(e) {
			var rect = frame.getBoundingClientRect();
			var cx = rect.left + rect.width / 2;
			var cy = rect.top + rect.height / 2;
			target.x = clamp((e.clientX - cx) / Math.max(rect.width * 0.72, 240), -1, 1);
			target.y = clamp((e.clientY - cy) / Math.max(rect.height * 0.72, 320), -1, 1);
		}
		function onPointerLeave() {
			target.x = 0;
			target.y = 0;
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

		function render(now) {
			window.requestAnimationFrame(render);
			if (!frameVisible || doc.hidden || !uniforms.uTex.value) {
				lastTime = now;
				return;
			}
			var dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
			lastTime = now;
			var t = now * 0.001;
			current.x += (target.x - current.x) * Math.min(1, dt * 5.2);
			current.y += (target.y - current.y) * Math.min(1, dt * 5.2);
			var sy = clamp((window.pageYOffset || 0) / Math.max(1, window.innerHeight * 1.15), 0, 1);
			current.scroll += (sy - current.scroll) * Math.min(1, dt * 5);
			current.hover += (Math.min(1, Math.hypot(target.x, target.y)) - current.hover) * Math.min(1, dt * 5);

			rootGroup.rotation.y = current.x * 0.25 + current.scroll * 0.13;
			rootGroup.rotation.x = -current.y * 0.17 - current.scroll * 0.045;
			rootGroup.rotation.z = current.x * -0.035;
			rootGroup.position.y = Math.sin(t * 0.7) * 0.018 - current.scroll * 0.1;
			rootGroup.position.x = current.x * 0.015;

			uniforms.uTime.value = t;
			uniforms.uPointer.value.set(current.x, current.y);
			uniforms.uHover.value = current.hover;
			renderer.render(scene, camera);
		}
		window.requestAnimationFrame(render);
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

	function initPaletteEditor() {
		if (!data.canEditPalette || !data.palette || !data.paletteDefaults) {
			return;
		}
		var defaults = clonePalette(data.paletteDefaults);
		var labels = data.paletteLabels || {};
		var typoDefaults = clonePalette(data.typographyDefaults || {});
		var typoLabels = data.typographyLabels || {};
		var fontOptions = data.fontOptions || {};
		var state = clonePalette(data.palette);
		var typo = clonePalette(data.typography || typoDefaults);
		var presets = Array.isArray(data.palettePresets) ? data.palettePresets.slice() : [];
		var hsl = {};
		var busy = false;
		var presetBusy = false;

		function normalizePalette(palette) {
			var out = {};
			Object.keys(defaults).forEach(function (key) {
				out[key] = palette && typeof palette[key] === 'string' ? palette[key] : defaults[key];
			});
			return out;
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

		var fontRowsHTML = Object.keys(typoDefaults).map(function (key) {
			var opts = Object.keys(fontOptions).map(function (fontName) {
				return '<option value="' + escapeHtml(fontName) + '">' + escapeHtml((fontOptions[fontName] && fontOptions[fontName].label) || fontName) + '</option>';
			}).join('');
			return '<div class="fdnp-dev-font-row">' +
				'<label for="fdnp-font-' + key + '">' + escapeHtml(typoLabels[key] || key) + '</label>' +
				'<select id="fdnp-font-' + key + '" class="fdnp-dev-font-select" data-font="' + key + '">' + opts + '</select>' +
			'</div>';
		}).join('');

		panel.innerHTML =
			'<div class="fdnp-dev-panel__head">' +
				'<p class="fdnp-dev-panel__title">Réglages FDNP — palette &amp; typographie</p>' +
				'<button type="button" class="fdnp-dev-close" aria-label="Fermer">×</button>' +
			'</div>' +
			'<div class="fdnp-dev-panel__body">' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Presets de couleurs</p>' +
					'<p class="fdnp-dev-section__desc">Enregistrez la palette affichée dans les curseurs pour la réappliquer plus tard.</p>' +
					'<div class="fdnp-dev-preset-form">' +
						'<input type="text" class="fdnp-dev-preset-name" placeholder="Nom du preset (ex. Automne)" maxlength="60" aria-label="Nom du preset">' +
						'<button type="button" class="fdnp-dev-btn fdnp-dev-btn--small" data-preset-save>Enregistrer le preset</button>' +
					'</div>' +
					'<ul class="fdnp-dev-preset-list" data-preset-list></ul>' +
				'</div>' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Couleurs</p>' +
					'<p class="fdnp-dev-section__desc">Curseurs en pourcentage ou saisie directe du pourcentage / code hexadécimal.</p>' +
					rowsHTML +
				'</div>' +
				'<div class="fdnp-dev-section">' +
					'<p class="fdnp-dev-section__title">Typographie par élément</p>' +
					'<p class="fdnp-dev-section__desc">Chaque famille d’éléments peut utiliser sa propre police.</p>' +
					fontRowsHTML +
				'</div>' +
			'</div>' +
			'<div class="fdnp-dev-panel__foot">' +
				'<p class="fdnp-dev-status" role="status" aria-live="polite">Réglez les curseurs puis enregistrez.</p>' +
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

		function applyTypographyToRoot(typography) {
			var style = root.style;
			Object.keys(typography || {}).forEach(function (key) {
				var opt = fontOptions[typography[key]];
				if (opt && opt.stack) {
					style.setProperty('--font-' + key, opt.stack);
				}
			});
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
			var hexInput = row.querySelector('[data-hexinput]');
			if (hexInput && doc.activeElement !== hexInput) {
				hexInput.value = state[key].toUpperCase();
			}
			row.querySelectorAll('input[type="range"]').forEach(function (input) {
				var ch = input.getAttribute('data-channel');
				input.value = sliderPct(ch, hsl[key]);
			});
			row.querySelectorAll('.fdnp-dev-num').forEach(function (input) {
				var ch = input.getAttribute('data-num');
				if (doc.activeElement !== input) {
					input.value = sliderPct(ch, hsl[key]);
				}
			});
		}

		function syncUIFromState() {
			state = normalizePalette(state);
			Object.keys(defaults).forEach(function (key) {
				var rgb = hexToRgb(state[key]);
				hsl[key] = rgbToHsl(rgb[0], rgb[1], rgb[2]);
				setRowUI(key);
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
			setStatus('Modifications non enregistrées.', '');
		}

		function renderFontsUI() {
			Object.keys(typoDefaults).forEach(function (key) {
				var select = panel.querySelector('.fdnp-dev-font-select[data-font="' + key + '"]');
				if (!select) {
					return;
				}
				var value = typo[key] || typoDefaults[key];
				if (!fontOptions[value]) {
					value = typoDefaults[key];
				}
				select.value = value;
			});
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
					typo = clonePalette(result.typography);
				}
				if (Array.isArray(result.presets)) {
					presets = result.presets;
				}
				syncUIFromState();
				applyToRoot(state);
				applyTypographyToRoot(typo);
				renderFontsUI();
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

		// Curseurs et champs numériques (pourcentages).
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
				var key = rowHex.getAttribute('data-key');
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
					hsl[key] = rgbToHsl(rgb[0], rgb[1], rgb[2]);
					state[key] = hex;
					target.value = hex.toUpperCase();
					setRowUI(key);
					applyToRoot(state);
					setStatus('Modifications non enregistrées.', '');
				} else {
					target.value = state[key].toUpperCase();
					setStatus('Code hexadécimal invalide.', 'error');
				}
				return;
			}
			if (target.classList.contains('fdnp-dev-font-select')) {
				var fkey = target.getAttribute('data-font');
				typo[fkey] = target.value;
				applyTypographyToRoot(typo);
				setStatus('Modifications non enregistrées.', '');
				return;
			}
		});
		panel.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target && (e.target.classList.contains('fdnp-dev-num') || e.target.classList.contains('fdnp-dev-hex') || e.target.classList.contains('fdnp-dev-preset-name'))) {
				e.preventDefault();
				e.target.blur();
			}
		});

		// Presets.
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
				palette: JSON.stringify(state)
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
					state = normalizePalette(found.palette || {});
					syncUIFromState();
					applyToRoot(state);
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
			state = clonePalette(defaults);
			typo = clonePalette(typoDefaults);
			syncUIFromState();
			applyToRoot(state);
			applyTypographyToRoot(typo);
			renderFontsUI();
			postPalette(true);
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

		syncUIFromState();
		renderFontsUI();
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
