/**
 * Buscador AJAX en Vivo de WooCommerce (Frontend) - WP Agency Toolkit
 */

jQuery(document).ready(function($) {
	var searchTimer = null;
	var currentAjaxRequest = null;
	var activeIndex = -1;

	// Manejar input de texto
	$(document).on('input', '.wpat-live-search-field', function() {
		var $field = $(this);
		var $wrap = $field.closest('.wpat-live-search-wrapper');
		var $dropdown = $wrap.find('.wpat-live-search-dropdown');
		var $spinner = $wrap.find('.wpat-live-search-spinner');
		var $clearBtn = $wrap.find('.wpat-live-search-clear');
		var term = $.trim($field.val());

		if (term.length > 0) {
			$clearBtn.show();
		} else {
			$clearBtn.hide();
		}

		clearTimeout(searchTimer);
		if (currentAjaxRequest && currentAjaxRequest.readyState !== 4) {
			currentAjaxRequest.abort();
		}
		activeIndex = -1;

		if (term.length < (wpatWooSearch.min_chars || 2)) {
			$dropdown.hide().empty();
			$spinner.hide();
			return;
		}

		$spinner.show();

		searchTimer = setTimeout(function() {
			currentAjaxRequest = $.ajax({
				url: wpatWooSearch.ajaxurl,
				type: 'GET',
				dataType: 'json',
				data: {
					action: 'wpat_frontend_product_search',
					nonce: wpatWooSearch.nonce,
					term: term
				},
				success: function(response) {
					$spinner.hide();
					if (response.success && response.data.results && response.data.results.length > 0) {
						var html = '';
						var targetAttr = wpatWooSearch.open_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

						$.each(response.data.results, function(i, item) {
							html += '<a href="' + item.url + '" class="wpat-live-search-item" role="option"' + targetAttr + '>';
							
							if (item.thumb) {
								html += '<div class="wpat-live-search-thumb-wrap"><img src="' + item.thumb + '" class="wpat-live-search-thumb" alt="' + item.title + '" /></div>';
							}

							html += '<div class="wpat-live-search-info">';
							html += '<div class="wpat-live-search-title">' + item.title + '</div>';
							
							if (item.rating_html) {
								html += item.rating_html;
							}

							if (item.excerpt) {
								html += '<div class="wpat-live-search-excerpt">' + item.excerpt + '</div>';
							}

							if (item.meta_text) {
								html += '<span class="wpat-live-search-meta">' + item.meta_text + '</span>';
							}
							html += '</div>';

							// Columna lateral de acciones / precio / badges
							var hasSideContent = item.price_html || item.stock_html || item.sale_badge || item.cart_btn;
							if (hasSideContent) {
								html += '<div class="wpat-live-search-actions-col">';
								
								if (item.sale_badge) {
									html += item.sale_badge;
								}
								
								if (item.price_html) {
									html += '<span class="wpat-live-search-price">' + item.price_html + '</span>';
								}

								if (item.stock_html) {
									html += item.stock_html;
								}

								if (item.cart_btn) {
									html += item.cart_btn;
								}

								html += '</div>';
							}

							html += '</a>';
						});

						if (wpatWooSearch.show_view_all && response.data.total > response.data.results.length) {
							html += '<a href="' + response.data.view_all_url + '" class="wpat-live-search-view-all"' + targetAttr + '>' + wpatWooSearch.view_all + ' (' + response.data.total + ') &rarr;</a>';
						}

						$dropdown.html(html).show();
					} else {
						$dropdown.html('<div class="wpat-live-search-no-results">' + (wpatWooSearch.no_results || 'No se encontraron productos coincidentes') + '</div>').show();
					}
				},
				error: function(xhr, status) {
					if (status === 'abort') {
						return;
					}
					$spinner.hide();
					$dropdown.html('<div class="wpat-live-search-no-results">Error en la búsqueda</div>').show();
				}
			});
		}, 300);
	});

	// Botón limpiar '✕'
	$(document).on('click', '.wpat-live-search-clear', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var $wrap = $btn.closest('.wpat-live-search-wrapper');
		var $field = $wrap.find('.wpat-live-search-field');
		var $dropdown = $wrap.find('.wpat-live-search-dropdown');
		var $spinner = $wrap.find('.wpat-live-search-spinner');

		clearTimeout(searchTimer);
		if (currentAjaxRequest && currentAjaxRequest.readyState !== 4) {
			currentAjaxRequest.abort();
		}

		$field.val('').focus();
		$btn.hide();
		$spinner.hide();
		$dropdown.hide().empty();
	});

	// Añadir al Carrito rápido vía AJAX
	$(document).on('click', '.wpat-live-search-btn-cart.ajax_add_to_cart', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var $btn = $(this);
		var productId = $btn.data('product_id');
		var quantity = $btn.data('quantity') || 1;

		if ($btn.hasClass('loading') || !productId) {
			return;
		}

		$btn.addClass('loading');

		$.ajax({
			url: wpatWooSearch.ajaxurl,
			type: 'POST',
			data: {
				action: 'woocommerce_add_to_cart',
				product_id: productId,
				quantity: quantity
			},
			success: function(response) {
				$btn.removeClass('loading').addClass('added');
				
				// Notificar fragmentos de WooCommerce
				if (typeof wc_cart_fragments_params !== 'undefined') {
					$(document.body).trigger('wc_fragment_refresh');
				}
				$(document.body).trigger('added_to_cart', [response ? response.fragments : null, response ? response.cart_hash : null, $btn]);

				setTimeout(function() {
					$btn.removeClass('added');
				}, 2000);
			},
			error: function() {
				$btn.removeClass('loading');
			}
		});
	});

	// Reabrir dropdown al hacer foco si ya hay texto
	$(document).on('focus', '.wpat-live-search-field', function() {
		var $field = $(this);
		var $wrap = $field.closest('.wpat-live-search-wrapper');
		var $dropdown = $wrap.find('.wpat-live-search-dropdown');
		var $clearBtn = $wrap.find('.wpat-live-search-clear');
		var val = $.trim($field.val());

		if (val.length > 0) {
			$clearBtn.show();
		}
		if ($dropdown.children().length > 0 && val.length >= (wpatWooSearch.min_chars || 2)) {
			$dropdown.show();
		}
	});

	// Navegación por Teclado (Flechas arriba/abajo + Enter + Escape)
	$(document).on('keydown', '.wpat-live-search-field', function(e) {
		var $field = $(this);
		var $wrap = $field.closest('.wpat-live-search-wrapper');
		var $dropdown = $wrap.find('.wpat-live-search-dropdown');
		var $items = $dropdown.find('.wpat-live-search-item');

		if (e.keyCode === 27) { // Escape
			$dropdown.hide();
			return;
		}

		if (!$dropdown.is(':visible') || !$items.length) {
			return;
		}

		if (e.keyCode === 40) { // Flecha abajo
			e.preventDefault();
			activeIndex++;
			if (activeIndex >= $items.length) activeIndex = 0;
			$items.removeClass('active').eq(activeIndex).addClass('active');
			$items.eq(activeIndex)[0].scrollIntoView({ block: 'nearest' });
		} else if (e.keyCode === 38) { // Flecha arriba
			e.preventDefault();
			activeIndex--;
			if (activeIndex < 0) activeIndex = $items.length - 1;
			$items.removeClass('active').eq(activeIndex).addClass('active');
			$items.eq(activeIndex)[0].scrollIntoView({ block: 'nearest' });
		} else if (e.keyCode === 13) { // Enter
			if (activeIndex >= 0 && activeIndex < $items.length) {
				e.preventDefault();
				var url = $items.eq(activeIndex).attr('href');
				if (wpatWooSearch.open_new_tab) {
					window.open(url, '_blank');
				} else {
					window.location.href = url;
				}
			}
		}
	});

	// Cerrar desplegable si se hace clic fuera
	$(document).on('click', function(e) {
		if (!$(e.target).closest('.wpat-live-search-wrapper').length) {
			$('.wpat-live-search-dropdown').hide();
		}
	});
});
