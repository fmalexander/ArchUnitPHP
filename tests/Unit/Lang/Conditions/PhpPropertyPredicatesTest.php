<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Conditions;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpHook;
use ArchUnitPhp\Core\Domain\PhpHookKind;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Lang\Conditions\PhpPropertyPredicates;
use PHPUnit\Framework\TestCase;

/**
 * Property-level predicate factories. PHP-specific surface — no Java analogue
 * for hooked/promoted/asymmetric-visibility predicates.
 */
final class PhpPropertyPredicatesTest extends TestCase
{
    public function test_raw_type_by_fqcn(): void
    {
        $prop = $this->makeProperty('greeting', new PhpClassType('App\\Greeter'));
        self::assertTrue(PhpPropertyPredicates::rawType('App\\Greeter')->test($prop));
        self::assertFalse(PhpPropertyPredicates::rawType('App\\Other')->test($prop));
    }

    public function test_raw_type_primitive_does_not_match_class_string(): void
    {
        // Primitive types have empty erasure — `rawType()` matches only against
        // class FQCNs in the type's erasure.
        $prop = $this->makeProperty('count', PhpPrimitiveType::INT);
        self::assertFalse(PhpPropertyPredicates::rawType('int')->test($prop));
        self::assertFalse(PhpPropertyPredicates::rawType('App\\Foo')->test($prop));
    }

    public function test_is_readonly(): void
    {
        $readonly = $this->makeProperty('greeting', PhpPrimitiveType::STRING, modifiers: [PhpModifier::READONLY]);
        $regular = $this->makeProperty('count', PhpPrimitiveType::INT);
        self::assertTrue(PhpPropertyPredicates::isReadonly()->test($readonly));
        self::assertFalse(PhpPropertyPredicates::isReadonly()->test($regular));
    }

    public function test_is_promoted(): void
    {
        $promoted = $this->makeProperty('greeting', PhpPrimitiveType::STRING, isPromoted: true);
        $regular = $this->makeProperty('count', PhpPrimitiveType::INT);
        self::assertTrue(PhpPropertyPredicates::isPromoted()->test($promoted));
        self::assertFalse(PhpPropertyPredicates::isPromoted()->test($regular));
    }

    public function test_is_hooked_and_hook_predicates(): void
    {
        $hooks = [
            new PhpHook(PhpHookKind::GET, new SourceCodeLocation('/tmp/Bar.php', 1)),
        ];
        $hooked = $this->makeProperty('hooked', PhpPrimitiveType::STRING, hooks: $hooks);
        $regular = $this->makeProperty('count', PhpPrimitiveType::INT);

        self::assertTrue(PhpPropertyPredicates::isHooked()->test($hooked));
        self::assertFalse(PhpPropertyPredicates::isHooked()->test($regular));
        self::assertTrue(PhpPropertyPredicates::hasReadHook()->test($hooked));
        self::assertFalse(PhpPropertyPredicates::hasWriteHook()->test($hooked));
    }

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpHook> $hooks
     */
    private function makeProperty(
        string $name,
        \ArchUnitPhp\Core\Domain\Type\PhpType $type,
        array $modifiers = [],
        bool $isPromoted = false,
        array $hooks = [],
    ): PhpProperty {
        $owner = new PhpClass(
            'Foo\\Bar',
            [],
            [],
            new SourceCodeLocation('/tmp/Bar.php'),
            null,
            null,
            [],
            [],
        );
        return new PhpProperty(
            $name,
            $owner,
            PhpVisibility::PUBLIC,
            $modifiers,
            [],
            new SourceCodeLocation('/tmp/Bar.php', 1),
            $type,
            hasDefault: false,
            defaultLiteral: null,
            isPromoted: $isPromoted,
            hooks: $hooks,
        );
    }
}
