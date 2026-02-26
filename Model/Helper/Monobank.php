<?php

namespace Kozar\MonobankInstallments\Model\Helper;

class Monobank
{
    /**#@+
     * Constants defined for Monobank API endpoints
     */
    public const string API_CREATE_ORDER_PATH = '/api/order/create';
    public const string API_CLIENT_VALIDATE_PATH = '/api/v2/client/validate';
    public const string API_CONFIRM_ORDER_PATH = '/api/order/confirm';
    public const string API_REJECT_ORDER_PATH = '/api/order/reject';
    public const string API_ORDER_STATE_PATH = '/api/order/state';
    public const string API_RETURN_ORDER_PATH = '/api/order/return';
    /**#@-*/

    /**#@+
     * Order status constants
     */
    public const string ORDER_STATUS_PENDING = 'monobank_installment_pending';
    public const string ORDER_STATUS_PAID = 'monobank_installment_paid';
    public const string ORDER_STATUS_CONFIRMED = 'monobank_installment_confirmed';
    public const string ORDER_STATUS_CANCELED_BY_MANAGER = 'monobank_canceled_by_manager';
    public const string ORDER_STATUS_ERROR = 'monobank_installment_error';
    public const string ORDER_STATUS_CANCEL = 'monobank_installment_canceled';
    /**#@-*/

    /**#@+
     * Webhook sub-status constants
     */
    public const string SUBSTATUS_ACTIVE = 'ACTIVE';
    public const string SUBSTATUS_DONE = 'DONE';
    public const string SUBSTATUS_RETURNED = 'RETURNED';
    public const string SUBSTATUS_WAITING_FOR_STORE_CONFIRM = 'WAITING_FOR_STORE_CONFIRM';
    public const string SUBSTATUS_WAITING_FOR_CLIENT = 'WAITING_FOR_CLIENT';
    public const string SUBSTATUS_FAIL = 'FAIL';
    public const string SUBSTATUS_CLIENT_NOT_FOUND = 'CLIENT_NOT_FOUND';
    public const string SUBSTATUS_EXCEEDED_SUM_LIMIT = 'EXCEEDED_SUM_LIMIT';
    public const string SUBSTATUS_EXISTS_OTHER_OPEN_ORDER = 'EXISTS_OTHER_OPEN_ORDER';
    public const string SUBSTATUS_CLIENT_PUSH_TIMEOUT = 'CLIENT_PUSH_TIMEOUT';
    public const string SUBSTATUS_REJECTED_BY_CLIENT = 'REJECTED_BY_CLIENT';
    public const string SUBSTATUS_REJECTED_BY_STORE = 'REJECTED_BY_STORE';
    public const string SUBSTATUS_RESTRICTED_BY_RISKS = 'RESTRICTED_BY_RISKS';
    public const string SUBSTATUS_NOT_ENOUGH_MONEY_FOR_INIT_DEBIT = 'NOT_ENOUGH_MONEY_FOR_INIT_DEBIT';
    public const string SUBSTATUS_PAY_PARTS_ARE_NOT_ACCEPTABLE = 'PAY_PARTS_ARE_NOT_ACCEPTABLE';
    public const string SUBSTATUS_FRAUD_REJECTED = 'FRAUD_REJECTED';
    /**#@-*/
}
