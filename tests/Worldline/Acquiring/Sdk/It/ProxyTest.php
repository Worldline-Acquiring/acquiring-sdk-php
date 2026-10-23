<?php
namespace Worldline\Acquiring\Sdk\It;

use PHPUnit\Framework\Attributes\Group;
use Worldline\Acquiring\Sdk\ClientTestCase;

#[Group('integration')]
class ProxyTest extends ClientTestCase
{
    public function testProxy()
    {
        $client = $this->getProxyClient();

        $dccRateRequest = $this->getGetDCCRateRequest();
        $dccRateResponse = $client->v1()->acquirer($this->getAcquirerId())->merchant($this->getMerchantId())->dynamicCurrencyConversion()->requestDccRate($dccRateRequest);

        $this->assertDccRateResponse($dccRateRequest, $dccRateResponse);
    }
}
