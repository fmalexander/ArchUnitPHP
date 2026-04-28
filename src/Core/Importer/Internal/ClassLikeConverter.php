<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpParameter;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\Source;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use Roave\BetterReflection\Reflection\ReflectionClass;
use Roave\BetterReflection\Reflection\ReflectionClassConstant;
use Roave\BetterReflection\Reflection\ReflectionEnum;
use Roave\BetterReflection\Reflection\ReflectionEnumCase;
use Roave\BetterReflection\Reflection\ReflectionMethod;
use Roave\BetterReflection\Reflection\ReflectionParameter;
use Roave\BetterReflection\Reflection\ReflectionProperty;

/**
 * Converts a `ReflectionClass` (and its members) into a `PhpClassLike` and a
 * member list. Inheritance edges (`?PhpClass $superclass` etc.) are passed in
 * already-resolved form by the caller, which processes classes in topological
 * order; external parents not in the imported set are dropped.
 *
 * Members are constructed AFTER the owning class, then bound back via
 * `_bindMembers()` (Java's "complete" pattern).
 *
 * @internal
 */
final class ClassLikeConverter
{
    /**
     * @param ?PhpClass $superclass Already-converted superclass, or null if not in scope.
     * @param list<PhpInterface> $interfaces Already-converted interfaces, only those in scope.
     * @param list<PhpTrait> $traits Already-converted used traits, only those in scope.
     */
    public static function build(
        ReflectionClass $reflection,
        ?PhpClass $superclass,
        array $interfaces,
        array $traits,
    ): PhpClassLike {
        $fqcn = ltrim($reflection->getName(), '\\');
        $filePath = $reflection->getFileName() ?? '';
        $location = new SourceCodeLocation($filePath, $reflection->getStartLine());
        $source = $filePath !== '' ? new Source($filePath) : null;

        $classModifiers = self::extractClassModifiers($reflection);
        $classAttributes = AttributeConverter::convertAll($reflection->getAttributes(), $filePath);

        // Raw FQCNs (preserved even when the parent/interface/trait is outside the imported set).
        $superclassName = self::resolveSuperclassName($reflection);
        $interfaceNames = self::resolveImmediateInterfaceNames($reflection);
        $traitNames = self::resolveImmediateTraitNames($reflection);

        if ($reflection instanceof ReflectionEnum) {
            $backingType = null;
            if ($reflection->isBacked()) {
                $backingType = $reflection->getBackingType()->getName() === 'int'
                    ? PhpPrimitiveType::INT
                    : PhpPrimitiveType::STRING;
            }
            $classLike = new PhpEnum(
                $fqcn,
                $classModifiers,
                $classAttributes,
                $location,
                $source,
                $interfaces,
                $backingType,
                $interfaceNames,
            );
        } elseif ($reflection->isInterface()) {
            // For interfaces, "interfaces" is the extended-interfaces list.
            $classLike = new PhpInterface(
                $fqcn,
                $classModifiers,
                $classAttributes,
                $location,
                $source,
                $interfaces,
                $interfaceNames,
            );
        } elseif ($reflection->isTrait()) {
            // For traits, "traits" is the used-traits list.
            $classLike = new PhpTrait(
                $fqcn,
                $classModifiers,
                $classAttributes,
                $location,
                $source,
                $traits,
                $traitNames,
            );
        } else {
            $classLike = new PhpClass(
                $fqcn,
                $classModifiers,
                $classAttributes,
                $location,
                $source,
                $superclass,
                $interfaces,
                $traits,
                $superclassName,
                $interfaceNames,
                $traitNames,
            );
        }

        $members = self::buildMembers($reflection, $classLike, $filePath);
        $classLike->_bindMembers($members);

        return $classLike;
    }

    private static function resolveSuperclassName(ReflectionClass $reflection): ?string
    {
        $name = $reflection->getParentClassName();
        return $name !== null ? ltrim($name, '\\') : null;
    }

    /**
     * @return list<string>
     */
    private static function resolveImmediateInterfaceNames(ReflectionClass $reflection): array
    {
        $names = [];
        foreach (array_keys($reflection->getImmediateInterfaces()) as $name) {
            $names[] = ltrim($name, '\\');
        }
        return $names;
    }

    /**
     * @return list<string>
     */
    private static function resolveImmediateTraitNames(ReflectionClass $reflection): array
    {
        $names = [];
        foreach ($reflection->getTraitNames() as $name) {
            $names[] = ltrim($name, '\\');
        }
        return $names;
    }

    /**
     * @return list<PhpMember>
     */
    private static function buildMembers(ReflectionClass $reflection, PhpClassLike $owner, string $filePath): array
    {
        $members = [];

        foreach ($reflection->getImmediateMethods() as $method) {
            $members[] = self::buildMethod($method, $owner, $filePath);
        }
        foreach ($reflection->getImmediateProperties() as $property) {
            $members[] = self::buildProperty($property, $owner, $filePath);
        }
        foreach ($reflection->getImmediateConstants() as $constant) {
            $members[] = self::buildConstant($constant, $owner, $filePath);
        }
        if ($reflection instanceof ReflectionEnum && $owner instanceof PhpEnum) {
            foreach ($reflection->getCases() as $case) {
                $members[] = self::buildEnumCase($case, $owner, $filePath);
            }
        }
        return $members;
    }

    private static function buildMethod(ReflectionMethod $reflection, PhpClassLike $owner, string $filePath): PhpMethod
    {
        $parameters = [];
        foreach ($reflection->getParameters() as $param) {
            $parameters[] = self::buildParameter($param, $filePath);
        }
        return new PhpMethod(
            $reflection->getName(),
            $owner,
            self::visibilityOfMethod($reflection),
            self::extractMemberModifiers($reflection),
            AttributeConverter::convertAll($reflection->getAttributes(), $filePath),
            new SourceCodeLocation($filePath, self::safeStartLine($reflection)),
            $parameters,
            TypeConverter::convert($reflection->getReturnType()),
        );
    }

    private static function buildProperty(ReflectionProperty $reflection, PhpClassLike $owner, string $filePath): PhpProperty
    {
        $defaultLiteral = null;
        $hasDefault = $reflection->hasDefaultValue();
        if ($hasDefault) {
            $expr = $reflection->getDefaultValueExpression();
            if ($expr !== null) {
                $defaultLiteral = (new \PhpParser\PrettyPrinter\Standard())->prettyPrintExpr($expr);
            }
        }
        return new PhpProperty(
            $reflection->getName(),
            $owner,
            self::visibilityOfProperty($reflection),
            self::extractPropertyModifiers($reflection),
            AttributeConverter::convertAll($reflection->getAttributes(), $filePath),
            new SourceCodeLocation($filePath, self::safeStartLine($reflection)),
            TypeConverter::convert($reflection->getType()),
            $hasDefault,
            $defaultLiteral,
            $reflection->isPromoted(),
            [], // hooks — not exposed by better-reflection v6 in a portable way; Phase B+
            self::writeVisibilityOfProperty($reflection),
        );
    }

    private static function buildParameter(ReflectionParameter $reflection, string $filePath): PhpParameter
    {
        $defaultLiteral = null;
        $hasDefault = $reflection->isDefaultValueAvailable();
        if ($hasDefault) {
            $expr = $reflection->getDefaultValueExpression();
            if ($expr !== null) {
                $defaultLiteral = (new \PhpParser\PrettyPrinter\Standard())->prettyPrintExpr($expr);
            }
        }
        return new PhpParameter(
            $reflection->getName(),
            TypeConverter::convert($reflection->getType()),
            $hasDefault,
            $defaultLiteral,
            $reflection->isVariadic(),
            $reflection->isPassedByReference(),
            AttributeConverter::convertAll($reflection->getAttributes(), $filePath),
        );
    }

    private static function buildConstant(ReflectionClassConstant $reflection, PhpClassLike $owner, string $filePath): PhpConstant
    {
        $valueLiteral = (new \PhpParser\PrettyPrinter\Standard())->prettyPrintExpr($reflection->getValueExpression());
        return new PhpConstant(
            $reflection->getName(),
            $owner,
            self::visibilityOfConstant($reflection),
            self::extractConstantModifiers($reflection),
            AttributeConverter::convertAll($reflection->getAttributes(), $filePath),
            new SourceCodeLocation($filePath, self::safeStartLine($reflection)),
            TypeConverter::convert($reflection->getType()),
            $valueLiteral,
        );
    }

    private static function buildEnumCase(ReflectionEnumCase $reflection, PhpEnum $owner, string $filePath): PhpEnumCase
    {
        $backingValue = $owner->isBacked() ? $reflection->getValue() : null;
        return new PhpEnumCase(
            $reflection->getName(),
            $owner,
            AttributeConverter::convertAll($reflection->getAttributes(), $filePath),
            new SourceCodeLocation($filePath, self::safeStartLine($reflection)),
            $backingValue,
        );
    }

    /**
     * @return list<PhpModifier>
     */
    private static function extractClassModifiers(ReflectionClass $reflection): array
    {
        $modifiers = [];
        if ($reflection->isAbstract() && !$reflection->isInterface()) {
            $modifiers[] = PhpModifier::ABSTRACT;
        }
        if ($reflection->isFinal()) {
            $modifiers[] = PhpModifier::FINAL;
        }
        if ($reflection->isReadOnly()) {
            $modifiers[] = PhpModifier::READONLY;
        }
        return $modifiers;
    }

    /**
     * @return list<PhpModifier>
     */
    private static function extractMemberModifiers(ReflectionMethod $reflection): array
    {
        $modifiers = [];
        if ($reflection->isStatic()) {
            $modifiers[] = PhpModifier::STATIC;
        }
        if ($reflection->isAbstract()) {
            $modifiers[] = PhpModifier::ABSTRACT;
        }
        if ($reflection->isFinal()) {
            $modifiers[] = PhpModifier::FINAL;
        }
        return $modifiers;
    }

    /**
     * @return list<PhpModifier>
     */
    private static function extractPropertyModifiers(ReflectionProperty $reflection): array
    {
        $modifiers = [];
        if ($reflection->isStatic()) {
            $modifiers[] = PhpModifier::STATIC;
        }
        if ($reflection->isReadOnly()) {
            $modifiers[] = PhpModifier::READONLY;
        }
        if ($reflection->isFinal()) {
            $modifiers[] = PhpModifier::FINAL;
        }
        if ($reflection->isAbstract()) {
            $modifiers[] = PhpModifier::ABSTRACT;
        }
        return $modifiers;
    }

    /**
     * @return list<PhpModifier>
     */
    private static function extractConstantModifiers(ReflectionClassConstant $reflection): array
    {
        $modifiers = [];
        if ($reflection->isFinal()) {
            $modifiers[] = PhpModifier::FINAL;
        }
        return $modifiers;
    }

    private static function visibilityOfMethod(ReflectionMethod $reflection): PhpVisibility
    {
        if ($reflection->isPrivate()) {
            return PhpVisibility::PRIVATE;
        }
        if ($reflection->isProtected()) {
            return PhpVisibility::PROTECTED;
        }
        return PhpVisibility::PUBLIC;
    }

    private static function visibilityOfProperty(ReflectionProperty $reflection): PhpVisibility
    {
        if ($reflection->isPrivate()) {
            return PhpVisibility::PRIVATE;
        }
        if ($reflection->isProtected()) {
            return PhpVisibility::PROTECTED;
        }
        return PhpVisibility::PUBLIC;
    }

    private static function writeVisibilityOfProperty(ReflectionProperty $reflection): PhpVisibility
    {
        if ($reflection->isPrivateSet()) {
            return PhpVisibility::PRIVATE;
        }
        if ($reflection->isProtectedSet()) {
            return PhpVisibility::PROTECTED;
        }
        return self::visibilityOfProperty($reflection);
    }

    private static function visibilityOfConstant(ReflectionClassConstant $reflection): PhpVisibility
    {
        if ($reflection->isPrivate()) {
            return PhpVisibility::PRIVATE;
        }
        if ($reflection->isProtected()) {
            return PhpVisibility::PROTECTED;
        }
        return PhpVisibility::PUBLIC;
    }

    /**
     * Better-reflection throws `CodeLocationMissing` for some constructs
     * (abstract methods without bodies, constants with synthetic locations).
     * We treat missing locations as line 0 (class-level / unknown) per
     * `SourceCodeLocation`'s convention.
     */
    private static function safeStartLine(ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionClassConstant|ReflectionEnumCase $reflection): int
    {
        try {
            return $reflection->getStartLine();
        } catch (\Throwable) {
            return 0;
        }
    }
}
