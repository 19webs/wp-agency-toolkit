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
	 * ID del objeto WP_Query actual cuyo SQL de búsqueda se está filtrando.
	 *
	 * @var int|null
	 */
	private $active_search_query_id = null;

	/**
	 * Configuración de búsqueda activa para el filtro posts_search.
	 *
	 * @var array
	 */
	private $active_search_config = array();

	/**
	 * IDs adicionales (SKU, GTIN, atributos, meta...) para inyectar en posts_search.
	 *
	 * @var array
	 */
	private $active_extra_ids = array();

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

		// Sincronizar campos de búsqueda al pulsar Enter / página de resultados de tienda
		$config = $this->get_search_config( $settings );
		if ( $config['filter_main_query'] ) {
			add_action( 'pre_get_posts', array( $this, 'extend_frontend_product_search' ), 20 );
		}
	}

	/**
	 * Normaliza la configuración de campos de búsqueda del módulo.
	 *
	 * @param array $settings Ajustes guardados del plugin.
	 * @return array
	 */
	private function get_search_config( $settings ) {
		$custom_raw  = isset( $settings['live_search_custom_meta_keys'] ) ? (string) $settings['live_search_custom_meta_keys'] : '';
		$custom_keys = array();
		if ( '' !== trim( $custom_raw ) ) {
			foreach ( explode( ',', $custom_raw ) as $raw_key ) {
				$clean_key = sanitize_text_field( trim( $raw_key ) );
				if ( '' !== $clean_key ) {
					$custom_keys[] = $clean_key;
				}
			}
		}

		$config = array(
			'min_chars'         => isset( $settings['live_search_min_chars'] ) ? min( 4, max( 1, intval( $settings['live_search_min_chars'] ) ) ) : 2,
			'in_title'          => ! isset( $settings['live_search_in_title'] ) || '1' === $settings['live_search_in_title'],
			'in_sku'            => ! isset( $settings['live_search_in_sku'] ) || '1' === $settings['live_search_in_sku'],
			'in_gtin'           => ! isset( $settings['live_search_in_gtin'] ) || '1' === $settings['live_search_in_gtin'],
			'in_id'             => ! isset( $settings['live_search_in_id'] ) || '1' === $settings['live_search_in_id'],
			'in_categories'     => ! isset( $settings['live_search_in_categories'] ) || '1' === $settings['live_search_in_categories'],
			'in_tags'           => ! isset( $settings['live_search_search_in_tags'] ) || '1' === $settings['live_search_search_in_tags'],
			'in_attributes'     => ! empty( $settings['live_search_in_attributes'] ) && '1' === $settings['live_search_in_attributes'],
			'in_short_desc'     => ! empty( $settings['live_search_in_short_desc'] ) && '1' === $settings['live_search_in_short_desc'],
			'in_desc'           => ! empty( $settings['live_search_search_in_desc'] ) && '1' === $settings['live_search_search_in_desc'],
			'custom_meta_keys'  => array_values( array_unique( $custom_keys ) ),
			'filter_main_query' => ! isset( $settings['live_search_filter_main_query'] ) || '1' === $settings['live_search_filter_main_query'],
		);

		// Salvaguarda: si todo estuviera desmarcado, mantener título activo
		if (
			! $config['in_title'] &&
			! $config['in_sku'] &&
			! $config['in_gtin'] &&
			! $config['in_id'] &&
			! $config['in_categories'] &&
			! $config['in_tags'] &&
			! $config['in_attributes'] &&
			! $config['in_short_desc'] &&
			! $config['in_desc'] &&
			empty( $config['custom_meta_keys'] )
		) {
			$config['in_title'] = true;
		}

		return $config;
	}

	/**
	 * Encola CSS y JS del buscador AJAX en el frontend.
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'wpat-woo-live-search', WPAT_URL . 'assets/css/wpat-woo-live-search.css', array(), WPAT_VERSION );
		wp_enqueue_script( 'wpat-woo-live-search', WPAT_URL . 'assets/js/wpat-woo-live-search.js', array( 'jquery' ), WPAT_VERSION, true );

		$settings = WPAT_Main::get_instance()->get_settings();
		$config   = $this->get_search_config( $settings );

		wp_localize_script( 'wpat-woo-live-search', 'wpatWooSearch', array(
			'ajaxurl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'wpat_live_search_nonce' ),
			'min_chars'      => $config['min_chars'],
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
	 * Devuelve IDs de productos publicados que coinciden por ID directo, SKU, GTIN/EAN o meta keys personalizadas.
	 *
	 * @param string $term   Término de búsqueda.
	 * @param array  $config Configuración normalizada.
	 * @param int    $limit  Límite máximo de filas meta a inspeccionar.
	 * @return array
	 */
	private function get_meta_matched_product_ids( $term, $config, $limit = 30 ) {
		global $wpdb;

		$found_ids = array();

		// 1. Búsqueda por ID numérico directo (producto o variación)
		if ( $config['in_id'] && is_numeric( $term ) && intval( $term ) > 0 ) {
			$p_id = intval( $term );
			$post = get_post( $p_id );
			if ( $post && 'publish' === $post->post_status ) {
				if ( 'product' === $post->post_type ) {
					$found_ids[] = $p_id;
				} elseif ( 'product_variation' === $post->post_type && $post->post_parent ) {
					$parent = get_post( $post->post_parent );
					if ( $parent && 'product' === $parent->post_type && 'publish' === $parent->post_status ) {
						$found_ids[] = (int) $parent->ID;
					}
				}
			}
		}

		// 2. Construir claves meta a buscar (SKU, GTIN/EAN, Custom Meta Keys)
		$meta_keys = array();
		if ( $config['in_sku'] ) {
			$meta_keys[] = '_sku';
		}
		if ( $config['in_gtin'] ) {
			$meta_keys = array_merge(
				$meta_keys,
				array( '_global_unique_id', '_wpm_gtin_code', '_ean', '_gtin', 'hwp_product_gtin', '_ywbc_barcode_value' )
			);
		}
		if ( ! empty( $config['custom_meta_keys'] ) ) {
			$meta_keys = array_merge( $meta_keys, $config['custom_meta_keys'] );
		}

		$meta_keys = array_values( array_unique( $meta_keys ) );

		if ( ! empty( $meta_keys ) ) {
			$placeholders = implode( ', ', array_fill( 0, count( $meta_keys ), '%s' ) );
			$like_any     = '%' . $wpdb->esc_like( $term ) . '%';
			$like_start   = $wpdb->esc_like( $term ) . '%';

			$sql_params   = $meta_keys;
			$sql_params[] = $like_any;
			$sql_params[] = $term;
			$sql_params[] = $like_start;
			$sql_params[] = intval( $limit );

			$sql = "SELECT p.ID, p.post_type, p.post_parent
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key IN ($placeholders)
					AND pm.meta_value LIKE %s
					AND p.post_type IN ('product', 'product_variation')
					AND p.post_status = 'publish'
				ORDER BY
					CASE WHEN pm.meta_key = '_sku' THEN 0 ELSE 1 END,
					CASE
						WHEN pm.meta_value = %s THEN 0
						WHEN pm.meta_value LIKE %s THEN 1
						ELSE 2
					END,
					p.ID DESC
				LIMIT %d";

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $sql_params ) );

			if ( ! empty( $rows ) ) {
				foreach ( $rows as $row ) {
					$target_id = ( 'product_variation' === $row->post_type && $row->post_parent ) ? (int) $row->post_parent : (int) $row->ID;
					if ( $target_id <= 0 || in_array( $target_id, $found_ids, true ) ) {
						continue;
					}
					if ( 'product_variation' === $row->post_type ) {
						$parent_post = get_post( $target_id );
						if ( ! $parent_post || 'product' !== $parent_post->post_type || 'publish' !== $parent_post->post_status ) {
							continue;
						}
					}
					$found_ids[] = $target_id;
				}
			}
		}

		return $found_ids;
	}

	/**
	 * Devuelve cláusulas tax_query para Categorías, Etiquetas y Atributos/Marcas coincidentes.
	 *
	 * @param string $term   Término de búsqueda.
	 * @param array  $config Configuración normalizada.
	 * @return array
	 */
	private function get_matching_tax_clauses( $term, $config ) {
		global $wpdb;

		$tax_clauses = array();

		if ( $config['in_categories'] ) {
			$cat_terms = get_terms( array(
				'taxonomy'   => 'product_cat',
				'name__like' => $term,
				'fields'     => 'ids',
				'hide_empty' => true,
			) );
			if ( ! is_wp_error( $cat_terms ) && ! empty( $cat_terms ) ) {
				$tax_clauses[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $cat_terms,
				);
			}
		}

		if ( $config['in_tags'] ) {
			$tag_terms = get_terms( array(
				'taxonomy'   => 'product_tag',
				'name__like' => $term,
				'fields'     => 'ids',
				'hide_empty' => true,
			) );
			if ( ! is_wp_error( $tag_terms ) && ! empty( $tag_terms ) ) {
				$tax_clauses[] = array(
					'taxonomy' => 'product_tag',
					'field'    => 'term_id',
					'terms'    => $tag_terms,
				);
			}
		}

		if ( $config['in_attributes'] ) {
			$like_any   = '%' . $wpdb->esc_like( $term ) . '%';
			$attr_rows  = $wpdb->get_results( $wpdb->prepare(
				"SELECT tt.taxonomy, tt.term_id
				 FROM {$wpdb->terms} t
				 INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
				 WHERE (tt.taxonomy LIKE 'pa_%%' OR tt.taxonomy = 'product_brand')
				   AND tt.count > 0
				   AND t.name LIKE %s
				 LIMIT 30",
				$like_any
			) );

			if ( ! empty( $attr_rows ) ) {
				$grouped = array();
				foreach ( $attr_rows as $ar ) {
					$grouped[ $ar->taxonomy ][] = (int) $ar->term_id;
				}
				foreach ( $grouped as $taxonomy => $term_ids ) {
					$tax_clauses[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => $term_ids,
					);
				}
			}
		}

		return $tax_clauses;
	}

	/**
	 * Construye la condición SQL sobre las columnas textuales habilitadas (título, extracto, descripción).
	 *
	 * @param WP_Query $wp_query Instancia de la consulta.
	 * @param array    $config   Configuración normalizada.
	 * @return string SQL parcial sin AND inicial, o cadena vacía si no aplica ninguna columna.
	 */
	private function build_text_columns_sql( $wp_query, $config ) {
		global $wpdb;

		$columns = array();
		if ( $config['in_title'] ) {
			$columns[] = "{$wpdb->posts}.post_title";
		}
		if ( $config['in_short_desc'] ) {
			$columns[] = "{$wpdb->posts}.post_excerpt";
		}
		if ( $config['in_desc'] ) {
			$columns[] = "{$wpdb->posts}.post_content";
		}

		if ( empty( $columns ) ) {
			return '';
		}

		$search_terms = $wp_query->get( 'search_terms' );
		if ( empty( $search_terms ) || ! is_array( $search_terms ) ) {
			$raw_s = trim( (string) $wp_query->get( 's' ) );
			if ( '' === $raw_s ) {
				return '';
			}
			$search_terms = preg_split( '/\s+/', $raw_s );
		}

		$word_conditions = array();
		foreach ( $search_terms as $word ) {
			$word = trim( (string) $word );
			if ( '' === $word ) {
				continue;
			}
			$like_word = '%' . $wpdb->esc_like( $word ) . '%';
			$col_parts = array();
			foreach ( $columns as $col ) {
				$col_parts[] = $wpdb->prepare( "{$col} LIKE %s", $like_word );
			}
			if ( ! empty( $col_parts ) ) {
				$word_conditions[] = '(' . implode( ' OR ', $col_parts ) . ')';
			}
		}

		if ( empty( $word_conditions ) ) {
			return '';
		}

		return '(' . implode( ' AND ', $word_conditions ) . ')';
	}

	/**
	 * Filtro posts_search temporal para restringir búsqueda textual y/o sumar IDs de SKU/GTIN/taxonomías.
	 *
	 * @param string   $search   Cláusula WHERE actual de búsqueda.
	 * @param WP_Query $wp_query Consulta ejecutándose.
	 * @return string
	 */
	public function filter_posts_search( $search, $wp_query ) {
		if ( null === $this->active_search_query_id || spl_object_id( $wp_query ) !== $this->active_search_query_id ) {
			return $search;
		}

		// Desactivar inmediatamente para no contaminar subconsultas posteriores
		remove_filter( 'posts_search', array( $this, 'filter_posts_search' ), 50 );
		$this->active_search_query_id = null;

		$text_sql  = $this->build_text_columns_sql( $wp_query, $this->active_search_config );
		$extra_ids = array_filter( array_map( 'intval', $this->active_extra_ids ) );

		$clauses = array();
		if ( '' !== $text_sql ) {
			$clauses[] = $text_sql;
		}
		if ( ! empty( $extra_ids ) ) {
			global $wpdb;
			$clauses[] = "{$wpdb->posts}.ID IN (" . implode( ',', $extra_ids ) . ')';
		}

		if ( empty( $clauses ) ) {
			return ' AND 1=0 ';
		}

		return ' AND (' . implode( ' OR ', $clauses ) . ') ';
	}

	/**
	 * Extiende la búsqueda nativa de WooCommerce (al pulsar Enter o "Ver todos") con los mismos campos configurados.
	 *
	 * @param WP_Query $query Consulta principal de WordPress.
	 */
	public function extend_frontend_product_search( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		$is_product_search = ( 'product' === $post_type )
			|| ( is_array( $post_type ) && in_array( 'product', $post_type, true ) )
			|| ( isset( $_GET['post_type'] ) && 'product' === $_GET['post_type'] );

		if ( ! $is_product_search ) {
			return;
		}

		$term = trim( (string) $query->get( 's' ) );
		if ( '' === $term ) {
			return;
		}

		$settings = WPAT_Main::get_instance()->get_settings();
		$config   = $this->get_search_config( $settings );

		if ( mb_strlen( $term ) < $config['min_chars'] ) {
			return;
		}

		$extra_ids   = $this->get_meta_matched_product_ids( $term, $config, 200 );
		$tax_clauses = $this->get_matching_tax_clauses( $term, $config );

		if ( ! empty( $tax_clauses ) ) {
			$combined_tax = $tax_clauses;
			if ( count( $combined_tax ) > 1 ) {
				$combined_tax['relation'] = 'OR';
			}
			$tax_ids = get_posts( array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'tax_query'      => array( $combined_tax ),
			) );
			if ( ! empty( $tax_ids ) ) {
				$extra_ids = array_values( array_unique( array_merge( $extra_ids, array_map( 'intval', $tax_ids ) ) ) );
			}
		}

		$this->active_search_query_id = spl_object_id( $query );
		$this->active_search_config   = $config;
		$this->active_extra_ids       = $extra_ids;

		add_filter( 'posts_search', array( $this, 'filter_posts_search' ), 50, 2 );
	}

	/**
	 * Endpoint AJAX para consultar productos WooCommerce en tiempo real.
	 */
	public function ajax_product_search() {
		check_ajax_referer( 'wpat_live_search_nonce', 'nonce' );

		$settings = WPAT_Main::get_instance()->get_settings();
		$config   = $this->get_search_config( $settings );
		$term     = isset( $_GET['term'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['term'] ) ) ) : '';

		if ( mb_strlen( $term ) < $config['min_chars'] ) {
			wp_send_json_success( array( 'results' => array(), 'total' => 0 ) );
		}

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

		// 1. Preparar visibilidad de WooCommerce
		$visibility_tax_query = array();
		if ( taxonomy_exists( 'product_visibility' ) ) {
			$product_visibility_term_ids = wc_get_product_visibility_term_ids();
			$visibility_tax_query[]      = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $product_visibility_term_ids['exclude-from-search'], $product_visibility_term_ids['exclude-from-catalog'] ),
				'operator' => 'NOT IN',
			);
		}

		// 2. Coincidencias prioritarias por ID / SKU / GTIN / Meta Keys personalizadas
		$found_ids    = $this->get_meta_matched_product_ids( $term, $config, $max_results * 3 );
		$direct_posts = array();
		$direct_ids   = array();

		if ( ! empty( $found_ids ) ) {
			$direct_args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'post__in'       => $found_ids,
				'posts_per_page' => count( $found_ids ),
				'orderby'        => 'post__in',
			);
			if ( ! empty( $visibility_tax_query ) ) {
				$direct_args['tax_query'] = $visibility_tax_query;
			}
			$direct_query = new WP_Query( $direct_args );
			$direct_posts = $direct_query->posts;
			$direct_ids   = wp_list_pluck( $direct_posts, 'ID' );
		}

		// 3. Coincidencias textuales (título / descripción corta / descripción completa según configuración)
		$text_posts       = array();
		$text_found_posts = 0;
		$text_ids         = array();

		if ( $config['in_title'] || $config['in_short_desc'] || $config['in_desc'] ) {
			$text_args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => $max_results,
				's'              => $term,
				'post__not_in'   => $direct_ids,
			);
			if ( ! empty( $visibility_tax_query ) ) {
				$text_args['tax_query'] = $visibility_tax_query;
			}

			$text_query = new WP_Query();
			$this->active_search_query_id = spl_object_id( $text_query );
			$this->active_search_config   = $config;
			$this->active_extra_ids       = array();

			add_filter( 'posts_search', array( $this, 'filter_posts_search' ), 50, 2 );
			$text_query->query( $text_args );
			remove_filter( 'posts_search', array( $this, 'filter_posts_search' ), 50 );
			$this->active_search_query_id = null;

			$text_posts       = $text_query->posts;
			$text_found_posts = (int) $text_query->found_posts;
			$text_ids         = wp_list_pluck( $text_posts, 'ID' );
		}

		// 4. Coincidencias por taxonomías (Categorías / Etiquetas / Atributos y Marcas) si hay hueco o para conteo total
		$tax_posts       = array();
		$tax_found_posts = 0;
		$tax_clauses     = $this->get_matching_tax_clauses( $term, $config );

		if ( ! empty( $tax_clauses ) && ( count( $direct_posts ) + count( $text_posts ) < $max_results ) ) {
			$combined_tax_query = $visibility_tax_query;
			if ( count( $tax_clauses ) > 1 ) {
				$tax_clauses['relation'] = 'OR';
			}
			$combined_tax_query[] = $tax_clauses;

			$tax_query_obj = new WP_Query( array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => $max_results,
				'tax_query'      => $combined_tax_query,
				'post__not_in'   => array_merge( $direct_ids, $text_ids ),
			) );
			$tax_posts       = $tax_query_obj->posts;
			$tax_found_posts = (int) $tax_query_obj->found_posts;
		}

		$all_posts   = array_merge( $direct_posts, $text_posts, $tax_posts );
		$all_posts   = array_slice( $all_posts, 0, $max_results );
		$total_found = count( $direct_posts ) + $text_found_posts + $tax_found_posts;
		$results     = array();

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
					$pct             = round( ( ( $regular_p - $sale_p ) / $regular_p ) * 100 );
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
					$stars       = round( $avg_rating * 2 ) / 2;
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

		$shop_url     = function_exists( 'wc_get_page_id' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : home_url( '/' );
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
