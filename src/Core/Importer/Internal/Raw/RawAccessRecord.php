<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal\Raw;

use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * One untyped access edge captured by `ReferenceExtractingVisitor`.
 *
 * Phase A Session 2 produces a stream of these per imported file; Session 3's
 * `ClassGraphCreator` resolves them against the imported class set and turns
 * each into a typed `PhpAccess` subclass instance.  The fields below are the
 * minimum needed to do that resolution without a second AST traversal.
 *
 * Field semantics by kind:
 *
 * | Kind                       | originMember          | targetOwnerFqcn                       | targetName            |
 * |----------------------------|-----------------------|---------------------------------------|-----------------------|
 * | METHOD_CALL                | enclosing method      | declared/static-typed receiver or null| method name           |
 * | STATIC_PROPERTY_*          | enclosing method      | resolved class name                   | property name         |
 * | PROPERTY_READ/WRITE        | enclosing method      | declared/static-typed receiver or null| property name         |
 * | METHOD_REFERENCE           | enclosing method      | declared/static-typed receiver or null| method name           |
 * | INSTANTIATION              | enclosing method      | resolved class name                   | '__construct' or null |
 * | CONSTANT_ACCESS            | enclosing method      | resolved class name                   | constant name         |
 * | INSTANCEOF                 | enclosing method      | resolved class name                   | null                  |
 * | TYPE_REFERENCE_SIGNATURE   | enclosing method/null | resolved type                         | null                  |
 * | TYPE_REFERENCE_DOCBLOCK    | enclosing method/null | resolved type                         | null                  |
 * | ATTRIBUTE_USAGE            | enclosing method/null | attribute FQCN                        | null                  |
 * | TRAIT_USE                  | null                  | trait FQCN                            | null                  |
 * | INHERITANCE                | null                  | parent / interface FQCN               | null                  |
 * | THROW                      | enclosing method      | thrown class FQCN                     | null                  |
 *
 * `originMember` is `null` for class-level edges (inheritance, trait use,
 * attribute on the class itself, type references in property signatures,
 * type references in member-level docblocks not inside a method body).
 *
 * `targetOwnerFqcn === null` means the receiver could not be statically
 * resolved (untyped local, untyped parameter, dynamic dispatch, magic call
 * through an unknown receiver).  `receiverExpression` preserves the raw source
 * text so failure messages can quote the original code.
 *
 * `isMagic` flags accesses that statically resolve to a class declaring a
 * matching magic method (`__call`, `__callStatic`, `__get`, `__set`, etc.) and
 * therefore cannot resolve to a real declared member.  Session 3 emits a
 * `PhpAccess` with a null-resolving target whose `isMagic()` returns true.
 *
 * `isDynamic` flags accesses where the member name itself was not a literal
 * identifier (e.g., `$obj->{$name}`, `$obj->$name`, `call_user_func(...)`).
 * Session 3 emits a `PhpUnresolvedTarget`.
 *
 * `isDeclaredInLambda` is true when the access syntactically lives inside a
 * `Closure` or `ArrowFunction`.  The origin is still the *enclosing* method;
 * lambdas/arrow-fns are not their own code units.
 *
 * @internal
 */
final readonly class RawAccessRecord
{
    public function __construct(
        public PhpAccessKind $kind,
        public string $originFqcn,
        public ?string $originMember,
        public ?string $targetOwnerFqcn,
        public ?string $targetName,
        public ?string $receiverExpression,
        public bool $isMagic,
        public bool $isDynamic,
        public bool $isDeclaredInLambda,
        public SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    public function isUnresolved(): bool
    {
        return $this->targetOwnerFqcn === null;
    }
}
