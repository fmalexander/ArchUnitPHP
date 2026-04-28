<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpIntersectionType;
use ArchUnitPhp\Core\Domain\Type\PhpNullableType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Domain\Type\PhpSelfType;
use ArchUnitPhp\Core\Domain\Type\PhpType;
use ArchUnitPhp\Core\Domain\Type\PhpUnionType;
use Roave\BetterReflection\Reflection\ReflectionIntersectionType;
use Roave\BetterReflection\Reflection\ReflectionNamedType;
use Roave\BetterReflection\Reflection\ReflectionType;
use Roave\BetterReflection\Reflection\ReflectionUnionType;

/**
 * Converts better-reflection's reflection types into our domain `PhpType` tree.
 *
 * @internal
 */
final class TypeConverter
{
    public static function convert(?ReflectionType $type): PhpType
    {
        if ($type === null) {
            return PhpPrimitiveType::MIXED;
        }
        if ($type instanceof ReflectionUnionType) {
            $members = [];
            foreach ($type->getTypes() as $inner) {
                $members[] = self::convert($inner);
            }
            return new PhpUnionType($members);
        }
        if ($type instanceof ReflectionIntersectionType) {
            $members = [];
            foreach ($type->getTypes() as $inner) {
                $members[] = self::convert($inner);
            }
            return new PhpIntersectionType($members);
        }
        if ($type instanceof ReflectionNamedType) {
            return self::convertNamed($type);
        }
        return PhpPrimitiveType::MIXED;
    }

    private static function convertNamed(ReflectionNamedType $type): PhpType
    {
        $name = $type->getName();
        $base = self::resolveLeaf($name);
        if ($type->allowsNull() && !$base->isNullable() && $name !== 'mixed') {
            return new PhpNullableType($base);
        }
        return $base;
    }

    private static function resolveLeaf(string $name): PhpType
    {
        $primitive = self::tryPrimitive($name);
        if ($primitive !== null) {
            return $primitive;
        }
        $self = self::trySelf($name);
        if ($self !== null) {
            return $self;
        }
        return new PhpClassType(ltrim($name, '\\'));
    }

    private static function tryPrimitive(string $name): ?PhpPrimitiveType
    {
        return match ($name) {
            'int' => PhpPrimitiveType::INT,
            'float' => PhpPrimitiveType::FLOAT,
            'string' => PhpPrimitiveType::STRING,
            'bool' => PhpPrimitiveType::BOOL,
            'true' => PhpPrimitiveType::TRUE,
            'false' => PhpPrimitiveType::FALSE,
            'array' => PhpPrimitiveType::ARRAY,
            'object' => PhpPrimitiveType::OBJECT,
            'callable' => PhpPrimitiveType::CALLABLE,
            'iterable' => PhpPrimitiveType::ITERABLE,
            'null' => PhpPrimitiveType::NULL,
            'void' => PhpPrimitiveType::VOID,
            'never' => PhpPrimitiveType::NEVER,
            'mixed' => PhpPrimitiveType::MIXED,
            default => null,
        };
    }

    private static function trySelf(string $name): ?PhpSelfType
    {
        return match ($name) {
            'self' => PhpSelfType::SELF,
            'static' => PhpSelfType::STATIC_,
            'parent' => PhpSelfType::PARENT,
            default => null,
        };
    }
}
