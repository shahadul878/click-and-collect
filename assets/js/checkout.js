/**
 * Click and Collect Checkout JavaScript
 * 
 * @package ClickAndCollect
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var ClickAndCollectCheckout = {
        
        /**
         * Initialize checkout functionality
         */
        init: function() {
            this.bindEvents();
            this.checkInitialState();
        },

        /**
         * Check initial state on page load
         */
        checkInitialState: function() {
            var self = this;
            
            // Check if cash on collection is already selected when page loads
            setTimeout(function() {
                var chosenPayment = $('input[name="payment_method"]:checked').val();
                
                // Update body class for initial state
                if (chosenPayment === 'click_collect_cash_on_collect') {
                    $('body').addClass('cash-on-collection-selected');
                    self.handleCashOnCollectionSelected();
                } else {
                    $('body').removeClass('cash-on-collection-selected');
                    self.handleOtherPaymentMethods();
                }
            }, 1000);
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Handle payment method change
            $(document.body).on('change', 'input[name="payment_method"]', function() {
                self.handlePaymentMethodChange($(this).val());
            });

            // Handle when checkout is updated
            $(document.body).on('updated_checkout', function() {
                self.handleCheckoutUpdate();
            });
        },

        /**
         * Handle payment method change
         */
        handlePaymentMethodChange: function(paymentMethod) {
            var self = this;
            
            // Update body class for CSS styling
            if (paymentMethod === 'click_collect_cash_on_collect') {
                $('body').addClass('cash-on-collection-selected');
            } else {
                $('body').removeClass('cash-on-collection-selected');
            }
            
            // Always trigger checkout update to refresh shipping methods
            $('body').trigger('update_checkout');
            
            // Handle the specific payment method
            if (paymentMethod === 'click_collect_cash_on_collect') {
                // No shipping methods needed for cash on collection
            }
        },

        /**
         * Handle checkout update
         */
        handleCheckoutUpdate: function() {
            var chosenPayment = $('input[name="payment_method"]:checked').val();
            
            // Update body class for CSS styling
            if (chosenPayment === 'click_collect_cash_on_collect') {
                $('body').addClass('cash-on-collection-selected');
                this.handleCashOnCollectionSelected();
            } else {
                $('body').removeClass('cash-on-collection-selected');
                this.handleOtherPaymentMethods();
            }
        },

        /**
         * Handle when Cash on Collection is selected
         */
        handleCashOnCollectionSelected: function() {
            // Hide all shipping-related sections
            this.hideAllShippingSections();
        },

        /**
         * Handle when other payment methods are selected
         */
        handleOtherPaymentMethods: function() {
            // Show all shipping sections
            this.showAllShippingSections();
            
            // Enable shipping methods
            this.enableOtherShippingMethods();
        },


        /**
         * Hide all shipping-related sections
         */
        hideAllShippingSections: function() {
            // Hide shipping sections with multiple selectors
            var shippingSelectors = [
                '.woocommerce-shipping-fields',
                '#ship-to-different-address',
                '.shipping_address',
                '.woocommerce-shipping-methods',
                '.woocommerce-shipping-totals',
                '.shipping',
                '#shipping_method',
                '.woocommerce-shipping',
                '.woocommerce-checkout-review-order-table .woocommerce-shipping',
                '.woocommerce-checkout-review-order-table tr.shipping',
                '.shop_table .shipping'
            ];
            
            $.each(shippingSelectors, function(index, selector) {
                $(selector).hide();
            });
            
            // Hide shipping rows in order totals table
            $('.woocommerce-checkout-review-order-table tr').each(function() {
                var $row = $(this);
                var text = $row.text().toLowerCase();
                if (text.includes('shipping')) {
                    $row.hide();
                }
            });
        },

        /**
         * Show all shipping-related sections
         */
        showAllShippingSections: function() {
            // Show shipping sections
            var shippingSelectors = [
                '.woocommerce-shipping-fields',
                '#ship-to-different-address',
                '.shipping_address',
                '.woocommerce-shipping-methods',
                '.woocommerce-shipping-totals',
                '.shipping',
                '#shipping_method',
                '.woocommerce-shipping',
                '.woocommerce-checkout-review-order-table .woocommerce-shipping',
                '.woocommerce-checkout-review-order-table tr.shipping',
                '.shop_table .shipping'
            ];
            
            $.each(shippingSelectors, function(index, selector) {
                $(selector).show();
            });
        },

        /**
         * Disable other shipping methods when cash on collection is selected
         */
        disableOtherShippingMethods: function() {
            $('input[name^="shipping_method"]').each(function() {
                var $this = $(this);
                var methodId = $this.val();
                
                if (methodId.indexOf('click_collect_shipping') === -1) {
                    // Disable other shipping methods
                    $this.prop('disabled', true);
                    $this.closest('.shipping-method').addClass('disabled-shipping-method');
                } else {
                    // Ensure click and collect is enabled
                    $this.prop('disabled', false);
                    $this.closest('.shipping-method').removeClass('disabled-shipping-method');
                }
            });
        },

        /**
         * Enable other shipping methods and disable click and collect
         */
        enableOtherShippingMethods: function() {
            $('input[name^="shipping_method"]').each(function() {
                var $this = $(this);
                var methodId = $this.val();
                
                if (methodId.indexOf('click_collect_shipping') !== -1) {
                    // Disable click and collect shipping
                    $this.prop('disabled', true);
                    $this.closest('.shipping-method').addClass('disabled-shipping-method');
                } else {
                    // Enable other shipping methods
                    $this.prop('disabled', false);
                    $this.closest('.shipping-method').removeClass('disabled-shipping-method');
                }
            });
        },

        /**
         * Auto-select local pickup shipping method
         */
        autoSelectLocalPickupShipping: function() {
            var self = this;
            
            // Try multiple selectors to find the shipping method
            var selectors = [
                'input[name^="shipping_method"][value*="click_collect_shipping"]',
                'input[name*="shipping_method"][value*="click_collect_shipping"]',
                'input[value*="click_collect_shipping"]'
            ];
            
            var clickCollectShipping = null;
            for (var i = 0; i < selectors.length; i++) {
                clickCollectShipping = $(selectors[i]);
                if (clickCollectShipping.length > 0) {
                    break;
                }
            }
            
            if (clickCollectShipping.length > 0 && !clickCollectShipping.is(':checked')) {
                // Uncheck all other shipping methods first
                $('input[name^="shipping_method"]:not([value*="click_collect_shipping"])').prop('checked', false);
                
                // Select the click and collect shipping method
                clickCollectShipping.prop('checked', true).trigger('change');
                
                // Update shipping totals
                setTimeout(function() {
                    $('body').trigger('update_checkout');
                }, 100);
            } else if (clickCollectShipping.length === 0) {
                // If shipping method not found, trigger checkout update to load it
                setTimeout(function() {
                    $('body').trigger('update_checkout');
                    // Try again after update
                    setTimeout(function() {
                        self.autoSelectLocalPickupShipping();
                    }, 500);
                }, 200);
            }
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        ClickAndCollectCheckout.init();
    });

})(jQuery);
