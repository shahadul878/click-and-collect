/**
 * External dependencies
 */
import { registerPaymentMethod } from '@woocommerce/blocks-registry';
import { getSetting } from '@woocommerce/settings';

/**
 * Internal dependencies
 */
import { Content } from './content';

const settings = getSetting('click_collect_cash_on_collect_data', {});

/**
 * Cash on Collection payment method config object.
 */
const CashOnCollectionPaymentMethod = {
    name: 'cash_on_collection',
    label: settings.title || 'Cash on Collection',
    content: Content,
    edit: Content,
    canMakePayment: () => {
        return true;
    },
    ariaLabel: settings.description || 'Pay with cash when you collect your order from the selected pickup point.',
    supports: {
        features: settings.supports || ['products'],
    },
};

registerPaymentMethod(CashOnCollectionPaymentMethod);
