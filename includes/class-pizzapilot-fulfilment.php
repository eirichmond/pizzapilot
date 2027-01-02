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
	 * Leave shipping addresses and fees out of a collection-only checkout.
	 *
	 * @since    1.3.0
	 * @param    bool $needs_shipping Whether the cart needs shipping.
	 * @return   bool
	 */
	public function cart_needs_shipping( $needs_shipping ) {
		return 'collect' === self::only_type() ? false : $needs_shipping;
	}
}
