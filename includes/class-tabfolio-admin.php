<?php
/**
 * Admin: product tab editor, global tabs, settings, importer.
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class TabFolio_Admin
 */
class TabFolio_Admin {

	/**
	 * User meta key remembering that a user dismissed the legacy-plugin notice.
	 */
	const DISMISS_LEGACY_META = 'tabfolio_legacy_notice_dismissed';

	/**
	 * How long a result notice stays available after a save or import, in seconds.
	 */
	const NOTICE_TTL = 120;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_product_tabs' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_tabfolio_save_global', array( $this, 'handle_save_global' ) );
		add_action( 'admin_post_tabfolio_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_tabfolio_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_tabfolio_dismiss_legacy_notice', array( $this, 'handle_dismiss_legacy_notice' ) );
		// Scoped: on the Plugins screen through this hook, and inside the TabFolio
		// pages directly. Never on unrelated admin screens.
		add_action( 'admin_notices', array( $this, 'plugins_screen_notice' ) );
	}

	/**
	 * Enqueue admin assets on the screens we use.
	 *
	 * @param string $hook Current admin page.
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_product = 'product' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		$is_tabfolio = false !== strpos( (string) $hook, 'tabfolio' );

		if ( ! $is_product && ! $is_tabfolio ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'tabfolio-admin', TABFOLIO_URL . 'assets/admin.js', array( 'jquery' ), TABFOLIO_VERSION, true );
		wp_enqueue_style( 'tabfolio-admin', TABFOLIO_URL . 'assets/admin.css', array(), TABFOLIO_VERSION );
	}

	/**
	 * Register the product meta box.
	 */
	public function add_meta_box() {
		add_meta_box(
			'tabfolio-product-tabs',
			__( 'TabFolio: product tabs', 'tabfolio-product-tabs' ),
			array( $this, 'render_meta_box' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Render one row of the repeatable tab editor.
	 *
	 * @param string $prefix Field name prefix.
	 * @param array  $tab    Tab data.
	 * @param int    $index  Row index.
	 */
	private function render_row( $prefix, $tab, $index ) {
		$tab  = wp_parse_args(
			(array) $tab,
			array(
				'id'         => '',
				'title'      => '',
				'content'    => '',
				'priority'   => 20 + $index,
				'enabled'    => true,
				'apply_all'  => false,
				'categories' => array(),
			)
		);
		$name = $prefix . '[' . $index . ']';
		?>
		<div class="tabfolio-row">
			<div class="tabfolio-row-head">
				<span class="tabfolio-handle" aria-hidden="true">≡</span>
				<input type="text" class="tabfolio-title" name="<?php echo esc_attr( $name ); ?>[title]"
					value="<?php echo esc_attr( $tab['title'] ); ?>"
					placeholder="<?php echo esc_attr__( 'Tab title, e.g. Ingredients', 'tabfolio-product-tabs' ); ?>" />
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $tab['id'] ); ?>" />
				<input type="number" class="tabfolio-priority" name="<?php echo esc_attr( $name ); ?>[priority]"
					value="<?php echo esc_attr( (int) $tab['priority'] ); ?>" step="1" title="<?php esc_attr_e( 'Order', 'tabfolio-product-tabs' ); ?>" />
				<button type="button" class="button tabfolio-move-up" aria-label="<?php esc_attr_e( 'Move up', 'tabfolio-product-tabs' ); ?>">↑</button>
				<button type="button" class="button tabfolio-move-down" aria-label="<?php esc_attr_e( 'Move down', 'tabfolio-product-tabs' ); ?>">↓</button>
				<button type="button" class="button tabfolio-remove" aria-label="<?php esc_attr_e( 'Remove tab', 'tabfolio-product-tabs' ); ?>">×</button>
			</div>
			<textarea class="tabfolio-content" name="<?php echo esc_attr( $name ); ?>[content]" rows="6"
				placeholder="<?php echo esc_attr__( 'Tab content. Text, images and shortcodes are allowed.', 'tabfolio-product-tabs' ); ?>"><?php echo esc_textarea( $tab['content'] ); ?></textarea>
			<?php if ( 'tabfolio_global' === $prefix ) : ?>
				<p class="tabfolio-scope">
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[apply_all]" value="1" <?php checked( ! empty( $tab['apply_all'] ) ); ?> />
						<?php esc_html_e( 'Show on every product', 'tabfolio-product-tabs' ); ?>
					</label>
					<select name="<?php echo esc_attr( $name ); ?>[categories][]" multiple size="4" class="tabfolio-categories">
						<?php
						$terms = get_terms(
							array(
								'taxonomy'   => 'product_cat',
								'hide_empty' => false,
							)
						);
						if ( ! is_wp_error( $terms ) ) {
							foreach ( $terms as $term ) {
								printf(
									'<option value="%1$d"%2$s>%3$s</option>',
									(int) $term->term_id,
									in_array( (int) $term->term_id, array_map( 'absint', (array) $tab['categories'] ), true ) ? ' selected="selected"' : '',
									esc_html( $term->name )
								);
							}
						}
						?>
					</select>
					<span class="description"><?php esc_html_e( 'Otherwise pick the product categories it applies to.', 'tabfolio-product-tabs' ); ?></span>
				</p>
			<?php endif; ?>
			<label class="tabfolio-enabled">
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $tab['enabled'] ) ); ?> />
				<?php esc_html_e( 'Visible', 'tabfolio-product-tabs' ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Render the product meta box.
	 *
	 * @param WP_Post $post Product.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'tabfolio_save_product', 'tabfolio_product_nonce' );
		$tabs = TabFolio_Store::get_product_tabs( $post->ID );
		?>
		<div class="tabfolio-editor" data-prefix="tabfolio_tabs">
			<p class="description">
				<?php esc_html_e( 'Tabs added here appear on this product page. Leave a title empty to drop a row. Drag order with the arrows or the order number.', 'tabfolio-product-tabs' ); ?>
			</p>
			<div class="tabfolio-rows">
				<?php
				$index = 0;
				foreach ( $tabs as $tab ) {
					$this->render_row( 'tabfolio_tabs', $tab, $index );
					$index++;
				}
				?>
			</div>
			<p>
				<button type="button" class="button button-secondary tabfolio-add"><?php esc_html_e( '+ Add tab', 'tabfolio-product-tabs' ); ?></button>
			</p>
			<template class="tabfolio-template">
				<?php $this->render_row( 'tabfolio_tabs', array(), 999 ); ?>
			</template>
		</div>
		<?php
	}

	/**
	 * Save product tabs.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save_product_tabs( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! $post instanceof WP_Post || 'product' !== $post->post_type ) {
			return;
		}
		if ( ! isset( $_POST['tabfolio_product_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['tabfolio_product_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'tabfolio_save_product' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = array();
		if ( isset( $_POST['tabfolio_tabs'] ) && is_array( $_POST['tabfolio_tabs'] ) ) {
			// Unslashed here; each field is sanitized in TabFolio_Store::sanitize_tab().
			$raw = wp_unslash( $_POST['tabfolio_tabs'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		TabFolio_Store::save_product_tabs( $post_id, $raw );
	}

	/**
	 * Admin menu: one visible TabFolio entry under WooCommerce, plus the
	 * Settings and Import screens reached from its own tabs.
	 */
	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'TabFolio', 'tabfolio-product-tabs' ),
			__( 'TabFolio', 'tabfolio-product-tabs' ),
			'manage_woocommerce',
			'tabfolio',
			array( $this, 'render_page_global' )
		);

		add_submenu_page(
			'woocommerce',
			__( 'TabFolio Settings', 'tabfolio-product-tabs' ),
			__( 'TabFolio Settings', 'tabfolio-product-tabs' ),
			'manage_woocommerce',
			'tabfolio-settings',
			array( $this, 'render_page_settings' )
		);

		add_submenu_page(
			'woocommerce',
			__( 'TabFolio Import', 'tabfolio-product-tabs' ),
			__( 'TabFolio Import', 'tabfolio-product-tabs' ),
			'manage_woocommerce',
			'tabfolio-import',
			array( $this, 'render_page_import' )
		);

		// Settings and Import are opened from the tabs on the TabFolio page only.
		remove_submenu_page( 'woocommerce', 'tabfolio-settings' );
		remove_submenu_page( 'woocommerce', 'tabfolio-import' );
	}

	/**
	 * Page frame: capability check, heading, tabs, pending notice, legacy warning.
	 *
	 * @param string $current Active tab key: global, settings or import.
	 */
	private function open_page( $current ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'tabfolio-product-tabs' ) );
		}

		$views = array(
			'global'   => array( __( 'Global tabs', 'tabfolio-product-tabs' ), admin_url( 'admin.php?page=tabfolio' ) ),
			'settings' => array( __( 'Settings', 'tabfolio-product-tabs' ), admin_url( 'admin.php?page=tabfolio-settings' ) ),
			'import'   => array( __( 'Import', 'tabfolio-product-tabs' ), admin_url( 'admin.php?page=tabfolio-import' ) ),
		);
		?>
		<div class="wrap tabfolio-wrap">
			<h1><?php esc_html_e( 'TabFolio for WooCommerce', 'tabfolio-product-tabs' ); ?></h1>
			<?php $this->render_flash_notice(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $views as $key => $view ) : ?>
					<a class="nav-tab<?php echo $key === $current ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( $view[1] ); ?>"><?php echo esc_html( $view[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php $this->legacy_active_notice(); ?>
		<?php
	}

	/**
	 * Close the page frame opened by open_page().
	 */
	private function close_page() {
		echo '</div>';
	}

	/**
	 * Transient key holding the current user's one-time result notice.
	 *
	 * @return string
	 */
	private function flash_key() {
		return 'tabfolio_notice_' . get_current_user_id();
	}

	/**
	 * Queue a one-time result notice shown on the next TabFolio page load.
	 *
	 * @param string $type    success or error.
	 * @param string $message Notice text.
	 */
	private function set_flash_notice( $type, $message ) {
		set_transient(
			$this->flash_key(),
			array(
				'type'    => 'error' === $type ? 'error' : 'success',
				'message' => $message,
			),
			self::NOTICE_TTL
		);
	}

	/**
	 * Print and clear the queued result notice (inside our own page).
	 */
	private function render_flash_notice() {
		$flash = get_transient( $this->flash_key() );
		if ( ! is_array( $flash ) || empty( $flash['message'] ) ) {
			return;
		}
		delete_transient( $this->flash_key() );

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( isset( $flash['type'] ) && 'error' === $flash['type'] ? 'error' : 'success' ),
			esc_html( $flash['message'] )
		);
	}

	/**
	 * Global tabs screen (the TabFolio submenu landing page).
	 */
	public function render_page_global() {
		$this->open_page( 'global' );
		$this->render_global();
		$this->close_page();
	}

	/**
	 * Settings screen.
	 */
	public function render_page_settings() {
		$this->open_page( 'settings' );
		$this->render_settings( TabFolio_Store::get_settings() );
		$this->close_page();
	}

	/**
	 * Import screen.
	 */
	public function render_page_import() {
		$this->open_page( 'import' );
		$this->render_import();
		$this->close_page();
	}

	/**
	 * Global tabs form.
	 */
	private function render_global() {
		$tabs = TabFolio_Store::get_global_tabs();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tabfolio_save_global" />
			<?php wp_nonce_field( 'tabfolio_save_global' ); ?>
			<div class="tabfolio-editor" data-prefix="tabfolio_global">
				<p class="description"><?php esc_html_e( 'Global tabs are reused across products. Apply one to every product, or pick product categories.', 'tabfolio-product-tabs' ); ?></p>
				<div class="tabfolio-rows">
					<?php
					$index = 0;
					foreach ( $tabs as $tab ) {
						$this->render_row( 'tabfolio_global', $tab, $index );
						$index++;
					}
					?>
				</div>
				<p><button type="button" class="button button-secondary tabfolio-add"><?php esc_html_e( '+ Add global tab', 'tabfolio-product-tabs' ); ?></button></p>
				<template class="tabfolio-template">
					<?php $this->render_row( 'tabfolio_global', array(), 999 ); ?>
				</template>
			</div>
			<?php submit_button( __( 'Save global tabs', 'tabfolio-product-tabs' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Settings form.
	 *
	 * @param array $settings Settings.
	 */
	private function render_settings( $settings ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tabfolio_save_settings" />
			<?php wp_nonce_field( 'tabfolio_save_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Hide default tabs', 'tabfolio-product-tabs' ); ?></th>
					<td>
						<label><input type="checkbox" name="hide_description" value="1" <?php checked( ! empty( $settings['hide_description'] ) ); ?> /> <?php esc_html_e( 'Description', 'tabfolio-product-tabs' ); ?></label><br />
						<label><input type="checkbox" name="hide_additional" value="1" <?php checked( ! empty( $settings['hide_additional'] ) ); ?> /> <?php esc_html_e( 'Additional information', 'tabfolio-product-tabs' ); ?></label><br />
						<label><input type="checkbox" name="hide_reviews" value="1" <?php checked( ! empty( $settings['hide_reviews'] ) ); ?> /> <?php esc_html_e( 'Reviews', 'tabfolio-product-tabs' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'On uninstall', 'tabfolio-product-tabs' ); ?></th>
					<td>
						<label><input type="checkbox" name="remove_data_on_uninstall" value="1" <?php checked( ! empty( $settings['remove_data_on_uninstall'] ) ); ?> /> <?php esc_html_e( 'Delete all TabFolio tabs and settings when the plugin is deleted', 'tabfolio-product-tabs' ); ?></label>
						<p class="description"><?php esc_html_e( 'Leave this off to keep your content if you reinstall later.', 'tabfolio-product-tabs' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tabfolio-empty"><?php esc_html_e( 'Message for an empty tab', 'tabfolio-product-tabs' ); ?></label></th>
					<td>
						<textarea id="tabfolio-empty" name="empty_tab_message" rows="3" class="large-text"><?php echo esc_textarea( $settings['empty_tab_message'] ); ?></textarea>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Import screen.
	 */
	private function render_import() {
		$yikes     = TabFolio_Migrator::count_products( TabFolio_Migrator::SOURCE_YIKES );
		$skyverge  = TabFolio_Migrator::count_products( TabFolio_Migrator::SOURCE_SKYVERGE );
		$yikes_all = (array) get_option( 'yikes_woo_reusable_products_tabs', array() );
		?>
		<h2><?php esc_html_e( 'Import from Custom Product Tabs', 'tabfolio-product-tabs' ); ?></h2>
		<p><?php esc_html_e( 'Moves existing tabs into TabFolio. Your old tabs stay untouched, so you can roll back by deactivating TabFolio.', 'tabfolio-product-tabs' ); ?></p>
		<table class="widefat striped">
			<tbody>
				<tr>
					<td><?php esc_html_e( 'Custom Product Tabs for WooCommerce (YIKES)', 'tabfolio-product-tabs' ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $yikes ) ); ?> <?php esc_html_e( 'products with tabs', 'tabfolio-product-tabs' ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tabfolio_import" />
							<input type="hidden" name="source" value="yikes" />
							<?php wp_nonce_field( 'tabfolio_import' ); ?>
							<button class="button button-primary" <?php disabled( 0 === $yikes ); ?>><?php esc_html_e( 'Import product tabs', 'tabfolio-product-tabs' ); ?></button>
						</form>
					</td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'YIKES reusable tabs', 'tabfolio-product-tabs' ); ?></td>
					<td><?php echo esc_html( number_format_i18n( count( $yikes_all ) ) ); ?> <?php esc_html_e( 'saved tabs', 'tabfolio-product-tabs' ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tabfolio_import" />
							<input type="hidden" name="source" value="yikes_global" />
							<?php wp_nonce_field( 'tabfolio_import' ); ?>
							<button class="button" <?php disabled( ! count( $yikes_all ) ); ?>><?php esc_html_e( 'Import as global tabs', 'tabfolio-product-tabs' ); ?></button>
						</form>
					</td>
				</tr>
				<tr>
					<td><?php esc_html_e( 'Custom Product Tabs Lite (SkyVerge)', 'tabfolio-product-tabs' ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $skyverge ) ); ?> <?php esc_html_e( 'products with tabs', 'tabfolio-product-tabs' ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tabfolio_import" />
							<input type="hidden" name="source" value="skyverge" />
							<?php wp_nonce_field( 'tabfolio_import' ); ?>
							<button class="button" <?php disabled( 0 === $skyverge ); ?>><?php esc_html_e( 'Import product tabs', 'tabfolio-product-tabs' ); ?></button>
						</form>
					</td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Save global tabs.
	 */
	public function handle_save_global() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tabfolio-product-tabs' ) );
		}
		check_admin_referer( 'tabfolio_save_global' );

		$raw = array();
		if ( isset( $_POST['tabfolio_global'] ) && is_array( $_POST['tabfolio_global'] ) ) {
			// Unslashed here; each field is sanitized in TabFolio_Store::sanitize_tab().
			$raw = wp_unslash( $_POST['tabfolio_global'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		TabFolio_Store::save_global_tabs( $raw );

		$this->set_flash_notice( 'success', __( 'Global tabs saved.', 'tabfolio-product-tabs' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=tabfolio' ) );
		exit;
	}

	/**
	 * Save settings.
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tabfolio-product-tabs' ) );
		}
		check_admin_referer( 'tabfolio_save_settings' );

		$hide_description   = isset( $_POST['hide_description'] ) ? (bool) sanitize_text_field( wp_unslash( $_POST['hide_description'] ) ) : false;
		$hide_additional    = isset( $_POST['hide_additional'] ) ? (bool) sanitize_text_field( wp_unslash( $_POST['hide_additional'] ) ) : false;
		$hide_reviews       = isset( $_POST['hide_reviews'] ) ? (bool) sanitize_text_field( wp_unslash( $_POST['hide_reviews'] ) ) : false;
		$remove_on_uninstall = isset( $_POST['remove_data_on_uninstall'] ) ? (bool) sanitize_text_field( wp_unslash( $_POST['remove_data_on_uninstall'] ) ) : false;
		$empty_message      = isset( $_POST['empty_tab_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['empty_tab_message'] ) ) : '';

		TabFolio_Store::update_settings(
			array(
				'hide_description'         => $hide_description,
				'hide_additional'          => $hide_additional,
				'hide_reviews'             => $hide_reviews,
				'empty_tab_message'        => $empty_message,
				'remove_data_on_uninstall' => $remove_on_uninstall,
			)
		);

		$this->set_flash_notice( 'success', __( 'Settings saved.', 'tabfolio-product-tabs' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=tabfolio-settings' ) );
		exit;
	}

	/**
	 * Run an import.
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tabfolio-product-tabs' ) );
		}
		check_admin_referer( 'tabfolio_import' );

		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';

		if ( 'yikes_global' === $source ) {
			$report  = TabFolio_Migrator::import_global_tabs_yikes();
			$message = sprintf(
				/* translators: 1: number of imported tabs, 2: number of skipped tabs */
				__( 'Imported %1$s global tabs. Skipped %2$s.', 'tabfolio-product-tabs' ),
				number_format_i18n( (int) $report['imported'] ),
				number_format_i18n( (int) $report['skipped'] )
			);
			$this->set_flash_notice( 'success', $message );
		} elseif ( in_array( $source, array( TabFolio_Migrator::SOURCE_YIKES, TabFolio_Migrator::SOURCE_SKYVERGE ), true ) ) {
			$report  = TabFolio_Migrator::import_products( $source );
			$message = sprintf(
				/* translators: 1: number of imported products, 2: number of imported tabs, 3: number of skipped products */
				__( 'Imported %1$s products (%2$s tabs). Skipped %3$s.', 'tabfolio-product-tabs' ),
				number_format_i18n( (int) $report['imported'] ),
				number_format_i18n( (int) $report['tabs'] ),
				number_format_i18n( (int) $report['skipped'] )
			);
			$this->set_flash_notice( 'success', $message );
		} else {
			$this->set_flash_notice( 'error', __( 'Nothing was imported: unknown import source.', 'tabfolio-product-tabs' ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=tabfolio-import' ) );
		exit;
	}

	/**
	 * Dismiss the legacy-plugin notice for the current user for good.
	 */
	public function handle_dismiss_legacy_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tabfolio-product-tabs' ) );
		}
		check_admin_referer( 'tabfolio_dismiss_legacy_notice' );

		update_user_meta( get_current_user_id(), self::DISMISS_LEGACY_META, 1 );

		$redirect = wp_get_referer();
		if ( ! $redirect ) {
			$redirect = admin_url( 'plugins.php' );
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Print the legacy-plugin warning on the Plugins screen only.
	 */
	public function plugins_screen_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}
		$this->legacy_active_notice();
	}

	/**
	 * Warn while a legacy tab plugin is still active: both would render the same tabs.
	 * Shown only on the TabFolio pages and the Plugins screen, and dismissible.
	 */
	public function legacy_active_notice() {
		$active = TabFolio_Migrator::active_sources();
		if ( ! $active || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), self::DISMISS_LEGACY_META, true ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url(
			add_query_arg( 'action', 'tabfolio_dismiss_legacy_notice', admin_url( 'admin-post.php' ) ),
			'tabfolio_dismiss_legacy_notice'
		);

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%1$s %2$s</p></div>',
			esc_html__( 'TabFolio: the old Custom Product Tabs plugin is still active. Deactivate it now that your tabs are imported, otherwise product pages show each tab twice.', 'tabfolio-product-tabs' ),
			'<a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Dismiss this notice', 'tabfolio-product-tabs' ) . '</a>'
		);
	}
}
