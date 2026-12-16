<?php

declare(strict_types=1);

class AssertionFailedException extends RuntimeException
{
}

class TestRunner
{
    /** @var array<int, array<string, mixed>> */
    private array $results = [];
    private string $currentSuite = 'General';

    public function suite(string $name): void
    {
        $this->currentSuite = $name;
        echo PHP_EOL . "=== {$name} ===" . PHP_EOL;
    }

    public function test(string $id, string $name, callable $fn): void
    {
        $start = microtime(true);
        try {
            $fn();
            $elapsedMs = (int) round((microtime(true) - $start) * 1000);
            $this->results[] = [
                'suite'   => $this->currentSuite,
                'id'      => $id,
                'name'    => $name,
                'status'  => 'PASS',
                'message' => '',
                'ms'      => $elapsedMs,
            ];
            echo sprintf("  [PASS] %s - %s (%dms)%s", $id, $name, $elapsedMs, PHP_EOL);
        } catch (Throwable $e) {
            $elapsedMs = (int) round((microtime(true) - $start) * 1000);
            $this->results[] = [
                'suite'   => $this->currentSuite,
                'id'      => $id,
                'name'    => $name,
                'status'  => 'FAIL',
                'message' => $e->getMessage(),
                'ms'      => $elapsedMs,
            ];
            echo sprintf("  [FAIL] %s - %s (%dms)%s", $id, $name, $elapsedMs, PHP_EOL);
            echo "         -> " . str_replace(PHP_EOL, PHP_EOL . "            ", $e->getMessage()) . PHP_EOL;
        }
    }

    public function getResults(): array
    {
        return $this->results;
    }

    public function getCounts(): array
    {
        $passed = 0;
        $failed = 0;
        foreach ($this->results as $r) {
            if ($r['status'] === 'PASS') {
                $passed++;
            } else {
                $failed++;
            }
        }
        return ['total' => count($this->results), 'passed' => $passed, 'failed' => $failed];
    }

    public function printSummary(): int
    {
        $counts = $this->getCounts();
        echo PHP_EOL . str_repeat('=', 72) . PHP_EOL;
        echo sprintf(
            "TEST SUMMARY: %d total | %d PASS | %d FAIL%s",
            $counts['total'],
            $counts['passed'],
            $counts['failed'],
            PHP_EOL
        );
        echo str_repeat('=', 72) . PHP_EOL;

        if ($counts['failed'] > 0) {
            echo PHP_EOL . "FAILED CASES:" . PHP_EOL;
            foreach ($this->results as $r) {
                if ($r['status'] === 'FAIL') {
                    echo sprintf("  - [%s] %s (%s): %s%s", $r['id'], $r['name'], $r['suite'], $r['message'], PHP_EOL);
                }
            }
            return 1;
        }

        return 0;
    }

    public static function assertTrue(bool $condition, string $message = 'Expected true'): void
    {
        if (!$condition) {
            throw new AssertionFailedException($message);
        }
    }

    public static function assertFalse(bool $condition, string $message = 'Expected false'): void
    {
        if ($condition) {
            throw new AssertionFailedException($message);
        }
    }

    public static function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $detail = sprintf(
                'Expected %s, got %s',
                self::formatVal($expected),
                self::formatVal($actual)
            );
            throw new AssertionFailedException($message !== '' ? "{$message} ({$detail})" : $detail);
        }
    }

    public static function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            $detail = sprintf(
                'Expected %s, got %s',
                self::formatVal($expected),
                self::formatVal($actual)
            );
            throw new AssertionFailedException($message !== '' ? "{$message} ({$detail})" : $detail);
        }
    }

    public static function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            $detail = sprintf('Expected string to contain "%s"', $needle);
            throw new AssertionFailedException($message !== '' ? "{$message} ({$detail})" : $detail);
        }
    }

    public static function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        if (str_contains($haystack, $needle)) {
            $detail = sprintf('Expected string NOT to contain "%s"', $needle);
            throw new AssertionFailedException($message !== '' ? "{$message} ({$detail})" : $detail);
        }
    }

    public static function assertThrows(string $expectedClass, callable $fn, string $message = ''): Throwable
    {
        try {
            $fn();
        } catch (Throwable $e) {
            if ($e instanceof $expectedClass) {
                return $e;
            }
            throw new AssertionFailedException(
                sprintf(
                    '%s (Expected exception %s, got %s: %s)',
                    $message ?: 'Unexpected exception type',
                    $expectedClass,
                    get_class($e),
                    $e->getMessage()
                )
            );
        }

        throw new AssertionFailedException(
            sprintf('%s (Expected exception %s to be thrown, but none was thrown)', $message ?: 'Missing exception', $expectedClass)
        );
    }

    private static function formatVal(mixed $val): string
    {
        if (is_string($val)) {
            return '"' . $val . '"';
        }
        if (is_bool($val)) {
            return $val ? 'true' : 'false';
        }
        if ($val === null) {
            return 'null';
        }
        if (is_array($val)) {
            return json_encode($val, JSON_UNESCAPED_UNICODE) ?: 'array';
        }
        return (string) $val;
    }
}
