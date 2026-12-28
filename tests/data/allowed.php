<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors\Tests\data\Allowed;

use Exception;
use RuntimeException;
use Throwable;

const PREFIX = 'Refused';

enum Method
{
    case Get;
}

final class NoConstructor
{
    public int $count = 0;

    public function set(int $count): void
    {
        $this->count = $count * 2;
    }
}

final readonly class Money
{
    /**
     * @param list<int> $parts
     */
    private function __construct(
        public int $pence,
        protected string $currency,
        private array $parts,
    ) {}

    public static function ofPounds(int $pounds): self
    {
        return new self($pounds * 100, 'GBP', []);
    }
}

final class PromotedWithAReadonlyModifierAlone
{
    public function __construct(readonly int $pence) {}
}

final readonly class NoParameters
{
    private function __construct()
    {
        // A comment is no statement
    }
}

interface Shape
{
    public function __construct(int $size);
}

abstract class Base
{
    abstract public function __construct(int $size);
}

class Route
{
    public function __construct(public string $path, public Method $method) {}
}

final class Get extends Route
{
    public function __construct(string $path)
    {
        parent::__construct($path, Method::Get);
    }
}

final class PromotedInAChild extends RuntimeException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Input validation failed', 422);
    }
}

final class NothingToPass extends RuntimeException
{
    public function __construct()
    {
        PARENT::__CONSTRUCT();
    }
}

final class NoCallOfTheParent extends RuntimeException
{
    public function __construct(public readonly int $orderId) {}
}

final class OrderMissing extends RuntimeException
{
    private const string FORMAT = '%s: no order %d in %s at %.2f %s';

    /**
     * @param list<string> $shops
     */
    public function __construct(public readonly int $orderId, array $shops, float $at, Money $money, mixed $given, ?Throwable $previous)
    {
        parent::__construct(
            message: SPRINTF(self::FORMAT, PREFIX, $orderId, implode(', ', $shops), $at, get_debug_type($given))
                . "{$money->pence} of {$shops}" . $money?->pence . \implode(',', ['a' => $orderId, ...$shops]),
            code: -1,
            previous: $previous,
        );
    }
}

final class PassesOnAnyNumber extends Exception
{
    public function __construct(mixed ...$arguments)
    {
        parent::__construct(...$arguments);
    }
}

function __construct(int $count): int
{
    return $count * 2;
}

final class NotTheConstructor
{
    public function construct(int $count): int
    {
        return $count * 2;
    }
}
