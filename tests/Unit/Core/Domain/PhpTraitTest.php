<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassKind;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpTrait::class)]
final class PhpTraitTest extends TestCase
{
    public function test_trait_kind(): void
    {
        $trait = $this->makeTrait('App\\T');
        self::assertSame(PhpClassKind::TRAIT, $trait->getKind());
    }

    public function test_used_traits(): void
    {
        $base = $this->makeTrait('App\\Base');
        $derived = new PhpTrait(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$base],
        );

        self::assertSame([$base], $derived->getUsedTraits());
    }

    public function test_users_default_empty_until_bound(): void
    {
        $trait = $this->makeTrait('App\\T');
        self::assertSame([], $trait->getUsers());

        $consumer = new PhpClass(
            'App\\Consumer',
            [],
            [],
            new SourceCodeLocation('/Consumer.php'),
            null,
            null,
            [],
            [$trait],
        );

        $trait->_bindUsers([$consumer]);
        self::assertSame([$consumer], $trait->getUsers());
    }

    public function test_trait_on_trait_via_used_traits_collection(): void
    {
        // Phase A models the structural edge; method-resolution semantics are
        // Phase B/D.  A trait that `use`s another trait must expose both via
        // `getUsedTraits()` and `getUsedTraitNames()`.
        $base = $this->makeTrait('App\\Base');
        $derived = new PhpTrait(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$base],
            ['App\\Base'],
        );

        self::assertSame([$base], $derived->getUsedTraits());
        self::assertSame(['App\\Base'], $derived->getUsedTraitNames());
    }

    public function test_users_includes_class_after_binding_for_real_consumer(): void
    {
        $trait = $this->makeTrait('App\\T');
        $consumerA = new PhpClass('App\\A', [], [], new SourceCodeLocation('/A.php'), null, null, [], [$trait]);
        $consumerB = new PhpClass('App\\B', [], [], new SourceCodeLocation('/B.php'), null, null, [], [$trait]);
        $trait->_bindUsers([$consumerA, $consumerB]);

        self::assertSame([$consumerA, $consumerB], $trait->getUsers());
    }

    public function test_get_all_users_walks_subclasses_and_using_traits(): void
    {
        $base = $this->makeTrait('App\\Base');
        $consumerTrait = new PhpTrait('App\\ConsumerTrait', [], [], new SourceCodeLocation('/CT.php'), null, [$base], ['App\\Base']);
        $consumerClass = new PhpClass('App\\Consumer', [], [], new SourceCodeLocation('/C.php'), null, null, [], [$base], null, [], ['App\\Base']);
        $sub = new PhpClass('App\\Sub', [], [], new SourceCodeLocation('/S.php'), null, $consumerClass, [], [], 'App\\Consumer');

        $base->_bindUsers([$consumerTrait, $consumerClass]);
        $consumerClass->_bindSubclasses([$sub]);

        $all = $base->getAllUsers();
        $names = array_map(static fn ($u) => $u->getFullName(), $all);
        sort($names);
        self::assertSame(['App\\Consumer', 'App\\ConsumerTrait', 'App\\Sub'], $names);
    }

    public function test_abstract_methods_filter(): void
    {
        $trait = $this->makeTrait('App\\T');
        $abstract = new PhpMethod(
            'mustImpl',
            $trait,
            PhpVisibility::PUBLIC,
            [PhpModifier::ABSTRACT],
            [],
            new SourceCodeLocation('/T.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );
        $concrete = new PhpMethod(
            'helper',
            $trait,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/T.php', 5),
            [],
            PhpPrimitiveType::VOID,
        );
        $trait->_bindMembers([$abstract, $concrete]);

        self::assertSame([$abstract], $trait->getAbstractMethods());
    }

    private function makeTrait(string $fqcn): PhpTrait
    {
        return new PhpTrait(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            [],
        );
    }
}
