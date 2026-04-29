<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Concrete `ConditionEvent` carrying a single object, a description message,
 * and a violation flag. Mirrors `lang/SimpleConditionEvent.java`.
 *
 * Use the static factories `violated()` / `satisfied()` instead of the
 * constructor — the boolean ordering at call sites trips people up.
 */
final readonly class SimpleConditionEvent implements ConditionEvent
{
    /**
     * @param list<mixed> $correspondingObjects
     */
    private function __construct(
        public bool $violation,
        public string $message,
        public array $correspondingObjects,
    ) {
    }

    public static function violated(mixed $correspondingObject, string $message): self
    {
        return new self(true, $message, [$correspondingObject]);
    }

    public static function satisfied(mixed $correspondingObject, string $message): self
    {
        return new self(false, $message, [$correspondingObject]);
    }

    /**
     * @param list<mixed> $correspondingObjects
     */
    public static function violatedMany(array $correspondingObjects, string $message): self
    {
        return new self(true, $message, $correspondingObjects);
    }

    #[\Override]
    public function isViolation(): bool
    {
        return $this->violation;
    }

    #[\Override]
    public function invert(): ConditionEvent
    {
        return new self(!$this->violation, $this->message, $this->correspondingObjects);
    }

    #[\Override]
    public function getDescriptionLines(): array
    {
        return [$this->message];
    }

    #[\Override]
    public function getCorrespondingObjects(): array
    {
        return $this->correspondingObjects;
    }
}
