<?php
/**
 * The core plugin class.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Define the core functionality of the plugin.
 */
class Amr_Newsletters {

	/**
	 * Hook registrar.
	 *
	 * @var Amr_Newsletters_Loader
	 */
	protected $loader;

	/**
	 * Unique plugin identifier.
	 *
	 * @var string
	 */
	protected $plugin_name;

	/**
	 * Current plugin version.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Set up the plugin and register hooks.
	 */
	public function __construct() {
		$this->version     = defined( 'AMR_NEWSLETTERS_VERSION' ) ? AMR_NEWSLETTERS_VERSION : '0.1.0';
		$this->plugin_name = AMR_NEWSLETTERS_SLUG;
	}

	/**
	 * Load dependencies and wire up hooks.
	 */
	public function boot() {
		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();

		$this->loader->run();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		$files = array(
			'includes/class-amr-newsletters-loader.php',
			'includes/class-amr-newsletters-i18n.php',
			'includes/class-amr-newsletters-settings.php',
			'includes/class-amr-newsletters-storage.php',
			'includes/class-amr-newsletters-mailer.php',
			'includes/class-amr-newsletters-front.php',
			'includes/class-amr-newsletters-admin.php',
			'public/class-amr-newsletters-public.php',
		);

		foreach ( $files as $file ) {
			require_once AMR_NEWSLETTERS_DIR . $file;
		}

		$this->loader = new Amr_Newsletters_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 */
	private function set_locale() {
		$plugin_i18n = new Amr_Newsletters_i18n();

		$this->loader->add_action( 'init', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area.
	 */
	private function define_admin_hooks() {
		$admin = new Amr_Newsletters_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_menu', $admin, 'add_menus' );
		$this->loader->add_action( 'admin_init', $admin, 'register_settings' );
		$this->loader->add_action( 'admin_init', $admin, 'handle_actions' );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_assets' );
		$this->loader->add_filter( 'plugin_action_links_' . AMR_NEWSLETTERS_BASENAME, $admin, 'add_plugin_setting_link' );
		$this->loader->add_action( 'admin_post_amr_newsletters_export', $admin, 'handle_export' );
	}

	/**
	 * Register all of the hooks related to the public-facing area.
	 */
	private function define_public_hooks() {
		$public = new Amr_Newsletters_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );

		$front = new Amr_Newsletters_Front();

		add_shortcode( 'amr_newsletters', array( $front, 'render_shortcode' ) );

		// AJAX subscription handler.
		$this->loader->add_action( 'wp_ajax_amr_newsletters_subscribe', $front, 'ajax_subscribe' );
		$this->loader->add_action( 'wp_ajax_nopriv_amr_newsletters_subscribe', $front, 'ajax_subscribe' );

		// Non-JS fallback + confirmation + unsubscribe (admin-post.php endpoints).
		$this->loader->add_action( 'admin_post_amr_newsletters_subscribe', $front, 'handle_subscribe_post' );
		$this->loader->add_action( 'admin_post_nopriv_amr_newsletters_subscribe', $front, 'handle_subscribe_post' );
		$this->loader->add_action( 'admin_post_amr_newsletters_confirm', $front, 'handle_confirm' );
		$this->loader->add_action( 'admin_post_nopriv_amr_newsletters_confirm', $front, 'handle_confirm' );
		$this->loader->add_action( 'admin_post_amr_newsletters_unsubscribe', $front, 'handle_unsubscribe' );
		$this->loader->add_action( 'admin_post_nopriv_amr_newsletters_unsubscribe', $front, 'handle_unsubscribe' );

		$this->loader->add_action( 'wp_footer', $front, 'render_notice' );
	}

	/**
	 * Cache-busting version for a plugin asset.
	 *
	 * @param string $relative Path relative to the plugin directory.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$file = AMR_NEWSLETTERS_DIR . ltrim( (string) $relative, '/' );

		if ( file_exists( $file ) ) {
			return AMR_NEWSLETTERS_VERSION . '.' . filemtime( $file );
		}

		return AMR_NEWSLETTERS_VERSION;
	}

	/**
	 * Run the loader to execute all hooks with WordPress.
	 *
	 * Booting is deferred to `plugins_loaded` for consistency with the other
	 * amr-* plugins.
	 */
	public function run() {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 10 );
	}

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The hook loader.
	 *
	 * @return Amr_Newsletters_Loader
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Plugin version.
	 *
	 * @return string
	 */
	public function get_version() {
		return $this->version;
	}
}
