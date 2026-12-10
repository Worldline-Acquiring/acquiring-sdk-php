<?php
namespace Worldline\Acquiring\Sdk\It;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Worldline\Acquiring\Sdk\Communication\ErrorResponseException;
use Worldline\Acquiring\Sdk\Communication\MultipartDataObject;
use Worldline\Acquiring\Sdk\Communication\MultipartFormDataObject;
use Worldline\Acquiring\Sdk\Communication\ResponseBuilder;
use Worldline\Acquiring\Sdk\Communication\ResponseClassMap;
use Worldline\Acquiring\Sdk\Communicator;
use Worldline\Acquiring\Sdk\CommunicatorConfiguration;
use Worldline\Acquiring\Sdk\Domain\DataObject;
use Worldline\Acquiring\Sdk\Domain\UploadableFile;
use Worldline\Acquiring\Sdk\TestCase;
use Worldline\Acquiring\Sdk\TestUtil\TestErrorResponse;
use Worldline\Acquiring\Sdk\TestUtil\TestingAuthenticator;

#[Group('multipart/form-data')]
class MultipartFormDataTest extends TestCase
{
    private const AUTHORIZATION = 'Bearer test-token';

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPostWithMultipartFormDataObjectWithResponse()
    {
        $multipart = $this->createFileAndValueMultipart();

        /** @var MockServerResponse $response */
        $response = $this->createCommunicator()->post($this->createResponseClassMap(), '/post', $multipart);

        $this->assertFileAndValueRequest($response, 'POST', '/post', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPostWithMultipartDataObjectWithResponse()
    {
        $multipart = $this->createFileAndValueMultipart();

        /** @var MockServerResponse $response */
        $response = $this->createCommunicator()->post($this->createResponseClassMap(), '/post', new MultipartFormDataWrapper($multipart));

        $this->assertFileAndValueRequest($response, 'POST', '/post', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPostWithMultipartFormDataObjectWithCallable()
    {
        $multipart = $this->createFileAndValueMultipart();
        $responseBuilder = new ResponseBuilder();

        $this->createCommunicator()->postWithBinaryResponse(
            $this->createBodyHandler($responseBuilder), $this->createResponseClassMap(), '/post', $multipart);

        $this->assertFileAndValueRequest($this->toMockServerResponse($responseBuilder), 'POST', '/post', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPostWithMultipartDataObjectWithCallable()
    {
        $multipart = $this->createFileAndValueMultipart();
        $responseBuilder = new ResponseBuilder();

        $this->createCommunicator()->postWithBinaryResponse(
            $this->createBodyHandler($responseBuilder), $this->createResponseClassMap(), '/post', new MultipartFormDataWrapper($multipart));

        $this->assertFileAndValueRequest($this->toMockServerResponse($responseBuilder), 'POST', '/post', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPutWithMultipartFormDataObjectWithResponse()
    {
        $multipart = $this->createFileAndValueMultipart();

        /** @var MockServerResponse $response */
        $response = $this->createCommunicator()->put($this->createResponseClassMap(), '/put', $multipart);

        $this->assertFileAndValueRequest($response, 'PUT', '/put', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPutWithMultipartDataObjectWithResponse()
    {
        $multipart = $this->createFileAndValueMultipart();

        /** @var MockServerResponse $response */
        $response = $this->createCommunicator()->put($this->createResponseClassMap(), '/put', new MultipartFormDataWrapper($multipart));

        $this->assertFileAndValueRequest($response, 'PUT', '/put', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPutWithMultipartFormDataObjectWithCallable()
    {
        $multipart = $this->createFileAndValueMultipart();
        $responseBuilder = new ResponseBuilder();

        $this->createCommunicator()->putWithBinaryResponse(
            $this->createBodyHandler($responseBuilder), $this->createResponseClassMap(), '/put', $multipart);

        $this->assertFileAndValueRequest($this->toMockServerResponse($responseBuilder), 'PUT', '/put', $multipart);
    }

    /**
     * @throws \Exception
     */
    public function testMultipartFormDataUploadPutWithMultipartDataObjectWithCallable()
    {
        $multipart = $this->createFileAndValueMultipart();
        $responseBuilder = new ResponseBuilder();

        $this->createCommunicator()->putWithBinaryResponse(
            $this->createBodyHandler($responseBuilder), $this->createResponseClassMap(), '/put', new MultipartFormDataWrapper($multipart));

        $this->assertFileAndValueRequest($this->toMockServerResponse($responseBuilder), 'PUT', '/put', $multipart);
    }

    public function testPostTwoFiles()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('firstFile', new UploadableFile('first.txt', 'firstContent', 'text/plain'));
        $multipart->addFile('secondFile', new UploadableFile('second.txt', 'secondContent', 'text/plain'));

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 0, 2);
        $this->assertFile($response, 'firstFile', 'first.txt', 'text/plain', 'firstContent');
        $this->assertFile($response, 'secondFile', 'second.txt', 'text/plain', 'secondContent');
    }

    public function testPostThreeFilesWithDifferentTypes()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('textFile', new UploadableFile('file.txt', 'text', 'text/plain'));
        $multipart->addFile('jsonFile', new UploadableFile('file.json', '{"key": "json"}', 'application/json'));
        $multipart->addFile('xmlFile', new UploadableFile('file.xml', '<key>xml</key>', 'application/xml'));

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 0, 3);
        $this->assertFile($response, 'textFile', 'file.txt', 'text/plain', 'text');
        $this->assertFile($response, 'jsonFile', 'file.json', 'application/json', '{"key": "json"}');
        $this->assertFile($response, 'xmlFile', 'file.xml', 'application/xml', '<key>xml</key>');
    }

    public function testPostTwoValues()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addValue('firstKey', 'firstValue');
        $multipart->addValue('secondKey', 'secondValue');

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 2, 0);
        $this->assertValue($response, 'firstKey', 'firstValue');
        $this->assertValue($response, 'secondKey', 'secondValue');
    }

    public function testPostThreeValues()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addValue('name', 'John');
        $multipart->addValue('age', '30');
        $multipart->addValue('city', 'NYC');

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 3, 0);
        $this->assertValue($response, 'name', 'John');
        $this->assertValue($response, 'age', '30');
        $this->assertValue($response, 'city', 'NYC');
    }

    public function testPostNonAsciiValue()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addValue('greeting', 'Hello, Šđčćž €');

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 1, 0);
        $this->assertValue($response, 'greeting', 'Hello, Šđčćž €');
    }

    public function testPostSingleFileWithoutValues()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('document', new UploadableFile('doc.pdf', 'doc content', 'application/pdf'));

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 0, 1);
        $this->assertFile($response, 'document', 'doc.pdf', 'application/pdf', 'doc content');
    }

    public function testPostSingleValueWithoutFiles()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addValue('message', 'Hello');

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 1, 0);
        $this->assertValue($response, 'message', 'Hello');
    }

    #[DataProvider('contentTypeProvider')]
    public function testPostFileWithContentType(string $parameterName, string $fileName, string $contentType, string $content)
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile($parameterName, new UploadableFile($fileName, $content, $contentType));

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 0, 1);
        $this->assertFile($response, $parameterName, $fileName, $contentType, $content);
    }

    public static function contentTypeProvider(): array
    {
        return [
            'pdf' => ['pdf', 'document.pdf', 'application/pdf', 'pdf content'],
            'image' => ['image', 'photo.jpg', 'image/jpeg', 'image content'],
            'json' => ['data', 'data.json', 'application/json', '{"key": "value"}'],
        ];
    }

    public function testPostBinaryFile()
    {
        $content = str_repeat(implode('', array_map('chr', range(0, 255))), 256);
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('binary', new UploadableFile('data.bin', $this->createResource($content), 'application/octet-stream'));

        $response = $this->postMultipart($multipart);

        $this->assertPartCounts($response, 0, 1);
        $this->assertFileInfo($response, 'binary', 'data.bin', 'application/octet-stream', $content);
    }

    // content length

    public function testPostSendsContentLengthForFileWithKnownLength()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('file', new UploadableFile('file.txt', 'content', 'text/plain'));

        $response = $this->postMultipart($multipart);

        $this->assertSame((string)$response->bodySize, $this->getHeader($response, 'content-length'));
        $this->assertPartCounts($response, 0, 1);
        $this->assertFile($response, 'file', 'file.txt', 'text/plain', 'content');
    }

    public function testPostUsesChunkedTransferForFileWithUnknownLength()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('file', new UploadableFile('file.txt', $this->createResource('content'), 'text/plain'));

        $response = $this->postMultipart($multipart);

        $this->assertSame('chunked', strtolower((string)$this->getHeader($response, 'transfer-encoding')));
        $this->assertNull($this->getHeader($response, 'content-length'));
        $this->assertPartCounts($response, 0, 1);
        $this->assertFile($response, 'file', 'file.txt', 'text/plain', 'content');
    }

    public function testPostThrowsErrorResponseExceptionForJsonErrorResponse()
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('file', new UploadableFile('file.txt', 'file-content', 'text/plain'));

        try {
            $this->createCommunicator()->post($this->createResponseClassMap(), '/status/400', $multipart);
            $this->fail('Expected an ErrorResponseException');
        } catch (ErrorResponseException $e) {
            $this->assertSame(400, $e->getHttpStatusCode());
            $errorResponse = $e->getErrorResponse();
            $this->assertInstanceOf(TestErrorResponse::class, $errorResponse);
            $this->assertSame('400', $errorResponse->errorId);
        }
    }

    private function createCommunicator(): Communicator
    {
        $communicatorConfiguration = new CommunicatorConfiguration('client-id', 'client-secret', $this->getMockServerUrl(), 'Worldline');
        return new Communicator($communicatorConfiguration, new TestingAuthenticator(self::AUTHORIZATION));
    }

    private function createResponseClassMap(): ResponseClassMap
    {
        $responseClassMap = new ResponseClassMap();
        $responseClassMap->defaultSuccessResponseClassName = MockServerResponse::class;
        $responseClassMap->defaultErrorResponseClassName = TestErrorResponse::class;
        return $responseClassMap;
    }

    private function createBodyHandler(ResponseBuilder $responseBuilder): callable
    {
        return function ($data, $headers) use ($responseBuilder) {
            $responseBuilder->setHeaders($headers);
            $responseBuilder->appendBody($data);
        };
    }

    private function toMockServerResponse(ResponseBuilder $responseBuilder): MockServerResponse
    {
        $body = $responseBuilder->getResponse()->getBody();
        $this->assertNotEmpty($body, 'body handler was not called');

        $response = new MockServerResponse();
        $response->fromJson($body);
        return $response;
    }

    /**
     * @throws \Exception
     */
    private function postMultipart(MultipartFormDataObject $multipart): MockServerResponse
    {
        /** @var MockServerResponse $response */
        $response = $this->createCommunicator()->post($this->createResponseClassMap(), '/post', $multipart);

        $this->assertMultipartRequest($response, 'POST', '/post', $multipart);
        return $response;
    }

    private function createFileAndValueMultipart(): MultipartFormDataObject
    {
        $multipart = new MultipartFormDataObject();
        $multipart->addFile('file', new UploadableFile('file.txt', 'file-content', 'text/plain'));
        $multipart->addValue('value', 'Hello World');
        return $multipart;
    }

    /**
     * @return resource A stream with the given content; its length is unknown to the SDK, unlike for a string.
     */
    private function createResource(string $content)
    {
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, $content);
        rewind($resource);
        return $resource;
    }

    private function assertFileAndValueRequest(MockServerResponse $response, string $expectedMethod, string $expectedPath, MultipartFormDataObject $multipart): void
    {
        $this->assertMultipartRequest($response, $expectedMethod, $expectedPath, $multipart);
        $this->assertPartCounts($response, 1, 1);
        $this->assertFile($response, 'file', 'file.txt', 'text/plain', 'file-content');
        $this->assertValue($response, 'value', 'Hello World');
    }

    /**
     * Verifies the request line and headers of the multipart/form-data request that the mock server echoed.
     */
    private function assertMultipartRequest(MockServerResponse $response, string $expectedMethod, string $expectedPath, MultipartFormDataObject $multipart): void
    {
        $this->assertSame($expectedMethod, $response->method);
        $this->assertSame($this->getMockServerUrl() . $expectedPath, $response->url);
        $this->assertSame(self::AUTHORIZATION, $this->getHeader($response, 'authorization'));
        $this->assertSame($multipart->getContentType(), $this->getHeader($response, 'content-type'));
    }

    private function assertPartCounts(MockServerResponse $response, int $expectedValues, int $expectedFiles): void
    {
        $this->assertCount($expectedValues, (array)$response->form, 'number of values');
        $this->assertCount($expectedFiles, (array)$response->fileInfo, 'number of files');
    }

    private function assertValue(MockServerResponse $response, string $name, string $value): void
    {
        $this->assertTrue(property_exists($response->form, $name), 'missing value: ' . $name);
        $this->assertSame($value, $response->form->$name);
        $this->assertFalse(property_exists($response->fileInfo, $name), 'value ' . $name . ' should not be sent as a file');
    }

    private function assertFile(MockServerResponse $response, string $name, string $fileName, string $contentType, string $content): void
    {
        $this->assertFileInfo($response, $name, $fileName, $contentType, $content);
        $this->assertSame($content, $response->files->$name);
    }

    private function assertFileInfo(MockServerResponse $response, string $name, string $fileName, string $contentType, string $content): void
    {
        $this->assertTrue(property_exists($response->fileInfo, $name), 'missing file: ' . $name);
        $fileInfo = $response->fileInfo->$name;
        $this->assertSame($fileName, $fileInfo->filename);
        $this->assertSame($contentType, $fileInfo->contentType);
        $this->assertSame(strlen($content), $fileInfo->size);
        $this->assertSame(hash('sha256', $content), $fileInfo->sha256);
    }

    private function getHeader(MockServerResponse $response, string $name): ?string
    {
        return property_exists($response->headers, $name) ? (string)$response->headers->$name : null;
    }
}

/**
 * The echo response of tests/mockHttpServer.php.
 */
class MockServerResponse extends DataObject
{
    private const PROPERTIES = ['method', 'url', 'headers', 'bodySize', 'form', 'files', 'fileInfo'];

    public ?string $method = null;
    public ?string $url = null;
    public ?object $headers = null;
    public ?int $bodySize = null;
    public ?object $form = null;
    public ?object $files = null;
    public ?object $fileInfo = null;

    public function toObject(): object
    {
        $object = parent::toObject();
        foreach (self::PROPERTIES as $property) {
            if (!is_null($this->$property)) {
                $object->$property = $this->$property;
            }
        }
        return $object;
    }

    public function fromObject(object $object): MockServerResponse
    {
        parent::fromObject($object);
        foreach (self::PROPERTIES as $property) {
            if (property_exists($object, $property)) {
                $this->$property = $object->$property;
            }
        }
        return $this;
    }
}

class MultipartFormDataWrapper extends MultipartDataObject
{
    private MultipartFormDataObject $multipart;

    public function __construct(MultipartFormDataObject $multipart)
    {
        $this->multipart = $multipart;
    }

    public function toMultipartFormDataObject(): MultipartFormDataObject
    {
        return $this->multipart;
    }
}
