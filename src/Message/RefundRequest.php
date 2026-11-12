<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\ResponseInterface;

/**
 * `refund.do`: refunds a paid order, fully or partially (several partial refunds up to the paid amount).
 * ING grants the API refund right on request, like deposit/reverse; without it refunds are done from the WebPay console.
 */
class RefundRequest extends AbstractRequest
{
    protected function action(): string
    {
        return 'refund.do';
    }

    public function getData(): array
    {
        $this->validate('transactionReference', 'amount');

        return [
            ...$this->credentials(),
            'orderId' => $this->getTransactionReference(),
            'amount'  => $this->getAmountInteger(),
        ];
    }

    protected function createResponse(array $data): ResponseInterface
    {
        return new Response($this, $data);
    }
}
