/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import { createInterpolateElement } from '@wordpress/element';
import { useMemo } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { usePaymentMethodDataContext } from '@woocommerce/base-context';

/**
 * Cash on Collection payment method content component
 *
 * @param {Object} props Props from payment API.
 */
export const Content = (props) => {
    const { paymentMethodData } = usePaymentMethodDataContext();
    
    const settings = useMemo(() => {
        return paymentMethodData?.click_collect_cash_on_collect_data || {};
    }, [paymentMethodData]);

    return (
        <div className="wc-block-components-payment-method-cash-on-collection">
            <div className="wc-block-components-payment-method-cash-on-collection__content">
                <p>
                    {settings.description || __('Pay with cash when you collect your order from the selected pickup point.', 'click-and-collect')}
                </p>
                <div className="wc-block-components-payment-method-cash-on-collection__instructions">
                    <p>
                        <strong>{__('Important:', 'click-and-collect')}</strong>
                    </p>
                    <ul>
                        <li>
                            {__('Please bring exact cash amount when collecting your order.', 'click-and-collect')}
                        </li>
                        <li>
                            {__('Your order will be prepared and ready for collection at the selected time.', 'click-and-collect')}
                        </li>
                        <li>
                            {__('Please bring a valid ID for order verification.', 'click-and-collect')}
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    );
};
