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
        public readonly array $parameters,
        public readonly PhpType $returnType,
        public readonly array $throwsDeclarations = [],
    ) {
        parent::__construct($name, $owner, $visibility, $modifiers, $attributes, $sourceCodeLocation);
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
}
