<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;

/** `getOrderStatusExtended.do` for the ING orderId (`transactionReference`, or `orderId` from the return URL). */
class StatusRequest extends AbstractRequest
{
    protected function action(): string
    {
        return 'getOrderStatusExtended.do';
    }

    public function getTransactionReference(): ?string
    {
        return parent::getTransactionReference() ?: $this->httpRequest->query->get('orderId');
    }

    public function getData(): array
    {
        if (! $this->getTransactionReference()) {
            throw new InvalidRequestException('The transactionReference parameter (ING orderId) is required');
        }

        return [
            ...$this->credentials(),
            'orderId'  => $this->getTransactionReference(),
            'language' => $this->getLanguage(),
        ];
    }

    protected function createResponse(array $data): ResponseInterface
    {
        return new StatusResponse($this, $data);
    }
}
