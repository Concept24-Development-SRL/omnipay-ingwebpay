<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Message\ResponseInterface;

/**
 * `register.do`. The amount goes in minor units (102.31 RON → 10231), the currency as its ISO 4217 numeric code (RON 946, EUR 978).
 * `transactionId` becomes ING's `orderNumber`: leave it empty when the merchant account has ING assign the number,
 * because an account configured that way rejects a merchant orderNumber (and vice versa).
 */
class PurchaseRequest extends AbstractRequest
{
    protected function action(): string
    {
        return 'register.do';
    }

    public function getEmail(): ?string
    {
        return $this->getParameter('email');
    }

    public function setEmail(?string $value): static
    {
        return $this->setParameter('email', $value);
    }

    /**
     * Extra parameters ING accepts as JSON (e.g. `['FORCE_3DS2' => 'true']`); sent only when set.
     *
     * @return array<string, string>|null
     */
    public function getJsonParams(): ?array
    {
        return $this->getParameter('jsonParams');
    }

    /**
     * @param  array<string, string>|null  $value
     */
    public function setJsonParams(?array $value): static
    {
        return $this->setParameter('jsonParams', $value);
    }

    public function getData(): array
    {
        $this->validate('amount', 'currency', 'returnUrl');

        return [
            ...$this->credentials(),
            'amount'      => $this->getAmountInteger(),
            'currency'    => $this->getCurrencyNumeric(),
            'returnUrl'   => $this->getReturnUrl(),
            'orderNumber' => $this->getTransactionId(),
            'description' => $this->getDescription(),
            'language'    => $this->getLanguage(),
            'email'       => $this->getEmail(),
            'jsonParams'  => $this->getJsonParams() ? json_encode($this->getJsonParams()) : null,
        ];
    }

    protected function createResponse(array $data): ResponseInterface
    {
        return new RedirectResponse($this, $data);
    }
}
