<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Worldline\Acquiring\Sdk\Authentication\OAuth2Exception;
use Worldline\Acquiring\Sdk\ClientTestCase;
use Worldline\Acquiring\Sdk\V1\AuthorizationException;

#[Group('integration')]
class CustomOAuth2ScopesTest extends ClientTestCase
{
    /**
     * @param string|null $oauth2Scopes
     */
    #[DataProvider('validOAuth2ScopesProvider')]
    public function testWithValidScopes(?string $oauth2Scopes)
    {
        $client = $this->getClientWithCustomScopes($oauth2Scopes);

        $dccRateRequest = $this->getGetDCCRateRequest();
        $dccRateResponse = $client->v1()->acquirer($this->getAcquirerId())->merchant($this->getMerchantId())->dynamicCurrencyConversion()->requestDccRate($dccRateRequest);

        $this->assertDccRateResponse($dccRateRequest, $dccRateResponse);
    }

    /**
     * @return array
     */
    public static function validOAuth2ScopesProvider(): array
    {
        return array(
            array('processing_dcc_rate'),
            array('processing_dcc_rate services_ping'),
            array(''),
            array(null),
        );
    }

    public function testWithMissingScopes()
    {
        $client = $this->getClientWithCustomScopes('services_ping');

        $dccRateRequest = $this->getGetDCCRateRequest();
        try {
            $client->v1()->acquirer($this->getAcquirerId())->merchant($this->getMerchantId())->dynamicCurrencyConversion()->requestDccRate($dccRateRequest);
            $this->fail('Expected AuthorizationException not thrown');
        } catch (AuthorizationException $e) {
            // expected
            $this->assertEquals(403, $e->getHttpStatusCode());
        }
    }

    public function testWithInvalidScope()
    {
        $client = $this->getClientWithCustomScopes('processing_dcc_rate invalid_scope');

        $dccRateRequest = $this->getGetDCCRateRequest();
        try {
            $client->v1()->acquirer($this->getAcquirerId())->merchant($this->getMerchantId())->dynamicCurrencyConversion()->requestDccRate($dccRateRequest);
            $this->fail('Expected OAuth2Exception not thrown');
        } catch (OAuth2Exception $e) {
            // expected
            $this->assertStringStartsWith('There was an error while retrieving the OAuth2 access token: invalid_scope', $e->getMessage());
        }
    }
}
