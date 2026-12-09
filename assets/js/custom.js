/** Escapes text before it is placed inside HTML. Shared with product-popups.js. */
function escapeHtml(value) {
	return String(value == null ? '' : value)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;')
		.replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', function () {
	var overlay   = document.getElementById('zs-search-overlay');
	var input     = document.getElementById('zs-search-input');
	var resultsEl = document.getElementById('zs-search-results');
	var labelEl   = document.getElementById('zs-search-label');
	var viewAllWrap = document.getElementById('zs-search-viewall');
	var viewAllLink = document.getElementById('zs-search-viewall-link');
	var form      = document.getElementById('zs-search-form');

	if (!overlay) return;

	var lastTrigger = null;

	function openSearch(trigger) {
		lastTrigger = trigger || null;
		overlay.classList.add('search-visible');
		document.body.classList.add('zs-search-open');
		setTimeout(function () { input.focus(); }, 150);
		fetchResults('');
	}

	function closeSearch() {
		if (!overlay.classList.contains('search-visible')) return;
		overlay.classList.remove('search-visible');
		document.body.classList.remove('zs-search-open');
		// Return keyboard focus to the icon that opened the panel
		if (lastTrigger && typeof lastTrigger.focus === 'function') lastTrigger.focus();
	}

	['zs-search-toggle', 'zs-search-toggle-desktop'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) {
			el.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				openSearch(el);
			});
			// Keyboard: Enter or Space opens the panel (the icon is a div with role="button")
			el.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					openSearch(el);
				}
			});
		}
	});

	var closeBtn = document.getElementById('zs-search-close');
	if (closeBtn) closeBtn.addEventListener('click', function (e) { e.preventDefault(); closeSearch(); });

	var closeBg = overlay.querySelector('.zs-search-backdrop');
	if (closeBg) closeBg.addEventListener('click', closeSearch);

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') closeSearch();
	});

	function renderResults(data) {
		resultsEl.innerHTML = '';
		labelEl.textContent = data.query ? (data.mode === 'rated' ? 'Top Rated Matches' : 'Latest Matches') : 'Top Picks';

		if (!data.items.length) {
			resultsEl.innerHTML = '<li style="color:var(--zs-muted);padding:8px 0;">No products found.</li>';
			viewAllWrap.style.display = 'none';
			return;
		}

		data.items.forEach(function (item) {
			var li = document.createElement('li');
			li.style.display = 'flex';
			li.style.alignItems = 'center';
			li.style.gap = '12px';
			li.style.padding = '8px 0';
			li.style.borderBottom = '1px solid var(--zs-line)';
			li.innerHTML =
				'<a href="' + escapeHtml(item.url) + '" style="display:flex;align-items:center;gap:12px;width:100%;color:var(--zs-ink);">' +
					'<img src="' + escapeHtml(item.image) + '" alt="" style="width:50px;height:50px;object-fit:cover;border-radius:3px;flex-shrink:0;">' +
					'<span style="flex:1;">' +
						'<span style="display:block;font-weight:500;font-size:13px;">' + escapeHtml(item.name) + '</span>' +
						'<span style="display:block;font-size:12px;color:var(--zs-accent-text);">' + escapeHtml(item.price) + '</span>' +
					'</span>' +
				'</a>';
			resultsEl.appendChild(li);
		});

		if (data.query) {
			viewAllWrap.style.display = 'block';
			viewAllLink.href = 'shop?search=' + encodeURIComponent(data.query);
		} else {
			viewAllWrap.style.display = 'none';
		}
	}

	function fetchResults(q) {
		fetch('actions/search?q=' + encodeURIComponent(q))
			.then(function (r) { return r.json(); })
			.then(renderResults)
			.catch(function () { /* fail silently */ });
	}

	var debounceTimer;
	if (input) {
		input.addEventListener('input', function () {
			clearTimeout(debounceTimer);
			var q = input.value.trim();
			debounceTimer = setTimeout(function () { fetchResults(q); }, 300);
		});
	}

	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var q = input.value.trim();
			window.location.href = 'shop?search=' + encodeURIComponent(q);
		});
	}
});
