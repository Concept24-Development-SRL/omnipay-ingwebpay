<?php

namespace Omnipay\IngWebPay\Message;

/**
 * `getOrderStatusExtended.do`. ING order statuses (same processing platform as BT iPay): 0 registered, not paid ·
 * 1 pre-authorized · 2 paid · 3 authorization reversed (cancelled) · 4 refunded · 5 3-D Secure in progress at the issuer ·
 * 6 declined (including the 10-minute payment session expiring, actionCode -2007) · 7 partially refunded (platform code;
 * ING's test environment reports 4 also after a partial refund, and getOrderStatusExtended does not carry the refunded amount).
 */
class StatusResponse extends Response
{
    public const REGISTERED = 0;

    public const PREAUTHORIZED = 1;

    public const PAID = 2;

    /** Authorization reversed (`reverse.do`, or by ING's console): the payment was cancelled before settlement. */
    public const CANCELLED = 3;

    /** Refunded. ING also reports it after a partial refund. */
    public const REFUNDED = 4;

    /** @deprecated 1.0.0 named status 4 "reversed"; it is a full refund — use REFUNDED. */
    public const REVERSED = self::REFUNDED;

    public const ACS = 5;

    public const DECLINED = 6;

    public const PARTIALLY_REFUNDED = 7;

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
        return $this->getOrderStatus() === self::CANCELLED;
    }

    /** Fully or partially refunded; getOrderStatus() tells which. */
    public function isRefunded(): bool
    {
        return in_array($this->getOrderStatus(), [self::REFUNDED, self::PARTIALLY_REFUNDED], true);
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

    /** Masked card number, e.g. `466286**6040`; present once a card was entered. */
    public function getCardMask(): ?string
    {
        return $this->data['cardAuthInfo']['pan'] ?? null;
    }

    public function getCardholderName(): ?string
    {
        return $this->data['cardAuthInfo']['cardholderName'] ?? null;
    }

    /** Card expiry as `YYYYMM`. */
    public function getCardExpiry(): ?string
    {
        return $this->data['cardAuthInfo']['expiration'] ?? null;
    }

    /** Bank authorization code, only for approved payments (in `cardAuthInfo`; top level in the short status format). */
    public function getApprovalCode(): ?string
    {
        $code = $this->data['cardAuthInfo']['approvalCode'] ?? $this->data['approvalCode'] ?? null;

        return $code === null ? null : (string) $code;
    }

    /** When the order was registered at ING (`date` is in milliseconds). */
    public function getDate(): ?\DateTimeImmutable
    {
        return isset($this->data['date']) ? (new \DateTimeImmutable)->setTimestamp(intdiv((int) $this->data['date'], 1000)) : null;
    }
}
