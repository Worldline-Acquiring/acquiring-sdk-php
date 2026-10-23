<?php
namespace Worldline\Acquiring\Sdk;

use UnexpectedValueException;
use Worldline\Acquiring\Sdk\Domain\ShoppingCartExtension;

/**
 * Class CommunicatorConfiguration
 *
 * @package Worldline\Acquiring\Sdk
 */
class CommunicatorConfiguration
{
    /**
     * @var string
     */
    private string $authorizationId;

    /**
     * @var string
     */
    private string $authorizationSecret;

    /**
     * @var string|null
     */
    private ?string $oauth2Scopes = null;

    /**
     * @var string
     */
    private string $apiEndpoint;

    /**
     * @var int
     */
    private int $connectTimeout;

    /**
     * @var int
     */
    private int $readTimeout;

    /**
     * @var ProxyConfiguration|null
     */
    private ?ProxyConfiguration $proxyConfiguration;

    /**
     * @var string
     */
    private string $integrator;

    /**
     * @var ShoppingCartExtension|null
     */
    private ?ShoppingCartExtension $shoppingCartExtension = null;

    /**
     * @param string $authorizationId
     * @param string $authorizationSecret
     * @param string $apiEndpoint
     * @param string $integrator
     * @param ProxyConfiguration|null $proxyConfiguration
     * @param int $connectTimeout
     * @param int $readTimeout
     */
    public function __construct(
        string             $authorizationId,
        string             $authorizationSecret,
        string             $apiEndpoint,
        string             $integrator,
        ProxyConfiguration $proxyConfiguration = null,
        int                $connectTimeout = -1,
        int                $readTimeout = -1)
    {
        $this->validateApiEndpoint($apiEndpoint);
        $this->validateIntegrator($integrator);
        $this->authorizationId = $authorizationId;
        $this->authorizationSecret = $authorizationSecret;
        $this->apiEndpoint = $apiEndpoint;
        $this->integrator = $integrator;
        $this->proxyConfiguration = $proxyConfiguration;
        $this->connectTimeout = $connectTimeout;
        $this->readTimeout = $readTimeout;
    }

    private function validateApiEndpoint(string $apiEndpoint): void
    {
        $url = parse_url($apiEndpoint);
        if ($url === false) {
            throw new UnexpectedValueException('apiEndpoint is not a valid URL');
        } elseif (isset($url['path']) && $url['path'] !== '') {
            throw new UnexpectedValueException('apiEndpoint should not contain a path');
        } elseif (isset($url['user']) || isset($url['query']) || isset($url['fragment'])) {
            throw new UnexpectedValueException('apiEndpoint should not contain user info, query or fragment');
        }
    }

    private function validateIntegrator(string $integrator): void
    {
        if (strlen(trim($integrator)) == 0) {
            throw new UnexpectedValueException("integrator is required");
        }
    }

    /**
     * @return string An id used for authorization. This can be an OAuth2 client id, or something else.
     */
    public function getAuthorizationId(): string
    {
        return $this->authorizationId;
    }

    /**
     * @param string $authorizationId
     */
    public function setAuthorizationId(string $authorizationId): void
    {
        $this->authorizationId = $authorizationId;
    }

    /**
     * @return string A secret used for authorization. This can be an OAuth2 client secret, or something else.
     */
    public function getAuthorizationSecret(): string
    {
        return $this->authorizationSecret;
    }

    /**
     * @param string $authorizationSecret
     */
    public function setAuthorizationSecret(string $authorizationSecret): void
    {
        $this->authorizationSecret = $authorizationSecret;
    }

    /**
     * This method is an alias for getAuthorizationId.
     * @return string
     */
    public function getOAuth2ClientId(): string
    {
        return $this->getAuthorizationId();
    }

    /**
     * This method is an alias for setAuthorizationId.
     * @param string $oauth2ClientId
     */
    public function setOAuth2ClientId(string $oauth2ClientId): void
    {
        $this->setAuthorizationId($oauth2ClientId);
    }

    /**
     * This method is an alias for getAuthorizationSecret.
     * @return string
     */
    public function getOAuth2ClientSecret(): string
    {
        return $this->getAuthorizationSecret();
    }

    /**
     * This method is an alias for setAuthorizationSecret.
     * @param string $oauth2ClientSecret
     */
    public function setOAuth2ClientSecret(string $oauth2ClientSecret): void
    {
        $this->setAuthorizationSecret($oauth2ClientSecret);
    }

    /**
     * @return string|null A space-separated list of scopes to use. If empty or null the SDK will provide a set of defaults.
     */
    public function getOAuth2Scopes(): ?string
    {
        return $this->oauth2Scopes;
    }

    /**
     * @param string|null $oauth2Scopes A space-separated list of scopes to use. If empty or null the SDK will provide a set of defaults.
     */
    public function setOAuth2Scopes(?string $oauth2Scopes): void
    {
        $this->oauth2Scopes = $oauth2Scopes;
    }

    /**
     * @return string
     */
    public function getApiEndpoint(): string
    {
        return $this->apiEndpoint;
    }

    /**
     * @param string $apiEndpoint
     */
    public function setApiEndpoint(string $apiEndpoint): void
    {
        $this->validateApiEndpoint($apiEndpoint);
        $this->apiEndpoint = $apiEndpoint;
    }

    /**
     * @return ProxyConfiguration|null
     */
    public function getProxyConfiguration(): ?ProxyConfiguration
    {
        return $this->proxyConfiguration;
    }

    /**
     * @param ProxyConfiguration|null $proxyConfiguration
     */
    public function setProxyConfiguration(ProxyConfiguration $proxyConfiguration = null): void
    {
        $this->proxyConfiguration = $proxyConfiguration;
    }

    /**
     * @return int
     */
    public function getConnectTimeout(): int
    {
        return $this->connectTimeout;
    }

    /**
     * @param int $connectTimeout
     */
    public function setConnectTimeout(int $connectTimeout): void
    {
        $this->connectTimeout = $connectTimeout;
    }

    /**
     * @return int
     */
    public function getReadTimeout(): int
    {
        return $this->readTimeout;
    }

    /**
     * @param int $readTimeout
     */
    public function setReadTimeout(int $readTimeout): void
    {
        $this->readTimeout = $readTimeout;
    }

    /**
     * @return string
     */
    public function getIntegrator(): string
    {
        return $this->integrator;
    }

    /**
     * @param string $integrator
     */
    public function setIntegrator(string $integrator): void
    {
        $this->validateIntegrator($integrator);
        $this->integrator = $integrator;
    }

    /**
     * @return ShoppingCartExtension|null
     */
    public function getShoppingCartExtension(): ?ShoppingCartExtension
    {
        return $this->shoppingCartExtension;
    }

    /**
     * @param ShoppingCartExtension|null $shoppingCartExtension
     */
    public function setShoppingCartExtension(ShoppingCartExtension $shoppingCartExtension = null): void
    {
        $this->shoppingCartExtension = $shoppingCartExtension;
    }
}
