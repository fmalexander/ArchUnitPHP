<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

/**
 * Coarse discriminator for `PhpAccess` records: identifies the syntactic shape
 * of an access edge (method call vs property read vs `instanceof` check, etc.).
 *
 * Mirrors the matrix in `docs/strategy.md` and the access table in the Phase A
 * detailed plan.  Phase A Session 2 emits these on every `RawAccessRecord`
 * produced by `ReferenceExtractingVisitor`; Session 3 propagates them onto the
 * typed `PhpAccess` subclass instances.
 *
 * **Notes on shape vs target:**
 * - `INSTANTIATION` covers `new Foo(...)`. The target's owner is `Foo`; if a
 *   constructor is present the target name is `__construct`, otherwise null.
 * - `*_PROPERTY_*_WRITE` covers writes recognized by traversal (i.e. when the
 *   property fetch is the LHS of an `Expr\Assign`/`AssignOp`/`AssignRef`
 *   parent).  Anything ambiguous defaults to `*_READ`.
 * - `TYPE_REFERENCE_SIGNATURE` is for parameter / return / property types that
 *   appear directly in PHP source.  `TYPE_REFERENCE_DOCBLOCK` is for types
 *   discovered by the docblock parser (`@var`, `@param`, `@return`, `@throws`).
 *   Phase B's DSL can filter on the distinction.
 * - `INHERITANCE` covers both `extends` and `implements`; on the raw record
 *   stream we don't separate them — Session 3 will narrow into typed
 *   `PhpInheritance` access targets.
 * - `THROW` is emitted only when the throw expression's operand statically
 *   reveals the type — typically `throw new \Foo(...)`.  An untyped
 *   `throw $e` emits no THROW record (the upstream variable might already
 *   have produced a TYPE_REFERENCE elsewhere).
 */
enum PhpAccessKind: string
{
    case METHOD_CALL = 'METHOD_CALL';
    case METHOD_REFERENCE = 'METHOD_REFERENCE';
    case INSTANTIATION = 'INSTANTIATION';
    case PROPERTY_READ = 'PROPERTY_READ';
    case PROPERTY_WRITE = 'PROPERTY_WRITE';
    case STATIC_PROPERTY_READ = 'STATIC_PROPERTY_READ';
    case STATIC_PROPERTY_WRITE = 'STATIC_PROPERTY_WRITE';
    case CONSTANT_ACCESS = 'CONSTANT_ACCESS';
    case TYPE_REFERENCE_SIGNATURE = 'TYPE_REFERENCE_SIGNATURE';
    case TYPE_REFERENCE_DOCBLOCK = 'TYPE_REFERENCE_DOCBLOCK';
    case INSTANCEOF = 'INSTANCEOF';
    case ATTRIBUTE_USAGE = 'ATTRIBUTE_USAGE';
    case TRAIT_USE = 'TRAIT_USE';
    case INHERITANCE = 'INHERITANCE';
    case THROW = 'THROW';

    public function isStaticAccess(): bool
    {
        return match ($this) {
            self::STATIC_PROPERTY_READ,
            self::STATIC_PROPERTY_WRITE,
            self::CONSTANT_ACCESS => true,
            default => false,
        };
    }

    public function isWrite(): bool
    {
        return match ($this) {
            self::PROPERTY_WRITE,
            self::STATIC_PROPERTY_WRITE => true,
            default => false,
        };
    }

    public function targetsClassOnly(): bool
    {
        return match ($this) {
            self::TYPE_REFERENCE_SIGNATURE,
            self::TYPE_REFERENCE_DOCBLOCK,
            self::INSTANCEOF,
            self::ATTRIBUTE_USAGE,
            self::TRAIT_USE,
            self::INHERITANCE,
            self::THROW => true,
            default => false,
        };
    }
}
