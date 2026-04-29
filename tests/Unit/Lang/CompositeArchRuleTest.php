<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\CompositeArchRule;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompositeArchRule::class)]
final class CompositeArchRuleTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';

    public function test_composite_passes_when_all_constituents_pass(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $r1 = A::classes()->that()->haveSimpleName('PoliteGreeter')->should()->beFinal();
        $r2 = A::classes()->that()->haveSimpleName('Greeter')->should()->beAnInterface();

        $composite = $r1->and($r2);
        // Should not throw.
        $composite->check($classes);
        self::assertFalse($composite->evaluate($classes)->hasViolation());
    }

    public function test_composite_fails_when_any_constituent_fails(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $passing = A::classes()->that()->haveSimpleName('PoliteGreeter')->should()->beFinal();
        $failing = A::classes()->that()->haveSimpleName('PoliteGreeter')->should()->beAnInterface();

        $composite = $passing->and($failing);

        $this->expectException(ArchRuleViolationException::class);
        $composite->check($classes);
    }

    public function test_composite_description_concatenates_with_and(): void
    {
        $r1 = A::classes()->that()->haveSimpleName('Foo')->should()->bePublic();
        $r2 = A::classes()->that()->haveSimpleName('Bar')->should()->beFinal();

        $description = $r1->and($r2)->getDescription();
        self::assertStringContainsString('and', $description);
        self::assertStringContainsString('Foo', $description);
        self::assertStringContainsString('Bar', $description);
    }

    public function test_static_of_factory_creates_single_member_composite(): void
    {
        $r1 = A::classes()->that()->haveSimpleName('Foo')->should()->bePublic();
        $composite = CompositeArchRule::of($r1);
        self::assertSame($r1->getDescription(), $composite->getDescription());
    }
}
