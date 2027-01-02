<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://elliottrichmond.co.uk
 * @since      1.0.0
 *
 * @package    Pizzapilot
 * @subpackage Pizzapilot/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Pizzapilot
 * @subpackage Pizzapilot/admin
 * @author     Elliott Richmond <elliott@squareonemd.co.uk>
 */
class Pizzapilot_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * Loaded on every admin screen because it styles the "Upgrade to Pro"
	 * menu item and plugins-list link, which appear everywhere in wp-admin,
	 * as well as the settings screens and the order meta box. Admin only;
	 * nothing here loads on the front end.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/pizzapilot-admin.css', array(), $this->version, 'all' );
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * Only loaded on the WooCommerce order edit screens, where it hides the
	 * duplicate PizzaPilot fields from the address display. Covers both the
	 * legacy post-based screen and the HPOS screen.
	 *
	 * @since    1.0.0
	 * @param    string $hook_suffix    The current admin page hook suffix.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		// Legacy order storage edits orders on post.php / post-new.php; HPOS
		// uses its own WooCommerce page. Bail early on everything else.
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		// post.php serves every post type, so confirm it is an order screen.
		$screen = get_current_screen();

		if ( ! $screen || ! in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/pizzapilot-admin.js', array( 'jquery' ), $this->version, true );
	}

	/**
	 * Display PizzaPilot delivery information in the order admin area.
	 *
	 * Shows the delivery type and time slot in a custom meta box on the order edit page.
	 *
	 * @since    1.0.0
	 * @param    WC_Order    $order    The order object. WooCommerce passes a
	 *                                 WC_Order on both legacy and HPOS screens;
	 *                                 reading ->ID from it triggers a notice.
	 * @return   void
	 */
	public function pizzapilot_display_order_meta( $order ) {
		$order = wc_get_order( $order );

		if ( ! $order ) {
			return;
		}

		$delivery_type = Pizzapilot_Helpers::get_order_delivery_type( $order );
		$delivery_time = Pizzapilot_Helpers::get_order_delivery_time( $order );

		// Don't display anything if no PizzaPilot data
		if ( empty( $delivery_type ) && empty( $delivery_time ) ) {
			return;
		}

		echo '<div class="pizzapilot-order-meta">';
		echo '<h3 class="pizzapilot-order-meta__title">' . esc_html__( 'PizzaPilot Delivery Details', 'pizzapilot' ) . '</h3>';

		if ( ! empty( $delivery_type ) ) {
			echo '<p><strong>' . esc_html__( 'Delivery Type:', 'pizzapilot' ) . '</strong> ';
			echo esc_html( Pizzapilot_Fulfilment::type_label( $delivery_type ) ) . '</p>';
		}

		if ( ! empty( $delivery_time ) ) {
			echo '<p><strong>' . esc_html( Pizzapilot_Fulfilment::time_heading( $delivery_type ) ) . ':</strong> ';
			echo esc_html( Pizzapilot_Helpers::get_order_delivery_time_label( $order ) ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Hide PizzaPilot fields from default WooCommerce order meta display.
	 *
	 * Prevents the checkout fields from showing in the shipping section
	 * since we display them in our custom meta box instead.
	 *
	 * @since    1.0.0
	 * @param    bool     $display   Whether to display the field.
	 * @param    string   $key       The field key.
	 * @param    object   $order     The order object.
	 * @return   bool                False to hide the field, true to show.
	 */
	public function pizzapilot_hide_checkout_field_display( $display, $key, $order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $order required by WC filter signature.
		// Hide PizzaPilot fields from the default display
		$fields_to_hide = array(
			'pizzapilot/delivery-type',
			'pizzapilot/delivery-time',
		);

		if ( in_array( $key, $fields_to_hide, true ) ) {
			return false;
		}

		return $display;
	}

	/**
	 * Keep the PizzaPilot fields out of WooCommerce's editable order fields.
	 *
	 * WooCommerce shows checkout fields on the order screen as dropdowns and
	 * saves them on every Update. Delivery Time only lists the slots still on
	 * offer, so for an order whose slot has passed (or is full, with Pro) the
	 * dropdown fell back to another time and Update saved it over the real
	 * one. The details are shown in the PizzaPilot Delivery Details box instead.
	 *
	 * @since    1.2.5
	 * @param    array $fields Shipping fields on the order screen.
	 * @return   array
	 */
	public function pizzapilot_remove_order_edit_fields( $fields ) {
		unset( $fields['pizzapilot/delivery-type'], $fields['pizzapilot/delivery-time'] );

		return $fields;
	}

	/**
	 * Add PizzaPilot column to orders list in admin.
	 *
	 * Adds a column showing delivery time slot to the orders table.
	 *
	 * @since    1.0.0
	 * @param    array    $columns    Existing columns.
	 * @return   array                Modified columns array.
	 */
	public function pizzapilot_add_order_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $column ) {
			$new_columns[ $key ] = $column;

			// Insert after order status column
			if ( 'order_status' === $key ) {
				$new_columns['pizzapilot_delivery'] = __( 'Delivery Slot', 'pizzapilot' );
			}
		}

		return $new_columns;
	}

	/**
	 * Populate PizzaPilot column content in orders list (CPT storage).
	 *
	 * Displays delivery type and time in the custom column.
	 *
	 * @since    1.0.0
	 * @param    string    $column    Column name.
	 * @param    int       $post_id   Order post ID.
	 * @return   void
	 */
	public function pizzapilot_order_column_content( $column, $post_id ) {
		if ( 'pizzapilot_delivery' !== $column ) {
			return;
		}

		$order = wc_get_order( $post_id );
		$this->render_delivery_column( $order );
	}

	/**
	 * Populate PizzaPilot column content in orders list (HPOS storage).
	 *
	 * Displays delivery type and time in the custom column for
	 * WooCommerce High-Performance Order Storage.
	 *
	 * @since    1.1.0
	 * @param    string    $column    Column name.
	 * @param    WC_Order  $order     The order object.
	 * @return   void
	 */
	public function pizzapilot_order_column_content_hpos( $column, $order ) {
		if ( 'pizzapilot_delivery' !== $column ) {
			return;
		}

		$this->render_delivery_column( $order );
	}

	/**
	 * Render the delivery slot column content for an order.
	 *
	 * Shared rendering logic used by both CPT and HPOS column callbacks.
	 *
	 * @since    1.1.0
	 * @access   private
	 * @param    WC_Order|false    $order    The order object or false.
	 * @return   void
	 */
	private function render_delivery_column( $order ) {
		if ( ! $order ) {
			echo '—';
			return;
		}

		$delivery_type = Pizzapilot_Helpers::get_order_delivery_type( $order );
		$delivery_time = Pizzapilot_Helpers::get_order_delivery_time( $order );

		if ( empty( $delivery_time ) ) {
			echo '—';
			return;
		}

		// Short format: "2:00pm-2:30pm"
		$display = sprintf(
			'<strong>%s</strong><br><small>%s</small>',
			esc_html( Pizzapilot_Fulfilment::type_label( $delivery_type ) ),
			esc_html( Pizzapilot_Slot_Format::times( $delivery_time, Pizzapilot_Helpers::get_order_delivery_end( $order ), 'orders_list' ) )
		);

		echo wp_kses_post( $display );
	}

	/**
	 * Add action links to the plugins list page.
	 *
	 * Adds Settings and Upgrade to Pro links next to the plugin name
	 * on the WordPress Plugins page.
	 *
	 * @since    1.1.0
	 * @param    array $links    Existing plugin action links.
	 * @return   array           Modified links array.
	 */
	public function pizzapilot_plugin_action_links( $links ) {
		$plugin_links = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=pizzapilot-settings' ) ) . '">' . esc_html__( 'Settings', 'pizzapilot' ) . '</a>',
		);

		if ( ! Pizzapilot_Helpers::pizzapilot_is_pro_active( 'Pizzapilot_Pro' ) ) {
			$plugin_links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=pizzapilot-upgrade' ) ) . '" class="pizzapilot-upgrade-link">' . esc_html__( 'Upgrade to Pro', 'pizzapilot' ) . '</a>';
		}

		return array_merge( $plugin_links, $links );
	}
}
