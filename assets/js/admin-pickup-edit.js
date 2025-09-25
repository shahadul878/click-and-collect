/**
 * Click & Collect Admin Pickup Edit JavaScript
 */
(function($) {
    'use strict';

    var ClickCollectAdminEdit = {
        
        /**
         * Initialize admin pickup editing
         */
        init: function() {
            console.log('ClickCollectAdminEdit: Initializing...');
            this.bindEvents();
            console.log('ClickCollectAdminEdit: Events bound');
        },
        
        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Edit button click
            $(document).on('click', '.edit-pickup-link', this.handleEditClick);
            
            // Cancel button click
            $(document).on('click', '.cancel-edit', this.handleCancelClick);
            
            // Form submission
            $(document).on('submit', '.pickup-edit-form', this.handleFormSubmit);
        },
        
        /**
         * Handle edit button click
         */
        handleEditClick: function(e) {
            e.preventDefault();
            console.log('ClickCollectAdminEdit: Edit button clicked');
            
            var $container = $(this).closest('.pickup-info-admin');
            var $display = $container.find('.pickup-details-display');
            var $edit = $container.find('.pickup-details-edit');
            
            console.log('ClickCollectAdminEdit: Container found:', $container.length);
            console.log('ClickCollectAdminEdit: Display found:', $display.length);
            console.log('ClickCollectAdminEdit: Edit found:', $edit.length);
            
            // Hide display, show edit
            $display.hide();
            $edit.show();
            
            // Update edit link text
            $(this).html('<span class="dashicons dashicons-no"></span> ' + (clickCollectAdmin.messages.cancel || 'Cancel'));
            $(this).removeClass('edit-pickup-link').addClass('cancel-edit-link');
        },
        
        /**
         * Handle cancel button click
         */
        handleCancelClick: function(e) {
            e.preventDefault();
            
            var $container = $(this).closest('.pickup-info-admin');
            var $display = $container.find('.pickup-details-display');
            var $edit = $container.find('.pickup-details-edit');
            
            // Show display, hide edit
            $display.show();
            $edit.hide();
            
            // Reset edit link
            $container.find('.edit-pickup-details a')
                .html('<span class="dashicons dashicons-edit"></span> ' + clickCollectAdmin.messages.edit || 'Edit')
                .removeClass('cancel-edit-link').addClass('edit-pickup-link');
        },
        
        /**
         * Handle form submission
         */
        handleFormSubmit: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            var originalText = $submitBtn.text();
            
            // Disable submit button and show loading
            $submitBtn.prop('disabled', true).text(clickCollectAdmin.messages.saving);
            
            // Prepare form data
            var formData = {
                action: 'save_pickup_details',
                nonce: clickCollectAdmin.nonce,
                order_id: $form.data('order-id')
            };
            
            // Add form fields
            $form.find('input, textarea').each(function() {
                if ($(this).attr('name')) {
                    formData[$(this).attr('name')] = $(this).val();
                }
            });
            
            // Send AJAX request
            $.ajax({
                url: clickCollectAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        ClickCollectAdminEdit.handleSaveSuccess($form, response.data);
                    } else {
                        ClickCollectAdminEdit.handleSaveError($form, response.data);
                    }
                },
                error: function(xhr, status, error) {
                    ClickCollectAdminEdit.handleSaveError($form, clickCollectAdmin.messages.error);
                },
                complete: function() {
                    // Re-enable submit button
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        },
        
        /**
         * Handle successful save
         */
        handleSaveSuccess: function($form, message) {
            // Show success message
            ClickCollectAdminEdit.showNotice('success', message);
            
            // Update display values
            ClickCollectAdminEdit.updateDisplayValues($form);
            
            // Switch back to display mode
            $form.closest('.pickup-details-edit').hide();
            $form.closest('.pickup-info-admin').find('.pickup-details-display').show();
            
            // Reset edit link
            var $container = $form.closest('.pickup-info-admin');
            $container.find('.edit-pickup-details a')
                .html('<span class="dashicons dashicons-edit"></span> ' + (clickCollectAdmin.messages.edit || 'Edit'))
                .removeClass('cancel-edit-link').addClass('edit-pickup-link');
        },
        
        /**
         * Handle save error
         */
        handleSaveError: function($form, message) {
            ClickCollectAdminEdit.showNotice('error', message);
        },
        
        /**
         * Update display values with form values
         */
        updateDisplayValues: function($form) {
            var $container = $form.closest('.pickup-info-admin');
            var $display = $container.find('.pickup-details-display');
            
            // Update each field
            $form.find('input, textarea').each(function() {
                var $input = $(this);
                var name = $input.attr('name');
                var value = $input.val();
                
                if (name && value) {
                    var $displayElement = $display.find('.' + name.replace('_', '-'));
                    
                    if ($displayElement.length) {
                        if ($input.is('textarea')) {
                            $displayElement.html(value.replace(/\n/g, '<br>'));
                        } else {
                            $displayElement.text(value);
                        }
                    }
                }
            });
            
            // Update formatted date and time
            var pickupDate = $form.find('input[name="pickup_date"]').val();
            var pickupTimeStart = $form.find('input[name="pickup_time_start"]').val();
            var pickupTimeEnd = $form.find('input[name="pickup_time_end"]').val();
            
            if (pickupDate) {
                var formattedDate = new Date(pickupDate).toLocaleDateString('en-US', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                $display.find('.pickup-date').text(formattedDate);
            }
            
            if (pickupTimeStart && pickupTimeEnd) {
                var formattedTime = ClickCollectAdminEdit.formatTime(pickupTimeStart) + ' - ' + ClickCollectAdminEdit.formatTime(pickupTimeEnd);
                $display.find('.pickup-time').text(formattedTime);
            }
        },
        
        /**
         * Format time from 24h to 12h format
         */
        formatTime: function(time24) {
            var time = time24.split(':');
            var hours = parseInt(time[0]);
            var minutes = time[1];
            var ampm = hours >= 12 ? 'PM' : 'AM';
            
            hours = hours % 12;
            hours = hours ? hours : 12;
            
            return hours + ':' + minutes + ' ' + ampm;
        },
        
        /**
         * Show admin notice
         */
        showNotice: function(type, message) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Remove existing notices
            $('.notice').remove();
            
            // Add new notice
            $('.wrap h1').after($notice);
            
            // Auto-dismiss after 3 seconds
            setTimeout(function() {
                $notice.fadeOut();
            }, 3000);
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        console.log('ClickCollectAdminEdit: Document ready, checking for pickup admin elements...');
        console.log('ClickCollectAdminEdit: Found pickup admin elements:', $('.pickup-info-admin').length);
        ClickCollectAdminEdit.init();
    });
    
})(jQuery);
