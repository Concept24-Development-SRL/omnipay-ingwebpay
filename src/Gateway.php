<?php

namespace Omnipay\IngWebPay;

use Omnipay\Common\AbstractGateway;
use Omnipay\IngWebPay\Message\AuthorizeRequest;
use Omnipay\IngWebPay\Message\CaptureRequest;
use Omnipay\IngWebPay\Message\PurchaseRequest;
use Omnipay\IngWebPay\Message\RefundRequest;
use Omnipay\IngWebPay\Message\StatusRequest;
use Omnipay\IngWebPay\Message\VoidRequest;

/**
 * ING WebPay (ING Bank România), REST API `mpi/rest`.
 *
 * Flow: purchase() → redirect to formUrl → client returns to returnUrl?orderId=… → completePurchase().
 * ING sends no server notification: call fetchTransaction() later for payments whose client never came back.
 */
class Gateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'ING WebPay';
    }

    public function getDefaultParameters(): array
    {
        return [
            'userName' => '',
            'password' => '',
            'currency' => 'RON',
            'testMode' => false,
        ];
    }

    public function getUserName(): ?string
    {
        return $this->getParameter('userName');
    }

    public function setUserName(?string $value): static
    {
        return $this->setParameter('userName', $value);
    }

    public function getPassword(): ?string
    {
        return $this->getParameter('password');
    }

    public function setPassword(?string $value): static
    {
        return $this->setParameter('password', $value);
    }

    /** Sale in one step (`register.do`). */
    public function purchase(array $options = []): PurchaseRequest
    {
        return $this->createRequest(PurchaseRequest::class, $options);
    }

    /** Pre-authorization (`registerPreAuth.do`), captured later with capture(). */
    public function authorize(array $options = []): AuthorizeRequest
    {
        return $this->createRequest(AuthorizeRequest::class, $options);
    }

    /** Status on the client's return; the orderId comes from the return URL when no transactionReference is given. */
    public function completePurchase(array $options = []): StatusRequest
    {
        return $this->createRequest(StatusRequest::class, $options);
    }

    public function completeAuthorize(array $options = []): StatusRequest
    {
        return $this->createRequest(StatusRequest::class, $options);
    }

    /** Status of a payment by its ING orderId (transactionReference). */
    public function fetchTransaction(array $options = []): StatusRequest
    {
        return $this->createRequest(StatusRequest::class, $options);
    }

    /** Completes a pre-authorization (`deposit.do`); amount 0 captures the full authorized amount. */
    public function capture(array $options = []): CaptureRequest
    {
        return $this->createRequest(CaptureRequest::class, $options);
    }

    /** Refunds a paid order, fully or partially (`refund.do`); amount is required. */
    public function refund(array $options = []): RefundRequest
    {
        return $this->createRequest(RefundRequest::class, $options);
    }

    /** Reverses (cancels) an authorized payment (`reverse.do`). */
    public function void(array $options = []): VoidRequest
    {
        return $this->createRequest(VoidRequest::class, $options);
    }
}
