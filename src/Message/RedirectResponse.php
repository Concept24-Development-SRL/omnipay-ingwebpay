<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\RedirectResponseInterface;

/** `register.do` / `registerPreAuth.do`: the client is sent to formUrl; orderId is the ING reference to keep. */
class RedirectResponse extends Response implements RedirectResponseInterface
{
    public function isSuccessful(): bool
    {
        return false;
    }

    public function isRedirect(): bool
    {
        return ! empty($this->data['formUrl']) && in_array($this->getCode(), [null, '0'], true);
    }

    public function getRedirectUrl(): ?string
    {
        return $this->data['formUrl'] ?? null;
    }

    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    public function getRedirectData(): array
    {
        return [];
    }

    public function getTransactionReference(): ?string
    {
        return $this->data['orderId'] ?? null;
    }
}
