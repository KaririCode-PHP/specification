<?php

declare(strict_types=1);

use KaririCode\CircuitBreaker\Configuration\{CircuitBreakerConfig, CircuitInfrastructure};
use KaririCode\CircuitBreaker\Core\CircuitBreaker;
use KaririCode\CircuitBreaker\ValueObject\CircuitName;
use KaririCode\Contract\Resilience\RetryPolicy;
use KaririCode\Database\Resilience\TransientFailureRetryPolicy;
use Psr\Clock\ClockInterface;

final class RolledBackBusy extends RuntimeException {}
final class Unconfirmed extends RuntimeException {}

final readonly class Retry implements RetryPolicy
{
    private TransientFailureRetryPolicy $backoff;

    public function __construct(
        private int $attempts = 3,
        int $baseMs = 5,
        int $capMs = 40,
    ) {
        if ($attempts < 1 || $attempts > 10 || $baseMs < 0 || $baseMs > $capMs || $capMs > 60_000) {
            throw new InvalidArgumentException('Invalid retry bounds');
        }
        $this->backoff = new TransientFailureRetryPolicy($attempts, $baseMs, $capMs);
    }

    public function shouldRetry(Throwable $error, int $attempt): bool
    {
        return $error instanceof RolledBackBusy && $attempt < $this->attempts;
    }

    public function delayMilliseconds(Throwable $error, int $attempt): int
    {
        return $this->backoff->delayMilliseconds($error, $attempt);
    }
}

class Timer implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }

    public function milliseconds(): int
    {
        return intdiv(hrtime(true), 1_000_000);
    }

    public function wait(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }
}

final class Policy
{
    private int $active = 0;
    private readonly CircuitBreaker $breaker;

    public function __construct(
        string $dependency,
        private readonly Retry $retry = new Retry(),
        private readonly int $deadlineMs = 250,
        private readonly int $capacity = 4,
        int $failures = 4,
        float $cooldownSeconds = 5,
        private readonly Timer $timer = new Timer(),
    ) {
        if ($capacity < 1 || $deadlineMs < 1 || $deadlineMs > 60_000) {
            throw new InvalidArgumentException('Invalid admission bounds');
        }
        $this->breaker = new CircuitBreaker(
            CircuitName::of($dependency),
            new CircuitBreakerConfig(failureThreshold: $failures, recoveryTimeout: $cooldownSeconds),
            new CircuitInfrastructure(clock: $timer),
        );
    }

    /** @param Closure(int): Reply $attempt Receives remaining admission budget in ms. */
    public function run(Closure $attempt): Reply
    {
        if ($this->active >= $this->capacity) {
            return new Reply('saturated');
        }
        ++$this->active;
        try {
            return $this->execute($attempt, $this->timer->milliseconds() + $this->deadlineMs);
        } finally {
            --$this->active;
        }
    }

    private function execute(Closure $attempt, int $until): Reply
    {
        for ($number = 1; ; ++$number) {
            $permit = $this->breaker->tryAcquirePermit();
            if ($permit === null) {
                return new Reply('open');
            }
            $remaining = $until - $this->timer->milliseconds();
            if ($remaining <= 0) {
                $this->breaker->releasePermit($permit);
                return new Reply('deadline');
            }
            try {
                $reply = $attempt($remaining);
            } catch (RolledBackBusy|Unconfirmed $error) {
                $this->breaker->recordFailure($permit, $error);
                if (!$this->retry->shouldRetry($error, $number)) {
                    throw $error;
                }
                if ($this->breaker->isOpen()) {
                    return new Reply('open');
                }
                $delay = $this->retry->delayMilliseconds($error, $number);
                if ($this->timer->milliseconds() + $delay >= $until) {
                    return new Reply('deadline');
                }
                $this->timer->wait($delay);
                continue;
            } catch (Throwable $error) {
                $this->breaker->releasePermit($permit);
                throw $error;
            }
            if (in_array($reply->status, ['invalid', 'denied', 'oversize', 'malformed'], true)) {
                $this->breaker->releasePermit($permit);
            } else {
                $this->breaker->recordSuccess($permit);
            }
            return $reply;
        }
    }
}
