<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * High-level class-to-class dependency. A `Dependency` is the rolled-up form
 * of one or more `Access` edges, scoped at the class-like granularity.
 *
 * Phase A only declares the value type; population happens in Session 3 by
 * `ClassGraphCreator`. The constructor and accessors will be extended then.
 */
final readonly class Dependency
{
    public function __construct(
        public PhpClassLike $origin,
        public PhpClassLike $target,
        public string $description,
        public SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    public function getOrigin(): PhpClassLike
    {
        return $this->origin;
    }

    public function getTarget(): PhpClassLike
    {
        return $this->target;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }
}
