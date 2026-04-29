<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Conditions;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use PHPUnit\Framework\TestCase;

/**
 * Member-level predicate factories. Mirrors Java's `Has*.Predicates` static
 * factory tests scoped to `JavaMember`.
 */
final class PhpMemberPredicatesTest extends TestCase
{
    public function test_name_matches_member_name(): void
    {
        $method = $this->makeMethod('greet');
        self::assertTrue(PhpMemberPredicates::name('greet')->test($method));
        self::assertFalse(PhpMemberPredicates::name('other')->test($method));
        self::assertSame("have name 'greet'", PhpMemberPredicates::name('greet')->getDescription());
    }

    public function test_name_starting_with(): void
    {
        $method = $this->makeMethod('greetSomeone');
        self::assertTrue(PhpMemberPredicates::nameStartingWith('greet')->test($method));
        self::assertFalse(PhpMemberPredicates::nameStartingWith('say')->test($method));
    }

    public function test_name_matching_regex(): void
    {
        $method = $this->makeMethod('greet');
        self::assertTrue(PhpMemberPredicates::nameMatching('/^gr/')->test($method));
        self::assertFalse(PhpMemberPredicates::nameMatching('/^xx/')->test($method));
    }

    public function test_name_matching_empty_pattern_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PhpMemberPredicates::nameMatching('');
    }

    public function test_full_name_matches(): void
    {
        $method = $this->makeMethod('greet');
        // PhpMethod::getFullName() includes the parameter signature.
        self::assertTrue(PhpMemberPredicates::fullName('Foo\\Bar::greet()')->test($method));
        self::assertFalse(PhpMemberPredicates::fullName('Foo\\Bar::greet')->test($method));
    }

    public function test_modifier_predicates(): void
    {
        $static = $this->makeMethod('m', modifiers: [PhpModifier::STATIC]);
        $final = $this->makeMethod('m', modifiers: [PhpModifier::FINAL]);
        $abstract = $this->makeMethod('m', modifiers: [PhpModifier::ABSTRACT]);

        self::assertTrue(PhpMemberPredicates::isStatic()->test($static));
        self::assertFalse(PhpMemberPredicates::isStatic()->test($final));
        self::assertTrue(PhpMemberPredicates::isFinal()->test($final));
        self::assertTrue(PhpMemberPredicates::isAbstract()->test($abstract));
        self::assertTrue(PhpMemberPredicates::modifier(PhpModifier::STATIC)->test($static));
    }

    public function test_visibility_predicates(): void
    {
        $public = $this->makeMethod('m', visibility: PhpVisibility::PUBLIC);
        $protected = $this->makeMethod('m', visibility: PhpVisibility::PROTECTED);
        $private = $this->makeMethod('m', visibility: PhpVisibility::PRIVATE);

        self::assertTrue(PhpMemberPredicates::isPublic()->test($public));
        self::assertFalse(PhpMemberPredicates::isPublic()->test($private));
        self::assertTrue(PhpMemberPredicates::isProtected()->test($protected));
        self::assertTrue(PhpMemberPredicates::isPrivate()->test($private));
    }

    public function test_declared_in_by_fqcn(): void
    {
        $method = $this->makeMethod('greet');
        self::assertTrue(PhpMemberPredicates::declaredIn('Foo\\Bar')->test($method));
        self::assertFalse(PhpMemberPredicates::declaredIn('Other\\Class')->test($method));
    }

    public function test_declared_in_by_fqcn_strips_leading_backslash(): void
    {
        $method = $this->makeMethod('greet');
        self::assertTrue(PhpMemberPredicates::declaredIn('\\Foo\\Bar')->test($method));
    }

    /**
     * @param list<PhpModifier> $modifiers
     */
    private function makeMethod(string $name, PhpVisibility $visibility = PhpVisibility::PUBLIC, array $modifiers = []): PhpMethod
    {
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
        return new PhpMethod(
            $name,
            $owner,
            $visibility,
            $modifiers,
            [],
            new SourceCodeLocation('/tmp/Bar.php', 1),
            [],
            PhpPrimitiveType::VOID,
            [],
        );
    }
}
