define(
    [
        'jquery',
        'ko',
        'Magento_Checkout/js/view/payment/default',
        'Magento_Checkout/js/model/quote',
        'mage/url',
        'Magento_Checkout/js/model/full-screen-loader',
        'mage/translate'
    ],
    function (
        $,
        ko,
        Component,
        quote,
        url
    ) {
        'use strict';

        return Component.extend({
            defaults: {
                template: 'Kozar_MonobankInstallments/payment/monobank_installments',
                redirectAfterPlaceOrder: true
            },

            installmentOptions: ko.observableArray([]),
            selectedParts: ko.observable(null),
            installmentData: ko.observable({}),
            isInstallmentDataLoaded: ko.observable(false),
            hasInstallmentError: ko.observable(false),
            installmentErrorMessage: ko.observable(''),

            initialize: function () {
                this._super();
                this.loadInstallmentData();

                quote.totals.subscribe(() => {
                    this.loadInstallmentData();
                });

                return this;
            },

            getCode: function () {
                return 'monobank_installments';
            },

            isPlaceOrderActionAllowed: function () {
                if (!this._super()) {
                    return false;
                }

                if (this.hasInstallmentError()) {
                    return false;
                }

                if (this.isInstallmentDataLoaded() && !this.hasInstallmentOptions()) {
                    return false;
                }

                return true;
            },

            loadInstallmentData: function () {
                var self = this;

                self.hasInstallmentError(false);
                self.installmentErrorMessage('');

                $.ajax({
                    url: url.build('monobank/checkout/installments'),
                    type: 'POST',
                    dataType: 'json',
                    showLoader: false,
                    success: function (response) {
                        if (response.success && response.data) {
                            self.installmentData(response.data);
                            self.buildInstallmentOptions(response.data);

                            if (response.data.selected) {
                                self.selectedParts(response.data.selected);
                            }

                            if (!self.hasInstallmentOptions()) {
                                self.setInstallmentError($.mage.__('Sorry, installment payment is not available for one or more products in your cart. Please choose another payment method.'));
                            }
                        } else {
                            var errorMsg = response.message || $.mage.__('Installment payment is currently unavailable. Please select a different payment method.');
                            self.setInstallmentError(errorMsg);
                        }
                        self.isInstallmentDataLoaded(true);
                    },
                    error: function (xhr) {
                        var errorMsg = $.mage.__('Unable to load installment options. Please select a different payment method.');

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }

                        self.setInstallmentError(errorMsg);
                        self.isInstallmentDataLoaded(true);
                    }
                });
            },

            setInstallmentError: function (message) {
                this.hasInstallmentError(true);
                this.installmentErrorMessage(message);
            },

            buildInstallmentOptions: function (data) {
                var self = this;
                var options = [];
                var grandTotal = quote.totals().grand_total;

                if (data.available && data.available.length > 0) {
                    data.available.forEach(function (parts) {
                        var monthlyPayment = grandTotal / parts;
                        options.push({
                            parts: parts,
                            monthlyPayment: monthlyPayment,
                            formattedPayment: self.formatPrice(monthlyPayment)
                        });
                    });
                }

                this.installmentOptions(options);
            },

            formatPrice: function (price) {
                return window.checkoutConfig.priceFormat.pattern.replace('%s', price.toFixed(2));
            },

            hasInstallmentOptions: function () {
                return this.installmentOptions().length > 0;
            },

            getData: function () {
                var data = this._super();

                if (this.selectedParts()) {
                    data.additional_data = {
                        'monobank_installment_parts': this.selectedParts()
                    };
                }

                return data;
            },

            validate: function () {
                if (this.hasInstallmentError()) {
                    this.messageContainer.addErrorMessage({
                        message: this.installmentErrorMessage()
                    });
                    return false;
                }

                if (!this.hasInstallmentOptions()) {
                    this.messageContainer.addErrorMessage({
                        message: $.mage.__('Sorry, installment payment is not available for products in your cart. Please choose another payment method.')
                    });
                    return false;
                }

                if (!this.selectedParts()) {
                    this.messageContainer.addErrorMessage({
                        message: $.mage.__('Please select number of installment payments.')
                    });
                    return false;
                }

                return this._super();
            }
        });
    }
);
