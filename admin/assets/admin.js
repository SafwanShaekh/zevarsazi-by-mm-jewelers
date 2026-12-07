/**
 * ZevarSazi admin panel behaviour.
 *
 * Sidebar (same breakpoints as the Velzon layout):
 *   > 1025px   full sidebar; the hamburger collapses it to icons (choice remembered)
 *   768-1025px icons only; the hamburger expands it over the content
 *   <= 767px   hidden; the hamburger slides it in, overlay / Esc closes it
 */
(function () {
	'use strict';

	var html = document.documentElement;
	var body = document.body;
	var hamburger = document.getElementById('topnav-hamburger-icon');
	var overlay = document.getElementById('vertical-overlay');
	var STORAGE_KEY = 'zs-admin-sidebar';

	function getMode() {
		var w = window.innerWidth;
		if (w <= 767) return 'mobile';
		if (w <= 1025) return 'tablet';
		return 'desktop';
	}

	function readStored() {
		try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
	}

	function writeStored(value) {
		try { localStorage.setItem(STORAGE_KEY, value); } catch (e) { /* private mode etc. */ }
	}

	function setSize(size) {
		html.setAttribute('data-sidebar-size', size);
	}

	function isOpen() {
		if (getMode() === 'mobile') return body.classList.contains('vertical-sidebar-enable');
		return html.getAttribute('data-sidebar-size') === 'lg';
	}

	function syncHamburger() {
		if (!hamburger) return;
		var open = isOpen();
		hamburger.classList.toggle('open', open);
		hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	// Put the sidebar into the default state for the current screen width.
	function applyMode() {
		var mode = getMode();
		if (mode === 'desktop') setSize(readStored() === 'sm' ? 'sm' : 'lg');
		else if (mode === 'tablet') setSize('sm');
		else setSize('lg');
		body.classList.remove('vertical-sidebar-enable');
		syncHamburger();
	}

	function closeOverlayMenu() {
		var mode = getMode();
		if (mode === 'mobile') body.classList.remove('vertical-sidebar-enable');
		else if (mode === 'tablet') setSize('sm');
		syncHamburger();
	}

	if (hamburger) {
		hamburger.addEventListener('click', function () {
			var mode = getMode();
			if (mode === 'mobile') {
				body.classList.toggle('vertical-sidebar-enable');
			} else {
				var next = html.getAttribute('data-sidebar-size') === 'lg' ? 'sm' : 'lg';
				setSize(next);
				if (mode === 'desktop') writeStored(next);
			}
			syncHamburger();
		});
	}

	if (overlay) overlay.addEventListener('click', closeOverlayMenu);

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && getMode() !== 'desktop' && isOpen()) closeOverlayMenu();
	});

	var lastMode = getMode();
	window.addEventListener('resize', function () {
		var mode = getMode();
		if (mode !== lastMode) {
			lastMode = mode;
			applyMode();
		}
	});

	syncHamburger();

	// ---------- Confirmation dialog for destructive forms ----------
	// <form data-confirm="Delete this product permanently?"> shows a modal;
	// the form is only submitted after "Yes, continue".
	var modalEl = document.getElementById('zsConfirmModal');
	var pendingForm = null;

	function submitForm(form) {
		form.setAttribute('data-confirmed', '1');
		HTMLFormElement.prototype.submit.call(form);
	}

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form.matches || !form.matches('form[data-confirm]')) return;
		if (form.getAttribute('data-confirmed') === '1') return;
		e.preventDefault();

		var message = form.getAttribute('data-confirm');
		if (!modalEl || !window.bootstrap) {
			if (window.confirm(message)) submitForm(form);
			return;
		}
		pendingForm = form;
		modalEl.querySelector('[data-confirm-message]').textContent = message;
		window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
	}, true);

	if (modalEl) {
		modalEl.querySelector('[data-confirm-accept]').addEventListener('click', function () {
			var form = pendingForm;
			pendingForm = null;
			if (window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
			if (form) submitForm(form);
		});
		modalEl.addEventListener('hidden.bs.modal', function () { pendingForm = null; });
	}

	// ---------- Switches that save immediately ----------
	// <input type="checkbox" data-autosubmit> inside its own small POST form.
	document.addEventListener('change', function (e) {
		var el = e.target;
		if (el.matches && el.matches('[data-autosubmit]') && el.form) {
			el.disabled = true; // prevent double toggles while the page reloads
			// A disabled checkbox isn't sent, but these forms only carry hidden fields.
			HTMLFormElement.prototype.submit.call(el.form);
		}
	});

	// ---------- Show / hide password ----------
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-password-toggle]') : null;
		if (!btn) return;
		var input = document.getElementById(btn.getAttribute('data-password-toggle'));
		if (!input) return;
		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
		var icon = btn.querySelector('i');
		if (icon) icon.className = show ? 'ri-eye-off-line' : 'ri-eye-line';
	});

	// ---------- Tooltips ----------
	if (window.bootstrap) {
		Array.prototype.forEach.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'), function (el) {
			window.bootstrap.Tooltip.getOrCreateInstance(el);
		});
	}
})();
