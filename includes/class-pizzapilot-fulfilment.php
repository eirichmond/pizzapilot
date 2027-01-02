<?php
/**
 * Whether the shop delivers, takes collections, or both
 *
 * @link       https://elliottrichmond.co.uk
 * @since      1.3.0
 *
 * @package    Pizzapilot
 * @subpackage Pizzapilot/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shop's fulfilment mode and the wording that goes with it.
 *
 * With both on offer the customer chooses at checkout. With only one, there is
 * no choice to show, and the method is set here so nothing sent by the browser
 * can change it.
 *
 * Orders always store "delivery" or "collect", whichever the mode, so changing
 * the mode leaves existing orders as they were.
 *
 * @since      1.3.0
 * @package    Pizzapilot
 * @subpackage Pizzapilot/includes
 */
class Pizzapilot_Fulfilment {

	/**
	 * The delivery type field's ID in the Additional Checkout Fields API.
	 *
	 * @since    1.3.0
	 * @var      string
	 */
	const TYPE_FIELD = 'pizzapilot/delivery-type';

	/**
	 * Where the customer's choice is kept in the WooCommerce session.
	 *
	 * @since    1.3.1
	 * @var      string
	 */
	const SESSION_KEY = 'pizzapilot_delivery_type';

	/**
	 * The delivery type sent with this request. Null when none was sent.
	 *
	 * @since    1.3.1
	 * @var      string|null
	 */
	private static $requested_type = null;

	/**
	 * The modes a shop can pick from.
	 *
	 * @since    1.3.0
	 * @return   string[] Labels keyed by mode.
	 */
	public static function modes() {
		return array(
			'both'     => __( 'Delivery and collection', 'pizzapilot' ),
			'delivery' => __( 'Delivery only', 'pizzapilot' ),
			'collect'  => __( 'Collection only', 'pizzapilot' ),
		);
	}

	/**
	 * The only delivery type the shop offers.
	 *
	 * @since    1.3.0
	 * @return   string "delivery" or "collect". Empty when customers choose.
	 */
	public static function only_type() {
		$settings = get_option( 'pizzapilot_general_settings', array() );
		$mode     = is_array( $settings ) && isset( $settings['fulfilment_mode'] ) ? $settings['fulfilment_mode'] : 'both';

		return in_array( $mode, array( 'delivery', 'collect' ), true ) ? $mode : '';
	}

	/**
	 * The delivery type for the current checkout.
	 *
	 * What this request sent comes before the session, so an order is always
	 * priced on the type it is placed with.
	 *
	 * @since    1.3.1
	 * @return   string "delivery" or "collect". Empty until the customer chooses.
	 */
	public static function current_type() {
		$only_type = self::only_type();

		if ( $only_type ) {
			return $only_type;
		}

		if ( null !== self::$requested_type ) {
			return self::$requested_type;
		}

		return WC()->session ? (string) WC()->session->get( self::SESSION_KEY, '' ) : '';
	}

	/**
	 * Note the delivery type sent with this request.
	 *
	 * @since    1.3.1
	 * @param    mixed $type The value sent.
	 * @return   void
	 */
	private static function set_requested_type( $type ) {
		self::$requested_type = in_array( $type, array( 'delivery', 'collect' ), true ) ? $type : '';
	}

	/**
	 * A delivery type as text.
	 *
	 * @since    1.3.0
	 * @param    string $type "delivery" or "collect".
	 * @return   string
	 */
	public static function type_label( $type ) {
		if ( 'delivery' === $type ) {
			return __( 'Delivery', 'pizzapilot' );
		}

		if ( 'collect' === $type ) {
			return self::only_type() ? __( 'Collection', 'pizzapilot' ) : __( 'Collect', 'pizzapilot' );
		}

		return ucfirst( $type );
	}

	/**
	 * The heading beside a delivery type.
	 *
	 * @since    1.3.0
	 * @return   string
	 */
	public static function type_heading() {
		return self::only_type() ? __( 'Order Type', 'pizzapilot' ) : __( 'Delivery Options', 'pizzapilot' );
	}

	/**
	 * The heading beside a slot.
	 *
	 * @since    1.3.0
	 * @param    string $type The order's delivery type.
	 * @return   string
	 */
	public static function time_heading( $type ) {
		return self::only_type() && 'collect' === $type ? __( 'Collection Time', 'pizzapilot' ) : __( 'Delivery Time', 'pizzapilot' );
	}

	/**
	 * What the time field says when there are no slots.
	 *
	 * @since    1.3.0
	 * @return   string
	 */
	public static function no_times_label() {
		return 'collect' === self::only_type() ? __( 'No collection times are currently available', 'pizzapilot' ) : __( 'No delivery times are currently available', 'pizzapilot' );
	}

	/**
	 * Add what to do instead to a message about being too far away.
	 *
	 * @since    1.3.0
	 * @param    string $message The message.
	 * @return   string          Unchanged when the shop only delivers.
	 */
	public static function suggest_collection( $message ) {
		if ( self::only_type() ) {
			return $message;
		}

		return $message . ' ' . __( 'Please choose Collect instead.', 'pizzapilot' );
	}

	/**
	 * Set the delivery type on the classic checkout's data.
	 *
	 * @since    1.3.0
	 * @param    array $data Posted checkout data.
	 * @return   array
	 */
	public function set_type_in_posted_data( $data ) {
		$type = self::only_type();

		if ( $type ) {
			$data[ self::TYPE_FIELD ] = $type;
		}

		return $data;
	}

	/**
	 * Set the delivery type on a Checkout block order.
	 *
	 * Runs before the delivery range checks, which read it from the order.
	 *
	 * @since    1.3.0
	 * @param    WC_Order $order The order.
	 * @return   void
	 */
	public function set_type_on_block_order( $order ) {
		$type = self::only_type();

		if ( $type ) {
			$order->update_meta_data( '_wc_other/' . self::TYPE_FIELD, $type );
		}
	}

	/**
	 * Start the classic checkout page with nothing chosen, as its field does.
	 *
	 * @since    1.3.1
	 * @return   void
	 */
	public function reset_type_on_classic_page() {
		self::set_requested_type( '' );
	}

	/**
	 * Read the type when the classic checkout refreshes its totals.
	 *
	 * @since    1.3.1
	 * @param    string $post_data The checkout form, URL encoded.
	 * @return   void
	 */
	public function read_type_from_order_review( $post_data ) {
		wp_parse_str( $post_data, $data );
		self::set_requested_type( isset( $data[ self::TYPE_FIELD ] ) ? $data[ self::TYPE_FIELD ] : '' );
	}

	/**
	 * Read the type when an order is placed on the classic checkout.
	 *
	 * @since    1.3.1
	 * @return   void
	 */
	public function read_type_from_classic_order() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the nonce before this action.
		self::set_requested_type( isset( $_POST[ self::TYPE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::TYPE_FIELD ] ) ) : '' );
	}

	/**
	 * Read the type from the Checkout block, as the form is filled in and when the order is placed.
	 *
	 * Runs before WooCommerce handles the request, because it asks whether the
	 * cart needs shipping while validating it.
	 *
	 * @since    1.3.1
	 * @param    mixed           $response The response so far. Not changed.
	 * @param    array           $handler  The route's handler. Not used.
	 * @param    WP_REST_Request $request  The request.
	 * @return   mixed
	 */
	public function read_type_from_block_request( $response, $handler, $request ) {
		if ( 'GET' !== $request->get_method() && preg_match( '#^/wc/store(/v1)?/checkout$#', $request->get_route() ) ) {
			$fields = $request->get_param( 'additional_fields' );

			if ( is_array( $fields ) && isset( $fields[ self::TYPE_FIELD ] ) ) {
				self::set_requested_type( $fields[ self::TYPE_FIELD ] );
			}
		}

		return $response;
	}

	/**
	 * Keep the type for later requests, such as loading the cart.
	 *
	 * @since    1.3.1
	 * @return   void
	 */
	public function remember_type() {
		if ( null !== self::$requested_type && WC()->session ) {
			WC()->session->set( self::SESSION_KEY, self::$requested_type );
		}
	}

	/**
	 * Forget the type with the cart, so the next order starts afresh.
	 *
	 * @since    1.3.1
	 * @return   void
	 */
	public function forget_type() {
		self::$requested_type = null;

		if ( WC()->session ) {
			WC()->session->set( self::SESSION_KEY, null );
		}
	}

	/**
	 * Leave shipping addresses and fees out when the order is for collection.
	 *
	 * @since    1.3.0
	 * @param    bool $needs_shipping Whether the cart needs shipping.
	 * @return   bool
	 */
	public function cart_needs_shipping( $needs_shipping ) {
		return 'collect' === self::current_type() ? false : $needs_shipping;
	}
}
