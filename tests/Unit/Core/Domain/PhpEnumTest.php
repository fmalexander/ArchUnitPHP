<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClassKind;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpEnum::class)]
#[CoversClass(PhpEnumCase::class)]
final class PhpEnumTest extends TestCase
{
    public function test_pure_enum(): void
    {
        $enum = $this->makeEnum('App\\Color');

        self::assertSame(PhpClassKind::ENUM, $enum->getKind());
        self::assertFalse($enum->isBacked());
        self::assertNull($enum->getBackingType());
    }

    public function test_backed_enum(): void
    {
        $enum = $this->makeEnum('App\\Color', PhpPrimitiveType::STRING);

        self::assertTrue($enum->isBacked());
        self::assertSame(PhpPrimitiveType::STRING, $enum->getBackingType());
    }

    public function test_invalid_backing_type_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->makeEnum('App\\BadEnum', PhpPrimitiveType::FLOAT);
    }

    public function test_cases(): void
    {
        $enum = $this->makeEnum('App\\Color', PhpPrimitiveType::STRING);
        $red = new PhpEnumCase('RED', $enum, [], new SourceCodeLocation('/Color.php', 1), 'red');
        $green = new PhpEnumCase('GREEN', $enum, [], new SourceCodeLocation('/Color.php', 2), 'green');
        $enum->_bindMembers([$red, $green]);

        self::assertSame([$red, $green], $enum->getCases());
        self::assertSame($red, $enum->tryGetCase('RED'));
        self::assertNull($enum->tryGetCase('BLUE'));
        self::assertTrue($red->isBacked());
        self::assertSame('red', $red->getBackingValue());
    }

    public function test_pure_case_has_no_backing_value(): void
    {
        $enum = $this->makeEnum('App\\Animal');
        $cat = new PhpEnumCase('CAT', $enum, [], new SourceCodeLocation('/Animal.php', 1));

        self::assertFalse($cat->isBacked());
        self::assertNull($cat->getBackingValue());
    }

    public function test_implemented_interfaces(): void
    {
        $iface = new PhpInterface(
            'App\\Renderable',
            [],
            [],
            new SourceCodeLocation('/Renderable.php'),
            null,
            [],
        );

        $enum = new PhpEnum(
            'App\\Color',
            [],
            [],
            new SourceCodeLocation('/Color.php'),
            null,
            [$iface],
        );

        self::assertSame([$iface], $enum->getImplementedInterfaces());
    }

    private function makeEnum(string $fqcn, ?PhpPrimitiveType $backingType = null): PhpEnum
    {
        return new PhpEnum(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            [],
            $backingType,
        );
    }
}
