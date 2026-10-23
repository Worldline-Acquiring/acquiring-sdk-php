<?php
namespace Worldline\Acquiring\Sdk\Communication;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('obfuscation')]
class CommunicatorLoggerHelperTest extends TestCase
{
    /**
     * @param string $requestUri
     * @param string $endpoint
     * @param string $relativeUriPathWithRequestParameters
     */
    #[DataProvider('uriProvider')]
    public function testUriSplitting(string $requestUri, string $endpoint, string $relativeUriPathWithRequestParameters)
    {
        $communicatorLoggingHelper = new CommunicatorLoggerHelper();
        $this->assertEquals($endpoint, $communicatorLoggingHelper->getEndpoint($requestUri));
        $this->assertEquals(
            $relativeUriPathWithRequestParameters,
            $communicatorLoggingHelper->getRelativeUriPathWithRequestParameters($requestUri)
        );
        $this->assertEquals($requestUri, $endpoint . $relativeUriPathWithRequestParameters);
    }

    /**
     * @return array
     */
    public static function uriProvider(): array
    {
        return array(
            array(
                'https://api.preprod.acquiring.worldline-solutions.com/services/v1/100812/520000214/dcc-rates',
                'https://api.preprod.acquiring.worldline-solutions.com',
                '/services/v1/100812/520000214/dcc-rates',
            ),
            array(
                'https://api.preprod.acquiring.worldline-solutions.com/services/v1/100812/520000214/dcc-rates?source=EUR&target=USD&amount=1000',
                'https://api.preprod.acquiring.worldline-solutions.com',
                '/services/v1/100812/520000214/dcc-rates?source=EUR&target=USD&amount=1000',
            ),
            array(
                'https://api.preprod.acquiring.worldline-solutions.com',
                'https://api.preprod.acquiring.worldline-solutions.com',
                ''
            ),
            array(
                '/services/v1/100812/520000214/dcc-rates',
                '',
                '/services/v1/100812/520000214/dcc-rates'
            ),
        );
    }
}
