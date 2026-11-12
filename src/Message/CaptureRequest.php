<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\ResponseInterface;

/** `deposit.do`: completes a pre-authorization; without an amount (or 0) ING captures the full authorized amount. */
class CaptureRequest extends AbstractRequest
{
    protected $zeroAmountAllowed = true;

    protected function action(): string
    {
        return 'deposit.do';
    }

    public function getData(): array
    {
        $this->validate('transactionReference');

        return [
            ...$this->credentials(),
            'orderId'  => $this->getTransactionReference(),
            'amount'   => $this->getAmount() === null ? 0 : $this->getAmountInteger(),
            'language' => $this->getLanguage(),
        ];
    }

    protected function createResponse(array $data): ResponseInterface
    {
        return new Response($this, $data);
    }
}
