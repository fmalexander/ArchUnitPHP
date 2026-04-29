<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Conditions;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\PhpParameter;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Lang\Conditions\PhpMethodPredicates;
use PHPUnit\Framework\TestCase;

final class PhpMethodPredicatesTest extends TestCase
{
    public function test_is_constructor(): void
    {
        $ctor = $this->makeMethod('__construct');
        $other = $this->makeMethod('greet');
        self::assertTrue(PhpMethodPredicates::isConstructor()->test($ctor));
        self::assertFalse(PhpMethodPredicates::isConstructor()->test($other));
    }

    public function test_is_magic(): void
    {
        $magic = $this->makeMethod('__call');
        $other = $this->makeMethod('greet');
        self::assertTrue(PhpMethodPredicates::isMagic()->test($magic));
        self::assertFalse(PhpMethodPredicates::isMagic()->test($other));
    }

    public function test_raw_return_type_by_fqcn(): void
    {
        $method = $this->makeMethodWithReturn(new PhpClassType('App\\Greeter'));
        self::assertTrue(PhpMethodPredicates::rawReturnType('App\\Greeter')->test($method));
        self::assertFalse(PhpMethodPredicates::rawReturnType('App\\Other')->test($method));
    }

    public function test_raw_return_type_strips_leading_backslash(): void
    {
        $method = $this->makeMethodWithReturn(new PhpClassType('App\\Greeter'));
        self::assertTrue(PhpMethodPredicates::rawReturnType('\\App\\Greeter')->test($method));
    }

    public function test_raw_parameter_types_exact_match(): void
    {
        $method = $this->makeMethodWithParams([
            ['name' => 'a', 'type' => new PhpClassType('App\\Foo')],
            ['name' => 'b', 'type' => new PhpClassType('App\\Bar')],
        ]);
        self::assertTrue(PhpMethodPredicates::rawParameterTypes(['App\\Foo', 'App\\Bar'])->test($method));
        self::assertFalse(PhpMethodPredicates::rawParameterTypes(['App\\Other', 'App\\Bar'])->test($method));
    }

    public function test_raw_parameter_types_arity_mismatch(): void
    {
        $method = $this->makeMethodWithParams([
            ['name' => 'a', 'type' => new PhpClassType('App\\Foo')],
        ]);
        self::assertFalse(PhpMethodPredicates::rawParameterTypes(['App\\Foo', 'App\\Bar'])->test($method));
    }

    /**
     * @param list<array{name: string, type: \ArchUnitPhp\Core\Domain\Type\PhpType}> $params
     */
    private function makeMethodWithParams(array $params): PhpMethod
    {
        $owner = $this->makeOwner();
        /** @var list<PhpParameter> $parameters */
        $parameters = [];
        foreach ($params as $i => $p) {
            $parameters[] = new PhpParameter(
                $p['name'],
                $p['type'],
                hasDefault: false,
                defaultLiteral: null,
                isVariadic: false,
                isPassedByReference: false,
                attributes: [],
            );
        }
        return new PhpMethod(
            'm',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/tmp/Bar.php', 1),
            $parameters,
            PhpPrimitiveType::VOID,
            [],
        );
    }

    private function makeMethodWithReturn(\ArchUnitPhp\Core\Domain\Type\PhpType $returnType): PhpMethod
    {
        $owner = $this->makeOwner();
        return new PhpMethod(
            'm',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/tmp/Bar.php', 1),
            [],
            $returnType,
            [],
        );
    }

    private function makeMethod(string $name): PhpMethod
    {
        $owner = $this->makeOwner();
        return new PhpMethod(
            $name,
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/tmp/Bar.php', 1),
            [],
            PhpPrimitiveType::VOID,
            [],
        );
    }

    private function makeOwner(): PhpClass
    {
        return new PhpClass(
            'Foo\\Bar',
            [],
            [],
            new SourceCodeLocation('/tmp/Bar.php'),
            null,
            null,
            [],
            [],
        );
    }
}
