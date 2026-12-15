/**
 * FDNP — interactions, GSAP, Rolly, Splide.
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
	var chronoState = null;
	var chronoEl = null;
	var veilBusy = false;

	function clamp(value, min, max) {
		return Math.min(max, Math.max(min, value));
	}

	/* --------------------------------------------------------------
	   Split de texte en caractères (sequenced reveal)
	   -------------------------------------------------------------- */
	function splitChars(el) {
		if (!el || el.dataset.splitDone === '1') {
			return [];
		}
		var chars = [];

		function walk(node) {
			Array.prototype.slice.call(node.childNodes).forEach(function (child) {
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
		var splits = Array.prototype.slice.call(doc.querySelectorAll('[data-split="chars"]'));
		splits.forEach(function (el) {
			var chars = splitChars(el);
			if (!chars.length || !hasGSAP || reduceMotion) {
				return;
			}
			gsap.set(chars, { opacity: 0, y: 36 });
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
		var play = function () {
			gsap.to(chars, {
				opacity: 1,
				y: 0,
				duration: 1.05,
				ease: 'power3.out',
				stagger: 0.016,
				delay: delay || 0,
				overwrite: 'auto'
			});
		};
		if (immediate) {
			play();
			return;
		}
		var io = new IntersectionObserver(function (entries, observer) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					play();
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
		var items = Array.prototype.slice.call(doc.querySelectorAll('[data-reveal]'));
		if (!items.length) {
			return;
		}
		gsap.set(items, { opacity: 0, y: 34 });
		var io = new IntersectionObserver(function (entries) {
			var visible = entries.filter(function (entry) { return entry.isIntersecting; });
			if (!visible.length) {
				return;
			}
			visible.forEach(function (entry, index) {
				gsap.to(entry.target, {
					opacity: 1,
					y: 0,
					duration: 1.15,
					ease: 'power3.out',
					delay: Math.min(index * 0.07, 0.35),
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
		var counters = Array.prototype.slice.call(doc.querySelectorAll('[data-count]'));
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
					duration: 1.8,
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
	   Voile de page + transitions douces
	   -------------------------------------------------------------- */
	function initVeil() {
		var veil = doc.querySelector('.page-veil');
		if (!veil) {
			return;
		}
		if (hasGSAP && !reduceMotion) {
			gsap.set(veil, { transformOrigin: 'right center', scaleX: 1, opacity: 1 });
			gsap.to(veil, {
				scaleX: 0,
				duration: 1.05,
				ease: 'power4.inOut',
				delay: 0.08,
				onComplete: function () {
					gsap.set(veil, { opacity: 0, transformOrigin: 'left center' });
				}
			});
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
			gsap.set(veil, { transformOrigin: 'left center', opacity: 1, scaleX: 0 });
			gsap.to(veil, {
				scaleX: 1,
				duration: 0.72,
				ease: 'power3.inOut',
				onComplete: function () {
					window.location.href = link.href;
				}
			});
		});
		window.addEventListener('pageshow', function () {
			veilBusy = false;
		});
	}

	/* --------------------------------------------------------------
	   Ancres (compatibles Rolly)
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
			var toggle = doc.querySelector('.menu-toggle');
			if (link.closest('.site-menu') && typeof window.fdnpCloseMenu === 'function') {
				window.fdnpCloseMenu(function () { scrollToTarget(target); });
			} else {
				scrollToTarget(target);
			}
			if (toggle && link.closest('.site-menu')) {
				/* fermeture gérée par fdnpCloseMenu */
			}
		});
	}

	function scrollToTarget(target) {
		if (rollyInstance && typeof rollyInstance.scrollTo === 'function') {
			try {
				rollyInstance.scrollTo(target, { offset: -20 });
				return;
			} catch (err) {}
		}
		var top = target.getBoundingClientRect().top + window.pageYOffset - 104;
		window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
	}

	/* --------------------------------------------------------------
	   Menu plein écran (timeline GSAP)
	   -------------------------------------------------------------- */
	function initMenu() {
		var menu = doc.getElementById('site-menu');
		var toggle = doc.querySelector('.menu-toggle');
		var head = doc.getElementById('site-head');
		if (!menu || !toggle) {
			return;
		}
		var bg = menu.querySelector('.site-menu__bg');
		var items = Array.prototype.slice.call(menu.querySelectorAll('.site-menu__item'));
		var aside = Array.prototype.slice.call(menu.querySelectorAll('.site-menu__aside > *'));
		var eyebrow = menu.querySelector('.site-menu__eyebrow');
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
				return;
			}
			if (tl) {
				tl.kill();
			}
			tl = gsap.timeline({ defaults: { ease: 'power3.inOut' } });
			gsap.set(items, { yPercent: 110, opacity: 0 });
			gsap.set([eyebrow].concat(aside), { y: 34, opacity: 0 });
			tl.fromTo(bg, { clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0 0 0% 0)', duration: 1.05, ease: 'power4.inOut' }, 0)
				.to(items, { yPercent: 0, opacity: 1, duration: 1.05, ease: 'power4.out', stagger: 0.075 }, 0.28)
				.to(eyebrow, { y: 0, opacity: 1, duration: 0.9, ease: 'power3.out' }, 0.35)
				.to(aside, { y: 0, opacity: 1, duration: 1, ease: 'power3.out', stagger: 0.09 }, 0.48);
			var first = menu.querySelector('.site-menu__link');
			if (first) {
				window.setTimeout(function () { first.focus({ preventScroll: true }); }, 420);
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
				finish();
				return;
			}
			if (tl) {
				tl.kill();
			}
			menu.classList.remove('is-open');
			tl = gsap.timeline({ defaults: { ease: 'power3.inOut' }, onComplete: finish });
			tl.to(aside, { y: 22, opacity: 0, duration: 0.45, stagger: 0.035 }, 0)
				.to(items, { yPercent: -70, opacity: 0, duration: 0.52, stagger: 0.045 }, 0)
				.to(bg, { clipPath: 'inset(0 0 100% 0)', duration: 0.85, ease: 'power4.inOut' }, 0.22);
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
			var focusables = Array.prototype.slice.call(menu.querySelectorAll('a[href], button, input')).filter(function (el) { return el.offsetParent !== null; });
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
	   Barre de défilement personnalisée + effets liés au scroll
	   -------------------------------------------------------------- */
	function initScrollUI() {
		var bar = doc.querySelector('.fdnp-scrollbar');
		var thumb = doc.querySelector('.fdnp-scrollbar__thumb');
		var head = doc.getElementById('site-head');
		var readBar = doc.querySelector('[data-reading-bar]');
		var ticking = false;

		function update(current, max) {
			current = Math.max(0, current);
			max = Math.max(1, max);
			var progress = clamp(current / max, 0, 1);
			if (thumb) {
				var vh = window.innerHeight;
				var trackH = bar ? bar.clientHeight : vh;
				var thumbH = clamp((vh / (max + vh)) * trackH, 74, trackH * 0.42);
				thumb.style.height = thumbH + 'px';
				thumb.style.transform = 'translate3d(0,' + (progress * (trackH - thumbH)).toFixed(2) + 'px,0)';
			}
			if (head) {
				head.classList.toggle('is-scrolled', current > 14);
			}
			if (readBar) {
				var article = doc.querySelector('.letter-single');
				if (article) {
					var rect = article.getBoundingClientRect();
					var total = Math.max(1, article.offsetHeight - window.innerHeight);
					readBar.style.transform = 'scaleX(' + clamp((-rect.top) / total, 0, 1).toFixed(4) + ')';
				}
			}
			updateChrono();
		}

		function updateNative() {
			var max = Math.max(1, root.scrollHeight - window.innerHeight);
			update(window.pageYOffset || root.scrollTop || 0, max);
		}

		window.fdnpRollyChange = update;

		if (rollyInstance) {
			update(0, Math.max(1, scrollMax));
		} else {
			window.addEventListener('scroll', function () {
				if (!ticking) {
					ticking = true;
					window.requestAnimationFrame(function () {
						updateNative();
						ticking = false;
					});
				}
			}, { passive: true });
			window.addEventListener('resize', updateNative);
			updateNative();
		}
	}

	/* --------------------------------------------------------------
	   Rolly (page d'accueil, bureau)
	   -------------------------------------------------------------- */
	function initRolly() {
		if (!isFront || !window.rolly || reduceMotion) {
			return false;
		}
		if (!window.matchMedia('(min-width: 1000px)').matches) {
			return false;
		}
		var view = doc.querySelector('.fdnp-rolly-app');
		if (!view) {
			return false;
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
					rollyCurrent = 0;
					scrollMax = Math.max(1, state.bounding);
					if (window.fdnpRollyChange) {
						window.fdnpRollyChange(0, scrollMax);
					}
				}
			});
			rollyInstance.init();
			return true;
		} catch (err) {
			rollyInstance = null;
			return false;
		}
	}

	/* --------------------------------------------------------------
	   Chronologie scrollytelling (À propos)
	   -------------------------------------------------------------- */
	function initChrono() {
		chronoEl = doc.querySelector('[data-chrono]');
		if (!chronoEl) {
			return;
		}
		var steps = Array.prototype.slice.call(chronoEl.querySelectorAll('.chrono__step'));
		var marks = Array.prototype.slice.call(chronoEl.querySelectorAll('.chrono__mark'));
		var yearEl = chronoEl.querySelector('[data-chrono-year]');
		var currentEl = chronoEl.querySelector('[data-chrono-current]');
		var barEl = chronoEl.querySelector('[data-chrono-bar]');
		if (!steps.length) {
			return;
		}
		chronoState = { index: 0, steps: steps, marks: marks, yearEl: yearEl, currentEl: currentEl, barEl: barEl, count: steps.length };
		if (hasGSAP && !reduceMotion) {
			steps.forEach(function (step, i) {
				gsap.set(step, { opacity: i === 0 ? 1 : 0, y: i === 0 ? 0 : 60 });
			});
		}
		marks.forEach(function (mark) {
			mark.addEventListener('click', function () {
				var i = parseInt(mark.getAttribute('data-mark'), 10) || 0;
				var total = Math.max(1, chronoEl.offsetHeight - window.innerHeight);
				var top = chronoEl.getBoundingClientRect().top + window.pageYOffset + ((i + 0.15) / chronoState.count) * total;
				if (i === 0) {
					top = chronoEl.getBoundingClientRect().top + window.pageYOffset;
				}
				window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
			});
		});
		updateChrono();
	}

	function updateChrono() {
		if (!chronoEl || !chronoState) {
			return;
		}
		var rect = chronoEl.getBoundingClientRect();
		var total = Math.max(1, chronoEl.offsetHeight - window.innerHeight);
		var progress = clamp(-rect.top / total, 0, 1);
		var idx = Math.min(chronoState.count - 1, Math.floor(progress * chronoState.count * 0.9999));
		if (chronoState.barEl) {
			chronoState.barEl.style.transform = 'scaleX(' + progress.toFixed(4) + ')';
		}
		if (idx === chronoState.index && chronoState.initialized) {
			return;
		}
		var first = !chronoState.initialized;
		var prev = chronoState.index;
		chronoState.index = idx;
		chronoState.initialized = true;
		var steps = chronoState.steps;
		var active = steps[idx];

		if (hasGSAP && !reduceMotion) {
			if (!first) {
				gsap.to(steps[prev], { opacity: 0, y: -48, duration: 0.7, ease: 'power3.inOut', overwrite: 'auto' });
			}
			gsap.fromTo(active, { opacity: 0, y: first ? 34 : 58 }, { opacity: 1, y: 0, duration: 1.05, ease: 'power3.out', overwrite: 'auto' });
		} else {
			steps.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
		}
		if (chronoState.yearEl) {
			var newYear = (chronoState.marks[idx] && chronoState.marks[idx].querySelector('span')) ? chronoState.marks[idx].querySelector('span').textContent : '';
			if (chronoState.yearEl.textContent !== newYear) {
				if (hasGSAP && !reduceMotion && !first) {
					gsap.to(chronoState.yearEl, {
						opacity: 0,
						y: -34,
						duration: 0.32,
						ease: 'power2.in',
						overwrite: 'auto',
						onComplete: function () {
							chronoState.yearEl.textContent = newYear;
							gsap.fromTo(chronoState.yearEl, { opacity: 0, y: 42 }, { opacity: 1, y: 0, duration: 0.85, ease: 'power3.out' });
						}
					});
				} else {
					chronoState.yearEl.textContent = newYear;
				}
			}
		}
		chronoState.marks.forEach(function (mark, i) {
			mark.classList.toggle('is-active', i === idx);
		});
		if (chronoState.currentEl) {
			chronoState.currentEl.textContent = (idx + 1 < 10 ? '0' : '') + (idx + 1);
		}
	}

	/* --------------------------------------------------------------
	   Accordéons FAQ (ouverture / fermeture animées)
	   -------------------------------------------------------------- */
	function initAccordions() {
		var accs = Array.prototype.slice.call(doc.querySelectorAll('.acc'));
		if (!accs.length) {
			return;
		}
		accs.forEach(function (acc) {
			var btn = acc.querySelector('.acc__trigger');
			var panel = acc.querySelector('.acc__panel');
			if (!btn || !panel) {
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
				duration: 0.78,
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
				duration: 0.95,
				ease: 'power3.inOut',
				overwrite: 'auto',
				onComplete: function () {
					panel.style.height = 'auto';
				}
			});
		}

		accs.forEach(function (acc) {
			var btn = acc.querySelector('.acc__trigger');
			btn.addEventListener('click', function () {
				var group = acc.closest('.accordions');
				var currentlyOpen = acc.classList.contains('is-open');
				if (group) {
					Array.prototype.slice.call(group.querySelectorAll('.acc.is-open')).forEach(function (other) {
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
		var rows = Array.prototype.slice.call(doc.querySelectorAll('.letter-row'));
		var chapters = Array.prototype.slice.call(doc.querySelectorAll('.toc-chapter'));
		var parts = Array.prototype.slice.call(doc.querySelectorAll('.toc-part'));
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
	   Filtre des personnages (cartes entièrement cliquables / fondu)
	   -------------------------------------------------------------- */
	function initPersoFilter() {
		var buttons = Array.prototype.slice.call(doc.querySelectorAll('.filter-btn'));
		var groups = Array.prototype.slice.call(doc.querySelectorAll('.persos__group'));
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
							gsap.fromTo(g, { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 1, ease: 'power3.out', clearProps: 'transform' });
							gsap.fromTo(g.querySelectorAll('.perso-card'), { opacity: 0, y: 26 }, { opacity: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.045, clearProps: 'transform' });
						}
					});
					busy = false;
				};
				if (hide.length && hasGSAP && !reduceMotion) {
					gsap.to(hide, {
						opacity: 0,
						y: 18,
						duration: 0.45,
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
				speed: 1200,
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
				speed: 1100,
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
	   Petits éléments : copie de lien, marquee, boucles d'icônes
	   -------------------------------------------------------------- */
	function initUtilities() {
		Array.prototype.slice.call(doc.querySelectorAll('.js-copy-link')).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var label = btn.querySelector('.js-copy-label');
				var done = function () {
					if (!label) { return; }
					var original = label.getAttribute('data-original') || label.textContent;
					label.setAttribute('data-original', original);
					label.textContent = data.copyText || 'Lien copié';
					window.setTimeout(function () { label.textContent = original; }, 2200);
				};
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(window.location.href).then(done).catch(done);
				} else {
					done();
				}
			});
		});

		if (hasGSAP && !reduceMotion) {
			gsap.to('.scroll-cue__line i', { y: 44, repeat: -1, yoyo: true, duration: 1.35, ease: 'sine.inOut' });
			gsap.to('.site-foot__marquee-track', { xPercent: -50, repeat: -1, duration: 38, ease: 'none' });
			gsap.to('.brand__cross .cross', { opacity: 0.55, repeat: -1, yoyo: true, duration: 2.4, ease: 'sine.inOut', stagger: 0.2 });
		}
	}

	/* --------------------------------------------------------------
	   Démarrage
	   -------------------------------------------------------------- */
	function boot() {
		prepareSplits();
		initMenu();
		initVeil();
		initAnchors();
		initAccordions();
		initTocFilter();
		initPersoFilter();
		initChrono();
		initSpliders();
		initCounters();
		initUtilities();

		// Rolly d'abord : il détermine le mode de scroll.
		initRolly();
		initScrollUI();

		// Révélations : les titres découpés puis les blocs.
		if (hasGSAP && !reduceMotion) {
			var heroTitle = doc.querySelector('.hero__title');
			if (heroTitle) {
				animateSplit(heroTitle, 0.42, true);
			}
			Array.prototype.slice.call(doc.querySelectorAll('[data-split="chars"]')).forEach(function (el) {
				if (el === heroTitle) {
					return;
				}
				animateSplit(el, 0, false);
			});
			initReveals();
			// Les éléments du hero sont visibles d'emblée : on force leur apparition.
			var heroReveals = Array.prototype.slice.call(doc.querySelectorAll('.hero [data-reveal]'));
			if (heroReveals.length) {
				gsap.to(heroReveals, { opacity: 1, y: 0, duration: 1.2, ease: 'power3.out', stagger: 0.09, delay: 0.28, overwrite: 'auto' });
			}
		}
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', function () {
			// Laisse le temps aux polices de se poser avant de mesurer les scènes.
			window.setTimeout(boot, 60);
		});
	} else {
		window.setTimeout(boot, 60);
	}
})();
