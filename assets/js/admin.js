/**
 * Click & Collect Admin JavaScript
 *
 * @package ClickAndCollect
 */

(function($) {
    'use strict';

    var ClickCollectAdmin = {
        init: function() {
            this.bindEvents();
            this.initComponents();
        },

        bindEvents: function() {
            // Branch management
            $(document).on('click', '.click-collect-delete-branch', this.deleteBranch.bind(this));
            $(document).on('click', '.click-collect-toggle-status', this.toggleBranchStatus.bind(this));
            
            // Timeslot management
            $(document).on('click', '.click-collect-cancel-booking', this.cancelBooking.bind(this));
            
            // Settings
            $(document).on('change', '#google_maps_api_key', this.testGoogleMapsAPI.bind(this));
            
            // Working hours
            $(document).on('change', 'input[name*="working_hours"]', this.updateWorkingHoursPreview.bind(this));
            
            // Coordinates auto-fill
            $(document).on('click', '#get_coordinates', this.getCoordinatesFromAddress.bind(this));
            
            // Bulk actions
            $(document).on('click', '#doaction', this.handleBulkActions.bind(this));
            
            // Quick edit
            $(document).on('click', '.editinline', this.initQuickEdit.bind(this));
        },

        initComponents: function() {
            // Initialize tooltips
            this.initTooltips();
            
            // Initialize date pickers
            this.initDatePickers();
            
            // Initialize charts if available
            if (typeof Chart !== 'undefined') {
                this.initCharts();
            }
        },

        initTooltips: function() {
            $('.click-collect-tooltip').each(function() {
                $(this).attr('data-tooltip', $(this).attr('title')).removeAttr('title');
            });
        },

        initDatePickers: function() {
            $('.click-collect-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                changeMonth: true,
                changeYear: true,
                yearRange: '-1:+1'
            });
        },

        initCharts: function() {
            // Initialize performance charts
            this.initPerformanceCharts();
        },

        initPerformanceCharts: function() {
            var ctx = document.getElementById('click-collect-performance-chart');
            if (!ctx) return;

            var data = {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Pickup Orders',
                    data: [12, 19, 3, 5, 2, 3, 8],
                    backgroundColor: 'rgba(0, 115, 170, 0.2)',
                    borderColor: 'rgba(0, 115, 170, 1)',
                    borderWidth: 1
                }]
            };

            new Chart(ctx, {
                type: 'bar',
                data: data,
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        },

        deleteBranch: function(e) {
            e.preventDefault();
            
            if (!confirm(clickCollectAdmin.strings.confirmDelete)) {
                return;
            }

            var branchId = $(e.currentTarget).data('branch-id');
            var $row = $(e.currentTarget).closest('tr');

            this.showLoading($row);

            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_delete_branch',
                    nonce: clickCollectAdmin.nonce,
                    branch_id: branchId
                },
                success: function(response) {
                    ClickCollectAdmin.hideLoading($row);
                    
                    if (response.success) {
                        $row.fadeOut(300, function() {
                            $(this).remove();
                        });
                        ClickCollectAdmin.showNotice('success', response.data);
                    } else {
                        ClickCollectAdmin.showNotice('error', response.data || clickCollectAdmin.strings.error);
                    }
                },
                error: function() {
                    ClickCollectAdmin.hideLoading($row);
                    ClickCollectAdmin.showNotice('error', clickCollectAdmin.strings.error);
                }
            });
        },

        toggleBranchStatus: function(e) {
            e.preventDefault();
            
            var branchId = $(e.currentTarget).data('branch-id');
            var currentStatus = $(e.currentTarget).data('current-status');
            var newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            var $button = $(e.currentTarget);

            this.showLoading($button);

            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_toggle_branch_status',
                    nonce: clickCollectAdmin.nonce,
                    branch_id: branchId,
                    status: newStatus
                },
                success: function(response) {
                    ClickCollectAdmin.hideLoading($button);
                    
                    if (response.success) {
                        $button.data('current-status', newStatus);
                        $button.text(newStatus === 'active' ? 'Deactivate' : 'Activate');
                        ClickCollectAdmin.showNotice('success', response.data);
                        
                        // Update status indicator
                        var $statusCell = $button.closest('tr').find('.column-status');
                        $statusCell.html('<span class="status-' + newStatus + '">' + newStatus.charAt(0).toUpperCase() + newStatus.slice(1) + '</span>');
                    } else {
                        ClickCollectAdmin.showNotice('error', response.data || clickCollectAdmin.strings.error);
                    }
                },
                error: function() {
                    ClickCollectAdmin.hideLoading($button);
                    ClickCollectAdmin.showNotice('error', clickCollectAdmin.strings.error);
                }
            });
        },

        cancelBooking: function(e) {
            e.preventDefault();
            
            if (!confirm(clickCollectAdmin.strings.confirmCancelBooking)) {
                return;
            }

            var bookingId = $(e.currentTarget).data('booking-id');
            var $row = $(e.currentTarget).closest('tr');

            this.showLoading($row);

            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_cancel_booking',
                    nonce: clickCollectAdmin.nonce,
                    booking_id: bookingId
                },
                success: function(response) {
                    ClickCollectAdmin.hideLoading($row);
                    
                    if (response.success) {
                        $row.fadeOut(300, function() {
                            $(this).remove();
                        });
                        ClickCollectAdmin.showNotice('success', response.data);
                    } else {
                        ClickCollectAdmin.showNotice('error', response.data || clickCollectAdmin.strings.error);
                    }
                },
                error: function() {
                    ClickCollectAdmin.hideLoading($row);
                    ClickCollectAdmin.showNotice('error', clickCollectAdmin.strings.error);
                }
            });
        },

        testGoogleMapsAPI: function(e) {
            var apiKey = $(e.currentTarget).val().trim();
            
            if (!apiKey) {
                return;
            }

            var $testButton = $('#test-google-maps-api');
            if ($testButton.length === 0) {
                $(e.currentTarget).after('<button type="button" id="test-google-maps-api" class="button">Test API Key</button>');
                $testButton = $('#test-google-maps-api');
            }

            $testButton.off('click').on('click', function() {
                ClickCollectAdmin.testGoogleMapsAPIKey(apiKey, $testButton);
            });
        },

        testGoogleMapsAPIKey: function(apiKey, $button) {
            var originalText = $button.text();
            $button.text('Testing...').prop('disabled', true);

            // Test with a simple geocoding request
            $.ajax({
                url: 'https://maps.googleapis.com/maps/api/geocode/json',
                data: {
                    address: 'New York, NY',
                    key: apiKey
                },
                success: function(response) {
                    $button.text(originalText).prop('disabled', false);
                    
                    if (response.status === 'OK') {
                        $button.text('✓ API Key Valid').removeClass('button-secondary').addClass('button-primary');
                        ClickCollectAdmin.showNotice('success', 'Google Maps API key is valid and working correctly.');
                    } else {
                        $button.text('✗ API Key Invalid').removeClass('button-primary').addClass('button-secondary');
                        ClickCollectAdmin.showNotice('error', 'Google Maps API key test failed: ' + response.status);
                    }
                },
                error: function() {
                    $button.text('✗ Test Failed').removeClass('button-primary').addClass('button-secondary').prop('disabled', false);
                    ClickCollectAdmin.showNotice('error', 'Failed to test Google Maps API key. Please check your internet connection.');
                }
            });
        },

        updateWorkingHoursPreview: function() {
            var $preview = $('#working-hours-preview');
            if ($preview.length === 0) {
                $('.working-hours-section').after('<div id="working-hours-preview" class="working-hours-preview"></div>');
                $preview = $('#working-hours-preview');
            }

            var preview = '<h4>Working Hours Preview:</h4><ul>';
            var days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            
            days.forEach(function(day) {
                var enabled = $('input[name*="[' + day + '][enabled]"]').is(':checked');
                var start = $('input[name*="[' + day + '][start]"]').val();
                var end = $('input[name*="[' + day + '][end]"]').val();
                
                preview += '<li><strong>' + day.charAt(0).toUpperCase() + day.slice(1) + ':</strong> ';
                if (enabled) {
                    preview += start + ' - ' + end;
                } else {
                    preview += 'Closed';
                }
                preview += '</li>';
            });
            
            preview += '</ul>';
            $preview.html(preview);
        },

        getCoordinatesFromAddress: function(e) {
            e.preventDefault();
            
            var $button = $(e.currentTarget);
            var address = $('#branch_address').val();
            var postalCode = $('#branch_postal_code').val();
            var city = $('#branch_city').val();
            var country = $('#branch_country').val();
            
            if (!address) {
                alert('Please enter an address first.');
                return;
            }

            var fullAddress = [address, postalCode, city, country].filter(function(part) {
                return part && part.trim();
            }).join(', ');

            this.showLoading($button);

            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_geocode_address',
                    nonce: clickCollectAdmin.nonce,
                    address: fullAddress
                },
                success: function(response) {
                    ClickCollectAdmin.hideLoading($button);
                    
                    if (response.success) {
                        $('#branch_latitude').val(response.data.lat);
                        $('#branch_longitude').val(response.data.lng);
                        $button.text('✓ Coordinates Found');
                        ClickCollectAdmin.showNotice('success', 'Coordinates successfully retrieved from address.');
                    } else {
                        ClickCollectAdmin.showNotice('error', response.data || 'Failed to get coordinates from address.');
                    }
                },
                error: function() {
                    ClickCollectAdmin.hideLoading($button);
                    ClickCollectAdmin.showNotice('error', clickCollectAdmin.strings.error);
                }
            });
        },

        handleBulkActions: function(e) {
            var action = $('#bulk-action-selector-top').val();
            
            if (action === 'delete') {
                if (!confirm('Are you sure you want to delete the selected branches?')) {
                    e.preventDefault();
                    return false;
                }
            }
        },

        initQuickEdit: function(e) {
            var $row = $(e.currentTarget).closest('tr');
            var branchId = $row.find('.check-column input').val();
            
            // Load branch data for quick edit
            this.loadBranchDataForQuickEdit(branchId);
        },

        loadBranchDataForQuickEdit: function(branchId) {
            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_get_branch_data',
                    nonce: clickCollectAdmin.nonce,
                    branch_id: branchId
                },
                success: function(response) {
                    if (response.success) {
                        var data = response.data;
                        
                        // Populate quick edit fields
                        $('.inline-edit-row input[name="branch_phone"]').val(data.phone || '');
                        $('.inline-edit-row input[name="branch_email"]').val(data.email || '');
                        $('.inline-edit-row select[name="branch_status"]').val(data.status || 'active');
                    }
                }
            });
        },

        showLoading: function($element) {
            $element.prop('disabled', true).addClass('loading');
            
            if ($element.is('button')) {
                var originalText = $element.text();
                $element.data('original-text', originalText).text(clickCollectAdmin.strings.loading);
            }
        },

        hideLoading: function($element) {
            $element.prop('disabled', false).removeClass('loading');
            
            if ($element.is('button')) {
                var originalText = $element.data('original-text');
                if (originalText) {
                    $element.text(originalText);
                }
            }
        },

        showNotice: function(type, message) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        // Utility functions
        formatDate: function(dateString) {
            var date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        },

        formatDistance: function(distance) {
            return parseFloat(distance).toFixed(1) + ' km';
        },

        formatCurrency: function(amount) {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'USD'
            }).format(amount);
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        ClickCollectAdmin.init();
    });

    // Make ClickCollectAdmin available globally
    window.ClickCollectAdmin = ClickCollectAdmin;

})(jQuery);
