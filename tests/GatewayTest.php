<?php

namespace Omnipay\IngWebPay\Tests;

use GuzzleHttp\Psr7\Response as HttpResponse;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Http\ClientInterface;
use Omnipay\IngWebPay\Gateway;
use Omnipay\IngWebPay\Message\StatusResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Request;

class GatewayTest extends TestCase
{
    /** @var list<array{method: string, uri: string, body: array<string, string>}> */
    private array $sent = [];

    private array $answer = [];

    private function gateway(?Request $request = null, string $answer = ''): Gateway
    {
        $this->answer = [$answer];
        $client       = new class($this->sent, $this->answer) implements ClientInterface
        {
            public function __construct(private array &$sent, private array &$answer) {}

            public function request($method, $uri, array $headers = [], $body = null, $protocolVersion = '1.1'): ResponseInterface
            {
                parse_str((string) $body, $fields);
                $this->sent[] = ['method' => $method, 'uri' => (string) $uri, 'body' => $fields];

                return new HttpResponse(200, [], array_shift($this->answer) ?? '');
            }
        };

        return (new Gateway($client, $request ?? new Request))->initialize(['userName' => 'API_USER', 'password' => 'secret', 'testMode' => true]);
    }

    public function test_purchase_registers_the_order_and_redirects_to_the_payment_page(): void
    {
        $response = $this->gateway(answer: '{"orderId":"abc-123","formUrl":"https://securepay-uat.ing.ro/pay?mdOrder=abc-123"}')
            ->purchase(['amount' => '122.89', 'returnUrl' => 'https://shop.ro/ing/return', 'transactionId' => 'C24-77', 'description' => 'Comanda C24-77', 'language' => 'ro'])
            ->send();

        $this->assertSame('POST', $this->sent[0]['method']);
        $this->assertSame('https://securepay-uat.ing.ro/mpi_uat/rest/register.do', $this->sent[0]['uri']);
        $this->assertSame([
            'userName'  => 'API_USER', 'password' => 'secret', 'amount' => '12289', 'currency' => '946',
            'returnUrl' => 'https://shop.ro/ing/return', 'orderNumber' => 'C24-77', 'description' => 'Comanda C24-77', 'language' => 'ro',
        ], $this->sent[0]['body']);

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('https://securepay-uat.ing.ro/pay?mdOrder=abc-123', $response->getRedirectUrl());
        $this->assertSame('GET', $response->getRedirectMethod());
        $this->assertSame([], $response->getRedirectData(), 'the API password must never reach the browser');
        $this->assertSame('abc-123', $response->getTransactionReference());
    }

    /** The original driver rounded up (1.10 → 111 bani); amounts are now exact. */
    #[DataProvider('amounts')]
    public function test_amount_is_sent_exactly_in_bani(string $amount, string $bani): void
    {
        $this->gateway(answer: '{"orderId":"x","formUrl":"https://x"}')->purchase(['amount' => $amount, 'returnUrl' => 'https://x'])->send();

        $this->assertSame($bani, $this->sent[0]['body']['amount']);
    }

    public static function amounts(): array
    {
        return [['1.10', '110'], ['19.99', '1999'], ['0.29', '29'], ['2.30', '230'], ['102.31', '10231'], ['1000.00', '100000']];
    }

    public function test_eur_and_live_endpoint(): void
    {
        $this->gateway(answer: '{"orderId":"x","formUrl":"https://x"}')->setTestMode(false)
            ->purchase(['amount' => '10.00', 'currency' => 'EUR', 'returnUrl' => 'https://x'])->send();

        $this->assertSame('https://securepay.ing.ro/mpi/rest/register.do', $this->sent[0]['uri']);
        $this->assertSame('978', $this->sent[0]['body']['currency']);
        $this->assertArrayNotHasKey('orderNumber', $this->sent[0]['body'], 'without a transactionId ING assigns the number');
    }

    public function test_register_error_is_not_a_redirect(): void
    {
        $response = $this->gateway(answer: '{"errorCode":"5","errorMessage":"Access denied"}')->purchase(['amount' => '10.00', 'returnUrl' => 'https://x'])->send();

        $this->assertFalse($response->isRedirect());
        $this->assertFalse($response->isSuccessful());
        $this->assertSame('5', $response->getCode());
        $this->assertSame('Access denied', $response->getMessage());
    }

    public function test_authorize_uses_the_pre_authorization_endpoint(): void
    {
        $this->gateway(answer: '{"orderId":"x","formUrl":"https://x"}')->authorize(['amount' => '10.00', 'returnUrl' => 'https://x'])->send();

        $this->assertStringEndsWith('/registerPreAuth.do', $this->sent[0]['uri']);
    }

    public function test_complete_purchase_reads_the_order_id_from_the_return_url(): void
    {
        $answer   = '{"errorCode":"0","errorMessage":"Success","orderNumber":"55812194","orderStatus":2,"actionCode":0,"actionCodeDescription":"Request processed successfully","amount":12289,"currency":"946"}';
        $response = $this->gateway(new Request(['orderId' => 'abc-123']), $answer)->completePurchase()->send();

        $this->assertStringEndsWith('/getOrderStatusExtended.do', $this->sent[0]['uri']);
        $this->assertSame(['userName' => 'API_USER', 'password' => 'secret', 'orderId' => 'abc-123'], $this->sent[0]['body']);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame(StatusResponse::PAID, $response->getOrderStatus());
        $this->assertSame('abc-123', $response->getTransactionReference());
        $this->assertSame('55812194', $response->getTransactionId());
        $this->assertSame(12289, $response->getAmountInteger());
    }

    /**
     * @return array<string, array{int, bool, bool, bool, bool}>
     */
    public static function statuses(): array
    {
        // status => successful, pending, cancelled, declined
        return [
            'registered'    => [0, false, true, false, false],
            'preauthorized' => [1, true, false, false, false],
            'paid'          => [2, true, false, false, false],
            'cancelled'     => [3, false, false, true, false],
            'reversed'      => [4, false, false, true, false],
            '3-D Secure'    => [5, false, true, false, false],
            'declined'      => [6, false, false, false, true],
        ];
    }

    #[DataProvider('statuses')]
    public function test_order_statuses(int $status, bool $successful, bool $pending, bool $cancelled, bool $declined): void
    {
        $response = $this->gateway(answer: '{"errorCode":"0","orderStatus":'.$status.',"actionCode":210,"actionCodeDescription":"TransactionDenied"}')
            ->fetchTransaction(['transactionReference' => 'abc'])->send();

        $this->assertSame([$successful, $pending, $cancelled, $declined], [$response->isSuccessful(), $response->isPending(), $response->isCancelled(), $response->isDeclined()]);
    }

    public function test_unknown_order_has_no_status(): void
    {
        $response = $this->gateway(answer: '{"errorCode":"6","errorMessage":"Order not found","merchantOrderParams":[],"attributes":[]}')
            ->fetchTransaction(['transactionReference' => 'nope'])->send();

        $this->assertNull($response->getOrderStatus());
        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertSame('Order not found', $response->getMessage());
    }

    public function test_status_without_an_order_id_is_refused_before_calling_ing(): void
    {
        $this->expectException(InvalidRequestException::class);

        try {
            $this->gateway()->completePurchase()->send();
        } finally {
            $this->assertSame([], $this->sent);
        }
    }

    public function test_invalid_answer_throws(): void
    {
        $this->expectException(InvalidResponseException::class);

        $this->gateway(answer: '<html>maintenance</html>')->fetchTransaction(['transactionReference' => 'abc'])->send();
    }

    public function test_capture_and_void(): void
    {
        $gateway      = $this->gateway(answer: '{"errorCode":"0","errorMessage":"Success"}');
        $capture      = $gateway->capture(['transactionReference' => 'abc'])->send();
        $this->answer = ['{"errorCode":"7","errorMessage":"System error"}'];
        $void         = $gateway->void(['transactionReference' => 'abc'])->send();

        $this->assertStringEndsWith('/deposit.do', $this->sent[0]['uri']);
        $this->assertSame('0', $this->sent[0]['body']['amount'], 'amount 0 captures the full pre-authorized amount');
        $this->assertTrue($capture->isSuccessful());
        $this->assertStringEndsWith('/reverse.do', $this->sent[1]['uri']);
        $this->assertSame(['userName' => 'API_USER', 'password' => 'secret', 'orderId' => 'abc'], $this->sent[1]['body']);
        $this->assertFalse($void->isSuccessful());
        $this->assertSame('System error', $void->getMessage());
    }

    public function test_credentials_are_required(): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->gateway()->setUserName('')->purchase(['amount' => '1.00', 'returnUrl' => 'https://x'])->getData();
    }
}
