<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors\Tests\data;

use InvalidArgumentException;
use RuntimeException;

final class PlainStore
{
    public readonly int $pence;

    private readonly string $currency;

    public function __construct(int $pence, string $currency)
    {
        $this->pence = $pence; // reported: promote $pence
        $this->currency = $currency; // reported: promote $currency
    }
}

final readonly class ChangedArgument
{
    public int $pence;

    public function __construct(int $pounds)
    {
        $this->pence = $pounds * 2; // reported
    }
}

final readonly class StoredUnderAnotherName
{
    public int $pence;

    public function __construct(int $amount)
    {
        $this->pence = $amount; // reported: promote $amount
    }
}

final readonly class Check
{
    public function __construct(public int $pence)
    {
        if ($pence < 0) { // reported
            throw new InvalidArgumentException('Negative');
        }
    }
}

final class SeveralStatements
{
    public string $name;

    public int $size;

    public function __construct(string $name, public int $width)
    {
        $trimmed = trim($name); // reported, once for the body
        $this->size = strlen($trimmed);
        $this->name = $name; // reported: promote $name
        self::register($this);
    }

    private static function register(self $made): void {}
}

final class BuiltCollaborator
{
    private PlainStore $store;

    public function __construct()
    {
        $this->store = new PlainStore(1, 'EUR'); // reported
    }
}

final class PromotedAndStoredAgain
{
    public int $copy;

    public function __construct(public int $pence)
    {
        $this->copy = $pence; // reported
    }
}

final class StoredElsewhere
{
    public static int $last;

    public PlainStore $store;

    public int $pence;

    public function __construct(PlainStore $store, int $pence, string $property, int $dynamic)
    {
        $store->pence = $pence; // reported
        $this->{$property} = $dynamic;
    }
}

final readonly class UnusedParameter
{
    public function __construct(public int $pence, string $note) // reported: $note
    {
    }
}

final readonly class Variadic
{
    public function __construct(int ...$pence) // reported: $pence
    {
    }
}

final readonly class StoredVariadic
{
    /** @var array<int> */
    public array $pence;

    public function __construct(int ...$pence) // reported: $pence
    {
        $this->pence = $pence;
    }
}

trait Named
{
    public string $name;

    public function __construct(string $name)
    {
        $this->name = $name; // reported: promote $name
    }
}

final class UsesNamed
{
    use Named;
}

abstract class Template
{
    protected int $size;

    public function __construct(int $size)
    {
        $this->size = $size; // reported: promote $size
    }
}

final class UnusedInAnException extends RuntimeException
{
    public function __construct(string $message, int $orderId) // reported: $orderId
    {
        parent::__construct($message);
    }
}

final class MoreThanTheParentsConstructor extends RuntimeException
{
    public readonly int $orderId;

    public readonly string $when;

    public function __construct(string $message, int $orderId)
    {
        parent::__construct($message);
        $this->orderId = $orderId; // reported: promote $orderId
        $this->when = date('Y'); // reported
    }
}

final class CallsTheParentTwice extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
        parent::__construct($message); // reported
    }
}

final class AnotherParentMethod extends Template
{
    public function __construct(int $size)
    {
        parent::resize($size); // reported
    }

    protected static function resize(int $size): void {}
}

final class CallsAnotherClass extends Template
{
    public function __construct(int $size)
    {
        Template::__construct($size); // reported
    }
}

$anonymous = new class(1)
{
    public int $pence;

    public function __construct(int $pence)
    {
        $this->pence = $pence; // reported: promote $pence
    }
};

final readonly class SeveralUnusedParameters
{
    public function __construct(string $note, int $count) // reported: $note and $count
    {
    }
}

final class StoredAfterAVariadic
{
    /** @var array<string> */
    public array $names;

    public int $pence;

    public function __construct(int $pence, string ...$names) // reported: $names
    {
        $this->names = $names;
        $this->pence = $pence; // reported: promote $pence
    }
}

final class ReturnsTheParentsConstructor extends RuntimeException
{
    public function __construct(string $message)
    {
        return parent::__construct(trim($message)); // reported
    }
}

final class ReturnsAStore
{
    public int $pence;

    public function __construct(int $pence)
    {
        return $this->pence = $pence; // reported
    }
}

final class AddsToAProperty
{
    public int $pence = 1;

    public function __construct(int $pence)
    {
        $this->pence += $pence; // reported
    }
}

final class CallsAConstructorByAVariable
{
    public function __construct(public string $class)
    {
        $class::__construct(); // reported
    }
}

final class StoresAVariableVariable
{
    public mixed $value;

    public function __construct(string $name)
    {
        $this->value = $$name; // reported
    }
}
