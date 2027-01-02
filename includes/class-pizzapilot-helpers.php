<?php

/**
 * Helper functions for the PizzaPilot plugin
 *
 * @link       https://elliottrichmond.co.uk
 * @since      1.0.0
 * @package    Pizzapilot
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Helper functions for the PizzaPilot plugin
 *
 * @since      1.0.0
 * @package    Pizzapilot
 */
class Pizzapilot_Helpers {

	/**
	 * Check if a pro version class exists
	 *
	 * @since    1.0.0
	 * @param    string    $class_name    The name of the class to check
	 * @return   bool                     True if the class exists, false otherwise
	 */
	public static function pizzapilot_is_pro_active( $class_name ) {
		return class_exists( $class_name );
	}

	/**
	 * Generate a message indicating that a feature is only available in the Pro version.
	 *
	 * @since    1.0.0
	 * @param    string    $message    The message to display.
	 * @return   string               The formatted upgrade message.
	 */
	public static function pizzapilot_pro_upgrade_message() {
		return sprintf(
			/* translators: %s: opening and closing anchor tags for the upgrade link */
			__( 'Upgrade to %1$sPizzaPilot Pro%2$s for more advanced features.', 'pizzapilot' ),
			'<a href="https://pizzapilotpro.com/downloads/pizzapilotpro/">',
			'</a>'
		);
	}

	/**
	 * Get an order's delivery slot start time.
	 *
	 * Both checkouts save it to `_pizzapilot_delivery_time`, which is the one
	 * PizzaPilot keeps in step with the order. The block checkout's own copy
	 * (`_wc_other/pizzapilot/delivery-time`) is only a fallback, for orders
	 * placed before that copy was made.
	 *
	 * @since    1.2.5
	 * @param    WC_Order $order The order.
	 * @return   int             Unix timestamp, or 0 when the order has no slot.
	 */
	public static function get_order_delivery_time( $order ) {
		$delivery_time = $order->get_meta( '_pizzapilot_delivery_time', true );

		if ( empty( $delivery_time ) ) {
			$delivery_time = $order->get_meta( '_wc_other/pizzapilot/delivery-time', true );
		}

		return is_numeric( $delivery_time ) ? (int) $delivery_time : 0;
	}

	/**
	 * Get an order's delivery type ("delivery" or "collect").
	 *
	 * @since    1.2.5
	 * @param    WC_Order $order The order.
	 * @return   string          Empty when the order has none.
	 */
	public static function get_order_delivery_type( $order ) {
		$delivery_type = $order->get_meta( '_pizzapilot_delivery_type', true );

		if ( empty( $delivery_type ) ) {
			$delivery_type = $order->get_meta( '_wc_other/pizzapilot/delivery-type', true );
		}

		return (string) $delivery_type;
	}

	/**
	 * Get when a slot ends.
	 *
	 * @since    1.3.0
	 * @param    int $start Slot start timestamp.
	 * @return   int        Slot end timestamp.
	 */
	public static function get_slot_end( $start ) {
		/**
		 * Filters when a slot ends.
		 *
		 * @since 1.3.0
		 * @param int $end   End timestamp. Default: 30 minutes after the start.
		 * @param int $start Start timestamp.
		 */
		return (int) apply_filters( 'pizzapilot_slot_end', $start + 30 * MINUTE_IN_SECONDS, $start );
	}

	/**
	 * Get when an order's delivery slot ends.
	 *
	 * @since    1.3.0
	 * @param    WC_Order $order The order.
	 * @return   int             Unix timestamp, or 0 when the order has no slot.
	 */
	public static function get_order_delivery_end( $order ) {
		$start = self::get_order_delivery_time( $order );
		$end   = (int) $order->get_meta( '_pizzapilot_delivery_end', true );

		if ( ! $start ) {
			return 0;
		}

		return $end > $start ? $end : self::get_slot_end( $start );
	}

	/**
	 * Save an order's delivery slot on the order. Does not save the order.
	 *
	 * The timestamps are what is shown later, in the format set at the time.
	 * The label is a record of what the customer was shown.
	 *
	 * @since    1.3.0
	 * @param    WC_Order $order The order.
	 * @param    int      $start Slot start timestamp.
	 * @return   void
	 */
	public static function set_order_delivery_slot( $order, $start ) {
		$order->update_meta_data( '_pizzapilot_delivery_time', $start );

		// Pro before 1.5.0 has slots of any length but does not say when they end.
		// Keep the label the customer picked, which is right, and save no end time.
		if ( class_exists( 'Pizzapilot_Pro' ) && ! has_filter( 'pizzapilot_slot_end' ) ) {
			$settings = new Pizzapilot_Settings( PIZZAPILOT_NAME, PIZZAPILOT_VERSION );
			$slots    = $settings->get_formatted_delivery_slots();

			if ( isset( $slots[ $start ] ) ) {
				$order->update_meta_data( '_pizzapilot_delivery_time_formatted', $slots[ $start ] );
			}

			return;
		}

		$end = self::get_slot_end( $start );

		$order->update_meta_data( '_pizzapilot_delivery_end', $end );
		$order->update_meta_data( '_pizzapilot_delivery_time_formatted', Pizzapilot_Slot_Format::slot( $start, $end, 'order' ) );
	}

	/**
	 * Get an order's delivery slot as text.
	 *
	 * Orders placed before 1.3.0 have no saved end time, so they keep the label
	 * they were placed with.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order.
	 * @return   string          Empty when the order has no slot.
	 */
	public static function get_order_delivery_time_label( $order ) {
		$label = (string) $order->get_meta( '_pizzapilot_delivery_time_formatted', true );

		if ( '' !== $label && ! $order->get_meta( '_pizzapilot_delivery_end', true ) ) {
			return $label;
		}

		$start = self::get_order_delivery_time( $order );

		return $start ? Pizzapilot_Slot_Format::slot( $start, self::get_order_delivery_end( $order ), 'order' ) : '';
	}
}
