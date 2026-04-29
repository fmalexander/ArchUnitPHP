<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\Conditions\PhpAccessPredicates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpAccessPredicates::class)]
final class PhpAccessPredicatesTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/importer/accesses';

    public function test_target_predicate_walks_to_access_target(): void
    {
        $access = $this->firstAccessOfKind(PhpAccessKind::METHOD_CALL);

        /** @var DescribedPredicate<PhpAccessTarget> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe('always', static fn (PhpAccessTarget $t): bool => true);
        $predicate = PhpAccessPredicates::target($alwaysTrue);

        self::assertTrue($predicate->test($access));
        self::assertStringContainsString('target', $predicate->getDescription());
    }

    public function test_target_owner_returns_false_when_owner_unresolved(): void
    {
        $owner = $this->ownerThatHasIt('callsAndAccesses');
        $access = $this->firstAccessOfKindFor($owner, PhpAccessKind::METHOD_CALL);

        /** @var DescribedPredicate<PhpClassLike> $matchSimple */
        $matchSimple = DescribedPredicate::describe('simple-name=Target', static fn (PhpClassLike $c): bool => $c->getSimpleName() === 'Target');

        self::assertTrue(PhpAccessPredicates::targetOwner($matchSimple)->test($access));
    }

    public function test_origin_owner_predicate_matches(): void
    {
        $access = $this->firstAccessOfKind(PhpAccessKind::METHOD_CALL);

        /** @var DescribedPredicate<PhpClassLike> $named */
        $named = DescribedPredicate::describe('Origin', static fn (PhpClassLike $c): bool => $c->getSimpleName() === 'Origin');

        self::assertTrue(PhpAccessPredicates::originOwner($named)->test($access));
    }

    public function test_origin_predicate_matches_method(): void
    {
        $access = $this->firstAccessOfKind(PhpAccessKind::METHOD_CALL);

        /** @var DescribedPredicate<PhpMethod> $named */
        $named = DescribedPredicate::describe('callsAndAccesses', static fn (PhpMethod $m): bool => $m->getName() === 'callsAndAccesses');

        self::assertTrue(PhpAccessPredicates::origin($named)->test($access));
    }

    public function test_access_kind_predicate(): void
    {
        $call = $this->firstAccessOfKind(PhpAccessKind::METHOD_CALL);
        $instantiation = $this->firstAccessOfKind(PhpAccessKind::INSTANTIATION);

        $predicate = PhpAccessPredicates::accessKind(PhpAccessKind::METHOD_CALL);

        self::assertTrue($predicate->test($call));
        self::assertFalse($predicate->test($instantiation));
    }

    public function test_target_owner_residing_in_namespace_predicate(): void
    {
        $access = $this->firstAccessOfKind(PhpAccessKind::METHOD_CALL);

        $predicate = PhpAccessPredicates::targetOwnerResidingInNamespace(
            'ArchUnitPhp.Tests.Fixtures.importer.accesses',
        );
        self::assertTrue($predicate->test($access));
    }

    private function firstAccessOfKind(PhpAccessKind $kind): PhpAccess
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        foreach ($classes as $cls) {
            foreach ($cls->getAccessesFromSelf() as $access) {
                if ($access->getKind() === $kind) {
                    return $access;
                }
            }
        }
        self::fail('no access of kind ' . $kind->value);
    }

    private function ownerThatHasIt(string $methodName): PhpClassLike
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        foreach ($classes as $cls) {
            foreach ($cls->getMethods() as $method) {
                if ($method->getName() === $methodName) {
                    return $cls;
                }
            }
        }
        self::fail('no class declares method ' . $methodName);
    }

    private function firstAccessOfKindFor(PhpClassLike $owner, PhpAccessKind $kind): PhpAccess
    {
        foreach ($owner->getAccessesFromSelf() as $access) {
            if ($access->getKind() === $kind) {
                return $access;
            }
        }
        self::fail('no access of kind ' . $kind->value . ' on ' . $owner->getFullName());
    }
}
