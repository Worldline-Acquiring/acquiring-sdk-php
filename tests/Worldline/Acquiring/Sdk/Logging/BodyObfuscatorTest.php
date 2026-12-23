<?php
namespace Worldline\Acquiring\Sdk\Logging;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('obfuscation')]
class BodyObfuscatorTest extends TestCase
{
    /**
     * @param string $jsonBody
     * @param string $obfuscatedJsonBody
     */
    #[DataProvider('jsonObfuscationProvider')]
    public function testJsonObfuscation(string $jsonBody, string $obfuscatedJsonBody)
    {
        $bodyObfuscator = new BodyObfuscator();
        $this->assertEquals(
            $obfuscatedJsonBody,
            $bodyObfuscator->obfuscateBody(BodyObfuscator::MIME_APPLICATION_JSON, $jsonBody)
        );
    }

    /**
     * @param string $jsonBody
     * @param string $obfuscatedJsonBody
     */
    #[DataProvider('jsonObfuscationProvider')]
    public function testJsonObfuscationUTF8(string $jsonBody, string $obfuscatedJsonBody)
    {
        $bodyObfuscator = new BodyObfuscator();
        $this->assertEquals(
            $obfuscatedJsonBody,
            $bodyObfuscator->obfuscateBody(BodyObfuscator::MIME_APPLICATION_JSON . ';charset=UTF-8', $jsonBody)
        );
    }

    /**
     * @return array
     */
    public static function jsonObfuscationProvider(): array
    {
        $testObjects = array(
            array(
                null,
                null
            ),
            array(
                true,
                true
            ),
            array(
                false,
                false
            ),
            array(
                123.45,
                123.45
            ),
            array(
                'foo',
                'foo'
            ),
            array(
                'name',
                'name'
            ),
            array(
                array(),
                array()
            ),
            array(
                array('foo'),
                array('foo')
            ),
            array(
                (object) array(),
                (object) array()
            ),
            array(
                (object) array('foo'),
                (object) array('foo')
            ),
            array(
                array('name' => 'foo'),
                array('name' => '***')
            ),
            array(
                array('value' => 'foo'),
                array('value' => '***')
            ),
            array(
                array('bin' => '1234567890'),
                array('bin' => '123456****')
            ),
            array(
                array('cardNumber' => '1234567890123456'),
                array('cardNumber' => '************3456')
            ),
            array(
                array('expiryDate' => '122024'),
                array('expiryDate' => '**2024')
            ),
            array(
                array('fields' => array(array('name' => 'foo'), array('value' => 'foo'))),
                array('fields' => array(array('name' => '***'), array('value' => '***')))
            )
        );
        return array_map(
            function (array $testObjectValues) {
                return array_map(
                    function ($testObjectValue) {
                        return json_encode($testObjectValue, JSON_PRETTY_PRINT);
                    },
                    $testObjectValues
                );
            },
            $testObjects
        );
    }

    /**
     * @param string $contentType
     * @param string $value
     */
    #[DataProvider('skipObfuscationProvider')]
    public function testSkipObfuscation(string $contentType, string $value)
    {
        $bodyObfuscator = new BodyObfuscator();
        $this->assertEquals($value, $bodyObfuscator->obfuscateBody($contentType, $value));
    }

    /**
     * @return array
     */
    public static function skipObfuscationProvider(): array
    {
        return array(
            array(BodyObfuscator::MIME_APPLICATION_JSON, 'foo'),
            array(BodyObfuscator::MIME_APPLICATION_JSON, '{'),
            array('text/html', ''),
            array('text/html', 'foo'),
            array('text/html', '{'),
            array('text/html', '{"foo": "bar"'),
            array('', '')
        );
    }
    /**
     * @param string $jsonBody
     * @param string $obfuscatedJsonBody
     */
    #[DataProvider('jsonCustomObfuscationProvider')]
    public function testJsonCustomObfuscation(string $jsonBody, string $obfuscatedJsonBody)
    {
        $bodyObfuscator = new BodyObfuscator();
        $bodyObfuscator->setCustomRule(
            'cardnumber',
            function ($value) {
                return mb_substr($value, 0, 6) . str_repeat('*', 6) .
                    mb_substr($value, mb_strlen($value, 'UTF-8') - 4);
            }
        );
        $this->assertEquals(
            $obfuscatedJsonBody,
            $bodyObfuscator->obfuscateBody(BodyObfuscator::MIME_APPLICATION_JSON, $jsonBody)
        );
    }

    /**
     * @return array
     */
    public static function jsonCustomObfuscationProvider(): array
    {
        $testObjects = array(
            array(
                null,
                null
            ),
            array(
                true,
                true
            ),
            array(
                false,
                false
            ),
            array(
                123.45,
                123.45
            ),
            array(
                'foo',
                'foo'
            ),
            array(
                'name',
                'name'
            ),
            array(
                array(),
                array()
            ),
            array(
                array('foo'),
                array('foo')
            ),
            array(
                (object) array(),
                (object) array()
            ),
            array(
                (object) array('foo'),
                (object) array('foo')
            ),
            array(
                array('name' => 'foo'),
                array('name' => '***')
            ),
            array(
                array('value' => 'foo'),
                array('value' => '***')
            ),
            array(
                array('bin' => '1234567890'),
                array('bin' => '123456****')
            ),
            array(
                array('cardNumber' => '1234567890123456'),
                array('cardNumber' => '123456******3456')
            ),
            array(
                array('expiryDate' => '122024'),
                array('expiryDate' => '**2024')
            ),
            array(
                array('fields' => array(array('name' => 'foo'), array('value' => 'foo'))),
                array('fields' => array(array('name' => '***'), array('value' => '***')))
            )
        );
        return array_map(
            function (array $testObjectValues) {
                return array_map(
                    function ($testObjectValue) {
                        return json_encode($testObjectValue, JSON_PRETTY_PRINT);
                    },
                    $testObjectValues
                );
            },
            $testObjects
        );
    }
}
