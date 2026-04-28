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

        self::assertSame([$param1, $param2], $method->getParameters());
        self::assertSame([PhpPrimitiveType::STRING, PhpPrimitiveType::INT], $method->getParameterTypes());
        self::assertSame('App\\Foo::process(string, int)', $method->getFullName());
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
