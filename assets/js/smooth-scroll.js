/**
 * ZevarSazi - smooth (inertia) scrolling with Lenis (libs/lenis, MIT).
 *
 * - Mouse wheel and trackpad scrolling glide instead of jumping.
 *   Touch devices keep their native scrolling, which is already smooth.
 * - Visitors who ask for reduced motion (an OS setting) get normal scrolling.
 * - Panels that scroll on their own (search, quick view, compare, mobile menu,
 *   dropdowns, image zoom) are left alone, and the page stops scrolling
 *   while one of the popups is open.
 * - "Back to top" and same-page links (e.g. ./#testimonials) glide too.
 *
 * Tuning: raise LERP (e.g. 0.16) for snappier scrolling, lower it (0.09) for floatier;
 * raise WHEEL_MULTIPLIER to travel further per wheel notch.
 */
(function () {
	'use strict';

	var LERP = 0.13;
	var WHEEL_MULTIPLIER = 1.25; // distance per mouse-wheel notch (1 = browser default)

	if (typeof window.Lenis !== 'function') return;
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

	// Elements that keep native scrolling (Lenis ignores wheel events inside them)
	var NATIVE_SCROLL = [
		'[data-lenis-prevent]',
		'.search-overlay',
		'.compare-popup',
		'.quickview-popup',
		'.mm-menu',
		'.select2-container',
		'.zoomContainer'
	].join(',');

	var lenis = new window.Lenis({
		lerp: LERP,
		smoothWheel: true,
		wheelMultiplier: WHEEL_MULTIPLIER,
		autoRaf: true,
		prevent: function (node) {
			return !!(node && node.closest && node.closest(NATIVE_SCROLL));
		}
	});
	window.zsLenis = lenis;

	// ---- Pause page scrolling while a popup / menu is open ----
	function popupOpen() {
		return !!document.querySelector(
			'.search-overlay.search-visible, .compare-popup.active, .quickview-popup.active'
		) || document.documentElement.classList.contains('mm-wrapper_opened');
	}

	var paused = false;
	function syncPause() {
		var open = popupOpen();
		if (open && !paused) { lenis.stop(); paused = true; }
		else if (!open && paused) { lenis.start(); paused = false; }
	}

	var watched = [document.documentElement].concat(
		Array.prototype.slice.call(document.querySelectorAll('.search-overlay, .compare-popup, .quickview-popup'))
	);
	var observer = new MutationObserver(syncPause);
	watched.forEach(function (el) {
		observer.observe(el, { attributes: true, attributeFilter: ['class'] });
	});

	// ---- Back to top ----
	// Capture phase, so it runs before the theme's own jump-to-top handler.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.back-top');
		if (!btn) return;
		e.preventDefault();
		e.stopPropagation();
		lenis.scrollTo(0, { duration: 1 });
	}, true);

	// ---- Same-page anchor links (e.g. "./#testimonials" on the homepage) ----
	function headerOffset() {
		var header = document.querySelector('.site-header');
		return header ? Math.min(header.offsetHeight, 140) : 0;
	}

	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
		var link = e.target.closest && e.target.closest('a[href*="#"]');
		if (!link || link.hasAttribute('data-toggle') || link.hasAttribute('data-bs-toggle')) return;
		if (link.target && link.target !== '_self') return;

		var url;
		try { url = new URL(link.href, window.location.href); } catch (err) { return; }
		if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;
		if (url.hash.length < 2) return;

		var target;
		try { target = document.querySelector(decodeURIComponent(url.hash)); } catch (err) { return; }
		if (!target) return;

		e.preventDefault();
		lenis.scrollTo(target, { offset: -headerOffset(), duration: 1 });
		if (window.history && history.pushState) history.pushState(null, '', url.hash);
	});

	// Opening a page with a #hash: land on the section, allowing for the header
	if (window.location.hash.length > 1) {
		window.addEventListener('load', function () {
			var target;
			try { target = document.querySelector(decodeURIComponent(window.location.hash)); } catch (err) { return; }
			if (target) lenis.scrollTo(target, { offset: -headerOffset(), immediate: true });
		});
	}
})();
