<?php
/**
 * Módulo: Buscador AJAX en Vivo para WooCommerce (Frontend) - WP Agency Toolkit
 */

defined( 'ABSPATH' ) || exit;

class WPAT_Woo_Live_Search {

	/**
	 * Instancia única de la clase.
	 *
	 * @var WPAT_Woo_Live_Search
	 */
	private static $instance = null;

	/**
	 * Obtiene la instancia Singleton de la clase.
	 *
	 * @return WPAT_Woo_Live_Search
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$settings = WPAT_Main::get_instance()->get_settings();

		if ( empty( $settings['woo-live-search'] ) && empty( $settings['live_search_enabled'] ) ) {
			return;
		}

		// Encolar assets en frontend
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

		// Shortcode
		add_shortcode( 'wpat_product_search', array( $this, 'render_shortcode' ) );

		// AJAX Endpoints (Logueados y No logueados)
		add_action( 'wp_ajax_wpat_frontend_product_search', array( $this, 'ajax_product_search' ) );
		add_action( 'wp_ajax_nopriv_wpat_frontend_product_search', array( $this, 'ajax_product_search' ) );

		// Auto-reemplazo opcional del formulario nativo de WooCommerce
		if ( ! empty( $settings['live_search_auto_replace'] ) && '1' === $settings['live_search_auto_replace'] ) {
			add_filter( 'get_product_search_form', array( $this, 'replace_product_search_form' ), 99 );
		}
	}

	/**
	 * Encola CSS y JS del buscador AJAX en el frontend.
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'wpat-woo-live-search', WPAT_URL . 'assets/css/wpat-woo-live-search.css', array(), WPAT_VERSION );
		wp_enqueue_script( 'wpat-woo-live-search', WPAT_URL . 'assets/js/wpat-woo-live-search.js', array( 'jquery' ), WPAT_VERSION, true );

		$settings = WPAT_Main::get_instance()->get_settings();

		wp_localize_script( 'wpat-woo-live-search', 'wpatWooSearch', array(
			'ajaxurl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'wpat_live_search_nonce' ),
			'min_chars'      => 2,
			'max_results'    => isset( $settings['live_search_max_results'] ) ? min( 8, max( 1, intval( $settings['live_search_max_results'] ) ) ) : 5,
			'open_new_tab'   => ! empty( $settings['live_search_open_new_tab'] ) && '1' === $settings['live_search_open_new_tab'],
			'show_view_all'  => ! isset( $settings['live_search_show_view_all'] ) || '1' === $settings['live_search_show_view_all'],
			'show_clear_btn' => ! isset( $settings['live_search_show_clear_btn'] ) || '1' === $settings['live_search_show_clear_btn'],
			'no_results'     => __( 'No se encontraron productos coincidentes', 'wp-agency-toolkit' ),
			'searching'      => __( 'Buscando productos...', 'wp-agency-toolkit' ),
			'view_all'       => __( 'Ver todos los resultados', 'wp-agency-toolkit' ),
			'cart_url'       => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
		) );
	}

	/**
	 * Renderiza la estructura del formulario de búsqueda en vivo.
	 *
	 * @param array $atts Parámetros del shortcode.
	 * @return string HTML del buscador.
	 */
	public function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array(
			'placeholder' => __( 'Buscar productos por nombre, SKU o categoría...', 'wp-agency-toolkit' ),
			'class'       => '',
		), $atts, 'wpat_product_search' );

		$settings    = WPAT_Main::get_instance()->get_settings();
		$placeholder = ! empty( $settings['live_search_placeholder'] ) ? esc_attr( $settings['live_search_placeholder'] ) : esc_attr( $atts['placeholder'] );
		$extra_class = esc_attr( $atts['class'] );
		$show_clear  = ! isset( $settings['live_search_show_clear_btn'] ) || '1' === $settings['live_search_show_clear_btn'];

		ob_start();
		?>
		<div class="wpat-live-search-wrapper <?php echo $extra_class; ?>">
			<form role="search" method="get" class="wpat-live-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<div class="wpat-live-search-input-wrap">
					<input type="search" class="wpat-live-search-field" placeholder="<?php echo $placeholder; ?>" value="<?php echo get_search_query(); ?>" name="s" autocomplete="off" aria-label="<?php echo esc_attr( $placeholder ); ?>" />
					<input type="hidden" name="post_type" value="product" />
					<?php if ( $show_clear ) : ?>
						<button type="button" class="wpat-live-search-clear" style="display:none;" aria-label="<?php esc_attr_e( 'Borrar búsqueda', 'wp-agency-toolkit' ); ?>" title="<?php esc_attr_e( 'Borrar búsqueda', 'wp-agency-toolkit' ); ?>">&times;</button>
					<?php endif; ?>
					<button type="submit" class="wpat-live-search-submit" aria-label="<?php esc_attr_e( 'Buscar', 'wp-agency-toolkit' ); ?>">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
					</button>
					<span class="wpat-live-search-spinner" style="display:none;" aria-hidden="true"></span>
				</div>
				<div class="wpat-live-search-dropdown" style="display:none;" role="listbox"></div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Reemplaza el formulario nativo de WooCommerce.
	 */
	public function replace_product_search_form( $form ) {
		return $this->render_shortcode();
	}

	/**
	 * Endpoint AJAX para consultar productos WooCommerce en tiempo real.
	 */
	public function ajax_product_search() {
		check_ajax_referer( 'wpat_live_search_nonce', 'nonce' );

		$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';

		if ( mb_strlen( trim( $term ) ) < 2 ) {
			wp_send_json_success( array( 'results' => array(), 'total' => 0 ) );
		}

		global $wpdb;
		$settings          = WPAT_Main::get_instance()->get_settings();
		$max_results       = isset( $settings['live_search_max_results'] ) ? min( 8, max( 1, intval( $settings['live_search_max_results'] ) ) ) : 5;
		$show_thumb        = ! isset( $settings['live_search_show_thumb'] ) || '1' === $settings['live_search_show_thumb'];
		$show_price        = ! isset( $settings['live_search_show_price'] ) || '1' === $settings['live_search_show_price'];
		$show_sale_badge   = ! empty( $settings['live_search_show_sale_badge'] ) && '1' === $settings['live_search_show_sale_badge'];
		$show_stock        = ! isset( $settings['live_search_show_stock'] ) || '1' === $settings['live_search_show_stock'];
		$show_categories   = ! isset( $settings['live_search_show_categories'] ) || '1' === $settings['live_search_show_categories'];
		$show_sku          = ! isset( $settings['live_search_show_sku'] ) || '1' === $settings['live_search_show_sku'];
		$show_rating       = ! empty( $settings['live_search_show_rating'] ) && '1' === $settings['live_search_show_rating'];
		$show_excerpt      = ! empty( $settings['live_search_show_excerpt'] ) && '1' === $settings['live_search_show_excerpt'];
		$show_add_to_cart  = ! empty( $settings['live_search_show_add_to_cart'] ) && '1' === $settings['live_search_show_add_to_cart'];
		$search_tags       = ! empty( $settings['live_search_search_in_tags'] ) && '1' === $settings['live_search_search_in_tags'];

		$found_ids = array();
		$results   = array();

		// 1. Búsqueda por ID directo si el término es numérico
		if ( is_numeric( $term ) ) {
			$p_id = intval( $term );
			$post = get_post( $p_id );
			if ( $post && 'product' === $post->post_type && 'publish' === $post->post_status ) {
				$found_ids[] = $p_id;
			}
		}

		// 2. Búsqueda por SKU exacto y parcial (incluyendo variaciones)
		$term_like = '%' . $wpdb->esc_like( $term ) . '%';
		$sku_post_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE %s LIMIT %d",
			$term_like,
			$max_results * 2
		) );

		if ( ! empty( $sku_post_ids ) ) {
			foreach ( $sku_post_ids as $sp_id ) {
				$sp_id = intval( $sp_id );
				$parent_id = wp_get_post_parent_id( $sp_id );
				$target_id = $parent_id ? $parent_id : $sp_id;
				$target_post = get_post( $target_id );
				if ( $target_post && 'product' === $target_post->post_type && 'publish' === $target_post->post_status ) {
					if ( ! in_array( $target_id, $found_ids, true ) ) {
						$found_ids[] = $target_id;
					}
				}
			}
		}

		// 3. Búsqueda por Categorías de Producto que coincidan con el término
		$cat_matching_terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'name__like' => $term,
			'fields'     => 'ids',
			'hide_empty' => true,
		) );

		// 4. Búsqueda opcional por Etiquetas de Producto (Tags)
		$tag_matching_terms = array();
		if ( $search_tags ) {
			$tag_matching_terms = get_terms( array(
				'taxonomy'   => 'product_tag',
				'name__like' => $term,
				'fields'     => 'ids',
				'hide_empty' => true,
			) );
		}

		// 5. Preparar visibilidad de WooCommerce
		$tax_query = array();
		if ( taxonomy_exists( 'product_visibility' ) ) {
			$product_visibility_term_ids = wc_get_product_visibility_term_ids();
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $product_visibility_term_ids['exclude-from-search'], $product_visibility_term_ids['exclude-from-catalog'] ),
				'operator' => 'NOT IN',
			);
		}

		// 6. Consulta principal WP_Query
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $max_results,
			's'              => $term,
			'post__not_in'   => $found_ids,
		);

		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query;
		}

		$query = new WP_Query( $args );

		// 7. Búsqueda por taxonomías (Categorías y/o Etiquetas) si hay espacio
		$tax_posts = array();
		$tax_clauses = array();

		if ( ! empty( $cat_matching_terms ) ) {
			$tax_clauses[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $cat_matching_terms,
			);
		}
		if ( ! empty( $tag_matching_terms ) ) {
			$tax_clauses[] = array(
				'taxonomy' => 'product_tag',
				'field'    => 'term_id',
				'terms'    => $tag_matching_terms,
			);
		}

		if ( ! empty( $tax_clauses ) && ( count( $found_ids ) + count( $query->posts ) < $max_results ) ) {
			$combined_tax_query = $tax_query;
			if ( count( $tax_clauses ) > 1 ) {
				$tax_clauses['relation'] = 'OR';
			}
			$combined_tax_query[] = $tax_clauses;

			$tax_query_args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => $max_results,
				'tax_query'      => $combined_tax_query,
				'post__not_in'   => array_merge( $found_ids, wp_list_pluck( $query->posts, 'ID' ) ),
			);
			$tax_query_obj = new WP_Query( $tax_query_args );
			$tax_posts = $tax_query_obj->posts;
		}

		// Si encontramos productos por ID o SKU, aseguramos obtener sus objetos de post
		$direct_posts = array();
		if ( ! empty( $found_ids ) ) {
			$direct_posts = get_posts( array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'post__in'    => $found_ids,
				'numberposts' => count( $found_ids ),
			) );
		}

		$all_posts   = array_merge( $direct_posts, $query->posts, $tax_posts );
		$all_posts   = array_slice( $all_posts, 0, $max_results );
		$total_found = $query->found_posts + count( $direct_posts ) + ( isset( $tax_query_obj ) ? $tax_query_obj->found_posts : 0 );

		foreach ( $all_posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}

			// Miniatura / Imagen
			$thumb_url = '';
			if ( $show_thumb ) {
				$thumb_id  = $product->get_image_id();
				$thumb_src = wp_get_attachment_image_src( $thumb_id, 'thumbnail' );
				$thumb_url = $thumb_src ? $thumb_src[0] : wc_placeholder_img_src( 'thumbnail' );
			}

			// Insignia de Oferta (% o texto)
			$sale_badge_html = '';
			if ( $show_sale_badge && $product->is_on_sale() ) {
				$regular_p = (float) $product->get_regular_price();
				$sale_p    = (float) $product->get_sale_price();
				if ( $regular_p > 0 && $sale_p > 0 && $regular_p > $sale_p ) {
					$pct = round( ( ( $regular_p - $sale_p ) / $regular_p ) * 100 );
					$sale_badge_html = '<span class="wpat-sale-badge">-' . $pct . '%</span>';
				} else {
					$sale_badge_html = '<span class="wpat-sale-badge">' . esc_html__( 'Oferta', 'wp-agency-toolkit' ) . '</span>';
				}
			}

			// Insignia de Stock
			$stock_html = '';
			if ( $show_stock ) {
				if ( $product->is_in_stock() ) {
					$stock_html = '<span class="wpat-stock-badge in-stock">' . esc_html__( 'En stock', 'wp-agency-toolkit' ) . '</span>';
				} else {
					$stock_html = '<span class="wpat-stock-badge out-of-stock">' . esc_html__( 'Agotado', 'wp-agency-toolkit' ) . '</span>';
				}
			}

			// Meta: Categorías y SKU
			$meta_parts = array();
			if ( $show_categories ) {
				$cats = wc_get_product_category_list( $product->get_id(), ', ' );
				if ( $cats ) {
					$meta_parts[] = wp_strip_all_tags( $cats );
				}
			}
			if ( $show_sku ) {
				$sku = $product->get_sku();
				if ( $sku ) {
					$meta_parts[] = 'SKU: ' . $sku;
				}
			}
			$meta_text = implode( ' | ', $meta_parts );

			// Rating / Estrellas
			$rating_html = '';
			if ( $show_rating ) {
				$avg_rating   = (float) $product->get_average_rating();
				$review_count = (int) $product->get_review_count();
				if ( $avg_rating > 0 ) {
					$stars = round( $avg_rating * 2 ) / 2;
					$rating_html = '<div class="wpat-live-search-rating" title="' . esc_attr( sprintf( __( 'Valoración %s de 5 (%d)', 'wp-agency-toolkit' ), $avg_rating, $review_count ) ) . '">';
					for ( $i = 1; $i <= 5; $i++ ) {
						if ( $stars >= $i ) {
							$rating_html .= '<span class="wpat-star full">★</span>';
						} elseif ( $stars >= $i - 0.5 ) {
							$rating_html .= '<span class="wpat-star half">★</span>';
						} else {
							$rating_html .= '<span class="wpat-star empty">☆</span>';
						}
					}
					if ( $review_count > 0 ) {
						$rating_html .= ' <span class="wpat-rating-count">(' . $review_count . ')</span>';
					}
					$rating_html .= '</div>';
				}
			}

			// Descripción corta / Extracto
			$excerpt_text = '';
			if ( $show_excerpt ) {
				$short_desc = $product->get_short_description();
				if ( empty( $short_desc ) ) {
					$short_desc = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );
				}
				if ( $short_desc ) {
					$excerpt_text = wp_trim_words( wp_strip_all_tags( $short_desc ), 11, '...' );
				}
			}

			// Botón Rápido Añadir al Carrito
			$cart_btn_html = '';
			if ( $show_add_to_cart && $product->is_purchasable() && $product->is_in_stock() ) {
				if ( $product->is_type( 'simple' ) ) {
					$cart_btn_html = sprintf(
						'<button type="button" class="wpat-live-search-btn-cart ajax_add_to_cart add_to_cart_button" data-product_id="%d" data-quantity="1" aria-label="%s" title="%s"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></button>',
						$product->get_id(),
						esc_attr__( 'Añadir al carrito', 'wp-agency-toolkit' ),
						esc_attr__( 'Añadir al carrito', 'wp-agency-toolkit' )
					);
				} else {
					$cart_btn_html = sprintf(
						'<a href="%s" class="wpat-live-search-btn-cart" aria-label="%s" title="%s"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg></a>',
						esc_url( get_permalink( $product->get_id() ) ),
						esc_attr__( 'Seleccionar opciones', 'wp-agency-toolkit' ),
						esc_attr__( 'Seleccionar opciones', 'wp-agency-toolkit' )
					);
				}
			}

			$results[] = array(
				'id'         => $product->get_id(),
				'title'      => get_the_title( $product->get_id() ),
				'url'        => get_permalink( $product->get_id() ),
				'thumb'      => $thumb_url,
				'price_html' => $show_price ? $product->get_price_html() : '',
				'sale_badge' => $sale_badge_html,
				'stock_html' => $stock_html,
				'meta_text'  => $meta_text,
				'rating_html'=> $rating_html,
				'excerpt'    => $excerpt_text,
				'cart_btn'   => $cart_btn_html,
			);
		}

		$shop_url = function_exists( 'wc_get_page_id' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : home_url( '/' );
		$view_all_url = add_query_arg( array(
			's'         => urlencode( $term ),
			'post_type' => 'product',
		), $shop_url );

		wp_send_json_success( array(
			'results'      => $results,
			'total'        => $total_found,
			'view_all_url' => $view_all_url,
		) );
	}
}
