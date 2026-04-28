<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Core\Domain\PhpAttribute;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use PhpParser\Node;
use PhpParser\PrettyPrinter\Standard;
use Roave\BetterReflection\Reflection\ReflectionAttribute;

/**
 * Converts better-reflection attributes to `PhpAttribute` value objects.
 * Argument values are captured as their *literal source form* via `pretty-print`,
 * not as evaluated runtime values (the importer does not autoload).
 *
 * @internal
 */
final class AttributeConverter
{
    private static ?Standard $printer = null;

    /**
     * @param list<ReflectionAttribute> $reflectionAttributes
     * @return list<PhpAttribute>
     */
    public static function convertAll(array $reflectionAttributes, string $filePath): array
    {
        $result = [];
        foreach ($reflectionAttributes as $attribute) {
            $result[] = self::convert($attribute, $filePath);
        }
        return $result;
    }

    public static function convert(ReflectionAttribute $attribute, string $filePath): PhpAttribute
    {
        $arguments = [];
        foreach ($attribute->getArgumentsExpressions() as $key => $expr) {
            /** @var Node\Expr $expr */
            $arguments[$key] = self::printer()->prettyPrintExpr($expr);
        }
        return new PhpAttribute(
            ltrim($attribute->getName(), '\\'),
            $arguments,
            new SourceCodeLocation($filePath, 0),
        );
    }

    private static function printer(): Standard
    {
        return self::$printer ??= new Standard();
    }
}
