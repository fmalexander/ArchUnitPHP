<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end test: import a real fixture tree and assert the structural model
 * is populated correctly. This is the Session-1 acceptance gate.
 */
#[CoversClass(ClassFileImporter::class)]
final class ClassFileImporterIntegrationTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/importer/sample';

    public function test_imports_classes_interfaces_traits_and_enums(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        self::assertCount(4, $classes, 'expected 4 class-likes in the sample fixture');
        self::assertTrue($classes->contains('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter'));
        self::assertTrue($classes->contains('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter'));
        self::assertTrue($classes->contains('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteTrait'));
        self::assertTrue($classes->contains('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Color'));
    }

    public function test_polite_greeter_is_a_class_with_inheritance_resolved(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $polite = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter');
        self::assertInstanceOf(PhpClass::class, $polite);
        self::assertTrue($polite->isFinal());
        self::assertNull($polite->getSuperclass());

        // Greeter interface resolved within imported set.
        self::assertCount(1, $polite->getInterfaces());
        self::assertInstanceOf(PhpInterface::class, $polite->getInterfaces()[0]);
        self::assertSame(
            'ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter',
            $polite->getInterfaces()[0]->getFullName(),
        );

        // Trait resolved.
        self::assertCount(1, $polite->getTraits());
        self::assertInstanceOf(PhpTrait::class, $polite->getTraits()[0]);
        self::assertSame(
            'ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteTrait',
            $polite->getTraits()[0]->getFullName(),
        );
    }

    public function test_polite_greeter_members(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $polite = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter');

        // Methods: __construct + greet
        $methods = $polite->getMethods();
        self::assertCount(2, $methods, 'PoliteGreeter should declare __construct and greet');

        $ctor = $polite->getMethod('__construct');
        self::assertTrue($ctor->isConstructor());
        self::assertCount(1, $ctor->getParameters());
        self::assertSame('greeting', $ctor->getParameters()[0]->getName());

        $greet = $polite->getMethod('greet');
        self::assertSame(PhpVisibility::PUBLIC, $greet->getVisibility());
        self::assertSame('string', $greet->getReturnType()->getName());

        // Constructor-promoted property `greeting`.
        $greeting = $polite->tryGetProperty('greeting');
        self::assertNotNull($greeting);
        self::assertTrue($greeting->isPromoted());
        self::assertTrue($greeting->isReadonly());
        self::assertSame(PhpVisibility::PUBLIC, $greeting->getVisibility());

        // Class constant `DEFAULT_GREETING`.
        $constant = $polite->tryGetConstant('DEFAULT_GREETING');
        self::assertNotNull($constant);
        self::assertSame(PhpPrimitiveType::STRING, $constant->getType());
    }

    public function test_color_enum_has_cases(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $color = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Color');

        self::assertInstanceOf(PhpEnum::class, $color);
        self::assertTrue($color->isBacked());
        self::assertSame(PhpPrimitiveType::STRING, $color->getBackingType());

        $cases = $color->getCases();
        self::assertCount(3, $cases);
        $caseNames = array_map(static fn (PhpEnumCase $c): string => $c->getName(), $cases);
        self::assertSame(['RED', 'GREEN', 'BLUE'], $caseNames);

        $red = $color->tryGetCase('RED');
        self::assertNotNull($red);
        self::assertTrue($red->isBacked());
        self::assertSame('red', $red->getBackingValue());
    }

    public function test_polite_trait_kind_and_methods(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $trait = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteTrait');

        self::assertInstanceOf(PhpTrait::class, $trait);
        self::assertCount(1, $trait->getMethods());
        $please = $trait->getMethod('please');
        self::assertSame(PhpVisibility::PROTECTED, $please->getVisibility());
        self::assertSame(PhpPrimitiveType::STRING, $please->getReturnType());
    }

    public function test_greeter_interface_kind(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $iface = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter');

        self::assertInstanceOf(PhpInterface::class, $iface);
        self::assertCount(1, $iface->getMethods());
        $greet = $iface->getMethod('greet');
        self::assertCount(1, $greet->getParameters());
    }

    public function test_modifiers_extracted(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $polite = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter');

        self::assertContains(PhpModifier::FINAL, $polite->getModifiers());
        self::assertNotContains(PhpModifier::ABSTRACT, $polite->getModifiers());
    }

    public function test_no_accesses_in_session_1(): void
    {
        // Per Phase A's session split, accesses are wired in Session 3.
        // For now they return [].
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $polite = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter');

        self::assertSame([], $polite->getAccessesFromSelf());
        self::assertSame([], $polite->getAccessesToSelf());
    }
}
