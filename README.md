# Circuit breaker bundle

This bundle tries to copy the famous java [Hystrix](https://github.com/Netflix/Hystrix) library 
and tries to make the usage of the circuit breaking pattern effortless to the developers. 

The developers can just mark any service as circuit broken, using PHP attributes 
and this bundle makes all the wiring under the hood automatically.

The current backend implementation is using [Ganesha](https://github.com/ackintosh/ganesha).

## Installation

Requires PHP 8.5+ and Symfony 8.1+ (8.1 and 8.2 are supported). The default Ganesha storage is APCu.

```bash
$ composer require pixelfederation/circuit-breaker-bundle
```

## Configuration

Just enable the bundle. There are no configuration options for now.

```php
// in config/bundles.php add this line:
PixelFederation\CircuitBreakerBundle\Bridge\Symfony\PixelFederationCircuitBreakerBundle::class
```

## Usage

To activate circuit breaking on a given service, the service has to implement 
the `PixelFederation\CircuitBreakerBundle\CircuitBrokenService` interface.

The class mustn't be marked as `final`, because a proxy class is derived from it under the hood.

To configure circuit breaking, you can use the class level configuration or method level configuration.
The class level configuration is valid for all the circuit-broken methods.
It is configured with the class level attribute `#[CircuitBreakerService]`. To mark a public method as circuit broken, 
the `#[CircuitBreaker]` attribute has to be used:

```php
use PixelFederation\CircuitBreakerBundle\Annotation\CircuitBreakerService;
use PixelFederation\CircuitBreakerBundle\Annotation\CircuitBreaker;

#[CircuitBreakerService(defaultFallback: 'makeDefaultFallbackRequest', ignoreExceptions: [BadMethodCallException::class])]
class Service {
    #[CircuitBreaker]
    public function iShouldBeCircuitBroken(): int
    {
        return 0;
    }
}
```

The configuration options for the `#[CircuitBreakerService]` are:
- **defaultFallback**: a public method of the same class which should be called on an exception occurrence, 
if no fallback is configured for a circuit-broken method.
- **ignoreExceptions**: exception list, which doesn't trigger marking the wrapped service as failing

The method level attribute `#[CircuitBreaker]` can override the class level configuration 
with its own configuration options, which are:
- **fallbackMethod**: a public method of the same class which should be called on an exception occurrence
- **ignoreExceptions**: exception list, which doesn't trigger marking the wrapped service as failing

```php
use PixelFederation\CircuitBreakerBundle\Annotation\CircuitBreaker;

class Service {
    #[CircuitBreaker(fallbackMethod: 'makeSpecialFallbackRequest')]
    public function iShouldBeCircuitBroken(): int
    {
        return 0;
    }
}
```

The **fallback methods have to be public** as well.

**IMPORTANT:** Fallback methods have to have the same method signature as the fallbackable methods, because fallback
methods are being called with the same arguments.

**NOTICE REGARDING COMPLEX SCENARIOS:** It is also possible to define fallback methods for fallback methods 
in some more complex scenarios. An example of such scenario might be, when there is an API call in the default/fallbackable
method. It's fallback method might have a different call to a different API, which means, that such method could use 
a fallback as well. In that case it can have configured a fallback method which tries to load data from some cache.
Such a method might also use a fallback method which might return some default value.

## Full example

```php
use PixelFederation\CircuitBreakerBundle\Annotation\CircuitBreaker;
use PixelFederation\CircuitBreakerBundle\Annotation\CircuitBreakerService;
use PixelFederation\CircuitBreakerBundle\CircuitBrokenService;
use BadMethodCallException;
use InvalidArgumentException;
use RuntimeException;

/**
 * The class level attribute activates circuit breaking configuration on methods
 * marked with the #[CircuitBreaker] attribute.
 * In this case, also the default fallback for each circuit broken method is configured
 * (the 'makeDefaultFallbackRequest' method)
 * 
 * The ignoreExceptions option sets exceptions, on which occurrence the service won't be marked
 * as failing, e.g. some app/system level exceptions, which don't need to have to do anything 
 * with http requests under the hood.
 */
#[CircuitBreakerService(defaultFallback: 'makeDefaultFallbackRequest', ignoreExceptions: [BadMethodCallException::class])]
class TestService implements CircuitBrokenService
{
    private SomeHttpClient $client;

    public function __construct(SomeHttpClient $client)
    {
        $this->client = $client;
    }

    /**
     * This method is marked to be circuit-broken. It uses the class level configured fallback
     * and ignores the class level configured exceptions. 
     */
    #[CircuitBreaker]
    public function makeRequest(): int
    {
        return $this->client->makeRequest(); // it is important to set http timeouts here
    }

    /**
     * This method is marked to be circuit-broken. It uses a different fallback, not the one
     * configured on class level.
     */
    #[CircuitBreaker(fallbackMethod: 'makeSpecialFallbackRequest')]
    public function makeRequestWithCustomCircuitBreaker(string $param): int
    {
        return $this->client->makeAnotherRequest($param); // it is important to set http timeouts here
    }

    public function makeDefaultFallbackRequest(): int
    {
        return 1; // ideally there is no call to any external dependency in the fallback method
    }
    
    // notice that this fallback method has the same method signature as the method makeRequestWithCustomCircuitBreaker
    public function makeSpecialFallbackRequest(string $param): int
    {
        return 0; // ideally there is no call to any external dependency in the fallback method
    }
}
```

Enjoy ;)

## Development

All tooling runs in Docker (`USER_ID=$(id -u) USER_GROUP_ID=$(id -g) docker compose up -d --build`, so `www-data` in the image
has your UID/GID, or set them in `.env`, see `.env.dist`), always as `www-data`, e.g.
`docker exec -u www-data circuit-breaker-bundle-php85 vendor/bin/grumphp run --testsuite=php8.5`.

`composer.json` must always set `extra.symfony.require` to the **lowest** supported Symfony version (currently `8.1.*`),
so the committed dev setup and QA run against the minimum supported Symfony. Also test newer supported versions,
e.g. `docker exec -u www-data -e SYMFONY_REQUIRE='8.2.*' circuit-breaker-bundle-php85 composer update 'symfony/*' -W`,
then run the QA suite.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Migration guides

### Migration from v5 to v6

- rm support for php 8.4, the bundle requires php 8.5
- rm support for symfony 7.4 and 8.0, the bundle requires symfony 8.1 or newer
- add support for php 8.6
- add support for symfony 8.2
- `symfony/yaml` is no longer a dependency of the bundle, require it in your application if you load YAML configuration
- no changes in the bundle configuration, the attributes or the public API
