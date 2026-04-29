<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\PhpAttributeUsage;
use ArchUnitPhp\Core\Domain\Access\PhpInheritance;
use ArchUnitPhp\Core\Domain\Access\PhpInstanceofCheck;
use ArchUnitPhp\Core\Domain\Access\PhpInstantiation;
use ArchUnitPhp\Core\Domain\Access\PhpMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpMethodReference;
use ArchUnitPhp\Core\Domain\Access\PhpPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpStaticMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpStaticPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpThrowExpression;
use ArchUnitPhp\Core\Domain\Access\PhpTraitUse;
use ArchUnitPhp\Core\Domain\Access\PhpTypeReference;
use ArchUnitPhp\Core\Domain\Access\Target\PhpClassTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpMethodTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpPropertyTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpUnresolvedTarget;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpMethodCall::class)]
#[CoversClass(PhpStaticMethodCall::class)]
#[CoversClass(PhpMethodReference::class)]
#[CoversClass(PhpInstantiation::class)]
#[CoversClass(PhpPropertyAccess::class)]
#[CoversClass(PhpStaticPropertyAccess::class)]
#[CoversClass(PhpInstanceofCheck::class)]
#[CoversClass(PhpAttributeUsage::class)]
#[CoversClass(PhpTraitUse::class)]
#[CoversClass(PhpInheritance::class)]
#[CoversClass(PhpThrowExpression::class)]
#[CoversClass(PhpTypeReference::class)]
final class PhpAccessTest extends TestCase
{
    public function test_method_call_exposes_origin_target_kind(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpMethodTarget('callee', null, 'External\\Bar', 'External\\Bar::callee()', null);

        $access = new PhpMethodCall($owner, $origin, $target, new SourceCodeLocation('/A.php', 12));

        self::assertSame($origin, $access->getOrigin());
        self::assertSame($owner, $access->getOriginOwner());
        self::assertSame($target, $access->getTarget());
        self::assertNull($access->getTargetOwner());
        self::assertSame(PhpAccessKind::METHOD_CALL, $access->getKind());
        self::assertSame('callee', $access->getName());
        self::assertSame(12, $access->getLineNumber());
        self::assertFalse($access->isMagic());
        self::assertFalse($access->isDeclaredInLambda());
        // External target (named class outside imports) is not "unresolved" —
        // unresolved is reserved for PhpUnresolvedTarget (dynamic / no static type).
        self::assertFalse($access->isUnresolved());
    }

    public function test_method_call_description_includes_origin_verb_target_and_location(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpMethodTarget('callee', null, 'External\\Bar', 'External\\Bar::callee()', null);
        $access = new PhpMethodCall($owner, $origin, $target, new SourceCodeLocation('/A.php', 12));

        self::assertStringContainsString('Method <App\\Foo::caller', $access->getDescription());
        self::assertStringContainsString('calls method', $access->getDescription());
        self::assertStringContainsString('<External\\Bar::callee()>', $access->getDescription());
        self::assertStringContainsString('(/A.php:12)', $access->getDescription());
    }

    public function test_static_method_call_uses_static_verb(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpMethodTarget('m', null, 'X\\Y', 'X\\Y::m()', null);
        $access = new PhpStaticMethodCall($owner, $origin, $target, new SourceCodeLocation('/A.php', 1));
        self::assertStringContainsString('calls static method', $access->getDescription());
    }

    public function test_method_reference_uses_reference_verb(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpMethodTarget('m', null, 'X\\Y', 'X\\Y::m()', null);
        $access = new PhpMethodReference($owner, $origin, $target, new SourceCodeLocation('/A.php', 1));
        self::assertSame(PhpAccessKind::METHOD_REFERENCE, $access->getKind());
        self::assertStringContainsString('references method', $access->getDescription());
    }

    public function test_property_access_distinguishes_read_and_write(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('p', null, 'X\\Y', 'X\\Y::$p', null);

        $read = new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_READ, new SourceCodeLocation('/A.php', 1));
        $write = new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_WRITE, new SourceCodeLocation('/A.php', 2));

        self::assertTrue($read->isRead());
        self::assertFalse($read->isWrite());
        self::assertTrue($write->isWrite());
        self::assertFalse($write->isRead());
        self::assertStringContainsString('gets', $read->getDescription());
        self::assertStringContainsString('sets', $write->getDescription());
    }

    public function test_property_access_rejects_invalid_kinds(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('p', null, 'X\\Y', 'X\\Y::$p', null);

        $this->expectException(\InvalidArgumentException::class);
        new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::METHOD_CALL, new SourceCodeLocation('/A.php', 1));
    }

    public function test_static_property_access_rejects_non_static_kinds(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('p', null, 'X\\Y', 'X\\Y::$p', null);

        $this->expectException(\InvalidArgumentException::class);
        new PhpStaticPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_READ, new SourceCodeLocation('/A.php', 1));
    }

    public function test_inheritance_distinguishes_extends_and_implements(): void
    {
        $owner = $this->makeOwner();
        $target = new PhpClassTarget(null, 'Other');

        $extends = new PhpInheritance($owner, $target, new SourceCodeLocation('/A.php', 1), isImplements: false);
        $implements = new PhpInheritance($owner, $target, new SourceCodeLocation('/A.php', 1), isImplements: true);

        self::assertTrue($extends->isExtends());
        self::assertTrue($implements->isImplements());
        self::assertNull($extends->getOrigin()); // Class-level edge.
        self::assertSame($owner, $extends->getOriginOwner());
        self::assertStringContainsString('extends', $extends->getDescription());
        self::assertStringContainsString('implements', $implements->getDescription());
    }

    public function test_class_level_access_description_uses_class_descriptor(): void
    {
        $owner = $this->makeOwner();
        $target = new PhpClassTarget(null, 'External\\Trait_');
        $access = new PhpTraitUse($owner, $target, new SourceCodeLocation('/A.php', 1));

        self::assertStringContainsString('Class <App\\Foo>', $access->getDescription());
        self::assertStringContainsString('uses trait', $access->getDescription());
    }

    public function test_type_reference_signature_vs_docblock(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpClassTarget(null, 'X\\Y');

        $sig = new PhpTypeReference($owner, $origin, $target, PhpAccessKind::TYPE_REFERENCE_SIGNATURE, new SourceCodeLocation('/A.php', 1));
        $doc = new PhpTypeReference($owner, $origin, $target, PhpAccessKind::TYPE_REFERENCE_DOCBLOCK, new SourceCodeLocation('/A.php', 1));

        self::assertTrue($sig->isFromSignature());
        self::assertTrue($doc->isFromDocblock());
        self::assertFalse($sig->isFromDocblock());
    }

    public function test_unresolved_target_is_propagated_to_access(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpUnresolvedTarget('m', '$x');

        $access = new PhpMethodCall($owner, $origin, $target, new SourceCodeLocation('/A.php', 1));
        self::assertTrue($access->isUnresolved());
    }

    public function test_class_level_access_origin_is_null(): void
    {
        // Inheritance, trait-use, class-level attributes are class-level edges:
        // getOrigin() must return null (no enclosing method) even though
        // getOriginOwner() returns the class.
        $owner = $this->makeOwner();

        $inherit = new PhpInheritance($owner, new PhpClassTarget(null, 'External\\Base'), new SourceCodeLocation('/A.php', 1), isImplements: false);
        $traitUse = new PhpTraitUse($owner, new PhpClassTarget(null, 'External\\T'), new SourceCodeLocation('/A.php', 2));
        $classAttr = new PhpAttributeUsage($owner, null, new PhpClassTarget(null, 'External\\Attr'), new SourceCodeLocation('/A.php', 3));

        self::assertNull($inherit->getOrigin());
        self::assertNull($traitUse->getOrigin());
        self::assertNull($classAttr->getOrigin());
        self::assertSame($owner, $inherit->getOriginOwner());
        self::assertSame($owner, $traitUse->getOriginOwner());
        self::assertSame($owner, $classAttr->getOriginOwner());
    }

    public function test_lambda_flag_propagates(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpMethodTarget('m', null, 'X\\Y', 'X\\Y::m()', null);
        $access = new PhpMethodCall($owner, $origin, $target, new SourceCodeLocation('/A.php', 1), declaredInLambda: true);
        self::assertTrue($access->isDeclaredInLambda());
    }

    private function makeOwner(): PhpClass
    {
        return new PhpClass(
            'App\\Foo',
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            null,
            null,
            [],
            [],
        );
    }

    private function makeMethod(PhpClass $owner, string $name): PhpMethod
    {
        return new PhpMethod(
            $name,
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 5),
            [],
            PhpPrimitiveType::VOID,
        );
    }
}
