define(
    [
        'uiComponent',
        'Magento_Checkout/js/model/payment/renderer-list'
    ],
    function (
        Component,
        rendererList
    ) {
        'use strict';

        rendererList.push(
            {
                type: 'monobank_installments',
                component: 'Kozar_MonobankInstallments/js/view/payment/method-renderer/monobank_installments'
            }
        );

        return Component.extend({});
    }
);
