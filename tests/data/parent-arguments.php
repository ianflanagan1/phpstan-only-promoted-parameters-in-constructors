<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors\Tests\data\ParentArguments;

use DateTimeImmutable;
use RuntimeException;

final class OrderId
{
    private function __construct(public readonly string $text) {}

    public function toText(): string
    {
        return $this->text;
    }
}

final class CallsAMethod extends RuntimeException
{
    public function __construct(OrderId $id)
    {
        parent::__construct($id->toText());
    }
}

final class CallsAnotherFunction extends RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(sprintf('Not read: %s', file_get_contents($path)));
    }
}

final class CallsAFunctionInAnArray extends RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(implode(', ', ['Not read', trim($path)]));
    }
}

final class CallsAFunctionForAKey extends RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(implode(', ', ['a' => $path, trim($path) => 'Not read']));
    }
}

final class BuildsAnObject extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 0, new RuntimeException($message));
    }
}

final class Computes extends RuntimeException
{
    public function __construct(int $status)
    {
        parent::__construct('Refused', $status * 2);
    }
}

final class Decides extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message === '' ? 'Unknown' : $message);
    }
}

final class NegatesACall extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message, -strlen($message));
    }
}

final class JoinsACallOnTheLeft extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct(trim($message) . '.');
    }
}

final class JoinsACallOnTheRight extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct('Refused: ' . trim($message));
    }
}

final class InterpolatesACall extends RuntimeException
{
    public function __construct(OrderId $id)
    {
        parent::__construct("No order {$id->toText()}");
    }
}

final class ReadsAPropertyOfACall extends RuntimeException
{
    public function __construct(string $time)
    {
        parent::__construct((new Holder($time))->text);
    }
}

final class ReadsAPropertyByAComputedName extends RuntimeException
{
    public function __construct(OrderId $id, string $name)
    {
        parent::__construct($id->{$name});
    }
}

final class CallsAFunctionHeldInAVariable extends RuntimeException
{
    public function __construct(callable $describe)
    {
        parent::__construct($describe());
    }
}

final class MakesAClosure extends Holder
{
    public function __construct()
    {
        parent::__construct(sprintf(...));
    }
}

final class ReadsWhatIsNoParameter extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message . $_SERVER['REQUEST_URI'] . $GLOBALS);
    }
}

final class ReadsASuperglobal extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(implode(', ', $_GET));
    }
}

final class ReadsAConstantOfAnObject extends RuntimeException
{
    public function __construct()
    {
        parent::__construct((new Holder(''))::class);
    }
}

class Holder
{
    public function __construct(public string $text) {}
}
