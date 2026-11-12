<?php

namespace Omnipay\IngWebPay\Message;

/** `registerPreAuth.do`: same parameters as a sale; valid 14 days for Visa/Mastercard, 7 for Maestro. */
class AuthorizeRequest extends PurchaseRequest
{
    protected function action(): string
    {
        return 'registerPreAuth.do';
    }
}
