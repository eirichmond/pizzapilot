<?php
/**
 * Dates and times of delivery slots as text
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
 * The one place slot dates and times are turned into text.
 *
 * Uses the formats from Settings > General unless the shop has set its own in
 * the PizzaPilot settings. wp_date() puts day and month names in the site's
 * language and times in its timezone.
 *
 * Never read a label back into a time: it can be in any format. Orders and slot
 * lists carry the timestamps.
 *
 * @since      1.3.0
 * @package    Pizzapilot
 * @subpackage Pizzapilot/includes
 */
class Pizzapilot_Slot_Format {

	/**
	 * Date format used before formats could be changed, e.g. Tuesday 24th Jun.
	 *
	 * @since    1.3.0
	 * @var      string
	 */
	const ORIGINAL_DATE = 'l jS M';

	/**
	 * Time format used before formats could be changed, e.g. 9:30am.
	 *
	 * @since    1.3.0
	 * @var      string
	 */
	const ORIGINAL_TIME = 'g:ia';

	/**
	 * The date format for slots.
	 *
	 * @since    1.3.0
	 * @return   string
	 */
	public static function date_format() {
		return self::format_setting( 'slot_date_format', 'date_format', 'F j, Y' );
	}

	/**
	 * The time format for slots.
	 *
	 * @since    1.3.0
	 * @return   string
	 */
	public static function time_format() {
		return self::format_setting( 'slot_time_format', 'time_format', 'g:i a' );
	}

	/**
	 * A slot's date.
	 *
	 * @since    1.3.0
	 * @param    int    $timestamp Unix timestamp.
	 * @param    string $context   Where it is shown: slot, kitchen, day_picker or slot_list.
	 * @return   string
	 */
	public static function date( $timestamp, $context = 'slot' ) {
		// Places that shortened the original date, or left it as stored.
		$original = array(
			'kitchen'    => 'D jS M',
			'day_picker' => 'j M',
			'slot_list'  => 'Y-m-d',
		);

		$format = isset( $original[ $context ] ) && self::is_original() ? $original[ $context ] : self::date_format();

		return (string) wp_date( $format, $timestamp );
	}

	/**
	 * A time of day.
	 *
	 * @since    1.3.0
	 * @param    int    $timestamp Unix timestamp.
	 * @param    string $context   Where it is shown: slot, kitchen, kitchen_board or slot_list.
	 * @return   string
	 */
	public static function time( $timestamp, $context = 'slot' ) {
		// Places that showed the original time differently.
		$original = array(
			'kitchen'       => 'g:i A',
			'kitchen_board' => (string) get_option( 'time_format' ),
			'slot_list'     => 'H:i',
		);

		$format = ! empty( $original[ $context ] ) && self::is_original() ? $original[ $context ] : self::time_format();

		return (string) wp_date( $format, $timestamp );
	}

	/**
	 * A slot's date, start and end.
	 *
	 * @since    1.3.0
	 * @param    int    $start   Start timestamp.
	 * @param    int    $end     End timestamp.
	 * @param    string $context Where it is shown: checkout or order.
	 * @return   string
	 */
	public static function slot( $start, $end, $context = 'checkout' ) {
		if ( self::is_original() ) {
			/* translators: 1: date, e.g. Tuesday 24th Jun. 2: start time, e.g. 9:30am. 3: end time, e.g. 10:00am. */
			$pattern = __( '%1$s from %2$s to %3$s', 'pizzapilot' );
		} else {
			/* translators: 1: date, e.g. 24. juni. 2: start time, e.g. 17:40. 3: end time, e.g. 18:00. */
			$pattern = __( '%1$s, %2$s - %3$s', 'pizzapilot' );
		}

		return self::filter_label( sprintf( $pattern, self::date( $start ), self::time( $start ), self::time( $end ) ), $start, $end, $context );
	}

	/**
	 * A slot's start and end, without the date.
	 *
	 * @since    1.3.0
	 * @param    int    $start   Start timestamp.
	 * @param    int    $end     End timestamp.
	 * @param    string $context Where it is shown: checkout_times, kitchen or orders_list.
	 * @return   string
	 */
	public static function times( $start, $end, $context = 'checkout_times' ) {
		if ( 'checkout_times' === $context && self::is_original() ) {
			/* translators: 1: start time, e.g. 9:30am. 2: end time, e.g. 10:00am. */
			$pattern = __( '%1$s to %2$s', 'pizzapilot' );
		} else {
			/* translators: 1: start time, e.g. 17:40. 2: end time, e.g. 18:00. */
			$pattern = __( '%1$s - %2$s', 'pizzapilot' );
		}

		return self::filter_label( sprintf( $pattern, self::time( $start, $context ), self::time( $end, $context ) ), $start, $end, $context );
	}

	/**
	 * Keep the original wording on shops that were already using PizzaPilot.
	 *
	 * Runs once, on the first request after updating to 1.3.0 or on
	 * activation. New shops have no settings yet, so their formats stay blank
	 * and follow WordPress.
	 *
	 * @since    1.3.0
	 * @return   void
	 */
	public static function keep_original_on_upgrade() {
		if ( false !== get_option( 'pizzapilot_version' ) ) {
			return;
		}

		$settings = get_option( 'pizzapilot_general_settings' );

		if ( false === $settings && false === get_option( 'pizzapilot_delivery_settings' ) ) {
			return;
		}

		$settings  = is_array( $settings ) ? $settings : array();
		$settings += array(
			'slot_date_format' => self::ORIGINAL_DATE,
			'slot_time_format' => self::ORIGINAL_TIME,
		);

		update_option( 'pizzapilot_general_settings', $settings );
		update_option( 'pizzapilot_version', PIZZAPILOT_VERSION );
	}

	/**
	 * Whether the shop uses the original formats, which read as a sentence.
	 *
	 * @since    1.3.0
	 * @return   bool
	 */
	private static function is_original() {
		return self::ORIGINAL_DATE === self::date_format() && self::ORIGINAL_TIME === self::time_format();
	}

	/**
	 * Get a format: the shop's own, else WordPress's.
	 *
	 * @since    1.3.0
	 * @param    string $key      Key in the general settings.
	 * @param    string $option   WordPress option to follow.
	 * @param    string $fallback Used if the WordPress option is empty.
	 * @return   string
	 */
	private static function format_setting( $key, $option, $fallback ) {
		$settings = get_option( 'pizzapilot_general_settings', array() );

		if ( is_array( $settings ) && ! empty( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		$format = (string) get_option( $option );

		return '' !== $format ? $format : $fallback;
	}

	/**
	 * Pass a label through the public filter.
	 *
	 * @since    1.3.0
	 * @param    string $label   The label.
	 * @param    int    $start   Start timestamp.
	 * @param    int    $end     End timestamp.
	 * @param    string $context Where it is shown.
	 * @return   string
	 */
	private static function filter_label( $label, $start, $end, $context ) {
		/**
		 * Filters a slot's label.
		 *
		 * @since 1.3.0
		 * @param string $label   The label.
		 * @param int    $start   Start timestamp.
		 * @param int    $end     End timestamp.
		 * @param string $context Where it is shown: checkout (date and times), checkout_times
		 *                        (Pro's day picker), order (emails and order pages), kitchen
		 *                        or orders_list.
		 */
		return (string) apply_filters( 'pizzapilot_slot_label', $label, $start, $end, $context );
	}
}
