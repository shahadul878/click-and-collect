/**
 * Click and Collect Pickup Modal JavaScript
 * 
 * @package ClickAndCollect
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var ClickAndCollectPickupModal = {
        
        // Configuration
        config: {
            currentStep: 1,
            selectedBranch: null,
            selectedTimeslot: null,
            searchLocation: '',
            ajaxUrl: '',
            nonces: {}
        },

        /**
         * Initialize the modal functionality
         */
        init: function() {
            this.config.ajaxUrl = clickAndCollectAjax.ajax_url;
            this.config.nonces = clickAndCollectAjax.nonces;
            
            this.bindEvents();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Modal controls
            $(document).on('click', '#select-pickup-point-btn, #change-pickup-point', function(e) {
                e.preventDefault();
                self.openModal();
            });

            $(document).on('click', '.pickup-modal-close, .pickup-modal-overlay', function(e) {
                e.preventDefault();
                self.closeModal();
            });

            // Location search
            $(document).on('click', '#search-location-btn', function(e) {
                e.preventDefault();
                self.handleLocationSearch();
            });

            $(document).on('keypress', '#pickup-location-search', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    self.handleLocationSearch();
                }
            });

            // Navigation buttons
            $(document).on('click', '#back-to-location', function(e) {
                e.preventDefault();
                self.showStep(1);
            });

            $(document).on('click', '#back-to-branches', function(e) {
                e.preventDefault();
                self.showStep(2);
            });

            $(document).on('click', '#back-to-timeslots', function(e) {
                e.preventDefault();
                self.showStep(3);
            });

            // Date selection
            $(document).on('change', '#pickup-date', function() {
                if (self.config.selectedBranch && $(this).val()) {
                    self.loadTimeSlots();
                }
            });

            // Confirm selection
            $(document).on('click', '#confirm-pickup-selection', function(e) {
                e.preventDefault();
                self.confirmSelection();
            });

            // Branch selection
            $(document).on('click', '.click-collect-select-branch-btn', function(e) {
                e.preventDefault();
                console.log('Branch select button clicked');
                var branchId = $(this).data('branch-id');
                console.log('Branch ID from data attribute:', branchId);
                self.selectBranch(branchId);
            });

            // Timeslot selection
            $(document).on('change', 'input[name="modal_pickup_timeslot"]', function() {
                self.config.selectedTimeslot = {
                    value: $(this).val(),
                    label: $(this).siblings('span').text()
                };
                
                // Show confirmation step
                self.showConfirmation();
                self.showStep(4);
            });
        },

        /**
         * Handle location search
         */
        handleLocationSearch: function() {
            this.config.searchLocation = $('#pickup-location-search').val().trim();
            
            if (this.config.searchLocation) {
                this.searchBranches();
            } else {
                this.showError('location-error', clickAndCollectAjax.messages.enter_location);
            }
        },

        /**
         * Open modal
         */
        openModal: function() {
            $('#pickup-point-modal').show();
            this.showStep(1);
            $('#pickup-location-search').focus();
        },

        /**
         * Close modal
         */
        closeModal: function() {
            $('#pickup-point-modal').hide();
            this.resetModal();
        },

        /**
         * Show specific step
         */
        showStep: function(step) {
            $('.pickup-step').hide();
            $('#step-' + this.getStepName(step)).show();
            this.config.currentStep = step;
            this.clearErrors();
        },

        /**
         * Get step name by number
         */
        getStepName: function(step) {
            var steps = ['location', 'branches', 'timeslots', 'confirmation'];
            return steps[step - 1] || 'location';
        },

        /**
         * Search for branches
         */
        searchBranches: function() {
            this.showLoading('branches-list');
            
            var ajaxData = {
                action: 'search_nearby_branches',
                location: this.config.searchLocation,
                nonce: this.config.nonces.search_nearby_branches
            };
            
            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: ajaxData,
                dataType: 'json',
                timeout: 10000
            }).done(function(response) {
                if (response.success && response.data && response.data.branches && response.data.branches.length > 0) {
                    this.displayBranches(response.data.branches);
                    this.showStep(2);
                } else {
                    this.showError('branches-error', clickAndCollectAjax.messages.no_pickup_points);
                }
            }.bind(this)).fail(function() {
                this.showError('branches-error', clickAndCollectAjax.messages.search_error);
            }.bind(this));
        },

        /**
         * Display branches
         */
        displayBranches: function(branches) {
            var html = '';
            var self = this;
            
            $.each(branches, function(index, branch) {
                html += '<div class="branch-option" data-branch-id="' + branch.id + '">';
                html += '<div class="branch-info">';
                html += '<h5>' + branch.name + '</h5>';
                html += '<p class="branch-address">' + branch.address + '</p>';
                if (branch.phone) {
                    html += '<p class="branch-phone">' + branch.phone + '</p>';
                }
                html += '<p class="branch-distance">' + branch.distance + ' away</p>';
                html += '</div>';
                html += '<button type="button" class="click-collect-button click-collect-select-branch-btn" data-branch-id="' + branch.id + '">' + clickAndCollectAjax.messages.select + '</button>';
                html += '</div>';
            });
            
            $('#branches-list').html(html);
            
            // Store branches for later use
            this.config.availableBranches = branches;
        },

        /**
         * Select branch
         */
        selectBranch: function(branchId) {
            console.log('Selecting branch with ID:', branchId);
            console.log('Available branches:', this.config.availableBranches);
            
            this.config.selectedBranch = this.config.availableBranches.find(function(branch) {
                return branch.id == branchId;
            });
            
            if (!this.config.selectedBranch) {
                console.log('Branch not found with ID:', branchId);
                return;
            }
            
            console.log('Selected branch:', this.config.selectedBranch);
            
            // Update selected branch info
            var branchInfo = '<h5>' + this.config.selectedBranch.name + '</h5>';
            branchInfo += '<p>' + this.config.selectedBranch.address + '</p>';
            if (this.config.selectedBranch.phone) {
                branchInfo += '<p>' + this.config.selectedBranch.phone + '</p>';
            }
            $('#selected-branch-info').html(branchInfo);
            
            this.showStep(3);
            
            // Set tomorrow as default date
            var tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            $('#pickup-date').val(tomorrow.toISOString().split('T')[0]);
            this.loadTimeSlots();
        },

        /**
         * Load time slots
         */
        loadTimeSlots: function() {
            if (!this.config.selectedBranch || !$('#pickup-date').val()) {
                return;
            }
            
            this.showLoading('timeslots-list');
            
            var ajaxData = {
                action: 'get_branch_timeslots',
                branch_id: this.config.selectedBranch.id,
                date: $('#pickup-date').val(),
                nonce: this.config.nonces.get_branch_timeslots
            };
            
            $.ajax({
                url: this.config.ajaxUrl,
                type: 'POST',
                data: ajaxData,
                dataType: 'json'
            }).done(function(response) {
                if (response.success && response.data.timeslots) {
                    this.displayTimeSlots(response.data.timeslots);
                } else {
                    this.showError('timeslots-error', clickAndCollectAjax.messages.no_timeslots);
                }
            }.bind(this)).fail(function() {
                this.showError('timeslots-error', clickAndCollectAjax.messages.load_timeslots_error);
            }.bind(this));
        },

        /**
         * Display time slots
         */
        displayTimeSlots: function(timeslots) {
            var html = '<div class="timeslot-options">';
            
            $.each(timeslots, function(index, timeslot) {
                html += '<label class="timeslot-option">';
                html += '<input type="radio" name="modal_pickup_timeslot" value="' + timeslot.value + '" required>';
                html += '<span>' + timeslot.label + '</span>';
                html += '</label>';
            });
            
            html += '</div>';
            $('#timeslots-list').html(html);
        },

        /**
         * Show confirmation
         */
        showConfirmation: function() {
            var confirmationHtml = '<div class="confirmation-item">';
            confirmationHtml += '<strong>' + clickAndCollectAjax.messages.branch + ':</strong> ' + this.config.selectedBranch.name;
            confirmationHtml += '</div>';
            confirmationHtml += '<div class="confirmation-item">';
            confirmationHtml += '<strong>' + clickAndCollectAjax.messages.address + ':</strong> ' + this.config.selectedBranch.address;
            confirmationHtml += '</div>';
            confirmationHtml += '<div class="confirmation-item">';
            confirmationHtml += '<strong>' + clickAndCollectAjax.messages.date + ':</strong> ' + this.formatDate($('#pickup-date').val());
            confirmationHtml += '</div>';
            confirmationHtml += '<div class="confirmation-item">';
            confirmationHtml += '<strong>' + clickAndCollectAjax.messages.time + ':</strong> ' + this.config.selectedTimeslot.label;
            confirmationHtml += '</div>';
            
            $('#confirmation-details').html(confirmationHtml);
        },

        /**
         * Confirm selection
         */
        confirmSelection: function() {
            // Update hidden fields
            var branchIdField = $('#pickup_branch_id');
            var timeslotField = $('#pickup_timeslot');
            
            if (branchIdField.length) {
                branchIdField.val(this.config.selectedBranch.id);
            }
            
            if (timeslotField.length) {
                timeslotField.val(this.config.selectedTimeslot.value);
            }
            
            // Update display
            var displayHtml = '<div class="pickup-summary">';
            displayHtml += '<strong>' + this.config.selectedBranch.name + '</strong><br>';
            displayHtml += this.config.selectedBranch.address + '<br>';
            displayHtml += this.formatDate($('#pickup-date').val()) + ' - ' + this.config.selectedTimeslot.label;
            displayHtml += '</div>';
            
            $('#selected-pickup-info .pickup-info-content').html(displayHtml);
            $('#selected-pickup-info').show();
            $('#select-pickup-point-btn').hide();
            
            this.closeModal();
        },

        /**
         * Show loading state
         */
        showLoading: function(elementId) {
            $('#' + elementId).html('<div class="loading">' + clickAndCollectAjax.messages.loading + '</div>');
        },

        /**
         * Show error message
         */
        showError: function(elementId, message) {
            $('#' + elementId).text(message).show();
        },

        /**
         * Clear all errors
         */
        clearErrors: function() {
            $('.location-error, .branches-error, .timeslots-error').hide();
        },

        /**
         * Reset modal state
         */
        resetModal: function() {
            this.config.currentStep = 1;
            this.config.selectedBranch = null;
            this.config.selectedTimeslot = null;
            this.config.searchLocation = '';
            $('#pickup-location-search').val('');
            $('#pickup-date').val('');
            this.clearErrors();
        },

        /**
         * Format date for display
         */
        formatDate: function(dateString) {
            var date = new Date(dateString);
            return date.toLocaleDateString('en-GB', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        ClickAndCollectPickupModal.init();
    });

})(jQuery);
