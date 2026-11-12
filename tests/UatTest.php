<?php

namespace Omnipay\IngWebPay\Tests;

use Omnipay\IngWebPay\Gateway;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Against ING's test environment (securepay-uat.ing.ro), with the test API user ING sends the merchant:
 * ING_USER=… ING_PASS=… vendor/bin/phpunit --group uat
 */
#[Group('uat')]
class UatTest extends TestCase
{
    public function test_register_then_status_on_ing_test_environment(): void
    {
        if (! getenv('ING_USER') || ! getenv('ING_PASS')) {
            $this->markTestSkipped('ING_USER / ING_PASS not set');
        }

        $gateway = (new Gateway)->initialize(['userName' => getenv('ING_USER'), 'password' => getenv('ING_PASS'), 'testMode' => true]);

        $register = $gateway->purchase(['amount' => '1.10', 'returnUrl' => 'https://example.com/ing/return', 'description' => 'omnipay-ingwebpay UAT', 'language' => 'ro'])->send();
        $this->assertTrue($register->isRedirect(), (string) $register->getMessage());
        $this->assertStringStartsWith('https://securepay-uat.ing.ro/', $register->getRedirectUrl());

        $status = $gateway->fetchTransaction(['transactionReference' => $register->getTransactionReference()])->send();
        $this->assertTrue($status->isPending(), (string) $status->getMessage());
        $this->assertSame(110, $status->getAmountInteger());

        $unknown = $gateway->fetchTransaction(['transactionReference' => '00000000-0000-0000-0000-000000000000'])->send();
        $this->assertNull($unknown->getOrderStatus());

        // refund.do exists and answers; an unpaid order cannot be refunded
        $refund = $gateway->refund(['transactionReference' => $register->getTransactionReference(), 'amount' => '1.10'])->send();
        $this->assertFalse($refund->isSuccessful());
        $this->assertSame('7', $refund->getCode(), (string) $refund->getMessage());
    }
}
