<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors\Tests;

use IanFlanagan\PhpstanRules\OnlyPromotedParametersInConstructors\OnlyPromotedParametersInConstructorsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OnlyPromotedParametersInConstructorsRule>
 */
final class OnlyPromotedParametersInConstructorsRuleTest extends RuleTestCase
{
    public function test_a_statement_in_a_constructor_and_a_parameter_it_does_not_promote_are_reported(): void
    {
        $this->analyse([__DIR__ . '/data/reported.php'], [
            self::store(18, 'pence'),
            self::store(19, 'currency'),
            self::work(29),
            self::store(39, 'amount'),
            self::work(47),
            self::work(61),
            self::store(63, 'name'),
            self::work(76),
            self::work(86),
            self::work(100),
            self::parameter(107, 'note'),
            self::variadic(114, 'pence'),
            self::variadic(124, 'pence'),
            self::store(136, 'name'),
            self::store(151, 'size'),
            self::parameter(157, 'orderId'),
            self::store(172, 'orderId'),
            self::work(173),
            self::work(182),
            self::work(190),
            self::work(200),
            self::store(210, 'pence'),
            self::parameter(216, 'note'),
            self::parameter(216, 'count'),
            self::variadic(228, 'names'),
            self::store(231, 'pence'),
            self::work(239),
            self::work(249),
            self::work(259),
            self::work(267),
            self::work(277),
        ]);
    }

    public function test_an_argument_for_the_parents_constructor_that_does_more_than_word_a_message_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/parent-arguments.php'], array_map(
            self::parentArgument(...),
            [24, 32, 40, 48, 56, 64, 72, 80, 88, 96, 104, 112, 120, 128, 136, 144, 152, 160],
        ));
    }

    public function test_promoted_parameters_an_empty_body_and_a_plain_call_of_the_parents_constructor_are_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/allowed.php'], []);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(OnlyPromotedParametersInConstructorsRule::class);
    }

    /**
     * @return array{string, int, string}
     */
    private static function store(int $line, string $parameter): array
    {
        return [
            "The constructor stores `\${$parameter}` by hand, which promoting the parameter does.",
            $line,
            "Write the property's modifiers, such as `public readonly`, before `\${$parameter}` in the parameter list, and delete this statement and the property's own declaration.",
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function work(int $line): array
    {
        return [
            'The constructor does more than promote its parameters, so building the object runs code, whose failure it can only throw.',
            $line,
            'Leave the body empty. Do the work in a static factory method, which can return a failure, and pass the constructor what it makes.',
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function parentArgument(int $line): array
    {
        return [
            "The constructor works out an argument for its parent's constructor, so building the object runs code.",
            $line,
            'Work it out in a static factory method, or where the object is built, and take it as a parameter. The call may pass literals, constants, parameters and their properties, joined with `.`, `sprintf()`, `implode()` or `get_debug_type()`.',
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function parameter(int $line, string $parameter): array
    {
        return [
            "The constructor doesn't promote `\${$parameter}` to a property, or use it.",
            $line,
            "Write `public readonly` before `\${$parameter}` in the parameter list, or delete the parameter.",
        ];
    }

    /**
     * @return array{string, int, string}
     */
    private static function variadic(int $line, string $parameter): array
    {
        return [
            "The constructor takes `...\${$parameter}`, which PHP can't promote to a property.",
            $line,
            "Take one array and promote it, as in `public readonly array \${$parameter}`. A static factory method can still take any number of arguments.",
        ];
    }
}
