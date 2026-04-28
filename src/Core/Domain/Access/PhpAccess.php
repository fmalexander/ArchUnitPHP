<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Base\HasDescription;
use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\Properties\HasName;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Abstract base for the access-edge graph: every method call, property access,
 * `new`, type reference, etc. between code units inside the imported set is
 * recorded as a `PhpAccess` instance.
 *
 * `getOrigin()` returns the enclosing `PhpMethod` for body-level edges and
 * `null` for class-level edges (`extends`/`implements`/`use SomeTrait;`/
 * class-level `#[Attribute]`/property type references). `getOriginOwner()`
 * always returns the enclosing class-like so the access can still be located
 * in the model.
 *
 * Class-level edges are modeled as `PhpAccess` instances here (unlike Java,
 * which keeps them out of `JavaAccess`) to give the DSL a single uniform
 * iteration surface in Phase B. `Dependency` collapses both shapes back into
 * class-to-class form regardless.
 */
abstract class PhpAccess implements HasName, HasDescription, HasSourceCodeLocation
{
    public function __construct(
        protected readonly PhpClassLike $originOwner,
        protected readonly ?PhpMethod $origin,
        protected readonly PhpAccessTarget $target,
        protected readonly PhpAccessKind $accessKind,
        protected readonly SourceCodeLocation $sourceCodeLocation,
        protected readonly bool $declaredInLambda = false,
        protected readonly bool $magic = false,
    ) {
    }

    #[\Override]
    final public function getName(): string
    {
        return $this->target->getName();
    }

    /**
     * The enclosing method, if the access is in a method body. `null` for
     * class-level edges (inheritance, trait use, class-level attribute, etc.).
     */
    final public function getOrigin(): ?PhpMethod
    {
        return $this->origin;
    }

    final public function getOriginOwner(): PhpClassLike
    {
        return $this->originOwner;
    }

    final public function getTarget(): PhpAccessTarget
    {
        return $this->target;
    }

    final public function getTargetOwner(): ?PhpClassLike
    {
        return $this->target->getOwner();
    }

    final public function getKind(): PhpAccessKind
    {
        return $this->accessKind;
    }

    final public function getLineNumber(): int
    {
        return $this->sourceCodeLocation->getLineNumber();
    }

    #[\Override]
    final public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }

    final public function isUnresolved(): bool
    {
        return $this->target->isUnresolved();
    }

    /**
     * `true` when the access statically resolves to a class declaring a
     * matching magic method (`__call`, `__callStatic`, `__get`, `__set`).
     * In that case `resolveMember()` returns `null` (no real declared member),
     * but the access edge is preserved.
     */
    final public function isMagic(): bool
    {
        return $this->magic;
    }

    final public function isDeclaredInLambda(): bool
    {
        return $this->declaredInLambda;
    }

    #[\Override]
    public function getDescription(): string
    {
        $originDescription = $this->origin !== null
            ? sprintf('Method <%s>', $this->origin->getFullName())
            : sprintf('%s <%s>', $this->originSelfDescriptor(), $this->originOwner->getFullName());

        return sprintf(
            '%s %s %s in %s',
            $originDescription,
            $this->descriptionVerb(),
            $this->target->getDescription(),
            $this->sourceCodeLocation,
        );
    }

    /**
     * Verb describing the access kind ("calls method", "gets", "extends", …).
     * Used in `getDescription()` failure messages.
     */
    abstract protected function descriptionVerb(): string;

    /**
     * Used when the access has no method origin (class-level edges) — the
     * description starts with the class kind ("Class", "Interface", "Trait",
     * "Enum") rather than "Method".
     */
    private function originSelfDescriptor(): string
    {
        return match (true) {
            $this->originOwner instanceof \ArchUnitPhp\Core\Domain\PhpInterface => 'Interface',
            $this->originOwner instanceof \ArchUnitPhp\Core\Domain\PhpTrait => 'Trait',
            $this->originOwner instanceof \ArchUnitPhp\Core\Domain\PhpEnum => 'Enum',
            default => 'Class',
        };
    }
}
