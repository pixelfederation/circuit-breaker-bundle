<?php

declare(strict_types=1);

namespace PixelFederation\CircuitBreakerBundle\Annotation;

use Attribute;
use Throwable;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CircuitBreakerService
{
    /**
     * @param array<int, class-string<Throwable>> $ignoreExceptions
     */
    public function __construct(
        private ?string $serviceName = null,
        private ?string $defaultFallback = null,
        private array $ignoreExceptions = [],
    ) {
    }

    public function getServiceName(): ?string
    {
        return $this->serviceName;
    }

    public function getDefaultFallback(): ?string
    {
        return $this->defaultFallback;
    }

    /**
     * @return array<int, class-string<Throwable>>
     */
    public function getIgnoreExceptions(): array
    {
        return $this->ignoreExceptions;
    }
}
