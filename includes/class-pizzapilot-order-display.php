<?php
/**
 * Shows an order's delivery method and time to customers
 *
 * @link       https://elliottrichmond.co.uk
 * @since      1.2.7
 *
 * @package    Pizzapilot
 * @subpackage Pizzapilot/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the delivery method and time in order emails and on order pages.
 *
 * WooCommerce lists additional checkout fields itself, but only for orders
 * placed through the Checkout block, and it shows a select field's value as the
 * matching checkout option. That leaves two gaps, both filled here:
 *
 * - Classic checkout orders show nothing, so the details are printed for them.
 * - Once a slot is no longer offered it has no option, and WooCommerce shows the
 *   raw timestamp. The order's saved label is added to the options first.
 *
 * @since      1.2.7
 * @package    Pizzapilot
 * @subpackage Pizzapilot/includes
 */
class Pizzapilot_Order_Display {

	/**
	 * The delivery time field's ID in the Additional Checkout Fields API.
	 *
	 * @since    1.2.7
	 * @var      string
	 */
	const TIME_FIELD = 'pizzapilot/delivery-time';

	/**
	 * Label the order's slot before WooCommerce lists the checkout fields in an email.
	 *
	 * Runs on `woocommerce_email_customer_details` ahead of WooCommerce's own
	 * callback at priority 30.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order the email is about.
	 * @return   void
	 */
	public function label_slot_in_emails( $order ) {
		if ( $order instanceof WC_Order ) {
			$this->add_order_slot_option( $order );
		}
	}

	/**
	 * Label the order's slot on the order received and view order pages.
	 *
	 * @since    1.2.7
	 * @return   void
	 */
	public function label_slot_on_order_pages() {
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		} elseif ( is_wc_endpoint_url( 'view-order' ) ) {
			$order = wc_get_order( absint( get_query_var( 'view-order' ) ) );
		} else {
			return;
		}

		if ( $order instanceof WC_Order ) {
			$this->add_order_slot_option( $order );
		}
	}

	/**
	 * Print the delivery details in emails about classic checkout orders.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order         The order the email is about.
	 * @param    bool     $sent_to_admin Whether the email goes to the shop.
	 * @param    bool     $plain_text    Whether the email is plain text.
	 * @return   void
	 */
	public function render_in_emails( $order, $sent_to_admin = false, $plain_text = false ) {
		$details = $this->get_details_to_print( $order );

		if ( empty( $details ) ) {
			return;
		}

		$heading = __( 'Additional information', 'pizzapilot' );

		if ( $plain_text ) {
			echo "\n" . esc_html( wc_strtoupper( $heading ) ) . "\n\n";

			foreach ( $details as $label => $value ) {
				echo esc_html( $label ) . ': ' . esc_html( $value ) . "\n";
			}

			return;
		}

		echo '<h2>' . esc_html( $heading ) . '</h2>';
		echo '<ul class="additional-fields" style="margin-bottom: 40px;">';

		foreach ( $details as $label => $value ) {
			echo '<li><strong>' . esc_html( $label ) . '</strong>: ' . esc_html( $value ) . '</li>';
		}

		echo '</ul>';
	}

	/**
	 * Print the delivery details under a classic checkout order's details.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order being shown.
	 * @return   void
	 */
	public function render_on_order_pages( $order ) {
		echo wp_kses_post( $this->get_section_html( $order ) );
	}

	/**
	 * Print the delivery details on a block theme's order confirmation page.
	 *
	 * WooCommerce's Additional Fields block is empty for a classic checkout
	 * order, and none of the classic order hooks run beside it.
	 *
	 * @since    1.2.7
	 * @param    string $block_content The rendered block.
	 * @return   string
	 */
	public function render_in_confirmation_block( $block_content ) {
		if ( '' !== trim( $block_content ) ) {
			return $block_content;
		}

		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );

		// The same proof WooCommerce asks for: the order key from the link, and
		// the customer's own login when the order belongs to an account.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page; the order key is the check.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $order instanceof WC_Order || ! $order->key_is_valid( $key ) ) {
			return $block_content;
		}

		if ( $order->get_customer_id() && get_current_user_id() !== $order->get_customer_id() ) {
			return $block_content;
		}

		return wp_kses_post( $this->get_section_html( $order ) );
	}

	/**
	 * Build the delivery details section for order pages.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order being shown.
	 * @return   string          Empty when there is nothing to print.
	 */
	private function get_section_html( $order ) {
		$details = $this->get_details_to_print( $order );

		if ( empty( $details ) ) {
			return '';
		}

		$html = '<section class="wc-block-order-confirmation-additional-fields-wrapper"><h2>' . esc_html__( 'Additional information', 'pizzapilot' ) . '</h2><dl class="wc-block-components-additional-fields-list">';

		foreach ( $details as $label => $value ) {
			$html .= '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>';
		}

		return $html . '</dl></section>';
	}

	/**
	 * Get the delivery details PizzaPilot has to print for an order.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order being shown.
	 * @return   string[]        Values keyed by label. Empty for Checkout block orders,
	 *                           which WooCommerce prints, and orders with no details.
	 */
	private function get_details_to_print( $order ) {
		if ( ! $order instanceof WC_Order || 'store-api' === $order->get_created_via() ) {
			return array();
		}

		$details = array();
		$type    = Pizzapilot_Helpers::get_order_delivery_type( $order );
		$time    = Pizzapilot_Helpers::get_order_delivery_time_label( $order );

		if ( '' !== $type ) {
			$details[ Pizzapilot_Fulfilment::type_heading() ] = Pizzapilot_Fulfilment::type_label( $type );
		}

		if ( '' !== $time ) {
			$details[ Pizzapilot_Fulfilment::time_heading( $type ) ] = $time;
		}

		return $details;
	}

	/**
	 * Give the delivery time field an option for the order's own slot.
	 *
	 * The field is registered again with the same options plus this one, as the
	 * API has no way to change a registered field.
	 *
	 * @since    1.2.7
	 * @param    WC_Order $order The order being shown.
	 * @return   void
	 */
	private function add_order_slot_option( $order ) {
		// WooCommerce shows its own copy of the value, so that is what to match.
		$value = (string) $order->get_meta( '_wc_other/' . self::TIME_FIELD, true );
		$label = Pizzapilot_Helpers::get_order_delivery_time_label( $order );

		if ( '' === $value || '' === $label || ! class_exists( '\Automattic\WooCommerce\Blocks\Package' ) ) {
			return;
		}

		$checkout_fields = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
		$fields          = $checkout_fields->get_additional_fields();

		if ( empty( $fields[ self::TIME_FIELD ] ) ) {
			return;
		}

		$field   = $fields[ self::TIME_FIELD ];
		$options = array();

		foreach ( $field['options'] as $option ) {
			if ( (string) $option['value'] !== $value ) {
				$options[] = $option;
			}
		}

		$options[] = array(
			'value' => $value,
			'label' => $label,
		);

		$field['options'] = $options;

		$checkout_fields->deregister_checkout_field( self::TIME_FIELD );

		$type = Pizzapilot_Helpers::get_order_delivery_type( $order );

		// The checkout has no type field when the shop offers only one, but orders still show it.
		if ( Pizzapilot_Fulfilment::only_type() && '' !== $type ) {
			$field['label'] = Pizzapilot_Fulfilment::time_heading( $type );

			if ( isset( $fields[ Pizzapilot_Fulfilment::TYPE_FIELD ] ) ) {
				$checkout_fields->deregister_checkout_field( Pizzapilot_Fulfilment::TYPE_FIELD );
			}

			$checkout_fields->register_checkout_field(
				array(
					'id'       => Pizzapilot_Fulfilment::TYPE_FIELD,
					'label'    => Pizzapilot_Fulfilment::type_heading(),
					'location' => 'order',
					'type'     => 'select',
					'options'  => array(
						array(
							'value' => $type,
							'label' => Pizzapilot_Fulfilment::type_label( $type ),
						),
					),
				)
			);
		}

		$checkout_fields->register_checkout_field( $field );
	}
}
