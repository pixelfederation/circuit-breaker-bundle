<?php

declare(strict_types=1);

namespace PixelFederation\CircuitBreakerBundle\Tests\Functional\app;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PixelFederation\CircuitBreakerBundle\AttributeMetadataReader;
use PixelFederation\CircuitBreakerBundle\Bridge\Ganesha\GaneshaCircuitBreaker;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\Command\GenerateCircuitBrokenProxiesCacheClearer;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\Command\GenerateCircuitBrokenProxiesCacheWarmer;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\DependencyInjection\CompilerPass\CircuitBrokenServiceProxyGeneratorPass;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\DependencyInjection\Configuration;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\DependencyInjection\PixelFederationCircuitBreakerExtension;
use PixelFederation\CircuitBreakerBundle\Bridge\Symfony\PixelFederationCircuitBreakerBundle;
use PixelFederation\CircuitBreakerBundle\CachedMethodExtractor;
use PixelFederation\CircuitBreakerBundle\Generator;
use PixelFederation\CircuitBreakerBundle\Instantiator;
use PixelFederation\CircuitBreakerBundle\ReflectionMethodExtractor;
use PixelFederation\CircuitBreakerBundle\Tests\Functional\app\CircuitBreaker\Service\GaneshaSpy;
use PixelFederation\CircuitBreakerBundle\Tests\Functional\app\CircuitBreaker\Service\TestServiceWithAttributes;
use PixelFederation\CircuitBreakerBundle\Tests\Functional\TestCase;

#[CoversClass(PixelFederationCircuitBreakerBundle::class)]
#[CoversClass(PixelFederationCircuitBreakerExtension::class)]
#[CoversClass(Configuration::class)]
#[CoversClass(CircuitBrokenServiceProxyGeneratorPass::class)]
#[CoversClass(GenerateCircuitBrokenProxiesCacheClearer::class)]
#[CoversClass(GenerateCircuitBrokenProxiesCacheWarmer::class)]
#[CoversClass(AttributeMetadataReader::class)]
#[CoversClass(CachedMethodExtractor::class)]
#[CoversClass(ReflectionMethodExtractor::class)]
#[CoversClass(Generator::class)]
#[CoversClass(Instantiator::class)]
#[CoversClass(GaneshaCircuitBreaker::class)]
final class CircuitBreakerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>, list<string>, int}>
     */
    public static function dataProvider(): iterable
    {
        yield 'stacked fallbacks' => [
            'runWithStackedFallbacks',
            [],
            [
                'runWithStackedFallbacks:something',
                'fallback:something',
                'fallbackForFallback:something',
                'lastFallback:something',
            ],
            3,
        ];

        yield 'default fallback' => [
            'runWithDefaultFalback',
            [],
            ['runWithDefaultFalback', 'defaultFallback'],
            1,
        ];

        yield 'ignored exception' => [
            'runWithIgnoredFallback',
            ['abc'],
            ['runWithIgnoredFallback:abc', 'fallback:abc', 'fallbackForFallback:abc', 'lastFallback:abc'],
            2,
        ];
    }

    /**
     * @param list<string> $arguments
     * @param list<string> $expectedCalls
     */
    #[DataProvider('dataProvider')]
    public function testCircuitBrokenService(
        string $method,
        array $arguments,
        array $expectedCalls,
        int $expectedFailures,
    ): void {
        $service = self::getContainer()->get(TestServiceWithAttributes::class);
        self::assertInstanceOf(TestServiceWithAttributes::class, $service);

        $callable = [$service, $method];
        self::assertIsCallable($callable);
        $callable(...$arguments);

        self::assertSame($expectedCalls, $service->getCalledMethodsWithArgs());

        $ganesha = self::getContainer()->get('pixel_federation_circuit_breaker.ganesha');
        self::assertInstanceOf(GaneshaSpy::class, $ganesha);
        self::assertSame($expectedFailures, $ganesha->getFailureCallCount());
    }

    #[Override]
    protected static function getTestCase(): string
    {
        return 'CircuitBreaker';
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        apcu_clear_cache();
        self::bootTestKernel();
        self::runCommand('cache:clear', ['--no-warmup' => true]);
        self::runCommand('cache:warmup', ['--no-debug' => true]);
    }
}
