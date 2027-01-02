(function( $ ) {
	'use strict';

	/**
	 * Postcode delivery radius checker.
	 *
	 * Checks if customer's postcode is within delivery radius
	 * and shows appropriate message.
	 */
	$(document).ready(function() {
		var $messageContainer = null;
		var checkTimeout = null;

		// The postcode we would deliver to: shipping only when a different address is asked for.
		function getPostcodeField() {
			var $shipping = $('#shipping_postcode');

			if ($shipping.length && $('#ship-to-different-address-checkbox').is(':checked')) {
				return $shipping;
			}

			return $('#billing_postcode');
		}

		// Put the message below the postcode it is about.
		function placeMessageContainer() {
			var $target = getPostcodeField().closest('.form-row');

			if (!$target.length) {
				return;
			}

			if (!$messageContainer) {
				$messageContainer = $('<div id="pizzapilot-postcode-message" class="woocommerce-info"></div>').hide();
			}

			if (!$target.next().is($messageContainer)) {
				$target.after($messageContainer);
			}
		}

		// Get current postcode value
		function getCurrentPostcode() {
			return getPostcodeField().val();
		}

		// Collection needs no delivery address.
		function toggleShippingFields() {
			$('.woocommerce-shipping-fields').toggle(getCurrentDeliveryType() !== 'collect');
		}

		// Get current delivery type
		function getCurrentDeliveryType() {
			// No field to read when the shop only delivers or only takes collections.
			return (window.pizzapilotPublic && window.pizzapilotPublic.onlyType) || $('select[name="pizzapilot/delivery-type"]').val();
		}

		// Check postcode via the shared API helper (pizzapilot-postcode-api.js).
		function checkPostcode(postcode) {
			if (!postcode || postcode.length < 3) {
				hideMessage();
				return;
			}

			if (!window.pizzapilotPostcode || typeof window.pizzapilotPostcode.check !== 'function') {
				showMessage('Unable to check delivery availability. Please try again.', 'error');
				return;
			}

			// Show loading message
			showMessage('Checking delivery availability...', 'loading');

			window.pizzapilotPostcode.check(postcode).then(function (result) {
				showMessage(result.message, result.eligible ? 'success' : 'error');
			}).catch(function (err) {
				var msg = (err && err.serverMessage) || 'Unable to check delivery availability. Please try again.';
				showMessage(msg, 'error');
			});
		}

		// Show message
		function showMessage(message, type) {
			placeMessageContainer();
			if ($messageContainer) {
				$messageContainer.removeClass('woocommerce-info woocommerce-message woocommerce-error');

				if (type === 'success') {
					$messageContainer.addClass('woocommerce-message');
				} else if (type === 'error') {
					$messageContainer.addClass('woocommerce-error');
				} else {
					$messageContainer.addClass('woocommerce-info');
				}

				$messageContainer.html(message).fadeIn();
			}
		}

		// Hide message
		function hideMessage() {
			if ($messageContainer) {
				$messageContainer.fadeOut();
			}
		}

		// Handle postcode change with debounce
		function handlePostcodeChange(postcode) {
			var deliveryType = getCurrentDeliveryType();

			// Only check if delivery is selected
			if (deliveryType !== 'delivery') {
				hideMessage();
				return;
			}

			// Clear previous timeout
			if (checkTimeout) {
				clearTimeout(checkTimeout);
			}

			// Set new timeout (debounce)
			checkTimeout = setTimeout(function() {
				checkPostcode(postcode);
			}, 500);
		}

		// Attach event handlers using event delegation for dynamic content
		$(document.body).on('input change blur', '#shipping_postcode, #billing_postcode', function() {
			handlePostcodeChange(getCurrentPostcode());
		});

		// A different address can have a different postcode
		$(document.body).on('change', '#ship-to-different-address-checkbox', function() {
			handlePostcodeChange(getCurrentPostcode());
		});

		// Check postcode when delivery type changes
		$(document.body).on('change', 'select[name="pizzapilot/delivery-type"]', function() {
			var deliveryType = $(this).val();

			toggleShippingFields();

			// Collection is not charged for delivery, so refresh the totals
			$(document.body).trigger('update_checkout');

			if (deliveryType === 'delivery') {
				var postcode = getCurrentPostcode();
				if (postcode) {
					checkPostcode(postcode);
				}
			} else {
				hideMessage();
			}
		});

		// Re-check when checkout updates (for WooCommerce Blocks and traditional checkout)
		$(document.body).on('updated_checkout', function() {
			if (getCurrentDeliveryType() === 'delivery') {
				var postcode = getCurrentPostcode();
				if (postcode) {
					checkPostcode(postcode);
				}
			}
		});

		// Handle WooCommerce Blocks checkout update events
		$(document.body).on('checkout_error', function() {
			// Re-check on validation errors
			if (getCurrentDeliveryType() === 'delivery') {
				var postcode = getCurrentPostcode();
				if (postcode) {
					checkPostcode(postcode);
				}
			}
		});

		// Initial check on page load
		setTimeout(function() {
			// The browser may have restored an earlier choice
			toggleShippingFields();

			if (getCurrentDeliveryType() === 'delivery') {
				var initialPostcode = getCurrentPostcode();
				if (initialPostcode) {
					checkPostcode(initialPostcode);
				}
			}
		}, 500);
	});

})( jQuery );
