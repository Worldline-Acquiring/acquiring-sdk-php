<?php
namespace Worldline\Acquiring\Sdk\Logging;

use UnexpectedValueException;

/**
 * Class BodyObfuscator
 *
 * @package Worldline\Acquiring\Sdk\Logging
 */
class BodyObfuscator
{
    const MIME_APPLICATION_JSON = 'application/json';
    const MIME_APPLICATION_PROBLEM_JSON = 'application/problem+json';

    /**
     * @var ValueObfuscator
     */
    protected ValueObfuscator $valueObfuscator;

    /**
     * @var array<string, callable>
     */
    private array $customRules = array();

    public function __construct()
    {
        $this->valueObfuscator = new ValueObfuscator();
    }

    /**
     * @param string $contentType
     * @param string $body
     *
     * @return string
     */
    public function obfuscateBody(string $contentType, string $body): string
    {
        if (!$this->isJsonContentType($contentType)) {
            return $body;
        }
        $decodedJsonBody = json_decode($body);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $body;
        }
        return json_encode($this->obfuscateDecodedJsonPart($decodedJsonBody), JSON_PRETTY_PRINT);
    }

    private function isJsonContentType(string $contentType): bool
    {
        return $contentType === static::MIME_APPLICATION_JSON
            || $contentType === static::MIME_APPLICATION_PROBLEM_JSON
            || substr($contentType, 0, strlen(static::MIME_APPLICATION_JSON)) === static::MIME_APPLICATION_JSON
            || substr($contentType, 0, strlen(static::MIME_APPLICATION_PROBLEM_JSON)) === static::MIME_APPLICATION_PROBLEM_JSON;
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    protected function obfuscateDecodedJsonPart($value)
    {
        if (is_object($value)) {
            foreach ($value as $propertyName => $propertyValue) {
                if (is_scalar($propertyValue)) {
                    $value->$propertyName = $this->obfuscateScalarValue($propertyName, $propertyValue);
                } else {
                    $value->$propertyName = $this->obfuscateDecodedJsonPart($propertyValue);
                }
            }
        }
        if (is_array($value)) {
            foreach ($value as $elementKey => &$elementValue) {
                if (is_scalar($elementValue)) {
                    $elementValue = $this->obfuscateScalarValue($elementKey, $elementValue);
                } else {
                    $elementValue = $this->obfuscateDecodedJsonPart($elementValue);
                }
            }
        }
        return $value;
    }

    /**
     * @param string $key
     * @param scalar $value
     *
     * @return scalar
     */
    protected function obfuscateScalarValue(string $key, $value): mixed
    {
        if (!is_scalar($value)) {
            throw new UnexpectedValueException('scalar value expected');
        }
        $lowerKey = mb_strtolower($key, 'UTF-8');
        if (isset($this->customRules[$lowerKey])) {
            return call_user_func($this->customRules[$lowerKey], $value, $this->valueObfuscator);
        }
        switch ($lowerKey) {
            case 'address':
            case 'cardholderaddress':
            case 'cardholderpostalcode':
            case 'cardsecuritycode':
            case 'city':
            case 'countrysubdivisioncode':
            case 'customerserviceemail':
            case 'customerservicephonenumber':
            case 'latitude':
            case 'longitude':
            case 'merchantcity':
            case 'merchantname':
            case 'name':
            case 'postalcode':
            case 'retailername':
            case 'statecode':
            case 'taxid':
            case 'value':
                return $this->valueObfuscator->obfuscateAll($value);
            case 'encryptedpinblock':
            case 'keyserialnumber':
            case 'randomvalue':
            case 'track2data':
            case 'zonepinkeyid':
                return $this->valueObfuscator->obfuscateFixedLength(8);
            case 'bin':
            case 'paymentaccountreference':
                return $this->valueObfuscator->obfuscateAllKeepStart($value, 6);
            case 'authenticationvalue':
            case 'cryptogram':
                return $this->valueObfuscator->obfuscateAllKeepStart($value, 4);
            case 'cardnumber':
            case 'expirydate':
                return $this->valueObfuscator->obfuscateAllKeepEnd($value, 4);
            default:
                return $value;
        }
    }

    /**
     * @param string   $propertyName
     * @param callable $customRule
     *
     * @return void
     */
    public function setCustomRule(string $propertyName, callable $customRule): void
    {
        $lowerName = mb_strtolower($propertyName, 'UTF-8');
        $this->customRules[$lowerName] = $customRule;
    }
}
