<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasType;
use ArchUnitPhp\Core\Domain\Type\PhpType;

final class PhpProperty extends PhpMember implements HasType
{
    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpHook> $hooks PHP 8.4 property hooks (`get` / `set`).
     * @param PhpVisibility $writeVisibility Asymmetric set-visibility (PHP 8.4); equal to read visibility if no `set` modifier.
     */
    public function __construct(
        string $name,
        PhpClassLike $owner,
        PhpVisibility $visibility,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        public readonly PhpType $type,
        public readonly bool $hasDefault,
        public readonly ?string $defaultLiteral,
        public readonly bool $isPromoted,
        public readonly array $hooks = [],
        public readonly PhpVisibility $writeVisibility = PhpVisibility::PUBLIC,
    ) {
        parent::__construct($name, $owner, $visibility, $modifiers, $attributes, $sourceCodeLocation);
    }

    #[\Override]
    public function getType(): PhpType
    {
        return $this->type;
    }

    public function isReadonly(): bool
    {
        return in_array(PhpModifier::READONLY, $this->modifiers, true);
    }

    public function isPromoted(): bool
    {
        return $this->isPromoted;
    }

    public function hasDefault(): bool
    {
        return $this->hasDefault;
    }

    public function getDefaultLiteral(): ?string
    {
        return $this->defaultLiteral;
    }

    /**
     * @return list<PhpHook>
     */
    public function getHooks(): array
    {
        return $this->hooks;
    }

    public function getReadHook(): ?PhpHook
    {
        foreach ($this->hooks as $hook) {
            if ($hook->kind === PhpHookKind::GET) {
                return $hook;
            }
        }
        return null;
    }

    public function getWriteHook(): ?PhpHook
    {
        foreach ($this->hooks as $hook) {
            if ($hook->kind === PhpHookKind::SET) {
                return $hook;
            }
        }
        return null;
    }

    /**
     * Read-side visibility — the more permissive side of asymmetric visibility.
     * Equal to `getVisibility()` (kept as a separate method for symmetry with `getWriteVisibility()`).
     */
    public function getReadVisibility(): PhpVisibility
    {
        return $this->visibility;
    }

    public function getWriteVisibility(): PhpVisibility
    {
        return $this->writeVisibility;
    }

    /**
     * @return list<\ArchUnitPhp\Core\Domain\Type\PhpType>
     */
    #[\Override]
    protected function collectInvolvedTypes(): array
    {
        return [$this->type];
    }

    #[\Override]
    protected function acceptsAccess(\ArchUnitPhp\Core\Domain\Access\PhpAccess $access): bool
    {
        return $access->getTarget() instanceof \ArchUnitPhp\Core\Domain\Access\Target\PhpPropertyTarget;
    }
}
