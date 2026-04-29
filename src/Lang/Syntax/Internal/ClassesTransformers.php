<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\AbstractClassesTransformer;
use ArchUnitPhp\Lang\ClassesTransformer;

/**
 * Built-in transformers used by `ArchRuleDefinition::classes()` and friends.
 * Each factory produces the appropriate transformer with the canonical Java
 * description string ("classes", "members", "methods", …).
 *
 * @internal
 */
final class ClassesTransformers
{
    private function __construct()
    {
    }

    /**
     * @return ClassesTransformer<PhpClassLike>
     */
    public static function classes(): ClassesTransformer
    {
        return new ClassesTransformerImpl();
    }

    /**
     * @return ClassesTransformer<PhpMember>
     */
    public static function members(): ClassesTransformer
    {
        return new MembersTransformerImpl();
    }

    /**
     * @return ClassesTransformer<PhpMethod>
     */
    public static function methods(): ClassesTransformer
    {
        return new MethodsTransformerImpl();
    }

    /**
     * @return ClassesTransformer<PhpProperty>
     */
    public static function fields(): ClassesTransformer
    {
        return new FieldsTransformerImpl();
    }

    /**
     * Code-units in PHP are just methods (no separate JavaCodeUnit hierarchy).
     * Re-uses the methods transformer with a description override.
     *
     * @return ClassesTransformer<PhpMethod>
     */
    public static function codeUnits(): ClassesTransformer
    {
        return (new MethodsTransformerImpl())->as('code units');
    }

    /**
     * Constructors filter — only methods named `__construct`.
     *
     * @return ClassesTransformer<PhpMethod>
     */
    public static function constructors(): ClassesTransformer
    {
        return new ConstructorsTransformerImpl();
    }
}

/**
 * @internal
 * @extends AbstractClassesTransformer<PhpClassLike>
 */
final class ClassesTransformerImpl extends AbstractClassesTransformer
{
    public function __construct()
    {
        parent::__construct('classes');
    }

    /**
     * @return iterable<PhpClassLike>
     */
    #[\Override]
    protected function doTransform(PhpClasses $classes): iterable
    {
        return $classes->asList();
    }
}

/**
 * @internal
 * @extends AbstractClassesTransformer<PhpMember>
 */
final class MembersTransformerImpl extends AbstractClassesTransformer
{
    public function __construct()
    {
        parent::__construct('members');
    }

    /**
     * @return iterable<PhpMember>
     */
    #[\Override]
    protected function doTransform(PhpClasses $classes): iterable
    {
        $members = [];
        foreach ($classes as $class) {
            foreach ($class->getMembers() as $member) {
                $members[] = $member;
            }
        }
        return $members;
    }
}

/**
 * @internal
 * @extends AbstractClassesTransformer<PhpMethod>
 */
final class MethodsTransformerImpl extends AbstractClassesTransformer
{
    public function __construct()
    {
        parent::__construct('methods');
    }

    /**
     * @return iterable<PhpMethod>
     */
    #[\Override]
    protected function doTransform(PhpClasses $classes): iterable
    {
        $methods = [];
        foreach ($classes as $class) {
            foreach ($class->getMethods() as $method) {
                $methods[] = $method;
            }
        }
        return $methods;
    }
}

/**
 * @internal
 * @extends AbstractClassesTransformer<PhpMethod>
 */
final class ConstructorsTransformerImpl extends AbstractClassesTransformer
{
    public function __construct()
    {
        parent::__construct('constructors');
    }

    /**
     * @return iterable<PhpMethod>
     */
    #[\Override]
    protected function doTransform(PhpClasses $classes): iterable
    {
        $constructors = [];
        foreach ($classes as $class) {
            foreach ($class->getMethods() as $method) {
                if ($method->isConstructor()) {
                    $constructors[] = $method;
                }
            }
        }
        return $constructors;
    }
}

/**
 * @internal
 * @extends AbstractClassesTransformer<PhpProperty>
 */
final class FieldsTransformerImpl extends AbstractClassesTransformer
{
    public function __construct()
    {
        parent::__construct('fields');
    }

    /**
     * @return iterable<PhpProperty>
     */
    #[\Override]
    protected function doTransform(PhpClasses $classes): iterable
    {
        $properties = [];
        foreach ($classes as $class) {
            foreach ($class->getProperties() as $property) {
                $properties[] = $property;
            }
        }
        return $properties;
    }
}
