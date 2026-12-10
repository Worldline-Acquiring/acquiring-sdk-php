<?php
namespace Worldline\Acquiring\Sdk;

use PHPUnit\Framework\Attributes\Group;
use Worldline\Acquiring\Sdk\Communication\InvalidResponseException;
use Worldline\Acquiring\Sdk\Communication\ResponseClassMap;
use Worldline\Acquiring\Sdk\Domain\DataObject;
use Worldline\Acquiring\Sdk\TestUtil\AppendingBodyHandler;
use Worldline\Acquiring\Sdk\TestUtil\TestingAuthenticator;

#[Group('communicator')]
class CommunicatorTest extends TestCase
{
    /** @var ?Communicator */
    protected ?Communicator $defaultCommunicator = null;

    /** @var ?ResponseClassMap */
    protected ?ResponseClassMap $defaultResponseClassMap = null;

    /**
     * @throws \Exception
     */
    public function setUp(): void
    {
        $communicatorConfiguration = $this->getCommunicatorConfiguration();
        $communicatorConfiguration->setApiEndpoint($this->getMockServerUrl());
        $this->defaultCommunicator = new Communicator($communicatorConfiguration, new TestingAuthenticator());
        $this->defaultResponseClassMap = new ResponseClassMap();
        $this->defaultResponseClassMap->defaultSuccessResponseClassName = '\Worldline\Acquiring\Sdk\SimpleEchoResponse';
        $this->defaultResponseClassMap->defaultErrorResponseClassName = '\Worldline\Acquiring\Sdk\TestUtil\TestErrorResponse';
    }

    public function tearDown(): void
    {
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestGet()
    {
        $relativeUri = '/get';
        $response = $this->defaultCommunicator->get($this->defaultResponseClassMap, $relativeUri);
        $this->assertInstanceOf('\Worldline\Acquiring\Sdk\SimpleEchoResponse', $response);
        $this->assertEquals($this->getMockServerUrl() . $relativeUri, $response->url);
    }

    /**
     * @throws \Exception
     */
    public function testExceptionInvalidUrl()
    {
        try {
            $relativeUri = '/foo';
            $this->defaultCommunicator->get($this->defaultResponseClassMap, $relativeUri);
        } catch (InvalidResponseException $e) {
            $this->assertEquals(404, $e->getResponse()->getHttpStatusCode());
            return;
        }
        $this->fail('an expected exception has not been raised');
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestPost()
    {
        $relativeUri = '/post';
        $response = $this->defaultCommunicator->post($this->defaultResponseClassMap, $relativeUri);
        $this->assertInstanceOf('\Worldline\Acquiring\Sdk\SimpleEchoResponse', $response);
        $this->assertEquals($this->getMockServerUrl() . $relativeUri, $response->url);
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestPut()
    {
        $relativeUri = '/put';
        $response = $this->defaultCommunicator->put($this->defaultResponseClassMap, $relativeUri);
        $this->assertInstanceOf('\Worldline\Acquiring\Sdk\SimpleEchoResponse', $response);
        $this->assertEquals($this->getMockServerUrl() . $relativeUri, $response->url);
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestDelete()
    {
        $relativeUri = '/delete';
        $response = $this->defaultCommunicator->delete($this->defaultResponseClassMap, $relativeUri);
        $this->assertInstanceOf('\Worldline\Acquiring\Sdk\SimpleEchoResponse', $response);
        $this->assertEquals($this->getMockServerUrl() . $relativeUri, $response->url);
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestGetWithBinaryResponse()
    {
        $bodyHandler = new AppendingBodyHandler();
        $relativeUri = '/get';
        $this->defaultCommunicator->getWithBinaryResponse(array($bodyHandler, 'handleBodyPart'), $this->defaultResponseClassMap, $relativeUri);
        $this->assertNotEquals('', $bodyHandler->getBody());
        $this->assertStringStartsWith('{', $bodyHandler->getBody());
        $this->assertStringEndsWith('}', trim($bodyHandler->getBody()));
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestPostWithBinaryResponse()
    {
        $bodyHandler = new AppendingBodyHandler();
        $relativeUri = '/post';
        $this->defaultCommunicator->postWithBinaryResponse(array($bodyHandler, 'handleBodyPart'), $this->defaultResponseClassMap, $relativeUri);
        $this->assertNotEquals('', $bodyHandler->getBody());
        $this->assertStringStartsWith('{', $bodyHandler->getBody());
        $this->assertStringEndsWith('}', trim($bodyHandler->getBody()));
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestPutWithBinaryResponse()
    {
        $bodyHandler = new AppendingBodyHandler();
        $relativeUri = '/put';
        $this->defaultCommunicator->putWithBinaryResponse(array($bodyHandler, 'handleBodyPart'), $this->defaultResponseClassMap, $relativeUri);
        $this->assertNotEquals('', $bodyHandler->getBody());
        $this->assertStringStartsWith('{', $bodyHandler->getBody());
        $this->assertStringEndsWith('}', trim($bodyHandler->getBody()));
    }

    /**
     * @throws \Exception
     */
    public function testApiRequestDeleteWithBinaryResponse()
    {
        $bodyHandler = new AppendingBodyHandler();
        $relativeUri = '/delete';
        $this->defaultCommunicator->deleteWithBinaryResponse(array($bodyHandler, 'handleBodyPart'), $this->defaultResponseClassMap, $relativeUri);
        $this->assertNotEquals('', $bodyHandler->getBody());
        $this->assertStringStartsWith('{', $bodyHandler->getBody());
        $this->assertStringEndsWith('}', trim($bodyHandler->getBody()));
    }
}

class SimpleEchoResponse extends DataObject
{
    public ?string $url;

    public function toObject(): object
    {
        $object = parent::toObject();
        if (!is_null($this->url)) {
            $object->url = $this->url;
        }
        return $object;
    }

    public function fromObject(object $object): SimpleEchoResponse
    {
        parent::fromObject($object);
        if (property_exists($object, 'url')) {
            $this->url = $object->url;
        }
        return $this;
    }
}
