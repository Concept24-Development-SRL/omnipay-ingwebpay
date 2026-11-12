<?php

namespace Omnipay\IngWebPay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\AbstractRequest as BaseRequest;
use Omnipay\Common\Message\ResponseInterface;

abstract class AbstractRequest extends BaseRequest
{
    public const LIVE_ENDPOINT = 'https://securepay.ing.ro/mpi/rest/';

    public const TEST_ENDPOINT = 'https://securepay-uat.ing.ro/mpi_uat/rest/';

    /** API method, e.g. `register.do`. */
    abstract protected function action(): string;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function createResponse(array $data): ResponseInterface;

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

    /** `ro` or `en`; without it ING uses the merchant's default language. */
    public function getLanguage(): ?string
    {
        return $this->getParameter('language');
    }

    public function setLanguage(?string $value): static
    {
        return $this->setParameter('language', $value);
    }

    public function getEndpoint(): string
    {
        return ($this->getTestMode() ? self::TEST_ENDPOINT : self::LIVE_ENDPOINT).$this->action();
    }

    /**
     * @return array{userName: string, password: string}
     */
    protected function credentials(): array
    {
        if (! $this->getUserName() || ! $this->getPassword()) {
            throw new InvalidRequestException('ING WebPay userName and password are required');
        }

        return ['userName' => $this->getUserName(), 'password' => $this->getPassword()];
    }

    public function sendData($data): ResponseInterface
    {
        $http = $this->httpClient->request(
            'POST',
            $this->getEndpoint(),
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            http_build_query(array_filter($data, fn ($value) => $value !== null && $value !== ''), '', '&'),
        );

        $body = json_decode((string) $http->getBody(), true);

        if (! is_array($body)) {
            throw new InvalidResponseException("ING WebPay {$this->action()}: invalid response (HTTP {$http->getStatusCode()})");
        }

        return $this->response = $this->createResponse($body);
    }
}
