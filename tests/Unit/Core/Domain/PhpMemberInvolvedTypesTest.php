<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpParameter;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Domain\Type\PhpUnionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpMethod::class)]
#[CoversClass(PhpProperty::class)]
#[CoversClass(PhpConstant::class)]
final class PhpMemberInvolvedTypesTest extends TestCase
{
    public function test_method_collects_param_return_and_throws_types(): void
    {
        $owner = $this->makeOwner();
        $param1 = new PhpParameter('input', new PhpClassType('App\\Request'), false, null, false, false, []);
        $param2 = new PhpParameter('count', PhpPrimitiveType::INT, true, '0', false, false, []);
        $method = new PhpMethod(
            'process',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param1, $param2],
            new PhpClassType('App\\Result'),
            [new PhpClassType('App\\BadRequest')],
        );

        self::assertSame(
            ['App\\Request', 'App\\Result', 'App\\BadRequest'],
            $method->getAllInvolvedRawTypes(),
        );
    }

    public function test_method_deduplicates_repeated_types(): void
    {
        $owner = $this->makeOwner();
        $param1 = new PhpParameter('a', new PhpClassType('App\\Foo'), false, null, false, false, []);
        $param2 = new PhpParameter('b', new PhpClassType('App\\Foo'), false, null, false, false, []);
        $method = new PhpMethod(
            'm',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param1, $param2],
            new PhpClassType('App\\Foo'),
        );

        self::assertSame(['App\\Foo'], $method->getAllInvolvedRawTypes());
    }

    public function test_method_unwraps_union_types(): void
    {
        $owner = $this->makeOwner();
        $unionType = new PhpUnionType([new PhpClassType('App\\Foo'), new PhpClassType('App\\Bar')]);
        $param = new PhpParameter('x', $unionType, false, null, false, false, []);
        $method = new PhpMethod(
            'm',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param],
            PhpPrimitiveType::VOID,
        );

        self::assertSame(['App\\Foo', 'App\\Bar'], $method->getAllInvolvedRawTypes());
    }

    public function test_method_with_only_primitive_types_yields_empty(): void
    {
        $owner = $this->makeOwner();
        $param = new PhpParameter('n', PhpPrimitiveType::INT, false, null, false, false, []);
        $method = new PhpMethod(
            'm',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            [$param],
            PhpPrimitiveType::STRING,
        );

        self::assertSame([], $method->getAllInvolvedRawTypes());
    }

    public function test_property_collects_its_type(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'name',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            new PhpClassType('App\\Name'),
            false,
            null,
            false,
        );

        self::assertSame(['App\\Name'], $prop->getAllInvolvedRawTypes());
    }

    public function test_constant_collects_its_type(): void
    {
        $owner = $this->makeOwner();
        $constant = new PhpConstant(
            'DEFAULT',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            new PhpClassType('App\\Defaults'),
            'App\\Defaults::SOMETHING',
        );

        self::assertSame(['App\\Defaults'], $constant->getAllInvolvedRawTypes());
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
