<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\AbstractResponse;

/** Plain API answer (`deposit.do`, `reverse.do`): successful when ING reports errorCode 0. */
class Response extends AbstractResponse
{
    public function isSuccessful(): bool
    {
        return (string) ($this->data['errorCode'] ?? '') === '0';
    }

    public function getCode(): ?string
    {
        return isset($this->data['errorCode']) ? (string) $this->data['errorCode'] : null;
    }

    public function getMessage(): ?string
    {
        return $this->data['errorMessage'] ?? null;
    }

    public function getTransactionReference(): ?string
    {
        return $this->request->getTransactionReference();
    }
}
