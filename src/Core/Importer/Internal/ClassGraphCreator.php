<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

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
use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpClassTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpConstantTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpMethodTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpPropertyTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpUnresolvedTarget;
use ArchUnitPhp\Core\Domain\Dependency;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord;

/**
 * Second pass over the imported set: turns the `RawAccessRecord` stream
 * accumulated by `ReferenceExtractingVisitor` (Session 2) into typed
 * `PhpAccess` instances, materializes the reverse-dependency graph, and
 * builds the `Dependency` collapse for class-to-class edges.
 *
 * Mirrors `ClassFileProcessor` + `ImportContext` from Java's importer, but
 * does the work in a single pass over the already-built `PhpClassLike`
 * instances rather than a parallel "context object" lifted out of import.
 *
 * @internal
 */
final class ClassGraphCreator
{
    /**
     * @param array<string, PhpClassLike> $byFqcn FQCN → PhpClassLike for every imported class-like.
     */
    public function __construct(
        private readonly array $byFqcn,
    ) {
    }

    public function createGraph(): void
    {
        // Forward pass: build typed PhpAccess instances per origin class.
        /** @var array<string, list<PhpAccess>> $forwardByOrigin */
        $forwardByOrigin = [];
        /** @var array<string, list<PhpAccess>> $forwardByMethod */
        $forwardByMethod = [];
        /** @var array<string, list<PhpAccess>> $reverseByTarget */
        $reverseByTarget = [];

        foreach ($this->byFqcn as $originFqcn => $origin) {
            $forwardByOrigin[$originFqcn] = [];
            foreach ($origin->_getRawAccessRecords() as $raw) {
                $access = $this->buildAccess($origin, $raw);
                if ($access === null) {
                    continue;
                }
                $forwardByOrigin[$originFqcn][] = $access;

                if ($raw->originMember !== null && $access->getOrigin() !== null) {
                    $methodKey = $originFqcn . '::' . $raw->originMember;
                    $forwardByMethod[$methodKey] ??= [];
                    $forwardByMethod[$methodKey][] = $access;
                }

                $targetOwnerFqcn = $access->getTargetOwner()?->getFullName();
                if ($targetOwnerFqcn !== null && $targetOwnerFqcn !== $originFqcn) {
                    $reverseByTarget[$targetOwnerFqcn] ??= [];
                    $reverseByTarget[$targetOwnerFqcn][] = $access;
                }
            }
        }

        // Build dependency lists per class (from + to) by collapsing accesses.
        /** @var array<string, list<Dependency>> $depsFrom */
        $depsFrom = [];
        /** @var array<string, list<Dependency>> $depsTo */
        $depsTo = [];

        foreach ($forwardByOrigin as $originFqcn => $accesses) {
            $depsFrom[$originFqcn] = [];
            foreach ($accesses as $access) {
                $dep = Dependency::tryCreateFromAccess($access);
                if ($dep === null) {
                    continue;
                }
                $depsFrom[$originFqcn][] = $dep;
                $targetFqcn = $dep->getTargetClass()->getFullName();
                $depsTo[$targetFqcn] ??= [];
                $depsTo[$targetFqcn][] = $dep;
            }
        }

        // Bind onto each class-like.
        foreach ($this->byFqcn as $fqcn => $cls) {
            $cls->_bindAccesses(
                $forwardByOrigin[$fqcn] ?? [],
                $reverseByTarget[$fqcn] ?? [],
                $depsFrom[$fqcn] ?? [],
                $depsTo[$fqcn] ?? [],
            );
        }

        // Bind per-method access slices.
        foreach ($this->byFqcn as $fqcn => $cls) {
            foreach ($cls->getMethods() as $method) {
                $methodKey = $fqcn . '::' . $method->name;
                $method->_bindAccesses($forwardByMethod[$methodKey] ?? []);
            }
        }

        // Bind reverse structural edges: subclasses, implementors, trait users.
        $this->bindReverseStructural();
    }

    private function buildAccess(PhpClassLike $origin, RawAccessRecord $raw): ?PhpAccess
    {
        $originMethod = $raw->originMember !== null
            ? $origin->tryGetMethod($raw->originMember)
            : null;

        return match ($raw->kind) {
            PhpAccessKind::METHOD_CALL => $this->buildMethodCall($origin, $originMethod, $raw),
            PhpAccessKind::METHOD_REFERENCE => $this->buildMethodReference($origin, $originMethod, $raw),
            PhpAccessKind::INSTANTIATION => $this->buildInstantiation($origin, $originMethod, $raw),
            PhpAccessKind::PROPERTY_READ,
            PhpAccessKind::PROPERTY_WRITE => $this->buildPropertyAccess($origin, $originMethod, $raw),
            PhpAccessKind::STATIC_PROPERTY_READ,
            PhpAccessKind::STATIC_PROPERTY_WRITE => $this->buildStaticPropertyAccess($origin, $originMethod, $raw),
            PhpAccessKind::CONSTANT_ACCESS => $this->buildConstantAccess($origin, $originMethod, $raw),
            PhpAccessKind::TYPE_REFERENCE_SIGNATURE,
            PhpAccessKind::TYPE_REFERENCE_DOCBLOCK => $this->buildTypeReference($origin, $originMethod, $raw),
            PhpAccessKind::INSTANCEOF => $this->buildInstanceof($origin, $originMethod, $raw),
            PhpAccessKind::ATTRIBUTE_USAGE => $this->buildAttributeUsage($origin, $originMethod, $raw),
            PhpAccessKind::TRAIT_USE => $this->buildTraitUse($origin, $raw),
            PhpAccessKind::INHERITANCE => $this->buildInheritance($origin, $raw),
            PhpAccessKind::THROW => $this->buildThrow($origin, $originMethod, $raw),
        };
    }

    private function buildMethodCall(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $target = $this->resolveMethodTarget($raw, isStatic: false);
        $magic = $this->isMagicMethodCall($raw, isStatic: false);
        $loc = $raw->sourceCodeLocation;
        if ($raw->receiverExpression !== null && $this->looksStatic($raw->receiverExpression)) {
            return new PhpStaticMethodCall($origin, $originMethod, $target, $loc, $raw->isDeclaredInLambda, $magic);
        }
        return new PhpMethodCall($origin, $originMethod, $target, $loc, $raw->isDeclaredInLambda, $magic);
    }

    private function buildMethodReference(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $target = $this->resolveMethodTarget($raw, isStatic: false);
        return new PhpMethodReference($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda, $raw->isMagic);
    }

    private function buildInstantiation(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $targetOwnerFqcn = $raw->targetOwnerFqcn;
        if ($targetOwnerFqcn === null) {
            $target = new PhpUnresolvedTarget($raw->targetName ?? '__construct', $raw->receiverExpression, $raw->isDynamic);
        } else {
            $owner = $this->byFqcn[$targetOwnerFqcn] ?? null;
            if ($raw->targetName !== null) {
                $resolved = $owner !== null ? $this->lookupMethod($owner, $raw->targetName) : null;
                $target = new PhpMethodTarget(
                    $raw->targetName,
                    $owner,
                    $targetOwnerFqcn,
                    sprintf('%s::%s()', $targetOwnerFqcn, $raw->targetName),
                    $resolved,
                );
            } else {
                $target = new PhpClassTarget($owner, $targetOwnerFqcn);
            }
        }
        return new PhpInstantiation($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildPropertyAccess(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $target = $this->resolvePropertyTarget($raw);
        $magic = $this->isMagicPropertyAccess($raw);
        return new PhpPropertyAccess($origin, $originMethod, $target, $raw->kind, $raw->sourceCodeLocation, $raw->isDeclaredInLambda, $magic);
    }

    private function buildStaticPropertyAccess(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $target = $this->resolvePropertyTarget($raw);
        return new PhpStaticPropertyAccess($origin, $originMethod, $target, $raw->kind, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildConstantAccess(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null) {
            return null;
        }
        $targetOwnerFqcn = $raw->targetOwnerFqcn;
        $name = $raw->targetName ?? '';
        if ($targetOwnerFqcn === null) {
            $target = new PhpUnresolvedTarget($name, $raw->receiverExpression, $raw->isDynamic);
        } else {
            $owner = $this->byFqcn[$targetOwnerFqcn] ?? null;
            $resolved = $owner !== null ? $this->lookupConstantOrCase($owner, $name) : null;
            $target = new PhpConstantTarget(
                $name,
                $owner,
                $targetOwnerFqcn,
                sprintf('%s::%s', $targetOwnerFqcn, $name),
                $resolved,
            );
        }
        return new PhpConstantAccess($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildTypeReference(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        $targetOwnerFqcn = $raw->targetOwnerFqcn;
        if ($targetOwnerFqcn === null) {
            return null;
        }
        $target = new PhpClassTarget($this->byFqcn[$targetOwnerFqcn] ?? null, $targetOwnerFqcn);
        return new PhpTypeReference($origin, $originMethod, $target, $raw->kind, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildInstanceof(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null || $raw->targetOwnerFqcn === null) {
            return null;
        }
        $target = new PhpClassTarget($this->byFqcn[$raw->targetOwnerFqcn] ?? null, $raw->targetOwnerFqcn);
        return new PhpInstanceofCheck($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildAttributeUsage(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($raw->targetOwnerFqcn === null) {
            return null;
        }
        $target = new PhpClassTarget($this->byFqcn[$raw->targetOwnerFqcn] ?? null, $raw->targetOwnerFqcn);
        return new PhpAttributeUsage($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function buildTraitUse(PhpClassLike $origin, RawAccessRecord $raw): ?PhpAccess
    {
        if ($raw->targetOwnerFqcn === null) {
            return null;
        }
        $target = new PhpClassTarget($this->byFqcn[$raw->targetOwnerFqcn] ?? null, $raw->targetOwnerFqcn);
        return new PhpTraitUse($origin, $target, $raw->sourceCodeLocation);
    }

    private function buildInheritance(PhpClassLike $origin, RawAccessRecord $raw): ?PhpAccess
    {
        if ($raw->targetOwnerFqcn === null) {
            return null;
        }
        $owner = $this->byFqcn[$raw->targetOwnerFqcn] ?? null;
        $target = new PhpClassTarget($owner, $raw->targetOwnerFqcn);
        $isImplements = $this->isImplementsEdge($origin, $owner, $raw->targetOwnerFqcn);
        return new PhpInheritance($origin, $target, $raw->sourceCodeLocation, $isImplements);
    }

    private function buildThrow(PhpClassLike $origin, ?PhpMethod $originMethod, RawAccessRecord $raw): ?PhpAccess
    {
        if ($originMethod === null || $raw->targetOwnerFqcn === null) {
            return null;
        }
        $target = new PhpClassTarget($this->byFqcn[$raw->targetOwnerFqcn] ?? null, $raw->targetOwnerFqcn);
        return new PhpThrowExpression($origin, $originMethod, $target, $raw->sourceCodeLocation, $raw->isDeclaredInLambda);
    }

    private function resolveMethodTarget(RawAccessRecord $raw, bool $isStatic): PhpAccessTarget
    {
        $name = $raw->targetName ?? '';
        if ($raw->targetOwnerFqcn === null) {
            return new PhpUnresolvedTarget($name, $raw->receiverExpression, $raw->isDynamic);
        }
        $owner = $this->byFqcn[$raw->targetOwnerFqcn] ?? null;
        $resolved = $owner !== null ? $this->lookupMethod($owner, $name) : null;
        return new PhpMethodTarget(
            $name,
            $owner,
            $raw->targetOwnerFqcn,
            sprintf('%s::%s()', $raw->targetOwnerFqcn, $name),
            $resolved,
        );
    }

    private function resolvePropertyTarget(RawAccessRecord $raw): PhpAccessTarget
    {
        $name = $raw->targetName ?? '';
        if ($raw->targetOwnerFqcn === null) {
            return new PhpUnresolvedTarget($name, $raw->receiverExpression, $raw->isDynamic);
        }
        $owner = $this->byFqcn[$raw->targetOwnerFqcn] ?? null;
        $resolved = $owner !== null ? $this->lookupProperty($owner, $name) : null;
        return new PhpPropertyTarget(
            $name,
            $owner,
            $raw->targetOwnerFqcn,
            sprintf('%s::$%s', $raw->targetOwnerFqcn, $name),
            $resolved,
        );
    }

    private function lookupMethod(PhpClassLike $owner, string $name): ?PhpMethod
    {
        foreach ($this->walkMembers($owner) as $cls) {
            $method = $cls->tryGetMethod($name);
            if ($method !== null) {
                return $method;
            }
        }
        return null;
    }

    private function lookupProperty(PhpClassLike $owner, string $name): ?PhpProperty
    {
        foreach ($this->walkMembers($owner) as $cls) {
            $prop = $cls->tryGetProperty($name);
            if ($prop !== null) {
                return $prop;
            }
        }
        return null;
    }

    private function lookupConstantOrCase(PhpClassLike $owner, string $name): PhpConstant|PhpEnumCase|null
    {
        foreach ($this->walkMembers($owner) as $cls) {
            if ($cls instanceof PhpEnum) {
                $case = $cls->tryGetCase($name);
                if ($case !== null) {
                    return $case;
                }
            }
            $constant = $cls->tryGetConstant($name);
            if ($constant !== null) {
                return $constant;
            }
        }
        return null;
    }

    /**
     * Yields the class-likes to walk when looking up an inherited member:
     * the class itself, its used traits, its parent chain (each with its own
     * traits), and its directly-implemented/extended interfaces. Order matches
     * PHP's resolution order for member visibility.
     *
     * @return iterable<PhpClassLike>
     */
    private function walkMembers(PhpClassLike $owner): iterable
    {
        $seen = [];
        $stack = [$owner];
        while ($stack !== []) {
            $current = array_pop($stack);
            $key = $current->getFullName();
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            yield $current;

            if ($current instanceof PhpClass) {
                foreach ($current->getTraits() as $trait) {
                    $stack[] = $trait;
                }
                if ($current->getSuperclass() !== null) {
                    $stack[] = $current->getSuperclass();
                }
                foreach ($current->getInterfaces() as $iface) {
                    $stack[] = $iface;
                }
            } elseif ($current instanceof PhpInterface) {
                foreach ($current->getExtendedInterfaces() as $parent) {
                    $stack[] = $parent;
                }
            } elseif ($current instanceof PhpTrait) {
                foreach ($current->getUsedTraits() as $sub) {
                    $stack[] = $sub;
                }
            } elseif ($current instanceof PhpEnum) {
                foreach ($current->getImplementedInterfaces() as $iface) {
                    $stack[] = $iface;
                }
            }
        }
    }

    private function isMagicMethodCall(RawAccessRecord $raw, bool $isStatic): bool
    {
        if ($raw->isMagic) {
            return true;
        }
        if ($raw->targetOwnerFqcn === null || $raw->targetName === null) {
            return false;
        }
        $owner = $this->byFqcn[$raw->targetOwnerFqcn] ?? null;
        if ($owner === null) {
            return false;
        }
        if ($this->lookupMethod($owner, $raw->targetName) !== null) {
            return false;
        }
        $magicMethod = $isStatic ? '__callStatic' : '__call';
        return $this->lookupMethod($owner, $magicMethod) !== null;
    }

    private function isMagicPropertyAccess(RawAccessRecord $raw): bool
    {
        if ($raw->isMagic) {
            return true;
        }
        if ($raw->targetOwnerFqcn === null || $raw->targetName === null) {
            return false;
        }
        $owner = $this->byFqcn[$raw->targetOwnerFqcn] ?? null;
        if ($owner === null) {
            return false;
        }
        if ($this->lookupProperty($owner, $raw->targetName) !== null) {
            return false;
        }
        $magicMethod = $raw->kind === PhpAccessKind::PROPERTY_WRITE ? '__set' : '__get';
        return $this->lookupMethod($owner, $magicMethod) !== null;
    }

    /**
     * Heuristic: the visitor's `resolveInstanceReceiver()` always returns a
     * receiver expression starting with `$`, `new `, or `(` for instance
     * calls; `visitStaticCall()` passes the class-name expression (`Foo`,
     * `self`, `static`, `parent`, or a resolved FQCN — never starting with
     * those prefixes). So absence of those prefixes means static.
     */
    private function looksStatic(string $receiverExpression): bool
    {
        if ($receiverExpression === '') {
            return false;
        }
        if ($receiverExpression[0] === '$' || $receiverExpression[0] === '(') {
            return false;
        }
        if (str_starts_with($receiverExpression, 'new ')) {
            return false;
        }
        return true;
    }

    private function isImplementsEdge(PhpClassLike $origin, ?PhpClassLike $owner, string $targetFqcn): bool
    {
        // Class implementing interface, enum implementing interface.
        if ($origin instanceof PhpClass) {
            if ($origin->superclassName === $targetFqcn) {
                return false;
            }
            if (in_array($targetFqcn, $origin->interfaceNames, true)) {
                return true;
            }
            return $owner instanceof PhpInterface;
        }
        if ($origin instanceof PhpInterface) {
            return false; // interface extends interface
        }
        if ($origin instanceof PhpEnum) {
            return true;
        }
        return false;
    }

    private function bindReverseStructural(): void
    {
        /** @var array<string, list<PhpClass>> $subclasses */
        $subclasses = [];
        /** @var array<string, list<PhpClassLike>> $implementors */
        $implementors = [];
        /** @var array<string, list<PhpClassLike>> $users */
        $users = [];

        foreach ($this->byFqcn as $cls) {
            if ($cls instanceof PhpClass) {
                if ($cls->getSuperclass() !== null) {
                    $parentFqcn = $cls->getSuperclass()->getFullName();
                    $subclasses[$parentFqcn] ??= [];
                    $subclasses[$parentFqcn][] = $cls;
                }
                foreach ($cls->getInterfaces() as $iface) {
                    $implementors[$iface->getFullName()] ??= [];
                    $implementors[$iface->getFullName()][] = $cls;
                }
                foreach ($cls->getTraits() as $trait) {
                    $users[$trait->getFullName()] ??= [];
                    $users[$trait->getFullName()][] = $cls;
                }
            } elseif ($cls instanceof PhpInterface) {
                foreach ($cls->getExtendedInterfaces() as $iface) {
                    $implementors[$iface->getFullName()] ??= [];
                    $implementors[$iface->getFullName()][] = $cls;
                }
            } elseif ($cls instanceof PhpEnum) {
                foreach ($cls->getImplementedInterfaces() as $iface) {
                    $implementors[$iface->getFullName()] ??= [];
                    $implementors[$iface->getFullName()][] = $cls;
                }
            } elseif ($cls instanceof PhpTrait) {
                foreach ($cls->getUsedTraits() as $sub) {
                    $users[$sub->getFullName()] ??= [];
                    $users[$sub->getFullName()][] = $cls;
                }
            }
        }

        foreach ($this->byFqcn as $fqcn => $cls) {
            if ($cls instanceof PhpClass) {
                $cls->_bindSubclasses($subclasses[$fqcn] ?? []);
            } elseif ($cls instanceof PhpInterface) {
                $cls->_bindImplementors($implementors[$fqcn] ?? []);
            } elseif ($cls instanceof PhpTrait) {
                $cls->_bindUsers($users[$fqcn] ?? []);
            }
        }
    }
}
