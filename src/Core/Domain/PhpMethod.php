<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasParameterTypes;
use ArchUnitPhp\Core\Domain\Properties\HasReturnType;
use ArchUnitPhp\Core\Domain\Properties\HasThrowsClause;
use ArchUnitPhp\Core\Domain\Type\PhpType;

final class PhpMethod extends PhpMember implements HasReturnType, HasParameterTypes, HasThrowsClause
{
    public const CONSTRUCTOR_NAME = '__construct';

    /** @var list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> */
    private array $accessesFromSelf = [];

    private bool $accessesBound = false;

    /** @var list<string> */
    private const MAGIC_METHOD_NAMES = [
        '__construct',
        '__destruct',
        '__call',
        '__callStatic',
        '__get',
        '__set',
        '__isset',
        '__unset',
        '__sleep',
        '__wakeup',
        '__serialize',
        '__unserialize',
        '__toString',
        '__invoke',
        '__set_state',
        '__clone',
        '__debugInfo',
    ];

    /** @var list<PhpParameter> */
    public readonly array $parameters;

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpParameter> $parameters
     * @param list<PhpType> $throwsDeclarations Types from `@throws` docblocks; empty if none.
     */
    public function __construct(
        string $name,
        PhpClassLike $owner,
        PhpVisibility $visibility,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        array $parameters,
        public readonly PhpType $returnType,
        public readonly array $throwsDeclarations = [],
    ) {
        parent::__construct($name, $owner, $visibility, $modifiers, $attributes, $sourceCodeLocation);
        $rebuilt = [];
        foreach ($parameters as $i => $parameter) {
            $rebuilt[] = $parameter->withOwner($this, $i);
        }
        $this->parameters = $rebuilt;
    }

    public function isConstructor(): bool
    {
        return $this->name === self::CONSTRUCTOR_NAME;
    }

    public function isMagic(): bool
    {
        return in_array($this->name, self::MAGIC_METHOD_NAMES, true);
    }

    /**
     * @return list<PhpParameter>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    #[\Override]
    public function getReturnType(): PhpType
    {
        return $this->returnType;
    }

    #[\Override]
    public function getParameterTypes(): array
    {
        return array_map(static fn (PhpParameter $p): PhpType => $p->type, $this->parameters);
    }

    #[\Override]
    public function getThrowsDeclarations(): array
    {
        return $this->throwsDeclarations;
    }

    /**
     * Access edges that originate inside this method's body. Populated in
     * Phase A Session 3 by `ClassGraphCreator`; empty before that.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpAccess>
     */
    public function getAccessesFromSelf(): array
    {
        return $this->accessesFromSelf;
    }

    /**
     * Method calls (instance + static) and method references made from this
     * method's body — a filter over `getAccessesFromSelf()` for the call-site
     * subset most rules care about.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpAccess>
     */
    public function getCallsFromSelf(): array
    {
        return array_values(array_filter(
            $this->accessesFromSelf,
            static fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool =>
                $a instanceof \ArchUnitPhp\Core\Domain\Access\PhpMethodCall
                || $a instanceof \ArchUnitPhp\Core\Domain\Access\PhpStaticMethodCall
                || $a instanceof \ArchUnitPhp\Core\Domain\Access\PhpMethodReference
                || $a instanceof \ArchUnitPhp\Core\Domain\Access\PhpInstantiation,
        ));
    }

    /**
     * `instanceof` checks inside this method's body.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpInstanceofCheck>
     */
    public function getInstanceofChecks(): array
    {
        return array_values(array_filter(
            $this->accessesFromSelf,
            static fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool =>
                $a instanceof \ArchUnitPhp\Core\Domain\Access\PhpInstanceofCheck,
        ));
    }

    /**
     * @internal
     * @param list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $accesses
     */
    public function _bindAccesses(array $accesses): void
    {
        if ($this->accessesBound) {
            throw new \LogicException(sprintf('Accesses already bound for %s::%s.', $this->owner->getFullName(), $this->name));
        }
        $this->accessesFromSelf = $accesses;
        $this->accessesBound = true;
    }

    /**
     * Method signature in the form `Owner\Class::name(Type1, Type2)`.
     */
    #[\Override]
    public function getFullName(): string
    {
        $params = implode(', ', array_map(
            static fn (PhpParameter $p): string => $p->type->getName(),
            $this->parameters,
        ));
        return $this->owner->getFullName() . '::' . $this->name . '(' . $params . ')';
    }

    /**
     * @return list<PhpType>
     */
    #[\Override]
    protected function collectInvolvedTypes(): array
    {
        $types = [];
        foreach ($this->parameters as $parameter) {
            $types[] = $parameter->type;
        }
        $types[] = $this->returnType;
        foreach ($this->throwsDeclarations as $thrown) {
            $types[] = $thrown;
        }
        return $types;
    }

    #[\Override]
    protected function acceptsAccess(\ArchUnitPhp\Core\Domain\Access\PhpAccess $access): bool
    {
        return $access->getTarget() instanceof \ArchUnitPhp\Core\Domain\Access\Target\PhpMethodTarget;
    }
}
