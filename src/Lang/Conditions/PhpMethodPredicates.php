<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpParameter;
use ArchUnitPhp\Core\Domain\Type\PhpType;

/**
 * Static factories for `DescribedPredicate<PhpMethod>`. PHP equivalent of
 * Java's `JavaMethod.Predicates` / `JavaCodeUnit.Predicates`. Methods inherit
 * the underlying type-erasure semantics from `PhpType::getErasure()` for
 * raw-type comparisons.
 */
final class PhpMethodPredicates
{
    private function __construct()
    {
    }

    // ------------------------------------------------------------ kind

    /**
     * @return DescribedPredicate<PhpMethod>
     */
    public static function isConstructor(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be a constructor',
            static fn (PhpMethod $m): bool => $m->isConstructor(),
        );
    }

    /**
     * @return DescribedPredicate<PhpMethod>
     */
    public static function isMagic(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be a magic method',
            static fn (PhpMethod $m): bool => $m->isMagic(),
        );
    }

    // ------------------------------------------------------------ return type

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpMethod>
     */
    public static function rawReturnType(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('have raw return type %s', $type->getDescription()),
                static function (PhpMethod $m) use ($type): bool {
                    $registry = $m->getOwner()->_getRegistry();
                    if ($registry === null) {
                        return false;
                    }
                    foreach ($m->getReturnType()->getErasure() as $fqcn) {
                        $resolved = $registry->tryGet(ltrim($fqcn, '\\'));
                        if ($resolved !== null && $type->test($resolved)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("have raw return type '%s'", $fqcn),
            static fn (PhpMethod $m): bool => self::typeContains($m->getReturnType(), $fqcn),
        );
    }

    // ------------------------------------------------------------ parameters

    /**
     * @param array<int,class-string|string>|DescribedPredicate<list<PhpType>> $parameterTypes
     * @return DescribedPredicate<PhpMethod>
     */
    public static function rawParameterTypes(array|DescribedPredicate $parameterTypes): DescribedPredicate
    {
        if ($parameterTypes instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('have raw parameter types %s', $parameterTypes->getDescription()),
                static fn (PhpMethod $m): bool => $parameterTypes->test($m->getParameterTypes()),
            );
        }
        /** @var list<string> $expected */
        $expected = array_values(array_map(
            static fn (string $t): string => ltrim($t, '\\'),
            $parameterTypes,
        ));
        $list = "['" . implode("', '", $expected) . "']";
        return DescribedPredicate::describe(
            sprintf('have raw parameter types %s', $list),
            static function (PhpMethod $m) use ($expected): bool {
                $actual = $m->getParameterTypes();
                if (count($actual) !== count($expected)) {
                    return false;
                }
                foreach ($expected as $i => $type) {
                    if (!self::typeContains($actual[$i], $type)) {
                        return false;
                    }
                }
                return true;
            },
        );
    }

    /**
     * @param DescribedPredicate<PhpParameter> $predicate
     * @return DescribedPredicate<PhpMethod>
     */
    public static function anyParameterThat(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('have any parameter that %s', $predicate->getDescription()),
            static function (PhpMethod $m) use ($predicate): bool {
                foreach ($m->getParameters() as $p) {
                    if ($predicate->test($p)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }

    /**
     * @param DescribedPredicate<PhpParameter> $predicate
     * @return DescribedPredicate<PhpMethod>
     */
    public static function allParameters(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('have all parameters %s', $predicate->getDescription()),
            static function (PhpMethod $m) use ($predicate): bool {
                $params = $m->getParameters();
                if ($params === []) {
                    return true;
                }
                foreach ($params as $p) {
                    if (!$predicate->test($p)) {
                        return false;
                    }
                }
                return true;
            },
        );
    }

    // ------------------------------------------------------------ throws

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpMethod>
     */
    public static function declaresThrowableOfType(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('declare throwable of type %s', $type->getDescription()),
                static function (PhpMethod $m) use ($type): bool {
                    $registry = $m->getOwner()->_getRegistry();
                    foreach ($m->getThrowsDeclarations() as $thrown) {
                        if ($registry === null) {
                            continue;
                        }
                        foreach ($thrown->getErasure() as $fqcn) {
                            $resolved = $registry->tryGet(ltrim($fqcn, '\\'));
                            if ($resolved !== null && $type->test($resolved)) {
                                return true;
                            }
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("declare throwable of type '%s'", $fqcn),
            static function (PhpMethod $m) use ($fqcn): bool {
                foreach ($m->getThrowsDeclarations() as $thrown) {
                    if (self::typeContains($thrown, $fqcn)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }

    /**
     * `true` iff the type's erasure contains the given FQCN.
     */
    private static function typeContains(PhpType $type, string $fqcn): bool
    {
        return in_array($fqcn, $type->getErasure(), true);
    }
}
