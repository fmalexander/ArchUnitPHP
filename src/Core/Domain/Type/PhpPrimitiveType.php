<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * Built-in PHP scalar/special types. Includes `null`, `void`, `never`, `mixed`,
 * `iterable`, `callable` — anything that is not a class reference, not a self/static/parent,
 * and not a composite (union/intersection/nullable).
 */
enum PhpPrimitiveType: string implements PhpType
{
    case INT = 'int';
    case FLOAT = 'float';
    case STRING = 'string';
    case BOOL = 'bool';
    case TRUE = 'true';
    case FALSE = 'false';
    case ARRAY = 'array';
    case OBJECT = 'object';
    case CALLABLE = 'callable';
    case ITERABLE = 'iterable';
    case NULL = 'null';
    case VOID = 'void';
    case NEVER = 'never';
    case MIXED = 'mixed';

    #[\Override]
    public function getName(): string
    {
        return $this->value;
    }

    #[\Override]
    public function getErasure(): array
    {
        return [];
    }

    #[\Override]
    public function getAllInvolvedRawTypes(): array
    {
        return [];
    }

    #[\Override]
    public function isNullable(): bool
    {
        return $this === self::NULL || $this === self::MIXED;
    }
}
