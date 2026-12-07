/**
 * Compare + Quick View popups (markup: includes/product-popups.php).
 *
 * Runs inside jQuery's ready handler, which fires AFTER the template's
 * app.js ready handler. That lets us remove the template's own click
 * handlers first: they re-open the popup after a 1s delay (even if the user
 * already closed it) and fake an "added to cart" message.
 */
jQuery(function ($) {
	$('.btn-compare .product-btn, .product-quickview .quickview-button, .btn-add-to-cart a').off('click');

	var $compare = $('.custom-template-compare');
	var $quickview = $('.custom-template-quickview');
	if (!$compare.length || !$quickview.length) return;

	function readProduct(el) {
		try {
			return JSON.parse(el.getAttribute('data-product'));
		} catch (err) {
			return null;
		}
	}

	function byId(id) {
		return document.getElementById(id);
	}

	function reviewsHtml(count) {
		return '(' + escapeHtml(count) + '<span> review' + (count == 1 ? '' : 's') + '</span>)';
	}

	// ---------------- Compare ----------------
	var searchInput = byId('compare-search-input');
	var searchResults = byId('compare-search-results');
	var searchWrapper = searchInput.parentElement;
	var selectedName = byId('comp-selected-name-2');
	var searchTimer;

	function fillCompareColumn(col, p) {
		byId('comp-name-' + col).textContent = p.name;
		byId('comp-name-' + col).href = p.url;
		byId('comp-img-' + col).src = p.image;
		byId('comp-img-' + col).style.opacity = '1';
		byId('comp-price-' + col).textContent = p.price;
		byId('comp-desc-' + col).textContent = p.desc;
		byId('comp-desc-' + col).style.color = 'var(--zs-ink)';
		byId('comp-sku-' + col).textContent = p.sku || 'N/A';
		byId('comp-rating-' + col).className = 'star ' + (p.rating_class || 'star-0');
		byId('comp-reviews-' + col).innerHTML = reviewsHtml(p.review_count || 0);
		byId('comp-order-' + col).href = p.url;
		byId('comp-order-' + col).style.display = 'inline-block';
	}

	function resetCompareColumn2() {
		searchWrapper.style.display = 'block';
		selectedName.style.display = 'none';
		searchInput.value = '';
		searchResults.style.display = 'none';
		byId('comp-img-2').src = 'media/product/placeholder.svg';
		byId('comp-img-2').style.opacity = '0.3';
		byId('comp-price-2').textContent = '';
		byId('comp-desc-2').textContent = 'Search a product above to compare.';
		byId('comp-desc-2').style.color = 'var(--zs-muted)';
		byId('comp-sku-2').textContent = '-';
		byId('comp-rating-2').className = 'star star-0';
		byId('comp-reviews-2').innerHTML = '';
		byId('comp-order-2').style.display = 'none';
	}

	// Delegated, so it also works on carousel slides cloned by slick.
	$(document).on('click', '.custom-compare-trigger', function (e) {
		e.preventDefault();
		var p = readProduct(this);
		if (!p) return;
		fillCompareColumn(1, p);
		resetCompareColumn2();
		$compare.addClass('active');
	});

	$('#custom-compare-close').on('click', function (e) {
		e.preventDefault();
		$compare.removeClass('active');
	});

	$('#comp-reset-2').on('click', function (e) {
		e.preventDefault();
		resetCompareColumn2();
	});

	searchInput.addEventListener('input', function () {
		clearTimeout(searchTimer);
		var q = this.value.trim();
		if (!q) {
			searchResults.style.display = 'none';
			return;
		}
		searchTimer = setTimeout(function () {
			fetch('actions/search?q=' + encodeURIComponent(q))
				.then(function (r) { return r.json(); })
				.then(function (data) {
					searchResults.innerHTML = '';
					if (!data.items || !data.items.length) {
						searchResults.innerHTML = '<li>No matches found</li>';
					} else {
						data.items.forEach(function (item) {
							var li = document.createElement('li');
							li.innerHTML = '<img src="' + escapeHtml(item.image) + '" alt=""> <span>' + escapeHtml(item.name) + '</span>';
							li.addEventListener('click', function () {
								fillCompareColumn(2, item);
								searchWrapper.style.display = 'none';
								selectedName.style.display = 'block';
								searchResults.style.display = 'none';
							});
							searchResults.appendChild(li);
						});
					}
					searchResults.style.display = 'block';
				})
				.catch(function () { searchResults.style.display = 'none'; });
		}, 300);
	});

	// ---------------- Quick View ----------------
	var $slider = $('#qv-image-additional');

	$(document).on('click', '.custom-quickview-trigger', function (e) {
		e.preventDefault();
		var p = readProduct(this);
		if (!p) return;

		byId('qv-name').textContent = p.name;
		byId('qv-price').textContent = p.price;
		byId('qv-desc').textContent = p.desc;
		byId('qv-order-btn').href = p.whatsapp;
		byId('qv-review-link').href = p.url + '#reviews';
		byId('qv-rating').className = 'star ' + (p.rating_class || 'star-0');
		byId('qv-review-count').textContent = p.review_count;

		if ($slider.hasClass('slick-initialized')) $slider.slick('unslick');

		var images = (p.images && p.images.length) ? p.images : [p.image];
		$slider.html(images.map(function (img) {
			return '<div class="img-thumbnail"><a href="' + escapeHtml(img) + '" class="image-scroll">' +
				'<img width="900" height="900" src="' + escapeHtml(img) + '" alt=""></a></div>';
		}).join(''));

		$quickview.addClass('active');

		// Slick needs the popup to be visible to measure slide widths.
		setTimeout(function () {
			$slider.slick({
				dots: images.length > 1,
				arrows: images.length > 1,
				infinite: true,
				speed: 500,
				slidesToShow: 1,
				slidesToScroll: 1,
				prevArrow: '<i class="slick-arrow fa fa-angle-left"></i>',
				nextArrow: '<i class="slick-arrow fa fa-angle-right"></i>'
			});
		}, 100);
	});

	$('#custom-quickview-close').on('click', function (e) {
		e.preventDefault();
		$quickview.removeClass('active');
	});
});
