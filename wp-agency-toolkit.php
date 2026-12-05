<?php
/**
 * Plugin Name: WP Agency Toolkit
 * Description: Un plugin modular, ligero y de alto rendimiento que unifica utilidades esenciales de administración, seguridad, WooCommerce, rendimiento y optimización de medios.
 * Version:     4.3.163
 * Author:      19webs
 * License:     GPLv2 or later
 * Text Domain: wp-agency-toolkit
 */

// Evitar acceso directo
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constantes del plugin
define( 'WPAT_VERSION', '4.3.163' );
define( 'WPAT_FILE', __FILE__ );
define( 'WPAT_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPAT_DIR', WPAT_PATH );
define( 'WPAT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Clase principal WPAT_Main.
 */
class WPAT_Main {

	/**
	 * Instancia única de la clase.
	 *
	 * @var WPAT_Main
	 */
	private static $instance = null;

	/**
	 * Listado de módulos y sus archivos/clases.
	 * Por arquitectura del plugin, TODOS los módulos nuevos y existentes
	 * vienen desactivados por defecto ('0') al instalar por primera vez.
	 *
	 * @var array
	 */
	private $modules = array(
		'login-customizer' => array(
			'file'  => 'includes/modules/class-wpat-login-customizer.php',
			'class' => 'WPAT_Login_Customizer',
		),
		'hide-login'       => array(
			'file'  => 'includes/modules/class-wpat-hide-login.php',
			'class' => 'WPAT_Hide_Login',
		),
		'ssl-fixer'        => array(
			'file'  => 'includes/modules/class-wpat-ssl-fixer.php',
			'class' => 'WPAT_SSL_Fixer',
		),
		'woo-dni'          => array(
			'file'  => 'includes/modules/class-wpat-woo-dni.php',
			'class' => 'WPAT_Woo_Dni',
		),
		'woo-catalog'      => array(
			'file'  => 'includes/modules/class-wpat-woo-catalog.php',
			'class' => 'WPAT_Woo_Catalog',
		),
		'woo-zoom'         => array(
			'file'  => 'includes/modules/class-wpat-woo-zoom.php',
			'class' => 'WPAT_Woo_Zoom',
		),
		'duplicator'       => array(
			'file'  => 'includes/modules/class-wpat-duplicator.php',
			'class' => 'WPAT_Duplicator',
		),
		'snippets'         => array(
			'file'  => 'includes/modules/class-wpat-snippets.php',
			'class' => 'WPAT_Snippets',
		),
		'performance'      => array(
			'file'  => 'includes/modules/class-wpat-performance.php',
			'class' => 'WPAT_Performance',
		),
		'svg-support'      => array(
			'file'  => 'includes/modules/class-wpat-svg-support.php',
			'class' => 'WPAT_SVG_Support',
		),
		'image-optimizer'  => array(
			'file'  => 'includes/modules/class-wpat-image-optimizer.php',
			'class' => 'WPAT_Image_Optimizer',
		),
		'seo'              => array(
			'file'  => 'includes/modules/class-wpat-seo.php',
			'class' => 'WPAT_SEO',
		),
		'sitemap-xml'      => array(
			'file'  => 'includes/modules/class-wpat-sitemap-xml.php',
			'class' => 'WPAT_Sitemap_XML',
		),
		'disable-comments' => array(
			'file'  => 'includes/modules/class-wpat-disable-comments.php',
			'class' => 'WPAT_Disable_Comments',
		),
		'security-hardening' => array(
			'file'  => 'includes/modules/class-wpat-security-hardening.php',
			'class' => 'WPAT_Security_Hardening',
		),
		'envato-importer'  => array(
			'file'  => 'includes/modules/class-wpat-envato-importer.php',
			'class' => 'WPAT_Envato_Importer',
		),
		'smtp' => array(
			'file'  => 'includes/modules/class-wpat-smtp.php',
			'class' => 'WPAT_SMTP',
		),
		'hide_admin_bar' => array(
			'file'  => 'includes/modules/class-wpat-admin-bar-restriction.php',
			'class' => 'WPAT_Admin_Bar_Restriction',
		),
		'dashboard_cleaner' => array(
			'file'  => 'includes/modules/class-wpat-dashboard-cleaner.php',
			'class' => 'WPAT_Dashboard_Cleaner',
		),
		'bot-blocker' => array(
			'file'  => 'includes/modules/class-wpat-bot-blocker.php',
			'class' => 'WPAT_Bot_Blocker',
		),
		'integrations' => array(
			'file'  => 'includes/modules/class-wpat-integrations.php',
			'class' => 'WPAT_Integrations',
		),
		'initial-setup' => array(
			'file'  => 'includes/modules/class-wpat-initial-setup.php',
			'class' => 'WPAT_Initial_Setup',
		),
		'post-csv-importer' => array(
			'file'  => 'includes/modules/class-wpat-post-csv-importer.php',
			'class' => 'WPAT_Post_CSV_Importer',
		),
		'anti-spam' => array(
			'file'  => 'includes/modules/class-wpat-anti-spam.php',
			'class' => 'WPAT_Anti_Spam',
		),
		'whatsapp' => array(
			'file'  => 'includes/modules/class-wpat-whatsapp.php',
			'class' => 'WPAT_WhatsApp',
		),
		'reading-progress' => array(
			'file'  => 'includes/modules/class-wpat-reading-progress.php',
			'class' => 'WPAT_Reading_Progress',
		),
		'conflict-detector' => array(
			'file'  => 'includes/modules/class-wpat-conflict-detector.php',
			'class' => 'WPAT_Conflict_Detector',
		),
		'accessibility' => array(
			'file'  => 'includes/modules/class-wpat-accessibility.php',
			'class' => 'WPAT_Accessibility',
		),
		'silent-skin' => array(
			'file'  => 'includes/modules/class-wpat-silent-skin.php',
			'class' => 'WPAT_Silent_Skin',
		),
		'woo-checkout-editor' => array(
			'file'  => 'includes/modules/class-wpat-woo-checkout-editor.php',
			'class' => 'WPAT_Woo_Checkout_Editor',
		),
		'woo-extra-options' => array(
			'file'  => 'includes/modules/class-wpat-woo-extra-options.php',
			'class' => 'WPAT_Woo_Extra_Options',
		),
		'woo-variation-swatches' => array(
			'file'  => 'includes/modules/class-wpat-woo-variation-swatches.php',
			'class' => 'WPAT_Woo_Variation_Swatches',
		),
		'woo-pdf-invoices' => array(
			'file'  => 'includes/modules/class-wpat-woo-pdf-invoices.php',
			'class' => 'WPAT_Woo_PDF_Invoices',
		),
		'woo-live-search' => array(
			'file'  => 'includes/modules/class-wpat-woo-live-search.php',
			'class' => 'WPAT_Woo_Live_Search',
		),
		'woo-facets' => array(
			'file'  => 'includes/modules/class-wpat-woo-facets.php',
			'class' => 'WPAT_Woo_Facets',
		),
		'woo-checkout-designer' => array(
			'file'  => 'includes/modules/class-wpat-woo-checkout-designer.php',
			'class' => 'WPAT_Woo_Checkout_Designer',
		),
		'woo-sale-badges' => array(
			'file'  => 'includes/modules/class-wpat-woo-sale-badges.php',
			'class' => 'WPAT_Woo_Sale_Badges',
		),
		'woo-address-autofill' => array(
			'file'  => 'includes/modules/class-wpat-woo-address-autofill.php',
			'class' => 'WPAT_Woo_Address_Autofill',
		),
		'woo-email-designer' => array(
			'file'  => 'includes/modules/class-wpat-woo-email-designer.php',
			'class' => 'WPAT_Woo_Email_Designer',
		),
		'woo-promotions' => array(
			'file'  => 'includes/modules/class-wpat-woo-promotions.php',
			'class' => 'WPAT_Woo_Promotions',
		),
		'error-log-viewer' => array(
			'file'  => 'includes/modules/class-wpat-error-log-viewer.php',
			'class' => 'WPAT_Error_Log_Viewer',
		),
		'role-manager' => array(
			'file'  => 'includes/modules/class-wpat-role-manager.php',
			'class' => 'WPAT_Role_Manager',
		),
		'cookie-consent' => array(
			'file'  => 'includes/modules/class-wpat-cookie-consent.php',
			'class' => 'WPAT_Cookie_Consent',
		),
		'quick-pay' => array(
			'file'  => 'includes/modules/class-wpat-quick-pay.php',
			'class' => 'WPAT_Quick_Pay',
		),
		'qr-generator' => array(
			'file'  => 'includes/modules/class-wpat-qr-generator.php',
			'class' => 'WPAT_QR_Generator',
		),
		'woo-direct-checkout' => array(
			'file'  => 'includes/modules/class-wpat-woo-direct-checkout.php',
			'class' => 'WPAT_Woo_Direct_Checkout',
		),
		'woo-abandoned-cart' => array(
			'file'  => 'includes/modules/class-wpat-woo-abandoned-cart.php',
			'class' => 'WPAT_Woo_Abandoned_Cart',
		),
		'legal-pages' => array(
			'file'  => 'includes/modules/class-wpat-legal-pages.php',
			'class' => 'WPAT_Legal_Pages',
		),
		'maintenance-mode' => array(
			'file'  => 'includes/modules/class-wpat-maintenance-mode.php',
			'class' => 'WPAT_Maintenance_Mode',
		),
		'media-renamer' => array(
			'file'  => 'includes/modules/class-wpat-media-renamer.php',
			'class' => 'WPAT_Media_Renamer',
		),
		'file-manager' => array(
			'file'  => 'includes/modules/class-wpat-storage-explorer.php',
			'class' => 'WPAT_File_Manager',
		),
		'woo-registration-forms' => array(
			'file'  => 'includes/modules/class-wpat-woo-registration-forms.php',
			'class' => 'WPAT_Woo_Registration_Forms',
		),
		'html-aria-fixer' => array(
			'file'  => 'includes/modules/class-wpat-html-aria-fixer.php',
			'class' => 'WPAT_HTML_ARIA_Fixer',
		),
		'woo-tools' => array(
			'file'  => 'includes/modules/class-wpat-woo-tools.php',
			'class' => 'WPAT_Woo_Tools',
		),
		'security-auditor' => array(
			'file'  => 'includes/modules/class-wpat-security-auditor.php',
			'class' => 'WPAT_Security_Auditor',
		),
	);

	/**
	 * Obtiene la instancia Singleton de la clase.
	 *
	 * @return WPAT_Main
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor privado para evitar instanciación externa.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Inicializa el plugin, cargando módulos activos y el panel de administración.
	 */
	public function init() {
		// Cargar configuración de forma centralizada
		$settings = $this->get_settings();

		// Cargar condicionalmente cada módulo ÚNICAMENTE si está activo (ON = '1')
		foreach ( $this->modules as $id => $module ) {
			$is_module_on = ( isset( $settings[ $id ] ) && '1' === (string) $settings[ $id ] );
			if ( 'image-optimizer' === $id && ! $is_module_on ) {
				if ( isset( $settings['image_optimizer_auto_convert'] ) && '1' === (string) $settings['image_optimizer_auto_convert'] ) {
					$is_module_on = true;
				}
			}
			if ( $is_module_on ) {
				$file_path = WPAT_PATH . $module['file'];
				if ( ! file_exists( $file_path ) && 'file-manager' === $id ) {
					$alt_path = WPAT_PATH . 'includes/modules/class-wpat-file-manager.php';
					if ( file_exists( $alt_path ) ) {
						$file_path = $alt_path;
					}
				}
				if ( file_exists( $file_path ) ) {
					require_once $file_path;
					if ( class_exists( $module['class'] ) ) {
						if ( method_exists( $module['class'], 'get_instance' ) ) {
							call_user_func( array( $module['class'], 'get_instance' ) );
						}
					}
				}
			}
		}

		// Cargar actualizador automático conectado con GitHub
		$updater_path = WPAT_PATH . 'includes/class-wpat-updater.php';
		if ( file_exists( $updater_path ) ) {
			require_once $updater_path;
		}

		// Cargar panel de administración en el back-office
		if ( is_admin() ) {
			require_once WPAT_PATH . 'includes/class-wpat-admin.php';
			WPAT_Admin::get_instance();
		}

		// Blindaje global contra advertencias de variables no inicializadas de PHP 8+ en wp-login.php ($user_login y $error)
		add_action( 'login_init', array( $this, 'prevent_core_login_warnings' ), 1 );
		add_action( 'login_head', array( $this, 'prevent_core_login_warnings' ), 1 );
		add_filter( 'enable_login_autofocus', array( $this, 'prevent_core_autofocus_warning' ), 1 );
	}

	/**
	 * Previene advertencias de PHP 8+ en wp-login.php (variables no inicializadas $user_login y $error).
	 */
	public function prevent_core_login_warnings() {
		global $user_login, $error;
		if ( ! isset( $user_login ) ) {
			$user_login = '';
		}
		if ( ! isset( $error ) ) {
			$error = '';
		}
	}

	/**
	 * Asegura que $error esté definido antes de que wp-login.php evalúe '! $error' en el script de autofocus.
	 *
	 * @param bool $enable
	 * @return bool
	 */
	public function prevent_core_autofocus_warning( $enable ) {
		global $error;
		if ( ! isset( $error ) ) {
			$error = '';
		}
		return $enable;
	}

	/**
	 * Obtiene los ajustes centralizados del plugin, con valores por defecto.
	 * Todos los módulos existentes y cualquier módulo nuevo que se cree en el futuro
	 * vienen SIEMPRE desactivados ('0') por defecto hasta que el usuario decida activarlos.
	 *
	 * @return array
	 */
	public function get_settings() {
		// 1. Inicializar por defecto TODOS los módulos registrados como DESACTIVADOS ('0')
		$module_defaults = array();
		foreach ( array_keys( $this->modules ) as $module_id ) {
			$module_defaults[ $module_id ] = '0';
		}

		// 2. Valores por defecto de configuración y sub-opciones internas de cada módulo
		$defaults = array_merge(
			$module_defaults,
			array(
				// Módulos explícitos (0 = desactivado por defecto)
				'login-customizer'          => '0',
				'hide-login'                => '0',
				'ssl-fixer'                 => '0',
				'woo-dni'                   => '0',
				'woo-catalog'               => '0',
				'woo-address-autofill'      => '0',
				'woo-zoom'                  => '0',
				'duplicator'                => '0',
				'snippets'                  => '0',
				'performance'               => '0',
				'svg-support'               => '0',
				'image-optimizer'           => '0',
				'seo'                       => '0',
				'sitemap-xml'               => '0',
				'disable-comments'          => '0',
				'security-hardening'        => '0',
				'envato-importer'           => '0',
				'smtp'                      => '0',
				'hide_admin_bar'            => '0',
				'dashboard_cleaner'         => '0',
				'bot-blocker'               => '0',
				'integrations'              => '0',
				'initial-setup'             => '0',
				'post-csv-importer'         => '0',
				'anti-spam'                 => '0',
				'whatsapp'                  => '0',
				'reading-progress'          => '0',
				'conflict-detector'         => '0',
				'accessibility'             => '0',
				'silent-skin'               => '0',
				'woo-checkout-editor'       => '0',
				'woo-extra-options'         => '0',
				'woo-variation-swatches'    => '0',
				'woo-pdf-invoices'          => '0',
				'woo-live-search'           => '0',
				'woo-facets'                => '0',
				'woo-checkout-designer'     => '0',
				'woo-sale-badges'           => '0',
				'woo-email-designer'        => '0',
				'woo-promotions'            => '0',
				'woo_promotions'            => '0',
				'error-log-viewer'          => '0',
				'role-manager'              => '0',
				'cookie-consent'            => '0',
				'quick-pay'                 => '0',
				'qr-generator'              => '0',
				'client-studio'             => '0',
				'legal-pages'               => '0',
				'maintenance-mode'          => '0',
				'media-renamer'             => '0',
				'file-manager'              => '0',
				'woo-registration-forms'    => '0',
				'html-aria-fixer'           => '0',

				// Sub-opciones de Corrector Técnico ARIA & HTML (WCAG 2.1)
				'aria_fix_roles'            => '1',
				'aria_fix_hidden'           => '1',
				'aria_fix_empty_buttons'    => '1',
				'aria_fix_empty_links'      => '1',
				'aria_fix_inputs'           => '1',
				'aria_fix_decorative_imgs'  => '1',

				// Sub-opciones de Modo Mantenimiento & Próximamente
				'wpat_maintenance_mode_type'    => 'maintenance',
				'wpat_maintenance_status_code'  => '503',
				'wpat_maintenance_page_source'  => 'default',
				'wpat_maintenance_page_id'      => '',
				'wpat_maintenance_title'        => 'Sitio Web en Mantenimiento',
				'wpat_maintenance_message'      => 'Estamos realizando tareas de mejora y optimización. Volveremos a estar disponibles muy pronto. Gracias por tu paciencia.',
				'wpat_maintenance_ip_whitelist'  => '',
				'wpat_maintenance_roles_allowed' => array( 'administrator' ),
				'wpat_maintenance_bypass_token'  => '',
				'wpat_maintenance_show_admin_bar'=> '1',
				'wpat_maintenance_logo'         => '',
				'wpat_maintenance_bg_color'     => '#0f172a',
				'wpat_maintenance_contact_email'=> '',
				'wpat_maintenance_social_ig'    => '',
				'wpat_maintenance_social_fb'    => '',
				'wpat_maintenance_social_wa'    => '',

				// Sub-opciones de Optimizador de Imágenes y Textos ALT
				'image_optimizer_auto_convert'  => '1',
				'image_optimizer_quality'       => '82',
				'image_optimizer_max_width'     => '1920',
				'image_optimizer_max_height'    => '1920',
				'image_optimizer_keep_original' => '0',
				'image_optimizer_auto_alt'      => '1',
				'image_optimizer_alt_source'    => 'filename',

				// Sub-opciones de Renombrador de Archivos de Medios
				'wpat_media_auto_sanitize'      => '1',
				'wpat_media_update_posts'       => '1',
				'wpat_media_sync_title'         => '0',
				'wpat_media_sync_alt'           => '0',

				// Sub-opciones de Textos Legales RGPD / LSSI-CE
				'legal_titular'             => '',
				'legal_nombre_comercial'    => '',
				'legal_nif'                 => '',
				'legal_direccion'           => '',
				'legal_cp'                  => '',
				'legal_ciudad'              => '',
				'legal_provincia'           => '',
				'legal_pais'                => 'España',
				'legal_email_rgpd'          => '',
				'legal_telefono'            => '',
				'legal_registro_mercantil'  => '',
				'legal_dpd'                 => '',
				'legal_hosting'             => 'Proveedores con servidores ubicados en el Espacio Económico Europeo (EEE)',
				'legal_actividad'           => 'Prestación de servicios y comercio electrónico',
				'legal_site_url'            => '',
				'legal_site_name'           => '',
				'legal_aviso_page_url'      => '',
				'legal_privacy_page_url'    => '',
				'legal_cookies_page_url'    => '',
				'legal_condiciones_page_url'=> '',
				'legal_template_aviso'      => '',
				'legal_template_privacidad' => '',
				'legal_template_cookies'    => '',
				'legal_template_condiciones'=> '',

				// Sub-opciones internas de Client Studio (SaaS para Listados y Edición)
				'studio_density'            => 'comfortable',
				'studio_hover'              => 'subtle',
				'studio_pills'              => '1',
				'studio_show_thumbs'        => '1',
				'studio_sticky_header'      => '0',
				'studio_thumb_zoom'         => '1',
				'studio_post_types'         => array( 'post', 'page', 'product' ),
				'studio_roles'              => array( 'all' ),
				'woo_address_autofill_city' => '1',
				'woo_catalog_hide_price'    => '0',
				'woo_catalog_price_text'    => '',
				'woo_catalog_hide_cart'     => '0',
				'woo_catalog_wa_enable'     => '0',
				'woo_catalog_wa_phone'      => '',
				'woo_catalog_wa_message'    => 'Estoy interesado en el producto {product_title} ({product_url}). ¿Cómo podría comprarlo?',
				'woo_catalog_form_enable'   => '0',
				'woo_catalog_form_email'    => '',
				'woo-tools'                 => '0',
				'woo_tools_delete_images'   => '0',
				'woo_tools_sku_url'         => '0',
				'woo_tools_min_order_enabled'=> '0',
				'woo_tools_min_order_amount' => '0',
				'woo_tools_min_order_type'  => 'subtotal',
				'woo_tools_min_order_msg'   => 'El importe mínimo para realizar un pedido es de {min_order}. Tu pedido actual suma {current_order}.',
				'woo_tools_login_for_prices_enabled' => '0',
				'woo_tools_login_for_prices_text'    => 'Inicia sesión para ver precios',
				'woo_tools_login_for_prices_url'     => '',
				'woo_tools_auto_update_cart'         => '0',
				'woo_tools_hide_shipping_when_free'  => '0',
				'woo_tools_empty_cart_btn'           => '0',
				'woo_tools_hide_order_notes'         => '0',
				'woo_tools_disable_cart_links'       => '0',
				'woo_tools_open_products_new_tab'    => '0',
				'woo_tools_hide_shop_ordering'       => '0',
				'woo_tools_hide_shop_results_count'  => '0',
				'woo_tools_sold_individually'        => '0',
				'woo_tools_admin_order_sku_thumb'    => '0',
				'woo_tools_login_redirect_url'       => '',
				'woo_tools_logout_redirect_url'      => '',
				'duplicator_title_suffix'   => ' (Copia)',
				'duplicator_post_status'    => 'draft',
				'duplicator_redirect_to'    => 'edit',
				'duplicator_post_types'     => array( 'post', 'page', 'product' ),
				'duplicator_show_admin_bar' => '1',
				'duplicator_copy_taxonomies'=> '1',
				'duplicator_copy_meta'      => '1',
				'duplicator_copy_author'    => 'current',
				'duplicator_copy_date'      => 'current',
				'perf_disable_emojis'       => '1',
				'perf_cleanup_head'         => '1',
				'perf_heartbeat_control'    => 'slow',
				'perf_disable_jquery_migrate' => '1',
				'perf_disable_wc_cart_fragments' => '1',
				'perf_limit_revisions'      => '5',
				'perf_autosave_interval'    => '180',
				'perf_disable_dashicons'    => '1',
				'perf_disable_embeds'       => '1',
				'perf_anti_cls'             => '1',
				'perf_lcp_priority'         => '1',
				'perf_font_swap'            => '1',
				'svg_admin_only'            => '1',
				'svg_sanitize_strict'       => '1',
				'svg_generate_dimensions'   => '1',
				'image_optimizer_quality'       => '82',
				'image_optimizer_max_width'     => '1920',
				'image_optimizer_max_height'    => '1920',
				'image_optimizer_auto_convert'   => '1',
				'image_optimizer_keep_original'  => '0',
				'sitemap_include_posts'      => '1',
				'sitemap_include_pages'      => '1',
				'sitemap_include_products'   => '1',
				'sitemap_include_taxonomies' => '1',
				'sitemap_include_images'     => '1',
				'sitemap_exclude_urls'       => '',
				'disable_comments_mode'     => 'global',
				'disable_comments_global'   => '1',
				'disable_comments_posts'    => '0',
				'disable_comments_pages'    => '0',
				'disable_comments_media'    => '0',
				'disable_comments_cpts'     => array(),
				'disable_comments_keep_reviews' => '1',
				'ssl_redirect_method'       => 'php',
				'ssl_fix_mixed_content'     => '1',
				'ssl_enable_hsts'           => '1',
				'ssl_enable_csp'            => '1',
				'ssl_proxy_fix'             => '1',
				'sec_disable_file_edit'     => '0',
				'sec_block_uploads_php'     => '0',
				'sec_hide_wp_version'       => '0',
				'sec_generic_login_errors'  => '0',
				'sec_disable_indexes'       => '0',
				'sec_disable_user_enum'     => '0',
				'sec_disable_xmlrpc'        => '0',
				'sec_block_admin_user'      => '0',
				'sec_security_headers'      => '0',
				'security-auditor'          => '1',

				// Opciones de SMTP
				'smtp_host'                 => '',
				'smtp_port'                 => '25',
				'smtp_secure'               => 'none',
				'smtp_insecure'             => '0',
				'smtp_auth'                 => '0',
				'smtp_username'             => '',
				'smtp_password'             => '',
				'smtp_from_email'           => '',
				'smtp_from_name'            => '',
				'smtp_force_from'           => '0',
				'smtp_reply_to'             => '',
				'smtp_log_enabled'          => '1',

				// Opciones de Login Customizer
				'login_style'               => 'default',
				'login_logo'                => '',
				'login_bg_image'            => '',
				'login_bg_type'             => 'image',
				'login_bg_color'            => '#f0f0f0',
				'login_accent_color'        => '#2563eb',
				'login_hide_languages'      => '0',
				'login_footer_text'         => '',
				'admin_footer_text'         => '',
				'dashboard_cleaner'         => '0',
				'dashboard_welcome_title'   => 'Soporte y Gestión',
				'dashboard_welcome_text'    => 'Bienvenido al panel de administración de tu sitio web.',
				'dashboard_support_email'   => '',
				'db_card_seo'               => '1',
				'db_card_pages'             => '1',
				'db_card_posts'             => '1',
				'db_card_plugins'           => '1',
				'db_card_themes'            => '1',
				'db_card_users'             => '1',
				'db_card_db'                => '1',
				'db_card_tools'             => '1',
				'db_card_smtp'              => '1',
				'db_card_jet'               => '1',
				'db_card_woo'               => '1',
				'db_card_media'             => '1',
				'db_card_support'           => '1',

				// Opciones del Bloqueador de Bots
				'bot_blocker_limit'         => '15',
				'bot_blocker_timeframe'     => '300',
				'bot_blocker_duration'      => '24',
				'bot_blocker_whitelist'     => '',

				// Opciones de Anti-Spam
				'antispam_honeypot'          => '1',
				'antispam_time_check'       => '1',
				'antispam_max_links'        => '2',
				'antispam_block_cyrillic'   => '1',
				'antispam_keywords'         => '',

				// Opciones de Integraciones & Scripts
				'integrations_exclude_admins' => '0',
				'google_search_console_code'  => '',
				'bing_verification_code'      => '',
				'pinterest_verification_code' => '',
				'google_analytics_id'         => '',
				'gtm_container_id'            => '',
				'facebook_pixel_id'           => '',
				'clarity_project_id'          => '',
				'tiktok_pixel_id'             => '',
				'pinterest_tag_id'            => '',
				'header_custom_scripts'       => '',
				'body_custom_scripts'         => '',
				'footer_custom_scripts'       => '',
				'google_drive_token'          => '',
				'google_drive_folder'         => '',
				'dropbox_token'               => '',
				'onedrive_token'              => '',

				// Opciones de WhatsApp
				'whatsapp_enabled'            => '0',
				'whatsapp_phone'              => '',
				'whatsapp_message'            => '¡Hola! Quisiera más información sobre {title}.',
				'whatsapp_position'           => 'bottom-right',
				'whatsapp_offset_x'           => '20',
				'whatsapp_offset_y'           => '20',
				'whatsapp_bg_color'           => '#25D366',
				'whatsapp_tooltip'            => '',
				'whatsapp_agents'             => '',
				'whatsapp_devices'            => 'all',
				'whatsapp_pulse'              => '1',
				'whatsapp_track_events'       => '1',
				'whatsapp_popup_title'        => 'Contacta con nuestro equipo',
				'whatsapp_popup_subtitle'     => 'Selecciona un asesor para iniciar el chat',
				'whatsapp_work_hours'         => '',
				'whatsapp_hide_on_checkout'   => '0',

				// Opciones de Barra y Tiempo de Lectura
				'reading_bar_enabled'         => '1',
				'reading_bar_color'           => '#2563eb',
				'reading_bar_color_end'       => '',
				'reading_bar_height'          => '4',
				'reading_bar_position'        => 'top',
				'reading_bar_scope'           => 'article',
				'reading_bar_post_types'      => array( 'post' ),
				'reading_time_enabled'        => '1',
				'reading_time_wpm'            => '200',
				'reading_time_style'          => 'pill',
				'reading_time_label'          => 'Tiempo estimado de lectura: {time} min',

				// Opciones de Herramientas de Accesibilidad
				'accessibility_enabled'           => '0',
				'accessibility_position'          => 'bottom-left',
				'accessibility_offset_y'          => '25',
				'accessibility_bg_color'          => '#2563eb',
				'accessibility_text_zoom'         => '1',
				'accessibility_reading_guide'     => '1',
				'accessibility_big_cursor'        => '1',
				'accessibility_stop_animations'   => '1',
				'accessibility_text_spacing'      => '1',
				'accessibility_dyslexic_font'     => '1',
				'accessibility_grayscale'         => '1',
				'accessibility_high_contrast'     => '1',
				'accessibility_negative_contrast' => '1',
				'accessibility_light_bg'          => '1',
				'accessibility_underline_links'   => '1',
				'accessibility_readable_font'     => '1',

				// Opciones de Checkout Designer y Editor
				'woo_checkout_designer_layout'         => 'wpat-classic',
				'woo_checkout_designer_mobile_summary' => '1',
				'woo_checkout_designer_trust_badges'   => '1',
				'woo_checkout_designer_trust_text'     => 'Garantía de Devolución • Pago 100% Seguro • Envío Gratis',
				'woo_checkout_designer_email_fix'      => '1',
				'woo_checkout_designer_product_thumbs' => '1',
				'checkout_editor_enabled'         => '0',
				'checkout_nif_enabled'            => '1',
				'checkout_nif_required'           => '1',
				'checkout_nif_position'           => 'after_names',
				'checkout_disabled_fields'        => array(),
				'checkout_custom_fields'          => array(),

				// Opciones de Opciones Extra y Swatches de Variación
				'extra_options_enabled'           => '0',
				'extra_options_rules'             => array(),
				'variation_swatches_enabled'      => '0',
				'variation_swatches_shape'        => 'round',
				'variation_swatches_colors'       => '',

				// Opciones de Facturas PDF y Albaranes Automáticos
				'pdf_invoices_enabled'            => '0',
				'pdf_company_name'                => get_bloginfo( 'name' ),
				'pdf_company_nif'                 => '',
				'pdf_company_address'             => '',
				'pdf_company_footer'              => 'Gracias por su compra.',
				'pdf_invoice_prefix'              => 'FACT-' . date( 'Y' ) . '-',
				'pdf_invoice_next_num'            => '1',

				// Opciones de Buscador AJAX en Vivo
				'live_search_enabled'             => '0',
				'live_search_max_results'         => '5',
				'live_search_min_chars'           => '2',
				'live_search_show_thumb'          => '1',
				'live_search_show_price'          => '1',
				'live_search_show_sale_badge'     => '1',
				'live_search_show_stock'          => '1',
				'live_search_show_categories'     => '1',
				'live_search_show_sku'            => '1',
				'live_search_show_rating'         => '0',
				'live_search_show_excerpt'        => '0',
				'live_search_show_add_to_cart'    => '0',
				'live_search_show_meta'           => 'both',
				'live_search_auto_replace'        => '0',
				'live_search_placeholder'         => 'Buscar productos por nombre, SKU o categoría...',
				'live_search_open_new_tab'        => '0',
				'live_search_show_view_all'       => '1',
				'live_search_show_clear_btn'      => '1',
				'live_search_in_title'            => '1',
				'live_search_in_sku'              => '1',
				'live_search_in_gtin'             => '1',
				'live_search_in_id'               => '1',
				'live_search_in_categories'       => '1',
				'live_search_search_in_tags'      => '1',
				'live_search_in_attributes'       => '0',
				'live_search_in_short_desc'       => '0',
				'live_search_search_in_desc'      => '0',
				'live_search_custom_meta_keys'    => '',
				'live_search_filter_main_query'   => '1',

				// Opciones de Promociones Dinámicas y Descuentos
				'woo_promotions_rules'            => array(),

				// Opciones de Filtro por Facetas AJAX
				'facets_enabled'                  => '0',
				'facets_config'                   => array( 'sort', 'price', 'category', 'stock', 'rating' ),

				// Opciones de Badges y Etiquetas de Oferta
				'woo_sale_badge_shape'            => 'soft',
				'woo_sale_badge_text_type'        => 'custom',
				'woo_sale_badge_custom_text'      => '¡OFERTA!',
				'woo_sale_badge_bg_color'         => '#ef4444',
				'woo_sale_badge_txt_color'        => '#ffffff',
				'woo_sale_badge_font_size'        => '13',
				'woo_sale_badge_position'         => 'top-left',

				// Opciones de Hide Login
				'hide_login_slug'           => 'acceso',
				'hide_login_redirect'       => 'home',
				'hide_login_limit_attempts' => '0',
				'hide_login_max_attempts'   => '3',
				'hide_login_lockout'        => '120',
				'hide_login_captcha'        => '0',

				// Opciones de WooCommerce Gallery Zoom
				'woo_zoom_disable_zoom'     => '0',
				'woo_zoom_disable_lightbox' => '0',
				'woo_zoom_disable_slider'   => '0',

				// Opciones de visibilidad de las tarjetas del escritorio
				'db_card_seo'               => '1',
				'db_card_pages'             => '1',
				'db_card_posts'             => '1',
				'db_card_plugins'           => '1',
				'db_card_themes'            => '1',
				'db_card_users'             => '1',
				'db_card_db'                => '1',
				'db_card_tools'             => '1',
				'db_card_smtp'              => '1',
				'db_card_jet'               => '1',
				'db_card_woo'               => '1',
				'db_card_media'             => '1',
				'db_card_support'           => '1',
				'dashboard_support_email'   => '',

				// Opciones de Marca Blanca (Silent Skin)
				'white_label_mode'                 => 'rename',
				'white_label_plugin_name'          => 'Herramientas del Sitio Web',
				'white_label_plugin_desc'          => 'Módulo de optimización, seguridad y utilidades para la administración de este sitio.',
				'white_label_author'               => 'Equipo de Desarrollo Web',
				'white_label_author_url'           => '',
				'white_label_menu_title'           => 'Herramientas Web',
				'white_label_menu_icon'            => 'dashicons-admin-generic',
				'white_label_hide_from_non_admins' => '1',
				'white_label_allowed_users'        => '',
				'white_label_prevent_deactivation' => '0',

				// Opciones de Restringir Barra & Acceso Admin
				'admin_bar_hide_mode'                => 'all_except_admin',
				'admin_bar_hidden_roles'             => array( 'subscriber', 'customer' ),
				'admin_access_restrict_enabled'      => '1',
				'admin_access_restricted_roles'      => array( 'subscriber', 'customer' ),
				'admin_access_redirect_to'           => 'home',
				'admin_access_custom_redirect_url'   => '',
				'admin_access_excluded_users'        => '',
				'admin_bar_remove_wp_logo'           => '1',
				'admin_bar_remove_comments'          => '0',
				'admin_bar_remove_new_content'       => '0',
				'admin_bar_remove_updates'           => '0',
				'admin_bar_remove_customize'         => '0',

				// Opciones de Banner de Cookies y RGPD
				'cookie_consent_gcm'                 => '1',
				'cookie_consent_layout'              => 'layout-bar',
				'cookie_consent_floating_pos'        => 'bottom-left',
				'cookie_consent_title'               => 'Gestionar Consentimiento de Cookies',
				'cookie_consent_text'                => 'Utilizamos cookies propias y de terceros para fines analíticos y para mostrarle publicidad personalizada según su navegación. Puede aceptar todas las cookies, rechazarlas o configurar sus preferencias.',
				'cookie_consent_btn_accept'          => 'Aceptar Todas',
				'cookie_consent_btn_reject'          => 'Rechazar Todas',
				'cookie_consent_btn_settings'        => 'Configurar Preferencias',
				'cookie_consent_policy_url'          => '',
				'cookie_consent_cookie_policy_url'   => '',
				'cookie_consent_privacy_policy_url'  => '',
				'cookie_consent_legal_notice_url'    => '',
				'cookie_consent_revoke_badge'        => '1',
				'cookie_consent_revoke_badge_pos'    => 'bottom-left',
				'cookie_consent_revoke_custom_icon'  => '',
				'cookie_consent_version'             => '1.0',
				'cookie_consent_bg_color'            => '#1e293b',
				'cookie_consent_text_color'          => '#f8fafc',
				'cookie_consent_btn_accept_bg'       => '#2563eb',
				'cookie_consent_btn_accept_text'     => '#ffffff',
				'cookie_consent_btn_reject_bg'       => '#475569',
				'cookie_consent_btn_reject_text'     => '#ffffff',

				// Opciones de Venta Directa & Pagos Rápidos (Quick Pay)
				'qp_currency'                        => 'EUR',
				'qp_currency_symbol'                 => '€',
				'qp_currency_pos'                    => 'right',
				'qp_default_tax_rate'                => '21',
				'qp_company_name'                    => '',
				'qp_company_cif'                     => '',
				'qp_company_address'                 => '',
				'qp_invoice_prefix'                  => 'FAC-' . date( 'Y' ) . '-',
				'qp_primary_color'                   => '#2563eb',
				'qp_stripe_enabled'                  => '1',
				'qp_stripe_mode'                     => 'test',
				'qp_stripe_test_pub_key'             => '',
				'qp_stripe_test_sec_key'             => '',
				'qp_stripe_live_pub_key'             => '',
				'qp_stripe_live_sec_key'             => '',
				'qp_redsys_enabled'                  => '0',
				'qp_redsys_mode'                     => 'test',
				'qp_redsys_fuc'                      => '',
				'qp_redsys_terminal'                 => '1',
				'qp_redsys_key'                      => '',
				'qp_bizum_enabled'                   => '1',
				'qp_bizum_type'                      => 'redsys',
				'qp_bizum_redsys_custom'             => '0',
				'qp_bizum_redsys_fuc'                => '',
				'qp_bizum_redsys_terminal'           => '1',
				'qp_bizum_redsys_key'                => '',
				'qp_bizum_phone'                     => '',
				'qp_bizum_instructions'              => '',
				'qp_paypal_enabled'                  => '0',
				'qp_paypal_mode'                     => 'test',
				'qp_paypal_email'                    => '',
				'qp_bank_enabled'                    => '0',
				'qp_bank_iban'                       => '',
				'qp_bank_holder'                     => '',
				'qp_bank_instructions'               => '',
				'qp_require_billing_address'         => '1',
				'qp_require_phone'                   => '1',
				'qp_require_dni'                     => '1',

				// Opciones de Compra Directa & Saltar Carrito (Direct Checkout)
				'woo-direct-checkout'                => '0',
				'woo_dc_mode'                        => 'replace',
				'woo_dc_button_text'                 => 'Comprar Ahora',
				'woo_dc_archive_button_text'         => 'Comprar Ya',
				'woo_dc_dual_button_text'            => '⚡ Comprar Ahora',
				'woo_dc_btn_bg'                      => '#059669',
				'woo_dc_btn_color'                   => '#ffffff',
				'woo_dc_empty_cart'                  => '0',
				'woo_dc_redirect_cart_page'          => '0',
				'woo_dc_archives'                    => '1',
				'woo_dc_applies_to'                  => 'all',
				'woo_dc_included_products'           => array(),
				'woo_dc_excluded_products'           => array(),
				'woo_dc_included_categories'         => array(),
				'woo_dc_excluded_categories'         => array(),

				// Opciones de Recuperador de Carritos Abandonados
				'woo-abandoned-cart'                 => '0',
				'wpat_ac_cutoff_time'                => '20',
				'wpat_ac_batch_size'                 => '15',
				'wpat_ac_prune_days'                 => '30',
				'wpat_ac_from_name'                  => '',
				'wpat_ac_from_email'                 => '',
				'wpat_ac_reply_to'                   => '',
				'wpat_ac_email_btn_color'            => '#2563eb',
				'wpat_ac_email_logo'                 => '',
				'wpat_ac_email_footer'               => '',
				'wpat_ac_email_1_enabled'            => '1',
				'wpat_ac_email_1_delay_val'          => '1',
				'wpat_ac_email_1_delay_unit'         => 'hours',
				'wpat_ac_email_1_subject'            => '¿Olvidaste algo? Tu carrito te está esperando',
				'wpat_ac_email_1_heading'            => 'Has dejado artículos en tu carrito',
				'wpat_ac_email_1_message'            => 'Hola {customer_name}, notamos que agregaste productos a tu carrito pero no completaste tu pedido. No te preocupes, los hemos guardado para ti para que puedas continuar cuando quieras.',
				'wpat_ac_email_1_coupon_enable'      => '0',
				'wpat_ac_email_1_coupon_type'        => 'percent',
				'wpat_ac_email_1_coupon_amount'      => '10',
				'wpat_ac_email_1_coupon_expiry'      => '48',
				'wpat_ac_email_1_btn_text'           => 'Recuperar mi pedido →',
				'wpat_ac_email_2_enabled'            => '1',
				'wpat_ac_email_2_delay_val'          => '24',
				'wpat_ac_email_2_delay_unit'         => 'hours',
				'wpat_ac_email_2_subject'            => '¿Aún interesado? Tus artículos se están agotando',
				'wpat_ac_email_2_heading'            => 'Tu carrito está a punto de caducar',
				'wpat_ac_email_2_message'            => 'Hola {customer_name}, los productos que guardaste en tu carrito tienen alta demanda. Haz clic en el botón de abajo para recuperarlos antes de que se agoten las existencias.',
				'wpat_ac_email_2_coupon_enable'      => '0',
				'wpat_ac_email_2_coupon_type'        => 'percent',
				'wpat_ac_email_2_coupon_amount'      => '10',
				'wpat_ac_email_2_coupon_expiry'      => '48',
				'wpat_ac_email_2_btn_text'           => 'Completar mi compra ahora →',
				'wpat_ac_email_3_enabled'            => '0',
				'wpat_ac_email_3_delay_val'          => '72',
				'wpat_ac_email_3_delay_unit'         => 'hours',
				'wpat_ac_email_3_subject'            => '¡Última oportunidad! Descuento exclusivo para tu carrito',
				'wpat_ac_email_3_heading'            => 'Te regalamos un cupón para completar tu pedido',
				'wpat_ac_email_3_message'            => 'Hola {customer_name}, queremos que disfrutes de tu compra. Por eso hemos creado un cupón exclusivo para ti con {discount_value} que puedes aplicar inmediatamente.',
				'wpat_ac_email_3_coupon_enable'      => '1',
				'wpat_ac_email_3_coupon_type'        => 'percent',
				'wpat_ac_email_3_coupon_amount'      => '10',
				'wpat_ac_email_3_coupon_expiry'      => '48',
				'wpat_ac_email_3_btn_text'           => 'Aprovechar mi descuento ahora →',
			)
		);

		// 3. Garantía absoluta: Asegurar que todo módulo en $this->modules esté en '0' si no existe en la base de datos
		foreach ( array_keys( $this->modules ) as $module_id ) {
			$defaults[ $module_id ] = '0';
		}

		$saved = get_option( 'wpat_settings', array() );

		return wp_parse_args( $saved, $defaults );
	}
}

// Arrancar plugin
WPAT_Main::get_instance();
