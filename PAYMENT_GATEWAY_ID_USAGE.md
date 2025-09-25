# Click & Collect Payment Gateway ID Usage Documentation

This document outlines all the places where the payment gateway ID `click_collect_cash_on_collect` is used throughout the Click & Collect plugin.

## Payment Gateway ID
**ID:** `click_collect_cash_on_collect`

This unique ID is used to identify the "Cash on Collection" payment method throughout the WooCommerce system and the plugin.

---

## File Locations and Usage

### 1. Payment Gateway Class Definition
**File:** `includes/class-payment-gateway.php`

```php
// Line 29 - Gateway ID definition
$this->id = 'click_collect_cash_on_collect';
```

**Purpose:** Sets the unique identifier for the payment gateway class.

---

### 2. Checkout Integration - Payment Method Validation
**File:** `includes/class-checkout-integration.php`

#### Line 153 - Checkout Validation
```php
if ($payment_method === 'click_collect_cash_on_collect') {
    // Validate pickup data when this payment method is selected
}
```

#### Line 176 - Save Pickup Data
```php
if ($payment_method === 'click_collect_cash_on_collect') {
    // Save pickup branch and timeslot information
}
```

#### Line 198 - Display Pickup Information
```php
if ($payment_method === 'click_collect_cash_on_collect') {
    // Display pickup branch and timeslot details
}
```

#### Line 220 - Add Checkout Scripts
```php
if ($payment_method === 'click_collect_cash_on_collect') {
    // Enqueue scripts for pickup point selection modal
}
```

**Purpose:** Ensures that Click & Collect specific functionality (validation, data saving, display, and scripts) only runs when the correct payment method is selected.

---

### 3. CSS Styling
**File:** `assets/css/frontend.css`

#### Lines 700-724 - Payment Gateway Styling
```css
/* Traditional Checkout */
.woocommerce-checkout #payment .payment_method_click_collect_cash_on_collect {
    /* Styling for payment method container */
}

.woocommerce-checkout #payment .payment_method_click_collect_cash_on_collect label {
    /* Styling for payment method label */
}

.woocommerce-checkout #payment .payment_method_click_collect_cash_on_collect .payment_box {
    /* Styling for payment method description box */
}

/* Block Checkout */
.wc-block-components-payment-method-cash-on-collection {
    /* Styling for block checkout payment method */
}
```

**Purpose:** Provides specific styling for the payment gateway on both traditional and block checkout pages.

---

### 4. Order Meta Data Storage
When an order is placed using this payment method, the following meta data is stored:

- `_payment_method`: `'click_collect_cash_on_collect'`
- `_pickup_branch_id`: ID of selected pickup branch
- `_pickup_branch_name`: Name of selected pickup branch
- `_pickup_branch_address`: Address of selected pickup branch
- `_pickup_timeslot`: Selected collection timeslot
- `_pickup_distance`: Distance to pickup branch

---

### 5. Admin Order Display
**File:** `includes/class-checkout-integration.php`

#### Lines 240-280 - Admin Order Meta Display
```php
// Display pickup information in admin order page
$payment_method = get_post_meta($order_id, '_payment_method', true);
if ($payment_method === 'click_collect_cash_on_collect') {
    // Show pickup branch details in admin
}
```

**Purpose:** Shows pickup information in the WooCommerce admin order page when this payment method is used.

---

### 6. Email Integration
**File:** `includes/class-checkout-integration.php`

#### Lines 300-340 - Email Display
```php
// Add pickup information to order emails
$payment_method = get_post_meta($order_id, '_payment_method', true);
if ($payment_method === 'click_collect_cash_on_collect') {
    // Include pickup details in order confirmation emails
}
```

**Purpose:** Adds pickup branch and timeslot information to order confirmation emails.

---

### 7. Thank You Page Display
**File:** `includes/class-checkout-integration.php`

#### Lines 360-400 - Thank You Page
```php
// Display pickup information on thank you page
$payment_method = get_post_meta($order_id, '_payment_method', true);
if ($payment_method === 'click_collect_cash_on_collect') {
    // Show pickup details on order completion page
}
```

**Purpose:** Displays pickup information to customers after order completion.

---

## Important Notes

### 1. **Unique ID Requirement**
The ID `click_collect_cash_on_collect` was chosen to avoid conflicts with:
- WooCommerce's built-in "Cash on Delivery" gateway (`cod`)
- Other payment gateway plugins
- WordPress reserved terms

### 2. **Consistency Requirement**
All references to this payment gateway must use the exact same ID string:
- `'click_collect_cash_on_collect'` (with underscores)
- Case-sensitive
- No spaces or special characters

### 3. **Database Storage**
The payment method ID is stored in the `_payment_method` order meta field and can be retrieved using:
```php
$payment_method = get_post_meta($order_id, '_payment_method', true);
```

### 4. **Frontend Display**
The payment gateway appears in checkout with the title "Cash on Collection" but uses the ID internally for all processing and validation.

### 5. **Block Checkout Support**
The gateway is compatible with both traditional WooCommerce checkout and the new block-based checkout system.

---

## Testing the Payment Gateway

To verify the payment gateway is working correctly:

1. **Admin Settings:** Check that it appears in WooCommerce → Settings → Payments
2. **Frontend Checkout:** Verify it shows as an option during checkout
3. **Order Processing:** Confirm pickup data is saved when this method is selected
4. **Email Integration:** Check that pickup details appear in order emails
5. **Admin Display:** Verify pickup information shows in admin order details

---

## Troubleshooting

If the payment gateway is not working:

1. **Check ID Consistency:** Ensure all files use `click_collect_cash_on_collect` exactly
2. **Verify Registration:** Confirm the gateway class is properly registered
3. **Check Dependencies:** Ensure Click & Collect plugin is enabled
4. **Review Logs:** Check for any PHP errors in debug logs
5. **Clear Cache:** Clear any caching plugins that might affect checkout display

---

*This documentation is automatically generated and should be updated whenever the payment gateway ID or its usage changes.*
