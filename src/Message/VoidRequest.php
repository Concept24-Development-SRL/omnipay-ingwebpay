<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\ResponseInterface;

/** `reverse.do`: cancels an authorized payment (same day, before ING's end-of-day at 22:00). */
class VoidRequest extends AbstractRequest
{
    protected function action(): string
    {
        return 'reverse.do';
    }

    public function getData(): array
    {
        $this->validate('transactionReference');

        return [...$this->credentials(), 'orderId' => $this->getTransactionReference()];
    }

    protected function createResponse(array $data): ResponseInterface
    {
        return new Response($this, $data);
    }
}
