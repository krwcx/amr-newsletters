<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/admin
 */

/**
 * Admin menus, subscriber management and settings.
 */
class Amr_Newsletters_Admin {

	/**
	 * Subscribers (list) page slug.
	 */
	const PAGE = 'amr-newsletters';

	/**
	 * Settings page slug.
	 */
	const PAGE_SETTINGS = 'amr-newsletters-settings';

	/**
	 * Plugin name.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Initialize the class.
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the admin menus.
	 */
	public function add_menus() {
		add_menu_page(
			__( 'Newsletters', 'amr-newsletters' ),
			__( 'Newsletters', 'amr-newsletters' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_list_page' ),
			'dashicons-email-alt',
			26
		);

		add_submenu_page(
			self::PAGE,
			__( 'Subscribers', 'amr-newsletters' ),
			__( 'Subscribers', 'amr-newsletters' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_list_page' )
		);

		add_submenu_page(
			self::PAGE,
			__( 'Settings', 'amr-newsletters' ),
			__( 'Settings', 'amr-newsletters' ),
			'manage_options',
			self::PAGE_SETTINGS,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin assets on the plugin screens.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, $this->plugin_name ) ) {
			return;
		}

		wp_enqueue_style(
			$this->plugin_name,
			AMR_NEWSLETTERS_URL . 'admin/css/amr-newsletters-admin.css',
			array(),
			Amr_Newsletters::asset_version( 'admin/css/amr-newsletters-admin.css' ),
			'all'
		);

		wp_enqueue_script(
			$this->plugin_name,
			AMR_NEWSLETTERS_URL . 'admin/js/amr-newsletters-admin.js',
			array(),
			Amr_Newsletters::asset_version( 'admin/js/amr-newsletters-admin.js' ),
			true
		);
	}

	/**
	 * Register the settings option.
	 */
	public function register_settings() {
		register_setting(
			'amr_newsletters_settings_group',
			Amr_Newsletters_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Amr_Newsletters_Settings', 'sanitize' ),
				'default'           => Amr_Newsletters_Settings::defaults(),
			)
		);
	}

	/**
	 * Handle add / edit / delete form submissions (PRG pattern).
	 */
	public function handle_actions() {
		if ( ! isset( $_POST['amr_nl_action'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['amr_nl_action'] ) );

		if ( 'save' === $action ) {
			$this->handle_save();
		} elseif ( 'delete' === $action ) {
			$this->handle_delete();
		}
	}

	/**
	 * Save a subscriber (add or edit).
	 */
	private function handle_save() {
		check_admin_referer( 'amr_nl_save' );

		$id    = isset( $_POST['amr_nl_id'] ) ? absint( wp_unslash( $_POST['amr_nl_id'] ) ) : 0;
		$email = isset( $_POST['amr_nl_email'] ) ? sanitize_email( wp_unslash( $_POST['amr_nl_email'] ) ) : '';
		$name  = isset( $_POST['amr_nl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['amr_nl_name'] ) ) : '';

		if ( empty( $email ) || ! is_email( $email ) ) {
			$this->redirect( 'invalid_email', $id ? array( 'action' => 'edit', 'id' => $id ) : array( 'action' => 'add' ) );
		}

		$existing = Amr_Newsletters_Storage::find_by_email( $email );
		if ( $existing && (int) $existing['id'] !== $id ) {
			$this->redirect( 'duplicate', $id ? array( 'action' => 'edit', 'id' => $id ) : array( 'action' => 'add' ) );
		}

		$now = current_time( 'mysql' );

		if ( $id ) {
			$row = Amr_Newsletters_Storage::find( $id );
			if ( ! $row ) {
				$this->redirect( 'not_found' );
			}

			$data = array(
				'email'  => $email,
				'name'   => $name,
				'status' => 'confirmed',
			);

			if ( empty( $row['token'] ) ) {
				$data['token'] = $this->generate_token();
			}

			if ( empty( $row['confirmed_at'] ) ) {
				$data['confirmed_at'] = $now;
			}

			Amr_Newsletters_Storage::update( $id, $data );
			$this->redirect( 'updated' );
		}

		Amr_Newsletters_Storage::insert(
			array(
				'email'        => $email,
				'name'         => $name,
				'status'       => 'confirmed',
				'token'        => $this->generate_token(),
				'created_at'   => $now,
				'confirmed_at' => $now,
				'ip'           => '',
			)
		);

		$this->redirect( 'added' );
	}

	/**
	 * Delete a subscriber.
	 */
	private function handle_delete() {
		$id = isset( $_POST['amr_nl_id'] ) ? absint( wp_unslash( $_POST['amr_nl_id'] ) ) : 0;

		check_admin_referer( 'amr_nl_delete_' . $id );

		if ( $id ) {
			Amr_Newsletters_Storage::delete( $id );
		}

		$this->redirect( 'deleted' );
	}

	/**
	 * Render the subscribers screen (list, add or edit).
	 */
	public function render_list_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( in_array( $action, array( 'add', 'edit' ), true ) ) {
			$this->render_form_page( $action );
			return;
		}

		$subscribers = Amr_Newsletters_Storage::all();
		usort(
			$subscribers,
			static function ( $a, $b ) {
				return (int) $b['id'] <=> (int) $a['id'];
			}
		);

		$notice = $this->current_notice();

		require AMR_NEWSLETTERS_DIR . 'admin/partials/amr-newsletters-admin-list.php';
	}

	/**
	 * Render the add / edit form.
	 *
	 * @param string $action Either "add" or "edit".
	 */
	private function render_form_page( $action ) {
		$id         = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$subscriber = ( 'edit' === $action && $id ) ? Amr_Newsletters_Storage::find( $id ) : null;

		if ( 'edit' === $action && ! $subscriber ) {
			$notice = array(
				'type'    => 'error',
				'message' => __( 'The requested subscriber could not be found.', 'amr-newsletters' ),
			);
			$subscribers = Amr_Newsletters_Storage::all();
			require AMR_NEWSLETTERS_DIR . 'admin/partials/amr-newsletters-admin-list.php';
			return;
		}

		$notice = $this->current_notice();

		require AMR_NEWSLETTERS_DIR . 'admin/partials/amr-newsletters-admin-form.php';
	}

	/**
	 * Render the settings screen.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Amr_Newsletters_Settings::all();
		$file     = Amr_Newsletters_Storage::file();
		$count    = Amr_Newsletters_Storage::count();
		$export   = wp_nonce_url(
			add_query_arg( 'action', 'amr_newsletters_export', admin_url( 'admin-post.php' ) ),
			'amr_newsletters_export'
		);

		require AMR_NEWSLETTERS_DIR . 'admin/partials/amr-newsletters-admin-settings.php';
	}

	/**
	 * Stream the subscribers CSV as a download.
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'amr-newsletters' ), 403 );
		}

		check_admin_referer( 'amr_newsletters_export' );

		Amr_Newsletters_Storage::ensure();
		$file = Amr_Newsletters_Storage::file();

		if ( ! file_exists( $file ) ) {
			wp_die( esc_html__( 'No subscribers file found.', 'amr-newsletters' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="amr-newsletters-subscribers.csv"' );

		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Add a "Settings" link on the plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_plugin_setting_link( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SETTINGS );

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'amr-newsletters' ) . '</a>' );

		return $links;
	}

	/**
	 * Resolve the current admin notice from the query string.
	 *
	 * @return array|null
	 */
	private function current_notice() {
		$key = isset( $_GET['amr_nl_notice'] ) ? sanitize_key( wp_unslash( $_GET['amr_nl_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $key ) {
			return null;
		}

		$map = array(
			'added'         => array( 'success', __( 'Subscriber added.', 'amr-newsletters' ) ),
			'updated'       => array( 'success', __( 'Subscriber updated.', 'amr-newsletters' ) ),
			'deleted'       => array( 'success', __( 'Subscriber deleted.', 'amr-newsletters' ) ),
			'duplicate'     => array( 'error', __( 'That email address is already subscribed.', 'amr-newsletters' ) ),
			'invalid_email' => array( 'error', __( 'Please enter a valid email address.', 'amr-newsletters' ) ),
			'not_found'     => array( 'error', __( 'The requested subscriber could not be found.', 'amr-newsletters' ) ),
		);

		if ( ! isset( $map[ $key ] ) ) {
			return null;
		}

		return array(
			'type'    => $map[ $key ][0],
			'message' => $map[ $key ][1],
		);
	}

	/**
	 * Redirect back to the subscribers screen with a notice.
	 *
	 * @param string $notice Notice key.
	 * @param array  $args   Extra query args.
	 */
	private function redirect( $notice, $args = array() ) {
		$args = array_merge(
			array(
				'page'          => self::PAGE,
				'amr_nl_notice' => $notice,
			),
			$args
		);

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Generate an opaque token.
	 *
	 * @return string
	 */
	private function generate_token() {
		return bin2hex( random_bytes( 20 ) );
	}
}
