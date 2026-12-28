# phpstan-only-promoted-parameters-in-constructors

A PHPStan rule that reports a constructor that does anything but promote its parameters to properties. A constructor can't return a failure, only throw one, so checks and other work belong in a static factory method, which can.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-only-promoted-parameters-in-constructors
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the package is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-only-promoted-parameters-in-constructors/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## What it reports

Every constructor with a body, of a class, trait or anonymous class, private or not:

```php
final readonly class Money
{
    public int $pence;

    public function __construct(int $pounds, string $note)   // reported: $note is neither promoted nor used
    {
        $this->pence = $pounds * 2;                           // reported: work for a factory method
    }
}

final readonly class Money
{
    private function __construct(public int $pence) {}        // allowed

    public static function ofPounds(int $pounds): self
    {
        return new self($pounds * 100);
    }
}
```

| Identifier | Reports |
|---|---|
| `onlyPromotedParametersInConstructors.store` | Each `$this->pence = $pence;`, which promoting the parameter does. Rector's `ClassPropertyAssignToConstructorPromotionRector` fixes it. |
| `onlyPromotedParametersInConstructors.body` | The first statement that does anything else: a check, a call, a changed argument |
| `onlyPromotedParametersInConstructors.parameter` | A parameter that is neither promoted nor used, and a variadic one, which PHP can't promote: take one array, and let a factory method take any number of arguments |
| `onlyPromotedParametersInConstructors.parentArgument` | An argument that the constructor works out for its parent's constructor |

## What it allows

- a class with no constructor, and a constructor with no body, in an interface or abstract
- a comment in an empty body
- one call of `parent::__construct()`, which nothing else can make. Its arguments may be literals, constants, enum cases, parameters and their properties, arrays of those, and text made from them with `.`, `"{$interpolation}"`, `sprintf()`, `implode()` or `get_debug_type()`. The constructor may then take a parameter it doesn't promote, a variadic one included, if the call uses it:

```php
final class OrderMissing extends RuntimeException
{
    public function __construct(public readonly int $orderId, string $shop, ?Throwable $previous)
    {
        parent::__construct(sprintf('No order %d in %s', $orderId, $shop), previous: $previous);
    }
}
```

Any other call, arithmetic or condition in an argument is reported, a method of a parameter's among them (`$id->toText()`): take what it gives as a parameter, or call it in a factory method.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan, PHPUnit and Infection, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The test in `tests/` is built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
