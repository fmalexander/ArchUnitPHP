<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Base\HasDescription;
use ArchUnitPhp\Lang\Internal\Conditions\AndCondition;
use ArchUnitPhp\Lang\Internal\Conditions\OrCondition;

/**
 * Base class for all conditions a rule can apply to its inputs. Mirrors
 * `lang/ArchCondition.java`.
 *
 * Subclasses implement `check()` to inspect each input item and append events
 * to the supplied `ConditionEvents`. The lifecycle is:
 *
 *   $condition->init($items);
 *   foreach ($items as $item) { $condition->check($item, $events); }
 *   $condition->finish($events);
 *
 * `init()` and `finish()` default to no-ops. Conditions that aggregate facts
 * across all items (e.g., "the set of accessed classes only includes …")
 * collect during `check()` and emit a final verdict in `finish()`.
 *
 * @template T
 */
abstract class ArchCondition implements HasDescription
{
    private string $description;

    public function __construct(string $description)
    {
        $this->description = $description;
    }

    /**
     * @param iterable<T> $allObjectsToTest
     */
    public function init(iterable $allObjectsToTest): void
    {
    }

    /**
     * @param T $item
     */
    abstract public function check(mixed $item, ConditionEvents $events): void;

    public function finish(ConditionEvents $events): void
    {
    }

    /**
     * Whether this condition is meaningful when the input set is empty —
     * defaults to `false`, in which case `DefaultArchRule` treats an empty
     * input as the canonical "your that-clause filtered to nothing"
     * trip-wire. Conditions that intentionally evaluate against empty
     * inputs (e.g., `containNumberOfElements(equalTo(0))`) override this
     * to return `true`.
     */
    public function acceptsEmptyInput(): bool
    {
        return false;
    }

    /**
     * @param ArchCondition<T> $other
     * @return ArchCondition<T>
     */
    public function and(self $other): self
    {
        return new AndCondition($this, $other);
    }

    /**
     * @param ArchCondition<T> $other
     * @return ArchCondition<T>
     */
    public function or(self $other): self
    {
        return new OrCondition($this, $other);
    }

    /**
     * @return ArchCondition<T>
     */
    public function as(string $description, string|int|float ...$args): self
    {
        $clone = clone $this;
        $clone->description = $args === [] ? $description : sprintf($description, ...$args);
        return $clone;
    }

    #[\Override]
    final public function getDescription(): string
    {
        return $this->description;
    }
}
