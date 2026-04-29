<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Base\HasDescription;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpInheritance;
use ArchUnitPhp\Core\Domain\Access\PhpTraitUse;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;

/**
 * High-level class-to-class dependency. A `Dependency` is the rolled-up form
 * of one or more access edges, scoped at the class-like granularity.
 *
 * Mirrors `Dependency.java`. A dependency is never a self-reference: factories
 * return `null` when origin and target FQCNs are identical, or when the target
 * isn't a `PhpClassLike` available in the import.
 */
final readonly class Dependency implements HasDescription, HasSourceCodeLocation
{
    public function __construct(
        public PhpClassLike $originClass,
        public PhpClassLike $targetClass,
        public string $description,
        public SourceCodeLocation $sourceCodeLocation,
    ) {
        if ($originClass->getFullName() === $targetClass->getFullName()) {
            throw new \InvalidArgumentException(sprintf(
                'Self-dependency on %s; use `tryCreateFromAccess` which returns null in that case.',
                $originClass->getFullName(),
            ));
        }
    }

    public function getOriginClass(): PhpClassLike
    {
        return $this->originClass;
    }

    public function getTargetClass(): PhpClassLike
    {
        return $this->targetClass;
    }

    /**
     * Value equality: two `Dependency` instances are equal iff their origin
     * and target class FQCNs, source location, and description all match. The
     * `PhpClassLike` instances themselves are not compared by identity — two
     * dependencies referring to the same logical edge in two different imports
     * compare equal.
     */
    public function equals(self $other): bool
    {
        return $this->hashKey() === $other->hashKey();
    }

    /**
     * Stable string key suitable for hashing / set-deduplication / persistence.
     * Combines origin FQCN, target FQCN, file path, line, and description —
     * the same axes that distinguish two `Dependency` records in the import.
     *
     * Phase D's `freeze` rule will use this to write violation snapshots.
     */
    public function hashKey(): string
    {
        return sprintf(
            '%s -> %s @ %s:%d :: %s',
            $this->originClass->getFullName(),
            $this->targetClass->getFullName(),
            $this->sourceCodeLocation->filePath,
            $this->sourceCodeLocation->lineNumber,
            $this->description,
        );
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->description;
    }

    #[\Override]
    public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }

    /**
     * Build a `Dependency` from a `PhpAccess` whose target is in the imported
     * set. Returns `null` for self-references and for unresolved/external targets.
     */
    public static function tryCreateFromAccess(PhpAccess $access): ?self
    {
        $target = $access->getTargetOwner();
        $origin = $access->getOriginOwner();
        if ($target === null) {
            return null;
        }
        if ($origin->getFullName() === $target->getFullName()) {
            return null;
        }

        $verb = match (true) {
            $access instanceof PhpInheritance => $access->isImplements() ? 'implements' : 'extends',
            $access instanceof PhpTraitUse => 'uses trait',
            default => self::verbFor($access),
        };

        $originDescriptor = $access->getOrigin() !== null
            ? sprintf('Method <%s>', $access->getOrigin()->getFullName())
            : sprintf('%s <%s>', self::classDescriptor($origin), $origin->getFullName());

        $description = sprintf(
            '%s %s <%s> in %s',
            $originDescriptor,
            $verb,
            $access->getTarget()->getFullName(),
            $access->getSourceCodeLocation(),
        );

        return new self($origin, $target, $description, $access->getSourceCodeLocation());
    }

    /**
     * Build a `Dependency` for a member-level type reference (parameter,
     * return, property, constant, throws). Used by `ClassGraphCreator` to
     * surface signature-derived edges that aren't `PhpAccess` instances.
     */
    public static function tryCreateFromMemberType(
        PhpClassLike $origin,
        PhpClassLike $target,
        string $verb,
        string $memberFullName,
        SourceCodeLocation $sourceCodeLocation,
    ): ?self {
        if ($origin->getFullName() === $target->getFullName()) {
            return null;
        }
        $description = sprintf(
            'Member <%s> %s <%s> in %s',
            $memberFullName,
            $verb,
            $target->getFullName(),
            $sourceCodeLocation,
        );
        return new self($origin, $target, $description, $sourceCodeLocation);
    }

    private static function verbFor(PhpAccess $access): string
    {
        // descriptionVerb is protected on PhpAccess, but we can derive it from
        // the access's own getDescription() — that string starts with origin
        // and contains the verb. Cheaper: use the access kind directly.
        return match ($access->getKind()) {
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::METHOD_CALL => 'calls method',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::METHOD_REFERENCE => 'references method',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::INSTANTIATION => 'instantiates',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::PROPERTY_READ => 'gets',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::PROPERTY_WRITE => 'sets',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::STATIC_PROPERTY_READ => 'gets static',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::STATIC_PROPERTY_WRITE => 'sets static',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::CONSTANT_ACCESS => 'accesses constant',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::TYPE_REFERENCE_SIGNATURE => 'references type',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::TYPE_REFERENCE_DOCBLOCK => 'references type (docblock)',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::INSTANCEOF => 'checks instanceof',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::ATTRIBUTE_USAGE => 'is annotated with',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::THROW => 'throws',
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::TRAIT_USE,
            \ArchUnitPhp\Core\Domain\Access\PhpAccessKind::INHERITANCE => 'depends on',
        };
    }

    private static function classDescriptor(PhpClassLike $cls): string
    {
        return match (true) {
            $cls instanceof PhpInterface => 'Interface',
            $cls instanceof PhpTrait => 'Trait',
            $cls instanceof PhpEnum => 'Enum',
            default => 'Class',
        };
    }
}
