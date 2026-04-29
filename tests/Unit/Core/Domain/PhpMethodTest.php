<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpParameter;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpMethod::class)]
#[CoversClass(PhpParameter::class)]
final class PhpMethodTest extends TestCase
{
    public function test_constructor_detection(): void
    {
        $owner = $this->makeOwner();
        $ctor = new PhpMethod(
            '__construct',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );
        self::assertTrue($ctor->isConstructor());
        self::assertTrue($ctor->isMagic());
    }

    public function test_magic_method_detection(): void
    {
        $owner = $this->makeOwner();
        $magic = new PhpMethod(
            '__call',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::MIXED,
        );
        self::assertTrue($magic->isMagic());
        self::assertFalse($magic->isConstructor());
    }

    public function test_non_magic_method(): void
    {
        $owner = $this->makeOwner();
        $regular = new PhpMethod(
            'doSomething',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );
        self::assertFalse($regular->isMagic());
        self::assertFalse($regular->isConstructor());
    }

    public function test_visibility_helpers(): void
    {
        $owner = $this->makeOwner();
        $publicMethod = new PhpMethod('a', $owner, PhpVisibility::PUBLIC, [], [], new SourceCodeLocation('/F.php', 1), [], PhpPrimitiveType::VOID);
        $protectedMethod = new PhpMethod('b', $owner, PhpVisibility::PROTECTED, [], [], new SourceCodeLocation('/F.php', 1), [], PhpPrimitiveType::VOID);
        $privateMethod = new PhpMethod('c', $owner, PhpVisibility::PRIVATE, [], [], new SourceCodeLocation('/F.php', 1), [], PhpPrimitiveType::VOID);

        self::assertTrue($publicMethod->isPublic());
        self::assertTrue($protectedMethod->isProtected());
        self::assertTrue($privateMethod->isPrivate());
    }

    public function test_modifiers(): void
    {
        $owner = $this->makeOwner();
        $static = new PhpMethod(
            'helper',
            $owner,
            PhpVisibility::PUBLIC,
            [PhpModifier::STATIC, PhpModifier::FINAL],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );

        self::assertTrue($static->isStatic());
        self::assertTrue($static->isFinal());
        self::assertFalse($static->isAbstract());
    }

    public function test_parameters_and_signature(): void
    {
        $owner = $this->makeOwner();
        $param1 = new PhpParameter('input', PhpPrimitiveType::STRING, false, null, false, false, []);
        $param2 = new PhpParameter('count', PhpPrimitiveType::INT, true, '0', false, false, []);
        $method = new PhpMethod(
            'process',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param1, $param2],
            new PhpClassType('Result'),
        );

        // PhpMethod rebuilds parameters with owner+index set; identity is not
        // preserved across the constructor call. Compare names instead.
        $rebuilt = $method->getParameters();
        self::assertCount(2, $rebuilt);
        self::assertSame($param1->name, $rebuilt[0]->name);
        self::assertSame($param2->name, $rebuilt[1]->name);
        self::assertSame([PhpPrimitiveType::STRING, PhpPrimitiveType::INT], $method->getParameterTypes());
        self::assertSame('App\\Foo::process(string, int)', $method->getFullName());
    }

    public function test_parameters_carry_owner_and_index_back_pointer(): void
    {
        $owner = $this->makeOwner();
        $first = new PhpParameter('a', PhpPrimitiveType::INT, false, null, false, false, []);
        $second = new PhpParameter('b', PhpPrimitiveType::STRING, false, null, false, false, []);
        $method = new PhpMethod(
            'process',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$first, $second],
            PhpPrimitiveType::VOID,
        );

        $params = $method->getParameters();
        self::assertCount(2, $params);
        self::assertSame($method, $params[0]->getOwner());
        self::assertSame($method, $params[1]->getOwner());
        self::assertSame(0, $params[0]->getIndex());
        self::assertSame(1, $params[1]->getIndex());
    }

    public function test_parameter_owner_is_null_when_constructed_standalone(): void
    {
        $param = new PhpParameter('x', PhpPrimitiveType::INT, false, null, false, false, []);
        self::assertNull($param->getOwner());
        self::assertSame(0, $param->getIndex());
    }

    public function test_method_signature_string_form(): void
    {
        $owner = $this->makeOwner();
        $param = new PhpParameter('arg', new PhpClassType('App\\Service'), false, null, false, false, []);
        $method = new PhpMethod(
            'process',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param],
            new PhpClassType('App\\Result'),
        );

        // Java JavaCodeUnit#getFullName ↔ PHP equivalent: "Owner::method(P1)"
        self::assertSame('App\\Foo::process(\\App\\Service)', $method->getFullName());
    }

    public function test_throws_clause_collected(): void
    {
        $owner = $this->makeOwner();
        $exception = new PhpClassType('App\\MyException');
        $method = new PhpMethod(
            'risky',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::VOID,
            [$exception],
        );
        self::assertSame([$exception], $method->getThrowsDeclarations());
    }

    public function test_owner_back_pointer(): void
    {
        $owner = $this->makeOwner();
        $method = new PhpMethod(
            'doStuff',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );

        self::assertSame($owner, $method->getOwner());
    }

    private function makeOwner(): PhpClass
    {
        return new PhpClass(
            'App\\Foo',
            [],
            [],
            new SourceCodeLocation('/Foo.php'),
            null,
            null,
            [],
            [],
        );
    }
}
