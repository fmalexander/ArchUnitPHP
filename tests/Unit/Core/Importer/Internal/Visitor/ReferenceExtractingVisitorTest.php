<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Importer\Internal\Visitor;

use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord;
use ArchUnitPhp\Core\Importer\Internal\Raw\RawClassFile;
use ArchUnitPhp\Core\Importer\Internal\Visitor\DocblockTypeExtractor;
use ArchUnitPhp\Core\Importer\Internal\Visitor\ReferenceExtractingVisitor;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReferenceExtractingVisitor::class)]
#[CoversClass(DocblockTypeExtractor::class)]
final class ReferenceExtractingVisitorTest extends TestCase
{
    /**
     * Parse the given PHP source and return one `RawClassFile` per declared
     * class-like FQCN.
     *
     * @return list<RawClassFile>
     */
    private function visit(string $source, bool $ignoresDocblockTypes = false): array
    {
        $parser = (new ParserFactory())->createForHostVersion();
        $stmts = $parser->parse($source);
        self::assertNotNull($stmts, 'parse failure');

        $nameResolver = new NameResolver(null, ['preserveOriginalNames' => true]);
        $visitor = new ReferenceExtractingVisitor(
            $nameResolver->getNameContext(),
            new DocblockTypeExtractor(),
            'in-memory.php',
            $ignoresDocblockTypes,
        );

        $traverser = new NodeTraverser($nameResolver, $visitor);
        $traverser->traverse($stmts);

        return $visitor->getResults();
    }

    /**
     * Find the records for a single declared FQCN.
     *
     * @param list<RawClassFile> $results
     * @return list<RawAccessRecord>
     */
    private function recordsOf(array $results, string $fqcn): array
    {
        foreach ($results as $file) {
            if ($file->classFqcn === $fqcn) {
                return $file->accessRecords;
            }
        }
        self::fail(sprintf(
            'no class-like %s in results; got: [%s]',
            $fqcn,
            implode(', ', array_map(static fn (RawClassFile $f): string => $f->classFqcn, $results)),
        ));
    }

    /**
     * @param list<RawAccessRecord> $records
     * @return list<RawAccessRecord>
     */
    private function withKind(array $records, PhpAccessKind $kind): array
    {
        return array_values(array_filter(
            $records,
            static fn (RawAccessRecord $r): bool => $r->kind === $kind,
        ));
    }

    // ------------------------------------------------------------ class-level edges

    public function test_extends_and_implements_emit_inheritance_records(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Base;
        use App\Other\Iface;
        class Foo extends Base implements Iface {}
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $inheritance = $this->withKind($records, PhpAccessKind::INHERITANCE);

        self::assertCount(2, $inheritance);
        self::assertSame('App\\Other\\Base', $inheritance[0]->targetOwnerFqcn);
        self::assertSame('App\\Foo', $inheritance[0]->originFqcn);
        self::assertSame('App\\Other\\Iface', $inheritance[1]->targetOwnerFqcn);
    }

    public function test_interface_extends_emits_inheritance(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Base\Parent1;
        use App\Base\Parent2;
        interface Sub extends Parent1, Parent2 {}
        PHP;

        $inheritance = $this->withKind($this->recordsOf($this->visit($source), 'App\\Sub'), PhpAccessKind::INHERITANCE);
        $names = array_map(static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn, $inheritance);
        self::assertSame(['App\\Base\\Parent1', 'App\\Base\\Parent2'], $names);
    }

    public function test_enum_implements_emits_inheritance(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\HasLabel;
        enum Status: string implements HasLabel {
            case A = 'a';
        }
        PHP;

        $inheritance = $this->withKind($this->recordsOf($this->visit($source), 'App\\Status'), PhpAccessKind::INHERITANCE);
        self::assertCount(1, $inheritance);
        self::assertSame('App\\HasLabel', $inheritance[0]->targetOwnerFqcn);
    }

    public function test_trait_use_emits_trait_use(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Polite;
        class Greeter { use Polite; }
        PHP;

        $traitUse = $this->withKind($this->recordsOf($this->visit($source), 'App\\Greeter'), PhpAccessKind::TRAIT_USE);
        self::assertCount(1, $traitUse);
        self::assertSame('App\\Polite', $traitUse[0]->targetOwnerFqcn);
        self::assertNull($traitUse[0]->originMember);
    }

    public function test_trait_use_with_alias_still_emits_trait_use_record(): void
    {
        // PHP `use T { foo as bar; }` adapts the imported method but doesn't
        // change the underlying trait-use edge. Phase A captures the edge;
        // resolution semantics (which name resolves to which method) are
        // deferred to Phase B/D.
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Polite;
        class Greeter {
            use Polite {
                greet as politeGreet;
            }
        }
        PHP;

        $traitUse = $this->withKind($this->recordsOf($this->visit($source), 'App\\Greeter'), PhpAccessKind::TRAIT_USE);
        self::assertCount(1, $traitUse);
        self::assertSame('App\\Polite', $traitUse[0]->targetOwnerFqcn);
    }

    public function test_trait_use_with_insteadof_emits_record_for_each_trait(): void
    {
        // `use T1, T2 { T1::foo insteadof T2; }` records *both* traits as used.
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Polite;
        use App\Rude;
        class Greeter {
            use Polite, Rude {
                Polite::greet insteadof Rude;
                Rude::greet as rudeGreet;
            }
        }
        PHP;

        $traitUse = $this->withKind($this->recordsOf($this->visit($source), 'App\\Greeter'), PhpAccessKind::TRAIT_USE);
        $targets = array_map(static fn ($r) => $r->targetOwnerFqcn, $traitUse);
        self::assertContains('App\\Polite', $targets);
        self::assertContains('App\\Rude', $targets);
        self::assertCount(2, $traitUse);
    }

    public function test_trait_using_another_trait_emits_trait_use_in_consumer_trait(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Polite;
        trait FormalGreeter {
            use Polite;
        }
        PHP;

        $traitUse = $this->withKind($this->recordsOf($this->visit($source), 'App\\FormalGreeter'), PhpAccessKind::TRAIT_USE);
        self::assertCount(1, $traitUse);
        self::assertSame('App\\Polite', $traitUse[0]->targetOwnerFqcn);
    }

    public function test_class_attribute_emits_attribute_usage(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Audited;
        #[Audited]
        class Foo {}
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $attrs = $this->withKind($records, PhpAccessKind::ATTRIBUTE_USAGE);
        self::assertCount(1, $attrs);
        self::assertSame('App\\Audited', $attrs[0]->targetOwnerFqcn);
        self::assertNull($attrs[0]->originMember);
    }

    public function test_method_attribute_emits_attribute_usage_with_method_origin(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Cached;
        class Foo {
            #[Cached]
            public function bar(): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $attrs = $this->withKind($records, PhpAccessKind::ATTRIBUTE_USAGE);
        self::assertCount(1, $attrs);
        self::assertSame('App\\Cached', $attrs[0]->targetOwnerFqcn);
        self::assertSame('bar', $attrs[0]->originMember);
    }

    // ------------------------------------------------------------ method calls / receiver resolution

    public function test_method_call_on_this_resolves_to_enclosing_class(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function caller(): void { $this->callee(); }
            public function callee(): void {}
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        self::assertCount(1, $calls);
        self::assertSame('App\\Foo', $calls[0]->targetOwnerFqcn);
        self::assertSame('callee', $calls[0]->targetName);
        self::assertSame('caller', $calls[0]->originMember);
        self::assertSame('App\\Foo', $calls[0]->originFqcn);
        self::assertFalse($calls[0]->isUnresolved());
    }

    public function test_method_call_on_typed_param_resolves_to_param_type(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bar;
        class Foo {
            public function caller(Bar $bar): void { $bar->m(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        self::assertCount(1, $calls);
        self::assertSame('App\\Other\\Bar', $calls[0]->targetOwnerFqcn);
        self::assertSame('m', $calls[0]->targetName);
    }

    public function test_method_call_on_docblock_typed_local(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bar;
        class Foo {
            public function caller(): void {
                /** @var Bar $b */
                $b = make_bar();
                $b->m();
            }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $resolved = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'm');
        self::assertCount(1, $resolved);
        self::assertSame('App\\Other\\Bar', array_values($resolved)[0]->targetOwnerFqcn);
    }

    public function test_method_call_on_untyped_variable_is_unresolved(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function caller(): void {
                $thing = make_something();
                $thing->m();
            }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'm');
        self::assertCount(1, $matching);
        $call = array_values($matching)[0];
        self::assertNull($call->targetOwnerFqcn);
        self::assertTrue($call->isUnresolved());
        self::assertSame('$thing', $call->receiverExpression);
    }

    public function test_method_call_on_this_property_resolves_to_property_type(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            private Service $svc;
            public function caller(): void { $this->svc->run(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'run');
        self::assertCount(1, $matching);
        self::assertSame('App\\Service', array_values($matching)[0]->targetOwnerFqcn);
    }

    public function test_method_call_on_promoted_constructor_property(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            public function __construct(private readonly Service $svc) {}
            public function caller(): void { $this->svc->run(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'run');
        self::assertCount(1, $matching);
        self::assertSame('App\\Service', array_values($matching)[0]->targetOwnerFqcn);
    }

    public function test_self_static_parent_static_calls(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Base;
        class Foo extends Base {
            public function f(): void {
                self::a();
                static::b();
                parent::c();
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        $byName = [];
        foreach ($calls as $c) {
            $byName[$c->targetName ?? ''] = $c;
        }

        self::assertSame('App\\Foo', $byName['a']->targetOwnerFqcn);
        self::assertSame('App\\Foo', $byName['b']->targetOwnerFqcn);
        self::assertSame('App\\Base', $byName['c']->targetOwnerFqcn);
    }

    public function test_static_call_on_named_class(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Helper;
        class Foo {
            public function f(): void { Helper::doIt(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'doIt');
        self::assertCount(1, $matching);
        self::assertSame('App\\Other\\Helper', array_values($matching)[0]->targetOwnerFqcn);
    }

    public function test_method_call_on_inline_new_resolves(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bar;
        class Foo {
            public function f(): void { (new Bar())->m(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'm');
        self::assertCount(1, $matching);
        self::assertSame('App\\Other\\Bar', array_values($matching)[0]->targetOwnerFqcn);
    }

    public function test_first_class_callable_emits_method_reference(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(): void { $f = $this->bar(...); }
            public function bar(): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $refs = $this->withKind($records, PhpAccessKind::METHOD_REFERENCE);
        self::assertCount(1, $refs);
        self::assertSame('bar', $refs[0]->targetName);
        self::assertSame('App\\Foo', $refs[0]->targetOwnerFqcn);
    }

    public function test_dynamic_method_name_is_dynamic(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(string $name): void { $this->{$name}(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        self::assertCount(1, $calls);
        self::assertNull($calls[0]->targetName);
        self::assertTrue($calls[0]->isDynamic);
    }

    // ------------------------------------------------------------ properties + constants

    public function test_property_read_vs_write(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            private Service $svc;
            public function f(): void {
                $x = $this->svc;
                $this->svc = $x;
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $reads = $this->withKind($records, PhpAccessKind::PROPERTY_READ);
        $writes = $this->withKind($records, PhpAccessKind::PROPERTY_WRITE);
        self::assertCount(1, $reads);
        self::assertCount(1, $writes);
        self::assertSame('svc', $reads[0]->targetName);
        self::assertSame('svc', $writes[0]->targetName);
    }

    public function test_property_write_through_array_dim_fetch_is_write(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Counter {
            /** @var array<int,int> */
            private array $buckets = [];
            public function inc(int $i): void {
                $this->buckets[$i] = ($this->buckets[$i] ?? 0) + 1;
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Counter');
        $writes = $this->withKind($records, PhpAccessKind::PROPERTY_WRITE);
        self::assertCount(1, $writes, 'expected exactly one PROPERTY_WRITE for $this->buckets[$i] = ...');
        self::assertSame('buckets', $writes[0]->targetName);
    }

    public function test_property_write_through_nested_array_dim_fetch_is_write(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Grid {
            /** @var array<int,array<int,int>> */
            private array $cells = [];
            public function set(int $r, int $c, int $v): void {
                $this->cells[$r][$c] = $v;
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Grid');
        $writes = $this->withKind($records, PhpAccessKind::PROPERTY_WRITE);
        self::assertCount(1, $writes);
        self::assertSame('cells', $writes[0]->targetName);
    }

    public function test_static_property_access(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Box;
        class Foo {
            public function f(): void {
                $x = Box::$instances;
                Box::$instances = 1;
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        self::assertCount(1, $this->withKind($records, PhpAccessKind::STATIC_PROPERTY_READ));
        self::assertCount(1, $this->withKind($records, PhpAccessKind::STATIC_PROPERTY_WRITE));
    }

    public function test_constant_access_and_class_class_constant(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Box;
        class Foo {
            public function f(): void {
                $a = Box::SIZE;
                $b = Box::class;
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $constants = $this->withKind($records, PhpAccessKind::CONSTANT_ACCESS);
        $typeRefs = array_values(array_filter(
            $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE),
            static fn (RawAccessRecord $r): bool => $r->targetOwnerFqcn === 'App\\Other\\Box',
        ));

        self::assertCount(1, $constants);
        self::assertSame('SIZE', $constants[0]->targetName);
        self::assertSame('App\\Other\\Box', $constants[0]->targetOwnerFqcn);
        self::assertGreaterThanOrEqual(1, count($typeRefs));
    }

    // ------------------------------------------------------------ instantiation / instanceof / throw

    public function test_new_emits_instantiation(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bar;
        class Foo { public function f(): void { new Bar(); } }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $news = $this->withKind($records, PhpAccessKind::INSTANTIATION);
        self::assertCount(1, $news);
        self::assertSame('App\\Other\\Bar', $news[0]->targetOwnerFqcn);
        self::assertSame('__construct', $news[0]->targetName);
    }

    public function test_instanceof_emits_record(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bar;
        class Foo {
            public function f(mixed $x): bool { return $x instanceof Bar; }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $checks = $this->withKind($records, PhpAccessKind::INSTANCEOF);
        self::assertCount(1, $checks);
        self::assertSame('App\\Other\\Bar', $checks[0]->targetOwnerFqcn);
    }

    public function test_throw_new_emits_throw_record(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Errors\Boom;
        class Foo {
            public function f(): void { throw new Boom('x'); }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $throws = $this->withKind($records, PhpAccessKind::THROW);
        self::assertCount(1, $throws);
        self::assertSame('App\\Errors\\Boom', $throws[0]->targetOwnerFqcn);
    }

    // ------------------------------------------------------------ type references

    public function test_param_and_return_type_emit_type_reference_signature(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\In;
        use App\Other\Out;
        class Foo {
            public function f(In $x): Out { return new Out(); }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $sigs = $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE);
        $owners = array_map(static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn, $sigs);
        self::assertContains('App\\Other\\In', $owners);
        self::assertContains('App\\Other\\Out', $owners);
    }

    public function test_intersection_type_in_property_signature_emits_distinct_records_per_member(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Iface\Countable;
        use App\Iface\Stringable;
        class Box {
            private Countable&Stringable $value;
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Box');
        $sigs = array_values(array_filter(
            $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE),
            static fn (RawAccessRecord $r): bool =>
                $r->targetOwnerFqcn === 'App\\Iface\\Countable' || $r->targetOwnerFqcn === 'App\\Iface\\Stringable',
        ));
        $owners = array_map(static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn, $sigs);
        self::assertContains('App\\Iface\\Countable', $owners);
        self::assertContains('App\\Iface\\Stringable', $owners);
    }

    public function test_intersection_type_in_method_param_emits_distinct_records_per_member(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Iface\Countable;
        use App\Iface\Stringable;
        class Box {
            public function f(Countable&Stringable $arg): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Box');
        $owners = array_map(
            static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn,
            $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE),
        );
        self::assertContains('App\\Iface\\Countable', $owners);
        self::assertContains('App\\Iface\\Stringable', $owners);
    }

    public function test_dnf_type_in_param_emits_distinct_records_per_arm(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Iface\Countable;
        use App\Iface\Stringable;
        use App\Iface\Iterator;
        class Box {
            public function f((Countable&Stringable)|(Iterator&Stringable) $arg): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Box');
        $owners = array_unique(array_map(
            static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn,
            $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE),
        ));
        self::assertContains('App\\Iface\\Countable', $owners);
        self::assertContains('App\\Iface\\Stringable', $owners);
        self::assertContains('App\\Iface\\Iterator', $owners);
    }

    public function test_property_signature_type_emits_type_reference_signature(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            private Service $svc;
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $sigs = $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_SIGNATURE);
        $owners = array_map(static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn, $sigs);
        self::assertContains('App\\Service', $owners);
    }

    public function test_docblock_param_emits_type_reference_docblock(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bag;
        class Foo {
            /** @param Bag $b */
            public function f($b): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $docRefs = $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_DOCBLOCK);
        $owners = array_map(static fn (RawAccessRecord $r): ?string => $r->targetOwnerFqcn, $docRefs);
        self::assertContains('App\\Other\\Bag', $owners);
    }

    public function test_ignore_docblock_types_suppresses_docblock_records(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Other\Bag;
        class Foo {
            /** @param Bag $b */
            public function f($b): void {
                /** @var Bag $local */
                $local = something();
                $local->m();
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source, ignoresDocblockTypes: true), 'App\\Foo');
        self::assertSame([], $this->withKind($records, PhpAccessKind::TYPE_REFERENCE_DOCBLOCK));
        // The method call should be unresolved because @var was ignored.
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'm');
        self::assertCount(1, $matching);
        self::assertNull(array_values($matching)[0]->targetOwnerFqcn);
    }

    // ------------------------------------------------------------ lambda depth / closure scope

    public function test_method_call_inside_arrow_function_is_flagged_in_lambda(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(): void {
                $g = fn() => $this->bar();
                $g();
            }
            public function bar(): void {}
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $bar = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'bar');
        self::assertCount(1, $bar);
        self::assertTrue(array_values($bar)[0]->isDeclaredInLambda);
    }

    public function test_closure_typed_param_overrides_outer_scope(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Outer;
        use App\Inner;
        class Foo {
            public function f(): void {
                $g = function (Inner $x): void { $x->m(); };
                $g(new Inner());
            }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $m = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'm');
        self::assertCount(1, $m);
        self::assertSame('App\\Inner', array_values($m)[0]->targetOwnerFqcn);
        self::assertTrue(array_values($m)[0]->isDeclaredInLambda);
    }

    public function test_top_level_method_call_is_not_in_lambda(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(): void { $this->bar(); }
            public function bar(): void {}
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        self::assertCount(1, $calls);
        self::assertFalse($calls[0]->isDeclaredInLambda);
    }

    // ------------------------------------------------------------ magic methods

    public function test_magic_method_declarations_traverse_without_error(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function __call(string $name, array $args): mixed { return $this->log($name); }
            public function __get(string $name): mixed { return null; }
            private function log(string $name): mixed { return $name; }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        $log = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'log');
        self::assertCount(1, $log);
        self::assertSame('App\\Foo', array_values($log)[0]->targetOwnerFqcn);
    }

    // ------------------------------------------------------------ multiple class-likes per file

    public function test_multiple_classes_in_one_file_each_get_their_own_record_stream(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\X;
        class A { public function f(X $x): void { $x->m(); } }
        class B { public function g(X $x): void { $x->n(); } }
        PHP;

        $results = $this->visit($source);
        $aCalls = $this->withKind($this->recordsOf($results, 'App\\A'), PhpAccessKind::METHOD_CALL);
        $bCalls = $this->withKind($this->recordsOf($results, 'App\\B'), PhpAccessKind::METHOD_CALL);

        self::assertCount(1, $aCalls);
        self::assertSame('m', $aCalls[0]->targetName);
        self::assertCount(1, $bCalls);
        self::assertSame('n', $bCalls[0]->targetName);
    }

    // ------------------------------------------------------------ negative cases (no record emitted)

    public function test_throw_existing_instance_emits_no_throw_record(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(\Throwable $e): void { throw $e; }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        self::assertSame([], $this->withKind($records, PhpAccessKind::THROW));
    }

    public function test_instanceof_on_dynamic_class_emits_no_record(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(mixed $x, string $cls): bool { return $x instanceof $cls; }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        self::assertSame([], $this->withKind($records, PhpAccessKind::INSTANCEOF));
    }

    public function test_dynamic_property_name_is_marked_dynamic(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(string $name): mixed { return $this->{$name}; }
        }
        PHP;

        $reads = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::PROPERTY_READ);
        self::assertCount(1, $reads);
        self::assertNull($reads[0]->targetName);
        self::assertTrue($reads[0]->isDynamic);
    }

    public function test_nullsafe_method_call_emits_method_call_record(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            public function f(?Service $s): void { $s?->run(); }
        }
        PHP;

        $calls = $this->withKind($this->recordsOf($this->visit($source), 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        $matching = array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'run');
        self::assertCount(1, $matching);
        self::assertSame('App\\Service', array_values($matching)[0]->targetOwnerFqcn);
    }

    // ------------------------------------------------------------ anonymous classes

    public function test_anonymous_class_inside_method_gets_its_own_scope(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Logger;
        class Foo {
            public function f(): object {
                return new class(new Logger()) {
                    public function __construct(private readonly Logger $log) {}
                    public function run(): void { $this->log->info(); }
                };
            }
        }
        PHP;

        $results = $this->visit($source);
        // The outer Foo and the anonymous class both produce their own RawClassFile entries.
        $fqcns = array_map(static fn (RawClassFile $f): string => $f->classFqcn, $results);
        self::assertContains('App\\Foo', $fqcns);
        $anon = array_values(array_filter($fqcns, static fn (string $n): bool => str_contains($n, '@anonymous')));
        self::assertCount(1, $anon, 'expected exactly one anonymous class FQCN');

        // The anonymous class's "info" call resolves via its own promoted property type.
        $anonRecords = $this->recordsOf($results, $anon[0]);
        $infoCalls = array_values(array_filter(
            $this->withKind($anonRecords, PhpAccessKind::METHOD_CALL),
            static fn (RawAccessRecord $r): bool => $r->targetName === 'info',
        ));
        self::assertCount(1, $infoCalls);
        self::assertSame('App\\Logger', $infoCalls[0]->targetOwnerFqcn);

        // Outer Foo records do not contain the inner class's calls.
        $outerCalls = $this->withKind($this->recordsOf($results, 'App\\Foo'), PhpAccessKind::METHOD_CALL);
        self::assertSame([], array_values(array_filter(
            $outerCalls,
            static fn (RawAccessRecord $r): bool => $r->targetName === 'info',
        )));
    }

    // ------------------------------------------------------------ source code locations

    public function test_records_carry_source_code_locations(): void
    {
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo {
            public function f(): void {
                $this->bar();
            }
            public function bar(): void {}
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        self::assertCount(1, $calls);
        self::assertSame('in-memory.php', $calls[0]->sourceCodeLocation->getFilePath());
        self::assertGreaterThan(0, $calls[0]->sourceCodeLocation->getLineNumber());
    }

    // ------------------------------------------------------------ deferred-prep follow-ups

    public function test_dynamic_static_method_name_is_dynamic(): void
    {
        // `Foo::$method()` — the receiver class is statically resolved but the
        // method name comes from a variable, so we record an unresolved record
        // flagged as dynamic.
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Helper;
        class Foo {
            public function caller(string $method): void {
                Helper::$method();
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        $matching = array_values(array_filter($calls, static fn (RawAccessRecord $r): bool => $r->isDynamic));
        self::assertCount(1, $matching, 'expected one dynamic-method-name record');
        self::assertNull($matching[0]->targetName);
    }

    public function test_chained_property_fetch_past_first_hop_is_unresolved(): void
    {
        // `$this->a->b->m()` — first hop ($this->a) resolves via the typed
        // property, but past that the visitor doesn't carry per-hop type
        // inference, so the second-hop receiver is unresolved.
        $source = <<<'PHP'
        <?php
        namespace App;
        use App\Service;
        class Foo {
            private Service $svc;
            public function caller(): void {
                $this->svc->next->run();
            }
        }
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $calls = $this->withKind($records, PhpAccessKind::METHOD_CALL);
        $matching = array_values(array_filter($calls, static fn (RawAccessRecord $r): bool => $r->targetName === 'run'));
        self::assertCount(1, $matching);
        self::assertNull($matching[0]->targetOwnerFqcn);
        self::assertTrue($matching[0]->isUnresolved());
    }

    public function test_inheritance_record_normalizes_receiver_expression(): void
    {
        // `extends \Foo\Bar` (with leading backslash) should record the same
        // receiverExpression as `extends Bar` resolved through `use Foo\Bar`.
        $source = <<<'PHP'
        <?php
        namespace App;
        class Foo extends \App\Other\Base {}
        PHP;

        $records = $this->recordsOf($this->visit($source), 'App\\Foo');
        $inheritance = $this->withKind($records, PhpAccessKind::INHERITANCE);
        self::assertCount(1, $inheritance);
        self::assertSame('App\\Other\\Base', $inheritance[0]->receiverExpression);
        self::assertSame('App\\Other\\Base', $inheritance[0]->targetOwnerFqcn);
    }
}
