<?php

declare(strict_types=1);

namespace PixelFederation\CircuitBreakerBundle\Tests\Functional\app\CircuitBreaker\Service;

use Ackintosh\Ganesha;
use Override;

final class GaneshaSpy extends Ganesha
{
    private int $failureCallCount = 0;

    public function __construct(
        private readonly Ganesha $decorated,
    ) {
    }

    #[Override]
    public function failure(string $service): void
    {
        $this->failureCallCount++;
        $this->decorated->failure($service);
    }

    #[Override]
    public function success(string $service): void
    {
        $this->decorated->success($service);
    }

    #[Override]
    public function isAvailable(string $service): bool
    {
        return $this->decorated->isAvailable($service);
    }

    #[Override]
    public function subscribe(callable $callable): void
    {
        $this->decorated->subscribe($callable);
    }

    #[Override]
    public function reset(): void
    {
        $this->decorated->reset();
    }

    public function getFailureCallCount(): int
    {
        return $this->failureCallCount;
    }
}
