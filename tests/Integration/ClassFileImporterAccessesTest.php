<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\PhpAttributeUsage;
use ArchUnitPhp\Core\Domain\Access\PhpConstantAccess;
use ArchUnitPhp\Core\Domain\Access\PhpInheritance;
use ArchUnitPhp\Core\Domain\Access\PhpInstanceofCheck;
use ArchUnitPhp\Core\Domain\Access\PhpInstantiation;
use ArchUnitPhp\Core\Domain\Access\PhpMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpMethodReference;
use ArchUnitPhp\Core\Domain\Access\PhpPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpStaticMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpStaticPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpThrowExpression;
use ArchUnitPhp\Core\Domain\Access\PhpTraitUse;
use ArchUnitPhp\Core\Domain\Access\PhpTypeReference;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Core\Importer\ImportOption\IgnoreDocblockTypes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassFileImporter::class)]
final class ClassFileImporterAccessesTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/importer/accesses';

    private const ORIGIN_FQCN = 'ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Origin';
    private const TARGET_FQCN = 'ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Target';

    public function test_method_call_to_resolved_target_is_typed_and_resolves_member(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $methodCall = $this->firstAccessOfKind(
            $origin,
            PhpMethodCall::class,
            fn (PhpMethodCall $a) => $a->getTarget()->getName() === 'callee',
        );

        self::assertSame('callsAndAccesses', $methodCall->getOrigin()?->getName());
        self::assertSame(self::TARGET_FQCN, $methodCall->getTargetOwner()?->getFullName());
        self::assertSame('callee', $methodCall->getTarget()->getName());
        self::assertNotNull($methodCall->getTarget()->resolveMember(), 'inherited callee() should resolve');
        self::assertFalse($methodCall->isUnresolved());
    }

    public function test_static_method_call_emits_static_subclass(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $hits = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpStaticMethodCall && $a->getTarget()->getName() === 'staticCallee',
        );
        self::assertNotEmpty($hits);
    }

    public function test_method_reference_emits_method_reference_subclass(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $refs = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpMethodReference,
        );
        self::assertNotEmpty($refs, 'expected first-class callable to produce a PhpMethodReference');
    }

    public function test_constant_access_resolves_to_const_target(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $hits = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpConstantAccess && $a->getTarget()->getName() === 'CONST_VALUE',
        );
        self::assertNotEmpty($hits);
    }

    public function test_property_read_and_write_distinguished(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $reads = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) =>
                $a instanceof PhpPropertyAccess && $a->isRead() && $a->getTarget()->getName() === 'publicProp',
        );
        $writes = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) =>
                $a instanceof PhpPropertyAccess && $a->isWrite() && $a->getTarget()->getName() === 'publicProp',
        );
        self::assertNotEmpty($reads);
        self::assertNotEmpty($writes);
    }

    public function test_static_property_access(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $statics = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpStaticPropertyAccess && $a->getTarget()->getName() === 'counter',
        );
        self::assertNotEmpty($statics);
    }

    public function test_instantiation_targets_constructor(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $news = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpInstantiation,
        );
        self::assertNotEmpty($news);
        $first = array_values($news)[0];
        self::assertSame(PhpAccessKind::INSTANTIATION, $first->getKind());
    }

    public function test_instanceof_emits_instanceof_check(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $checks = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpInstanceofCheck,
        );
        self::assertNotEmpty($checks);
    }

    public function test_throw_new_emits_throw_expression(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $throws = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpThrowExpression,
        );
        self::assertNotEmpty($throws);
    }

    public function test_class_const_class_emits_type_reference(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $refs = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) =>
                $a instanceof PhpTypeReference
                && $a->getTarget()->getOwnerFqcn() === self::TARGET_FQCN,
        );
        self::assertNotEmpty($refs);
    }

    public function test_inheritance_emits_extends_and_implements(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $extendsTargets = [];
        $implementsTargets = [];
        foreach ($origin->getAccessesFromSelf() as $access) {
            if (!$access instanceof PhpInheritance) {
                continue;
            }
            if ($access->isExtends()) {
                $extendsTargets[] = $access->getTarget()->getOwnerFqcn();
            } else {
                $implementsTargets[] = $access->getTarget()->getOwnerFqcn();
            }
        }
        self::assertContains('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\BaseClass', $extendsTargets);
        self::assertContains('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Marker', $implementsTargets);
    }

    public function test_trait_use_emits_trait_use_access(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $uses = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpTraitUse,
        );
        self::assertNotEmpty($uses);
    }

    public function test_attribute_usage_emits_attribute_usage_access(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $hits = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) =>
                $a instanceof PhpAttributeUsage
                && $a->getTarget()->getOwnerFqcn() === 'ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\MyAttribute',
        );
        self::assertNotEmpty($hits);
    }

    public function test_lambda_flag_set_for_accesses_inside_closures(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $inLambda = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a->isDeclaredInLambda() && $a instanceof PhpMethodCall,
        );
        self::assertNotEmpty($inLambda, 'expected at least one method call inside a closure to be flagged');
    }

    public function test_magic_method_call_is_flagged(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $magic = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a) => $a instanceof PhpMethodCall && $a->isMagic(),
        );
        self::assertNotEmpty($magic, 'expected a magic-flagged method call to MagicTarget::doesNotExist');
        $first = array_values($magic)[0];
        self::assertNull($first->getTarget()->resolveMember(), 'magic call resolveMember() should be null');
    }

    public function test_method_accesses_are_grouped_per_method(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $caller = $origin->getMethod('callsAndAccesses');
        self::assertNotSame([], $caller->getAccessesFromSelf());
        $callsFromCaller = $caller->getCallsFromSelf();
        self::assertNotEmpty($callsFromCaller);
        $instanceofs = $caller->getInstanceofChecks();
        self::assertNotEmpty($instanceofs);
    }

    public function test_reverse_dependencies_populated(): void
    {
        $classes = $this->import();
        $target = $classes->get(self::TARGET_FQCN);
        $toSelf = $target->getAccessesToSelf();
        self::assertNotEmpty($toSelf);

        $deps = $target->getDirectDependenciesToSelf();
        self::assertNotEmpty($deps);
        self::assertSame(self::TARGET_FQCN, $deps[0]->getTargetClass()->getFullName());
    }

    public function test_dependencies_drop_self_references(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        foreach ($origin->getDirectDependenciesFromSelf() as $dep) {
            self::assertNotSame(self::ORIGIN_FQCN, $dep->getTargetClass()->getFullName());
        }
    }

    public function test_ignore_docblock_types_drops_docblock_type_references(): void
    {
        $classesWith = $this->import();
        $classesWithout = (new ClassFileImporter())
            ->withImportOption(new IgnoreDocblockTypes())
            ->importPath(self::FIXTURES);

        $countDocblocks = static function (PhpClasses $classes): int {
            $count = 0;
            foreach ($classes as $cls) {
                foreach ($cls->getAccessesFromSelf() as $a) {
                    if ($a instanceof PhpTypeReference && $a->isFromDocblock()) {
                        $count++;
                    }
                }
            }
            return $count;
        };

        self::assertGreaterThan(0, $countDocblocks($classesWith));
        self::assertSame(0, $countDocblocks($classesWithout));
    }

    public function test_multiple_accesses_from_same_method_are_distinct_records(): void
    {
        // `callsAndAccesses` makes several calls to Target::callee, Target::staticCallee,
        // and accesses Target's properties/constants. Each is a distinct access record.
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $caller = $origin->getMethod('callsAndAccesses');
        $accesses = $caller->getAccessesFromSelf();

        // Group by (kind, target name) — duplicates would collapse, but shouldn't.
        $methodCalls = array_filter(
            $accesses,
            static fn (PhpAccess $a) => $a instanceof PhpMethodCall && $a->getTarget()->getName() === 'callee',
        );
        $constants = array_filter(
            $accesses,
            static fn (PhpAccess $a) => $a instanceof PhpConstantAccess,
        );

        self::assertGreaterThanOrEqual(1, count($methodCalls));
        self::assertGreaterThanOrEqual(1, count($constants));
        // The total number of accesses in this single method is many.
        self::assertGreaterThan(5, count($accesses));
    }

    public function test_direct_dependencies_from_self_includes_property_type(): void
    {
        // Origin has `public Target $target;` — the property type should
        // produce a Dependency from Origin to Target.
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $deps = $origin->getDirectDependenciesFromSelf();
        $targetDeps = array_values(array_filter(
            $deps,
            static fn ($d) => $d->getTargetClass()->getFullName() === self::TARGET_FQCN,
        ));
        self::assertNotEmpty($targetDeps);
        // At least one should be a property-type-derived signature reference.
        $sigDescriptions = array_map(static fn ($d) => $d->getDescription(), $targetDeps);
        self::assertNotEmpty(
            array_filter($sigDescriptions, static fn (string $d) => str_contains($d, 'references type')),
            'expected at least one signature TYPE_REFERENCE dependency from Origin to Target',
        );
    }

    public function test_direct_dependencies_from_self_includes_method_signature_types(): void
    {
        // Origin's methods take Target as a parameter and return string. The
        // Target parameter type should appear as a forward Dependency.
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $sigDeps = array_values(array_filter(
            $origin->getDirectDependenciesFromSelf(),
            static fn ($d) =>
                $d->getTargetClass()->getFullName() === self::TARGET_FQCN
                && str_contains($d->getDescription(), 'references type'),
        ));
        self::assertNotEmpty($sigDeps, 'expected Origin to have signature-type dependencies on Target');
    }

    public function test_get_direct_dependencies_does_not_walk_transitive_chain(): void
    {
        // Origin -> Target -> (Target's own deps). getDirectDependenciesFromSelf()
        // must not include Target's onward dependencies.
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        foreach ($origin->getDirectDependenciesFromSelf() as $dep) {
            self::assertSame(self::ORIGIN_FQCN, $dep->getOriginClass()->getFullName(),
                'every direct dependency must originate from Origin itself');
        }
    }

    public function test_get_transitive_dependencies_from_self_walks_chain(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        $direct = $origin->getDirectDependenciesFromSelf();
        $transitive = $origin->getTransitiveDependenciesFromSelf();
        self::assertGreaterThanOrEqual(count($direct), count($transitive));
        // Transitive must include direct.
        foreach ($direct as $d) {
            self::assertContains($d, $transitive);
        }
    }

    public function test_direct_dependencies_have_no_self_references(): void
    {
        $origin = $this->import()->get(self::ORIGIN_FQCN);
        foreach ($origin->getDirectDependenciesFromSelf() as $dep) {
            self::assertNotSame(self::ORIGIN_FQCN, $dep->getTargetClass()->getFullName());
        }
    }

    public function test_subclass_implementor_user_reverse_links(): void
    {
        $classes = $this->import();
        $base = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\BaseClass');
        self::assertInstanceOf(\ArchUnitPhp\Core\Domain\PhpClass::class, $base);
        self::assertContains(self::ORIGIN_FQCN, array_map(
            static fn (\ArchUnitPhp\Core\Domain\PhpClass $c): string => $c->getFullName(),
            $base->getSubclasses(),
        ));

        $marker = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Marker');
        self::assertInstanceOf(\ArchUnitPhp\Core\Domain\PhpInterface::class, $marker);
        self::assertContains(self::ORIGIN_FQCN, array_map(
            static fn (\ArchUnitPhp\Core\Domain\PhpClassLike $c): string => $c->getFullName(),
            $marker->getImplementors(),
        ));

        $trait = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\MyTrait');
        self::assertInstanceOf(\ArchUnitPhp\Core\Domain\PhpTrait::class, $trait);
        self::assertContains(self::ORIGIN_FQCN, array_map(
            static fn (\ArchUnitPhp\Core\Domain\PhpClassLike $c): string => $c->getFullName(),
            $trait->getUsers(),
        ));
    }

    private function import(): PhpClasses
    {
        return (new ClassFileImporter())->importPath(self::FIXTURES);
    }

    /**
     * @template T of PhpAccess
     * @param class-string<T> $class
     * @param ?\Closure(T): bool $filter
     * @return T
     */
    private function firstAccessOfKind(PhpClassLike $cls, string $class, ?\Closure $filter = null): PhpAccess
    {
        foreach ($cls->getAccessesFromSelf() as $a) {
            if ($a instanceof $class && ($filter === null || $filter($a))) {
                return $a;
            }
        }
        $this->fail(sprintf('No %s found on %s', $class, $cls->getFullName()));
    }
}
