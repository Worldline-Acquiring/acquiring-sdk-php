<?php
namespace Worldline\Acquiring\Sdk;

use Exception;

/**
 * Class TestCase
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    /**
     * @var string
     */
    private string $configFilePath = __DIR__ . '/../../../config.json';

    /**
     * @var JsonValuesStore|null
     */
    private ?JsonValuesStore $jsonValuesStore = null;

    /**
     * @return string
     * @throws Exception
     */
    protected function getMerchantId(): string
    {
        return $this->getJsonValuesStore()->getValue('merchant_id');
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getAcquirerId(): string
    {
        return $this->getJsonValuesStore()->getValue('acquirer_id');
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getApiEndpoint(): string
    {
        return $this->getJsonValuesStore()->getValue('api_endpoint');
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getProxyHost(): string
    {
        return $this->getJsonValuesStore()->getValue('proxy_host', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getProxyPort(): string
    {
        return $this->getJsonValuesStore()->getValue('proxy_port', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getProxyUsername(): string
    {
        return $this->getJsonValuesStore()->getValue('proxy_username', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getProxyPassword(): string
    {
        return $this->getJsonValuesStore()->getValue('proxy_password', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getOAuth2ClientId(): string
    {
        return $this->getJsonValuesStore()->getValue('oauth2_client_id', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getOAuth2ClientSecret(): string
    {
        return $this->getJsonValuesStore()->getValue('oauth2_client_secret', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getOAuth2TokenUri(): string
    {
        return $this->getJsonValuesStore()->getValue('oauth2_token_uri', false);
    }

    /**
     * @return string
     * @throws Exception
     */
    protected function getHttpBinUrl(): string
    {
        $httpBinUrl = $this->getJsonValuesStore()->getValue('httpbin_url', false);
        if (is_null($httpBinUrl)) {
            $httpBinUrl = 'http://httpbin.org';
        }
        return $httpBinUrl;
    }

    /**
     * @return JsonValuesStore
     */
    protected function getJsonValuesStore(): JsonValuesStore
    {
        if (is_null($this->jsonValuesStore)) {
            $this->jsonValuesStore = new JsonValuesStore($this->configFilePath);
        }
        return $this->jsonValuesStore;
    }

    /**
     * @return CommunicatorConfiguration
     */
    protected function getCommunicatorConfiguration(): CommunicatorConfiguration
    {
        return new CommunicatorConfiguration(
            $this->getOAuth2ClientId(),
            $this->getOAuth2ClientSecret(),
            $this->getApiEndpoint(),
            'Worldline'
        );
    }

    protected function uuid()
    {
        // Generate 16 bytes (128 bits) of random data or use the data passed into the function.
        $data = random_bytes(16);
        assert(strlen($data) == 16);

        // Set version to 0100
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        // Output the 36 character UUID.
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    protected function skipWithoutHttpBin()
    {
        if (!$this->getHttpBinUrl()) {
            $this->markTestSkipped('Testing with httpbin not possible');
        }
    }
}
