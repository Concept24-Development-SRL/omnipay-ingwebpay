<?php

namespace Omnipay\IngWebPay\Message;

/**
 * `getOrderStatusExtended.do`. ING order statuses: 0 registered, not paid · 1 pre-authorized · 2 paid · 3 cancelled ·
 * 4 reversed · 5 3-D Secure in progress at the issuer · 6 declined.
 */
class StatusResponse extends Response
{
    public const REGISTERED = 0;

    public const PREAUTHORIZED = 1;

    public const PAID = 2;

    public const CANCELLED = 3;

    public const REVERSED = 4;

    public const ACS = 5;

    public const DECLINED = 6;

    /** Null when the order is unknown or ING returned an error. */
    public function getOrderStatus(): ?int
    {
        return isset($this->data['orderStatus']) && parent::isSuccessful() ? (int) $this->data['orderStatus'] : null;
    }

    public function isSuccessful(): bool
    {
        return in_array($this->getOrderStatus(), [self::PAID, self::PREAUTHORIZED], true);
    }

    public function isPending(): bool
    {
        return in_array($this->getOrderStatus(), [self::REGISTERED, self::ACS], true);
    }

    public function isCancelled(): bool
    {
        return in_array($this->getOrderStatus(), [self::CANCELLED, self::REVERSED], true);
    }

    public function isDeclined(): bool
    {
        return $this->getOrderStatus() === self::DECLINED;
    }

    /** The bank's answer for the card (e.g. "TransactionDenied"); otherwise ING's error message. */
    public function getMessage(): ?string
    {
        return $this->data['actionCodeDescription'] ?? parent::getMessage();
    }

    public function getActionCode(): ?int
    {
        return isset($this->data['actionCode']) ? (int) $this->data['actionCode'] : null;
    }

    /** ING's orderNumber (the merchant's, or the one ING assigned). */
    public function getTransactionId(): ?string
    {
        return isset($this->data['orderNumber']) ? (string) $this->data['orderNumber'] : null;
    }

    /** Amount in minor units (bani). */
    public function getAmountInteger(): ?int
    {
        return isset($this->data['amount']) ? (int) $this->data['amount'] : null;
    }
}
