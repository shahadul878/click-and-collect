/**
 * Click & Collect Frontend JavaScript
 *
 * @package ClickAndCollect
 */

(function($) {
    'use strict';

    var ClickCollect = {
        modal: null,
        currentStep: 1,
        selectedBranch: null,
        selectedTimeslot: null,
        userLocation: null,
        branches: [],
        
        init: function() {
            this.modal = $('#pickup-point-modal');
            this.bindEvents();
            this.checkPaymentMethod();
        },
        
        bindEvents: function() {
            // Payment method change
            $(document.body).on('updated_checkout', this.onCheckoutUpdated.bind(this));
            $('input[name="payment_method"]').on('change', this.onPaymentMethodChange.bind(this));
            
            // Select dropdown for 3 or fewer branches
            $(document).on('change', '#pickup-branch-select', this.onBranchSelectChange.bind(this));
            
            // Modal events
            $(document).on('click', '#select-pickup-point-btn', this.openModal.bind(this));
            // Delegate from document to handle clicks on the button or its icon
            $(document).on('click', '.click-collect-modal-close, .click-collect-modal-close *', (function(e){ 
                e.preventDefault(); 
                e.stopPropagation();
                this.closeModal(); 
            }).bind(this));
            $(document).on('click', '#modal-cancel-btn', (function(e){ 
                e.preventDefault(); 
                this.closeModal(); 
            }).bind(this));
            $(document).on('click', '.pickup-modal-overlay', (function(e){ 
                e.preventDefault(); 
                this.closeModal(); 
            }).bind(this));
            
            // Location step events
            $('#search-branches-btn').on('click', this.searchBranches.bind(this));
            $('#postal-code-input').on('keypress', function(e) {
                if (e.which === 13) {
                    ClickCollect.searchBranches();
                }
            });
            $('#get-location-btn').on('click', this.getCurrentLocation.bind(this));
            $('#change-location-btn').on('click', this.goToStep.bind(this, 1));
            
            // Branch selection events
            $(document).on('click', '.branch-item', this.selectBranch.bind(this));
            $('#change-branch-btn').on('click', this.goToStep.bind(this, 2));
            
            // Time slot events
            $('#pickup-date').on('change', this.loadTimeSlots.bind(this));
            $(document).on('click', '.timeslot-item:not(.unavailable)', this.selectTimeslot.bind(this));
            $('#modal-back-btn').on('click', this.goBack.bind(this));
            $('#modal-confirm-btn').on('click', this.confirmSelection.bind(this));
            
            // Change pickup button
            $('#change-pickup-btn').on('click', this.openModal.bind(this));
            $(document).on('click', '#change-pickup-point', this.changePickupPoint.bind(this));
            
            // Keyboard navigation
            $(document).on('keydown', this.handleKeydown.bind(this));
        },
        
        checkPaymentMethod: function() {
            var selectedPaymentMethod = $('input[name="payment_method"]:checked').val();
            this.togglePickupSelection(selectedPaymentMethod === 'cash_on_collection');
        },
        
        onCheckoutUpdated: function() {
            this.checkPaymentMethod();
        },
        
        onPaymentMethodChange: function() {
            var selectedPaymentMethod = $('input[name="payment_method"]:checked').val();
            this.togglePickupSelection(selectedPaymentMethod === 'cash_on_collection');
            
            // Auto-select click & collect shipping when cash on collection is selected
            if (selectedPaymentMethod === 'cash_on_collection') {
                this.selectClickCollectShipping();
            }
        },
        
        onBranchSelectChange: function(e) {
            var $select = $(e.currentTarget);
            var branchId = $select.val();
            var branchName = $select.find('option:selected').text();
            var branchAddress = $select.find('option:selected').data('address');
            
            if (branchId) {
                // Store the selected branch
                this.selectedBranch = {
                    id: branchId,
                    name: branchName,
                    address: branchAddress
                };
                
                // Show date and time slot selection
                this.showDateTimeSelection();
            }
        },
        
        showDateTimeSelection: function() {
            var branch = this.selectedBranch;
            
            // Hide the dropdown
            $('.pickup-point-selector-dropdown').hide();
            
            // Create date/time selection HTML
            var html = '<div class="pickup-datetime-selection">';
            html += '<div class="selected-branch-summary">';
            html += '<h4>' + (clickCollect.strings.selectTimeSlot || 'Select Collection Time') + '</h4>';
            html += '<p><strong>' + branch.name + '</strong><br>' + branch.address + '</p>';
            html += '<button type="button" id="change-branch-dropdown" class="click-collect-button click-collect-back-btn click-collect-small">' + (clickCollect.strings.selectBranch || 'Change Branch') + '</button>';
            html += '</div>';
            
            html += '<div class="date-time-selector">';
            html += '<div class="date-selector">';
            html += '<label for="pickup-date-dropdown">' + (clickCollect.strings.selectDate || 'Select Date') + ':</label>';
            html += '<input type="date" id="pickup-date-dropdown" min="' + this.getToday() + '" max="' + this.getMaxDate() + '">';
            html += '</div>';
            
            html += '<div class="timeslots-container">';
            html += '<div id="timeslots-list-dropdown" class="timeslots-list-dropdown"></div>';
            html += '<div id="timeslots-error-dropdown" class="click-collect-error" style="display: none;"></div>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
            
            // Insert the HTML
            $('.click-collect-pickup-selection').append(html);
            
            // Bind events
            $('#change-branch-dropdown').on('click', this.backToDropdownSelection.bind(this));
            $('#pickup-date-dropdown').on('change', this.loadTimeSlotsDropdown.bind(this));
            
            // Auto-load today's timeslots
            $('#pickup-date-dropdown').val(this.getToday()).trigger('change');
        },
        
        getToday: function() {
            var today = new Date();
            return today.toISOString().split('T')[0];
        },
        
        getMaxDate: function() {
            var maxDate = new Date();
            maxDate.setDate(maxDate.getDate() + 30);
            return maxDate.toISOString().split('T')[0];
        },
        
        loadTimeSlotsDropdown: function() {
            var date = $('#pickup-date-dropdown').val();
            
            if (!date || !this.selectedBranch) {
                return;
            }
            
            var $container = $('#timeslots-list-dropdown');
            $container.html('<div class="click-collect-loading">' + (clickCollect.strings.loading || 'Loading...') + '</div>');
            $('#timeslots-error-dropdown').hide();
            
            $.ajax({
                url: clickCollect.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_get_timeslots',
                    nonce: clickCollect.nonce,
                    branch_id: this.selectedBranch.id,
                    date: date
                },
                success: function(response) {
                    if (response.success && response.data.timeslots) {
                        ClickCollect.displayTimeSlotsDropdown(response.data.timeslots, date);
                    } else {
                        $container.empty();
                        $('#timeslots-error-dropdown').html(response.data || (clickCollect.strings.noTimeSlotsAvailable || 'No timeslots available')).show();
                    }
                },
                error: function() {
                    $container.empty();
                    $('#timeslots-error-dropdown').html(clickCollect.strings.error || 'Error loading timeslots').show();
                }
            });
        },
        
        displayTimeSlotsDropdown: function(timeslots, date) {
            var $container = $('#timeslots-list-dropdown');
            $container.empty();
            
            if (!timeslots || timeslots.length === 0) {
                $('#timeslots-error-dropdown').html(clickCollect.strings.noTimeSlotsAvailable || 'No timeslots available').show();
                return;
            }
            
            timeslots.forEach(function(timeslot) {
                var isAvailable = timeslot.available;
                var $timeslotItem = $('<div class="timeslot-item-dropdown ' + (isAvailable ? 'available' : 'unavailable') + '" data-start="' + timeslot.start + '" data-end="' + timeslot.end + '">' +
                    '<div class="timeslot-time">' + timeslot.start_formatted + ' - ' + timeslot.end_formatted + '</div>' +
                    '<div class="timeslot-status">' + (isAvailable ? timeslot.remaining + ' ' + (clickCollect.strings.available || 'Available') : (clickCollect.strings.fullyBooked || 'Fully Booked')) + '</div>' +
                    '</div>');
                
                if (isAvailable) {
                    $timeslotItem.on('click', function() {
                        ClickCollect.selectTimeslotDropdown($(this), date);
                    });
                }
                
                $container.append($timeslotItem);
            });
        },
        
        selectTimeslotDropdown: function($timeslot, date) {
            $('.timeslot-item-dropdown').removeClass('selected');
            $timeslot.addClass('selected');
            
            this.selectedTimeslot = {
                start: $timeslot.data('start'),
                end: $timeslot.data('end'),
                date: date,
                start_formatted: $timeslot.find('.timeslot-time').text().split(' - ')[0],
                end_formatted: $timeslot.find('.timeslot-time').text().split(' - ')[1]
            };
            
            // Store in hidden fields
            $('#pickup_branch_id_hidden').val(this.selectedBranch.id);
            $('#pickup_timeslot').val(this.selectedTimeslot.start + '|' + this.selectedTimeslot.end);
            
            // Show confirmation
            this.showDropdownConfirmation();
        },
        
        showDropdownConfirmation: function() {
            var branch = this.selectedBranch;
            var timeslot = this.selectedTimeslot;
            var formattedDate = new Date(timeslot.date).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            var $infoContent = $('.pickup-info-content');
            $infoContent.html(
                '<div class="pickup-detail"><strong>' + (clickCollect.strings.branch || 'Branch') + ':</strong> ' + branch.name + '</div>' +
                '<div class="pickup-detail"><strong>' + (clickCollect.strings.address || 'Address') + ':</strong> ' + branch.address + '</div>' +
                '<div class="pickup-detail"><strong>' + (clickCollect.strings.collectionTime || 'Collection Time') + ':</strong> ' + formattedDate + '<br>' + 
                timeslot.start_formatted + ' - ' + timeslot.end_formatted + '</div>'
            );
            
            // Hide date/time selection and show confirmation
            $('.pickup-datetime-selection').hide();
            $('#selected-pickup-info').show();
        },
        
        backToDropdownSelection: function() {
            $('.pickup-datetime-selection').remove();
            $('.pickup-point-selector-dropdown').show();
            $('#pickup-branch-select').val('');
            this.selectedBranch = null;
            this.selectedTimeslot = null;
        },
        
        togglePickupSelection: function(show) {
            if (show) {
                $('#pickup-selection-trigger').show();
                this.addPickupSelectionButton();
            } else {
                $('#pickup-selection-trigger').hide();
                $('#pickup-info-display').hide();
                this.clearPickupData();
            }
        },
        
        addPickupSelectionButton: function() {
            var $paymentMethodWrapper = $('input[name="payment_method"][value="cash_on_collection"]').closest('li');
            var $pickupButton = $('#select-pickup-point-btn');
            
            if ($pickupButton.length === 0) {
                $paymentMethodWrapper.append($('#pickup-selection-trigger').html());
                $('#pickup-selection-trigger').empty();
            }
        },
        
        selectClickCollectShipping: function() {
            var $shippingMethod = $('input[value="click_collect_shipping"]');
            if ($shippingMethod.length > 0) {
                $shippingMethod.prop('checked', true).trigger('change');
            }
        },
        
        openModal: function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.modal = $('#pickup-point-modal');
            if (this.modal.length === 0) {
                return;
            }
            this.modal.css('display', 'flex');
            this.goToStep(1);
            this.clearSelection();
            $('body').addClass('click-collect-modal-open');
        },
        
        closeModal: function() {
            this.modal = $('#pickup-point-modal');
            this.modal.css('display', 'none');
            $('body').removeClass('click-collect-modal-open');
        },
        
        goToStep: function(step) {
            $('.pickup-step').hide();
            $('#step-' + this.getStepName(step)).show();
            this.currentStep = step;
            this.updateModalButtons();
        },
        
        getStepName: function(step) {
            var steps = ['', 'location', 'branches', 'timeslots', 'confirmation'];
            return steps[step] || '';
        },
        
        updateModalButtons: function() {
            $('#modal-back-btn').toggle(this.currentStep > 1);
            $('#modal-confirm-btn').toggle(this.currentStep === 4);
        },
        
        goBack: function() {
            if (this.currentStep > 1) {
                this.goToStep(this.currentStep - 1);
            }
        },
        
        searchBranches: function() {
            var postalCode = $('#postal-code-input').val().trim();
            
            if (!postalCode) {
                this.showError('location-error', clickCollect.strings.invalidPostalCode);
                return;
            }
            
            this.showLoading('location-loading');
            this.hideError('location-error');
            
            $.ajax({
                url: clickCollect.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_search_branches',
                    nonce: clickCollect.nonce,
                    postal_code: postalCode,
                    radius: clickCollect.settings.searchRadius
                },
                success: function(response) {
                    ClickCollect.hideLoading('location-loading');
                    
                    if (response.success) {
                        ClickCollect.branches = response.data.branches;
                        ClickCollect.userLocation = response.data.user_location;
                        ClickCollect.displayBranches();
                        ClickCollect.goToStep(2);
                    } else {
                        ClickCollect.showError('location-error', response.data || clickCollect.strings.error);
                    }
                },
                error: function() {
                    ClickCollect.hideLoading('location-loading');
                    ClickCollect.showError('location-error', clickCollect.strings.error);
                }
            });
        },
        
        getCurrentLocation: function() {
            if (!clickCollect.settings.enableGeolocation) {
                this.showError('location-error', 'Geolocation is disabled');
                return;
            }
            
            if (!navigator.geolocation) {
                this.showError('location-error', clickCollect.strings.locationNotAvailable);
                return;
            }
            
            this.showLoading('location-loading');
            this.hideError('location-error');
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    ClickCollect.userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };
                    
                    ClickCollect.searchBranchesByLocation();
                },
                function(error) {
                    ClickCollect.hideLoading('location-loading');
                    var message = clickCollect.strings.locationPermissionDenied;
                    if (error.code === error.POSITION_UNAVAILABLE) {
                        message = clickCollect.strings.locationNotAvailable;
                    }
                    ClickCollect.showError('location-error', message);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 300000
                }
            );
        },
        
        searchBranchesByLocation: function() {
            $.ajax({
                url: clickCollect.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_search_branches',
                    nonce: clickCollect.nonce,
                    latitude: this.userLocation.latitude,
                    longitude: this.userLocation.longitude,
                    radius: clickCollect.settings.searchRadius
                },
                success: function(response) {
                    ClickCollect.hideLoading('location-loading');
                    
                    if (response.success) {
                        ClickCollect.branches = response.data.branches;
                        ClickCollect.displayBranches();
                        ClickCollect.goToStep(2);
                    } else {
                        ClickCollect.showError('location-error', response.data || clickCollect.strings.error);
                    }
                },
                error: function() {
                    ClickCollect.hideLoading('location-loading');
                    ClickCollect.showError('location-error', clickCollect.strings.error);
                }
            });
        },
        
        displayBranches: function() {
            var $branchesList = $('#branches-list');
            $branchesList.empty();
            
            if (this.branches.length === 0) {
                $branchesList.html('<div class="click-collect-error">' + clickCollect.strings.noBranchesFound + '<br>' + clickCollect.strings.tryDifferentPostalCode + '</div>');
                return;
            }
            
            this.branches.forEach(function(branch) {
                var $branchItem = $('<div class="branch-item" data-branch-id="' + branch.id + '">' +
                    '<div class="branch-name">' + branch.name + '</div>' +
                    '<div class="branch-address">' + branch.address + '</div>' +
                    '<div class="branch-phone">' + branch.phone + '</div>' +
                    '<div class="branch-distance">' + branch.distance + ' ' + clickCollect.strings.kmAway + '</div>' +
                    '</div>');
                $branchesList.append($branchItem);
            });
        },
        
        selectBranch: function(e) {
            var $branchItem = $(e.currentTarget);
            var branchId = $branchItem.data('branch-id');
            
            $('.branch-item').removeClass('selected');
            $branchItem.addClass('selected');
            
            this.selectedBranch = this.branches.find(function(branch) {
                return branch.id == branchId;
            });
            
            this.displaySelectedBranchInfo();
            this.loadTimeSlots();
            this.goToStep(3);
        },
        
        displaySelectedBranchInfo: function() {
            var branch = this.selectedBranch;
            var $info = $('#selected-branch-info');
            
            $info.html('<div class="branch-name">' + branch.name + '</div>' +
                '<div class="branch-details">' + branch.address + '<br>' + branch.phone + '</div>');
        },
        
        loadTimeSlots: function() {
            var date = $('#pickup-date').val();
            
            if (!date) {
                date = new Date().toISOString().split('T')[0];
                $('#pickup-date').val(date);
            }
            
            this.showLoading('timeslots-list');
            this.hideError('timeslots-error');
            
            $.ajax({
                url: clickCollect.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_get_timeslots',
                    nonce: clickCollect.nonce,
                    branch_id: this.selectedBranch.id,
                    date: date
                },
                success: function(response) {
                    ClickCollect.hideLoading('timeslots-list');
                    
                    if (response.success) {
                        ClickCollect.displayTimeSlots(response.data.timeslots);
                    } else {
                        ClickCollect.showError('timeslots-error', response.data || clickCollect.strings.noTimeSlotsAvailable);
                    }
                },
                error: function() {
                    ClickCollect.hideLoading('timeslots-list');
                    ClickCollect.showError('timeslots-error', clickCollect.strings.error);
                }
            });
        },
        
        displayTimeSlots: function(timeslots) {
            var $timeslotsList = $('#timeslots-list');
            $timeslotsList.empty();
            
            if (timeslots.length === 0) {
                $timeslotsList.html('<div class="click-collect-error">' + clickCollect.strings.noTimeSlotsAvailable + '</div>');
                return;
            }
            
            timeslots.forEach(function(timeslot) {
                var isAvailable = timeslot.available;
                var statusText = isAvailable ? 
                    (timeslot.remaining + ' ' + clickCollect.strings.available) : 
                    clickCollect.strings.fullyBooked;
                
                var $timeslotItem = $('<div class="timeslot-item ' + (isAvailable ? 'available' : 'unavailable') + 
                    '" data-start="' + timeslot.start + '" data-end="' + timeslot.end + '">' +
                    '<div class="timeslot-time">' + timeslot.start_formatted + ' - ' + timeslot.end_formatted + '</div>' +
                    '<div class="timeslot-status">' + statusText + '</div>' +
                    '</div>');
                $timeslotsList.append($timeslotItem);
            });
        },
        
        selectTimeslot: function(e) {
            var $timeslotItem = $(e.currentTarget);
            
            $('.timeslot-item').removeClass('selected');
            $timeslotItem.addClass('selected');
            
            this.selectedTimeslot = {
                start: $timeslotItem.data('start'),
                end: $timeslotItem.data('end'),
                start_formatted: $timeslotItem.find('.timeslot-time').text().split(' - ')[0],
                end_formatted: $timeslotItem.find('.timeslot-time').text().split(' - ')[1]
            };
            
            this.displayConfirmation();
            this.goToStep(4);
        },
        
        displayConfirmation: function() {
            var branch = this.selectedBranch;
            var timeslot = this.selectedTimeslot;
            var date = $('#pickup-date').val();
            var formattedDate = new Date(date).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            var $confirmation = $('#confirmation-details');
            $confirmation.html(
                '<div class="confirmation-detail-item">' +
                    '<div class="confirmation-detail-label">' + clickCollect.strings.branch + ':</div>' +
                    '<div class="confirmation-detail-value">' + branch.name + '</div>' +
                '</div>' +
                '<div class="confirmation-detail-item">' +
                    '<div class="confirmation-detail-label">' + clickCollect.strings.address + ':</div>' +
                    '<div class="confirmation-detail-value">' + branch.address + '</div>' +
                '</div>' +
                '<div class="confirmation-detail-item">' +
                    '<div class="confirmation-detail-label">' + clickCollect.strings.phone + ':</div>' +
                    '<div class="confirmation-detail-value">' + branch.phone + '</div>' +
                '</div>' +
                '<div class="confirmation-detail-item">' +
                    '<div class="confirmation-detail-label">' + clickCollect.strings.collectionTime + ':</div>' +
                    '<div class="confirmation-detail-value">' + formattedDate + '<br>' + 
                    timeslot.start_formatted + ' - ' + timeslot.end_formatted + '</div>' +
                '</div>' +
                '<div class="confirmation-detail-item">' +
                    '<div class="confirmation-detail-label">' + clickCollect.strings.distance + ':</div>' +
                    '<div class="confirmation-detail-value">' + branch.distance + ' ' + clickCollect.strings.kmAway + '</div>' +
                '</div>'
            );
        },
        
        confirmSelection: function() {
            // Validate selection
            if (!this.selectedBranch || !this.selectedTimeslot) {
                alert(clickCollect.strings.error);
                return;
            }
            
            // Save to session
            this.savePickupData();
            
            // Display pickup info
            this.displayPickupInfo();
            
            // Close modal
            this.closeModal();
            
            // Trigger checkout update
            $('body').trigger('update_checkout');
        },
        
        savePickupData: function() {
            // Save to session via AJAX
            $.ajax({
                url: clickCollect.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'click_collect_validate_pickup',
                    nonce: clickCollect.nonce,
                    branch_id: this.selectedBranch.id,
                    timeslot_start: this.selectedTimeslot.start,
                    timeslot_end: this.selectedTimeslot.end
                },
                success: function(response) {
                    if (response.success) {
                        // Store in session
                        sessionStorage.setItem('click_collect_branch_id', response.data.branch_id);
                        sessionStorage.setItem('click_collect_timeslot', response.data.timeslot_start + '|' + response.data.timeslot_end);
                    }
                }
            });
        },
        
        displayPickupInfo: function() {
            var branch = this.selectedBranch;
            var timeslot = this.selectedTimeslot;
            var date = $('#pickup-date').val();
            var formattedDate = new Date(date).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            var $pickupInfo = $('#pickup-info-content');
            $pickupInfo.html(
                '<div class="pickup-info-row">' +
                    '<div class="pickup-info-label">' + clickCollect.strings.branch + ':</div>' +
                    '<div class="pickup-info-value">' + branch.name + '</div>' +
                '</div>' +
                '<div class="pickup-info-row">' +
                    '<div class="pickup-info-label">' + clickCollect.strings.address + ':</div>' +
                    '<div class="pickup-info-value">' + branch.address + '</div>' +
                '</div>' +
                '<div class="pickup-info-row">' +
                    '<div class="pickup-info-label">' + clickCollect.strings.phone + ':</div>' +
                    '<div class="pickup-info-value">' + branch.phone + '</div>' +
                '</div>' +
                '<div class="pickup-info-row">' +
                    '<div class="pickup-info-label">' + clickCollect.strings.collectionTime + ':</div>' +
                    '<div class="pickup-info-value">' + formattedDate + '<br>' + 
                    timeslot.start_formatted + ' - ' + timeslot.end_formatted + '</div>' +
                '</div>' +
                '<div class="pickup-info-row">' +
                    '<div class="pickup-info-label">' + clickCollect.strings.distance + ':</div>' +
                    '<div class="pickup-info-value">' + branch.distance + ' ' + clickCollect.strings.kmAway + '</div>' +
                '</div>'
            );
            
            $('#pickup-info-display').show();
        },
        
        clearSelection: function() {
            this.selectedBranch = null;
            this.selectedTimeslot = null;
            $('.branch-item, .timeslot-item').removeClass('selected');
        },
        
        clearPickupData: function() {
            sessionStorage.removeItem('click_collect_branch_id');
            sessionStorage.removeItem('click_collect_timeslot');
            $('#pickup-info-display').hide();
        },
        
        showLoading: function(selector) {
            $(selector).html('<div class="click-collect-loading"><div class="spinner"></div> ' + clickCollect.strings.loading + '</div>');
        },
        
        hideLoading: function(selector) {
            $(selector).empty();
        },
        
        showError: function(selector, message) {
            $('#' + selector).html(message).show();
        },
        
        hideError: function(selector) {
            $('#' + selector).hide();
        },
        
        handleKeydown: function(e) {
            if (this.modal.is(':visible')) {
                // Close modal on Escape key
                if (e.keyCode === 27) {
                    this.closeModal();
                }
            }
        },
        
        changePickupPoint: function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            // Check if dropdown exists (3 or fewer branches) - check if it exists even if hidden
            var hasDropdown = $('#pickup-branch-select').length > 0;
            
            if (hasDropdown) {
                // Dropdown view: reset to dropdown selection
                $('#selected-pickup-info').hide();
                $('.pickup-datetime-selection').remove();
                $('.pickup-point-selector-dropdown').show();
                
                // Clear the selections
                $('#pickup-branch-select').val('');
                $('#pickup_branch_id_hidden').val('');
                $('#pickup_timeslot').val('');
                
                // Clear selected branch and timeslot
                this.selectedBranch = null;
                this.selectedTimeslot = null;
            } else {
                // Modal view: open the modal
                this.openModal();
            }
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        ClickCollect.init();
    });

    // Make ClickCollect available globally
    window.ClickCollect = ClickCollect;

})(jQuery);
