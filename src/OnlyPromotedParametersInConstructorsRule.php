<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports each thing a constructor does but promote its parameters to properties: a statement in
 * its body, and a parameter it doesn't promote. A constructor can't return a failure, so work
 * belongs in a static factory method. The one statement allowed is a call of the parent's
 * constructor, which nothing else can make, with arguments that take no work.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class OnlyPromotedParametersInConstructorsRule implements Rule
{
    /**
     * The functions that word an exception's message, which is what a parent's constructor is
     * passed besides plain values. Each only makes text of its arguments.
     */
    private const array WORDING = ['sprintf', 'implode', 'get_debug_type'];

    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $constructor = $node->getOriginalNode();

        if ($constructor->name->toLowerString() !== '__construct' || $constructor->stmts === null) {
            return [];
        }

        $statements = array_filter($constructor->stmts, static fn (Stmt $statement): bool => ! $statement instanceof Stmt\Nop);
        $parentCall = self::firstParentCall($statements);

        return [
            ...self::parameterErrors($constructor->params, $statements, $parentCall),
            ...self::parentCallErrors($parentCall, $constructor->params),
            ...self::bodyErrors($statements, $parentCall, $constructor->params),
        ];
    }

    /**
     * An error for each parameter that is neither promoted nor used. One the body uses is reported
     * there, unless it is variadic, which PHP can't promote.
     *
     * @param  array<Param>  $parameters
     * @param  array<Stmt>  $statements
     * @return list<IdentifierRuleError>
     */
    private static function parameterErrors(array $parameters, array $statements, ?Expr\StaticCall $parentCall): array
    {
        $errors = [];

        foreach ($parameters as $parameter) {
            $name = self::nameOf($parameter->var);

            if ($name === null || $parameter->isPromoted() || self::uses($name, $parameter->variadic ? $parentCall->args ?? [] : $statements)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                $parameter->variadic
                    ? 'The constructor takes `...$%s`, which PHP can\'t promote to a property.'
                    : 'The constructor doesn\'t promote `$%s` to a property, or use it.',
                $name,
            ))
                ->identifier('onlyPromotedParametersInConstructors.parameter')
                ->line($parameter->getStartLine())
                ->tip(sprintf(
                    $parameter->variadic
                        ? 'Take one array and promote it, as in `public readonly array $%s`. A static factory method can still take any number of arguments.'
                        : 'Write `public readonly` before `$%s` in the parameter list, or delete the parameter.',
                    $name,
                ))
                ->build();
        }

        return $errors;
    }

    /**
     * @param  array<Param>  $parameters
     * @return list<IdentifierRuleError>
     */
    private static function parentCallErrors(?Expr\StaticCall $call, array $parameters): array
    {
        if ($call === null || self::takesNoWork($call, $parameters)) {
            return [];
        }

        return [
            RuleErrorBuilder::message('The constructor works out an argument for its parent\'s constructor, so building the object runs code.')
                ->identifier('onlyPromotedParametersInConstructors.parentArgument')
                ->line($call->getStartLine())
                ->tip('Work it out in a static factory method, or where the object is built, and take it as a parameter. The call may pass literals, constants, parameters and their properties, joined with `.`, `sprintf()`, `implode()` or `get_debug_type()`.')
                ->build(),
        ];
    }

    /**
     * An error for each parameter stored by hand, and one for the first statement that does
     * anything else, since the body moves to a factory method as a whole
     *
     * @param  array<Stmt>  $statements
     * @param  array<Param>  $parameters
     * @return list<IdentifierRuleError>
     */
    private static function bodyErrors(array $statements, ?Expr\StaticCall $parentCall, array $parameters): array
    {
        $errors = [];
        $work = null;

        foreach ($statements as $statement) {
            if ($statement instanceof Stmt\Expression && $statement->expr === $parentCall) {
                continue;
            }

            $stored = self::parameterStoredBy($statement, $parameters);

            if ($stored === null) {
                $work ??= $statement;

                continue;
            }

            if ($stored->variadic) {
                continue;
            }

            $name = self::nameOf($stored->var);
            $errors[] = RuleErrorBuilder::message(sprintf('The constructor stores `$%s` by hand, which promoting the parameter does.', $name))
                ->identifier('onlyPromotedParametersInConstructors.store')
                ->line($statement->getStartLine())
                ->tip(sprintf('Write the property\'s modifiers, such as `public readonly`, before `$%s` in the parameter list, and delete this statement and the property\'s own declaration.', $name))
                ->build();
        }

        if ($work !== null) {
            $errors[] = RuleErrorBuilder::message('The constructor does more than promote its parameters, so building the object runs code, whose failure it can only throw.')
                ->identifier('onlyPromotedParametersInConstructors.body')
                ->line($work->getStartLine())
                ->tip('Leave the body empty. Do the work in a static factory method, which can return a failure, and pass the constructor what it makes.')
                ->build();
        }

        return $errors;
    }

    /**
     * The first statement's call that is `parent::__construct(…)`. A second is work like any other.
     *
     * @param  array<Stmt>  $statements
     */
    private static function firstParentCall(array $statements): ?Expr\StaticCall
    {
        foreach ($statements as $statement) {
            if (
                $statement instanceof Stmt\Expression
                && $statement->expr instanceof Expr\StaticCall
                && $statement->expr->class instanceof Node\Name
                && $statement->expr->class->toLowerString() === 'parent'
                && $statement->expr->name instanceof Node\Identifier
                && $statement->expr->name->toLowerString() === '__construct'
            ) {
                return $statement->expr;
            }
        }

        return null;
    }

    /**
     * The parameter that the statement does no more than store, unchanged, in a property of the
     * object: `$this->pence = $pence;`. Null where it is promoted, and so stored already.
     *
     * @param  array<Param>  $parameters
     */
    private static function parameterStoredBy(Stmt $statement, array $parameters): ?Param
    {
        if (
            ! $statement instanceof Stmt\Expression
            || ! $statement->expr instanceof Expr\Assign
            || ! $statement->expr->var instanceof Expr\PropertyFetch
            || ! $statement->expr->var->name instanceof Node\Identifier
            || self::nameOf($statement->expr->var->var) !== 'this'
        ) {
            return null;
        }

        $parameter = self::parameterNamed(self::nameOf($statement->expr->expr), $parameters);

        return $parameter?->isPromoted() === false ? $parameter : null;
    }

    /**
     * Whether everything in the call is a literal, a constant, a parameter, a property of one, or
     * text made of those
     *
     * @param  array<Param>  $parameters
     */
    private static function takesNoWork(Expr\StaticCall|Expr\FuncCall $call, array $parameters): bool
    {
        return ! $call->isFirstClassCallable()
            && self::arePlain(array_column($call->getArgs(), 'value'), $parameters);
    }

    /**
     * Whether each is plain. One that is no expression is the text between two in a string, or the
     * key an array's item doesn't have.
     *
     * @param  array<Node|null>  $values
     * @param  array<Param>  $parameters
     */
    private static function arePlain(array $values, array $parameters): bool
    {
        foreach ($values as $value) {
            if ($value instanceof Expr && ! self::isPlain($value, $parameters)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<Param>  $parameters
     */
    private static function isPlain(Expr $value, array $parameters): bool
    {
        return match (true) {
            $value instanceof Node\Scalar\InterpolatedString => self::arePlain($value->parts, $parameters),
            $value instanceof Node\Scalar, $value instanceof Expr\ConstFetch => true,
            $value instanceof Expr\ClassConstFetch => $value->class instanceof Node\Name,
            $value instanceof Expr\Variable => self::parameterNamed(self::nameOf($value), $parameters) !== null,
            $value instanceof Expr\PropertyFetch, $value instanceof Expr\NullsafePropertyFetch => $value->name instanceof Node\Identifier && self::isPlain($value->var, $parameters),
            $value instanceof Expr\UnaryMinus => self::isPlain($value->expr, $parameters),
            $value instanceof Expr\BinaryOp\Concat => self::arePlain([$value->left, $value->right], $parameters),
            $value instanceof Expr\Array_ => self::arePlain([...array_column($value->items, 'key'), ...array_column($value->items, 'value')], $parameters),
            $value instanceof Expr\FuncCall => $value->name instanceof Node\Name
                && in_array($value->name->toLowerString(), self::WORDING, strict: true)
                && self::takesNoWork($value, $parameters),
            default => false,
        };
    }

    /**
     * @param  array<Param>  $parameters
     */
    private static function parameterNamed(?string $name, array $parameters): ?Param
    {
        foreach ($parameters as $parameter) {
            if ($name !== null && self::nameOf($parameter->var) === $name) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * @param  array<Node>  $nodes
     */
    private static function uses(string $name, array $nodes): bool
    {
        $finder = new NodeFinder();

        return $finder->findFirst(
            $nodes,
            static fn (Node $node): bool => $node instanceof Expr && self::nameOf($node) === $name,
        ) !== null;
    }

    private static function nameOf(Expr $expression): ?string
    {
        return $expression instanceof Expr\Variable && is_string($expression->name) ? $expression->name : null;
    }
}
