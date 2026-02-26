define([
    'jquery',
    'Magento_Catalog/js/price-utils'
], function ($, priceUtils) {
    'use strict';

    $.widget('kozar.monobankInstallments', {
        options: {
            available: false,
            options: [],
            product_price: 0,
            formatted_price: '',
            min_monthly_payment: '',
            installments_range: '',
            selectedParts: null,
            priceFormat: '%s ₴'
        },

        _create: function() {
            if (!this.options.available || !this.options.options.length) {
                return;
            }

            this._bind();
            this._updateAllPrices();
            this._startQtyWatcher();
        },

        _startQtyWatcher: function() {
            var self = this;
            var lastQty = this._getCurrentQuantity();

            setInterval(function() {
                var currentQty = self._getCurrentQuantity();
                if (currentQty !== lastQty) {
                    lastQty = currentQty;
                    self._updateAllPrices();
                }
            }, 300);

            $(document).on('change input keyup', '#qty, input[name="qty"], .qty input', function() {
                setTimeout(function() {
                    self._updateAllPrices();
                }, 50);
            });
        },

        _bind: function() {
            var self = this;

            this.element.find('.monobank-installments-trigger').on('click', function() {
                self._updateAllPrices();
                self._openModal();
            });

            this.element.find('.monobank-modal-close, .monobank-modal-cancel, .monobank-modal-overlay').on('click', function() {
                self._closeModal();
            });

            this.element.find('.monobank-modal-content').on('click', function(e) {
                e.stopPropagation();
            });

            this.element.find('input[name="monobank_installment_parts"]').on('change', function() {
                self.options.selectedParts = $(this).val();
            });

            this.element.find('.monobank-apply-installments').on('click', function() {
                self._applyInstallments();
            });

            $(document).on('keyup', function(e) {
                if (e.keyCode === 27 && self.element.find('.monobank-installments-modal').is(':visible')) {
                    self._closeModal();
                }
            });
        },

        _openModal: function() {
            this._updateAllPrices();
            this.element.find('.monobank-installments-modal').show();
            $('body').addClass('monobank-modal-open');

            if (!this.options.selectedParts) {
                this.element.find('input[name="monobank_installment_parts"]:first').prop('checked', true).trigger('change');
            }
        },

        _closeModal: function() {
            this.element.find('.monobank-installments-modal').hide();
            $('body').removeClass('monobank-modal-open');
        },

        _getCurrentQuantity: function() {
            var $qtyField = $('#qty').length ? $('#qty') : $('input[name="qty"]').first();
            return Math.max(1, parseInt($qtyField.val()) || 1);
        },

        _getCurrentTotalPrice: function() {
            return this.options.product_price * this._getCurrentQuantity();
        },

        _formatPrice: function(price) {
            return priceUtils.formatPrice(price, {
                pattern: this.options.priceFormat,
                precision: 2,
                requiredPrecision: 2
            });
        },

        _updateAllPrices: function() {
            var totalPrice = this._getCurrentTotalPrice();

            this.element.find('[data-price-amount]').text(this._formatPrice(totalPrice));
            this._updateInfoBlock(totalPrice);
            this._updateModalPrices(totalPrice);
        },

        _updateInfoBlock: function(totalPrice) {
            var maxInstallments = Math.max.apply(Math, this.options.options.map(function(opt) {
                return opt.parts;
            }));

            if (maxInstallments > 0) {
                var minMonthlyPayment = totalPrice / maxInstallments;
                var formattedMinPayment = this._formatPrice(minMonthlyPayment);

                this.element.find('.monobank-info-text').text(
                    $.mage.__('from') + ' ' + formattedMinPayment + '/' + $.mage.__('month') + ' | ' + this.options.installments_range
                );
            }
        },

        _updateModalPrices: function(totalPrice) {
            var self = this;

            this.element.find('.installment-option').each(function() {
                var $option = $(this);
                var parts = parseInt($option.data('parts'));
                var monthlyPayment = totalPrice / parts;
                var formattedPayment = self._formatPrice(monthlyPayment);

                $option.find('.monthly-payment').text(formattedPayment + '/' + $.mage.__('month'));
            });
        },

        _applyInstallments: function() {
            if (!this.options.selectedParts) {
                this.options.selectedParts = this.element.find('input[name="monobank_installment_parts"]:checked').val();
            }

            if (!this.options.selectedParts) {
                alert($.mage.__('Please select installment plan'));
                return;
            }

            sessionStorage.setItem('monobank_installment_parts', this.options.selectedParts);

            var $form = $('#product_addtocart_form');
            var $input = $form.find('input[name="monobank_installment_parts"]');

            if ($input.length === 0) {
                $form.append('<input type="hidden" name="monobank_installment_parts" value="' + this.options.selectedParts + '">');
            } else {
                $input.val(this.options.selectedParts);
            }

            this._closeModal();
            $form.submit();
        }
    });

    return $.kozar.monobankInstallments;
});
