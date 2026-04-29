# ArchUnitPhp — project memory for Claude Code

This file orients you in a fresh session. Read it first, then the strategy plan, then recent commits.

## What this is

A PHP port of [ArchUnit](https://github.com/TNG/ArchUnit), the Java architecture-testing framework. Same mental model and DSL ergonomics; idiomatic PHP underneath.

- **Runtime target:** PHP 8.4+
- **Analyzes:** PHP 8.0+
- **Test runner integration:** PHPUnit only (Pest is out of scope)
- **License:** Apache-2.0

## Resume protocol

At the start of every session:

1. Read this file.
2. Read the strategy plan at `docs/strategy.md`.
3. Check **Phase status** below to see where we left off.
4. Read the last 5 commit messages: `git log --oneline -5`.
5. If starting a *new* phase, enter plan mode and produce a phase-scoped detailed plan before touching code. If continuing *within* a phase, skip plan mode and resume from the last commit.

## Phase status

- **Phase 0 — repo scaffolding:** ✅ done.
- **Phase A — domain model + importer:** ✅ done (Sessions 1–3 of 3 ✅ done). Checkpoint 1 reviews are the next gate before Phase B begins.
  - **Session 1 delivered (previous commit):**
    - `Base/`: `DescribedPredicate`, `DescribedFunction`, `ChainableFunction`, `HasDescription`, `DescribedIterable`, `ArchUnitException`, `InvalidSyntaxUsageException`, plus internal predicate impls (Always{True,False}, EqualTo, LessThan{,OrEqualTo}, GreaterThan{,OrEqualTo}, And, Or, Not, As, OnResultOf, Describe) and function impls (ComposedAfter, ComposedThen, DescribedFunctionFromCallable). Java `empty/anyElementThat/allElements` deferred to Phase B (would have needed covariance the PHP type system doesn't model).
    - `Core/Domain/Properties/`: 13 mixin interfaces. Predicate/function nested factories (`HasName.Predicates.name(...)` etc.) deferred to Phase B with the DSL.
    - `Core/Domain/`: value objects + enums (`SourceCodeLocation`, `Source`, `PhpNamespace`, `PhpModifier`, `PhpVisibility`, `PhpClassKind`, `PhpAttribute`, `PhpHook`, `PhpHookKind`); type tree (`PhpType` interface + `PhpClassType`, `PhpUnionType`, `PhpIntersectionType`, `PhpNullableType`, `PhpPrimitiveType`, `PhpSelfType`); class hierarchy (`PhpClassLike` abstract + `PhpClass`, `PhpInterface`, `PhpTrait`, `PhpEnum`); member hierarchy (`PhpMember` abstract + `PhpMethod`, `PhpProperty`, `PhpConstant`, `PhpEnumCase`, `PhpParameter`); `PhpClasses` collection.
    - Stubs for Session 3: `Dependency` (value type), `Access\PhpAccess` (abstract). `PhpClassLike::getAccessesFromSelf/ToSelf/getDirectDependenciesFromSelf/ToSelf` return `[]` until Session 3 wires them.
    - `Core/Importer/` first pass: `ClassFileImporter`, `ImportOption` interface + 6 built-ins (`DoNotIncludeTests`, `DoNotIncludeVendor`, `OnlyIncludePath`, `ExcludeMatchingPath`, `IgnoreDocblockTypes`, `FromComposerAutoload`), `Location`, `Locations`, `ImportOptions`. Internal: `ReflectionAdapter` (better-reflection wrapper), `TypeConverter`, `AttributeConverter`, `ClassLikeConverter`, `ComposerAutoloadResolver`. End-to-end integration test in `tests/Integration/ClassFileImporterIntegrationTest.php` parses `tests/Fixtures/importer/sample/` and asserts class kinds, members, types, attributes, modifiers, and inheritance.
    - 133 PHPUnit tests, 358 assertions. PHPStan max clean (needs `--memory-limit=512M`). Psalm level 1 clean.
    - **Round-2 fixes after the per-session subagent review** (still Session 1, before Session 2 starts):
      - 🔴 fixed: `preg_match()` validation — new `Internal/RegexValidator` validates patterns at construction (`InvalidArgumentException` for malformed/empty) and throws on runtime exec-failure (`RuntimeException`). All 4 path-filter `ImportOption`s use it. Tests in `tests/Unit/Core/Importer/ImportOption/RegexValidationTest.php`.
      - 🟡 added (Phase B prep): `PhpClassLike::isAssignableTo($fqcn)` / `isAssignableFrom($fqcn)` — the latter walks bound subclass/implementor/user graphs, so it returns true-only-for-self until Session 3 wires reverse refs.
      - 🟡 added: hierarchy traversals — `PhpClass::getAllSuperclasses()` / `getAllImplementedInterfaces()`, `PhpInterface::getAllExtendedInterfaces()`, `PhpEnum::getAllImplementedInterfaces()`. Cycle-safe + diamond-dedup-tested.
      - 🟡 added: external-FQCN side-channels — `getSuperclassName()` / `getInterfaceNames()` / `getTraitNames()` / `getExtendedInterfaceNames()` / `getUsedTraitNames()` / `getImplementedInterfaceNames()`. Preserve raw FQCNs even when targets are outside the imported set (`\Throwable`, `\Stringable`, vendor base classes). Constructors normalize leading-`\`.
      - 🟡 added: `PhpMember::getAllInvolvedRawTypes()` — collapsed FQCN list across signature types per member kind (method = params + return + throws; property = type; constant = type).
      - documented: nesting hierarchy is an intentional Java drop (PHP only has anonymous classes — `isAnonymous()` covers them).
      - All three subagent reviews (domain coverage / code review / test parity) re-run after the fixes; all clean. Verdict: ready for Session 2.
  - **Session 2 delivered (this commit):**
    - `Core/Domain/Access/PhpAccessKind` enum — 15 access-kind discriminators (METHOD_CALL, METHOD_REFERENCE, INSTANTIATION, PROPERTY_READ/WRITE, STATIC_PROPERTY_READ/WRITE, CONSTANT_ACCESS, TYPE_REFERENCE_SIGNATURE/DOCBLOCK, INSTANCEOF, ATTRIBUTE_USAGE, TRAIT_USE, INHERITANCE, THROW). Helper predicates for write/static/class-only.
    - `Core/Importer/Internal/Raw/RawAccessRecord` (single readonly value type covering every kind via discriminator) + `RawClassFile` (per-class accumulator). Field semantics documented per kind.
    - `Core/Importer/Internal/Visitor/ResolverContext` — mutable scope state: current class FQCN + parent FQCN, current method name, typed-property map, variable-type map, lambda depth, file path, ignore-docblocks flag. Snapshot/restore for nested anonymous classes.
    - `Core/Importer/Internal/Visitor/DocblockTypeExtractor` — phpstan/phpdoc-parser wrapper. Extracts `@var`/`@param`/`@return`/`@throws`. Identifier flattening over Union/Intersection/Nullable + GenericTypeNode/ArrayTypeNode/CallableTypeNode/ConditionalTypeNode/ArrayShapeNode/ObjectShapeNode/OffsetAccessTypeNode (no `@psalm-suppress` — explicit subclass enumeration).
    - `Core/Importer/Internal/Visitor/ReferenceExtractingVisitor` (~580 LOC) — the heart of the session. Extends `PhpParser\NodeVisitorAbstract`. Holds live `NameContext` from `NameResolver` and resolves names via `getResolvedClassName()` for nodes traversed *into* before NameResolver mutates them in place (e.g., `Expr\New_::class` inside `Expr\MethodCall::var`, property/promoted-param types during pre-scan). Receiver resolution per the plan: `$this`, `self`/`static`/`parent`/`Foo::`, typed param, typed property, promoted constructor property, `(new Foo())->m()`, `/** @var Foo $x */`. No type inference. Per-class scope stack for anonymous classes. Lambda-depth tracking for closures + arrow functions; closure-scoped variableTypes via stack frames. Write-context detection via `spl_object_id` LHS marking on `Assign`/`AssignOp`/`AssignRef`/`PreInc`/`PostInc`/etc.
    - `Core/Importer/Internal/ClassFileParser` — fresh-visitor-per-file parse pipeline. nikic/php-parser → `NameResolver` → `ReferenceExtractingVisitor` → returns `list<RawClassFile>`. Malformed/unreadable files degrade to empty result rather than aborting the import.
    - `ClassFileImporter::bindRawAccessRecords()` — second-pass private method that runs `ClassFileParser` on every imported location and binds raw records to the `PhpClassLike` via `_bindRawAccessRecords()`. Records for FQCNs not in the imported set are dropped. `IgnoreDocblockTypes` honored.
    - `PhpClassLike::_bindRawAccessRecords()` / `_getRawAccessRecords()` — `@internal` storage. Public `getAccessesFromSelf()` etc. still return `[]` until Session 3's `ClassGraphCreator` translates raw records into typed `PhpAccess` instances.
    - **Tests:** `tests/Unit/Core/Importer/Internal/Visitor/ReferenceExtractingVisitorTest.php` — 38 visitor unit tests covering inheritance/trait-use/attribute records, method-call receiver resolution (`$this`, typed param, docblock-typed local, untyped→unresolved, `$this->prop`, promoted, `self`/`static`/`parent`/`Foo::`, inline `new`), property read/write, static property, constant access vs `::class`, instantiation, instanceof, throw-new, first-class callable, dynamic name, lambda depth (arrow + closure), closure-scope override, multi-class file, source locations, magic-method declarations traverse cleanly, IgnoreDocblockTypes suppression, plus negative cases (`throw $existing` no record, `instanceof $var` no record, `$this->{$name}` dynamic, nullsafe `?->`), plus anonymous-class-in-method scope isolation.
    - 171 PHPUnit tests, 497 assertions. PHPStan max clean (`--memory-limit=512M`). Psalm level 1 clean — 100% type inference, no `@psalm-suppress`.
    - **Per-session 3-agent review run (domain coverage / code review / test parity).** Domain coverage: all 15 Java-equivalent edge categories present, deferrals to Session 3 documented. Code review: two 🔴 findings investigated and dismissed — `writeLhsNodeIds` is per-file-bounded (fresh visitor per file), and `enterNode`/`leaveNode` pairing is preserved by NodeTraverser regardless of `enterNode` return value. Test parity: 5 negative tests added (throw-no-new, dynamic-instanceof, dynamic-property, nullsafe, anonymous-class) before commit. Verdict: ready for Session 3.
  - **Session 3 delivered (this commit):**
    - `Core/Domain/Access/Target/`: `PhpAccessTarget` (abstract) + `PhpMethodTarget`, `PhpPropertyTarget`, `PhpConstantTarget`, `PhpClassTarget`, `PhpUnresolvedTarget` (PHP-specific). `resolveMember()` returns `null` on import-miss, declared-but-not-found, or magic-method indirection — matches Java's `Optional.empty()` semantics.
    - `Core/Domain/Access/`: 13 concrete `PhpAccess` subclasses — `PhpMethodCall`, `PhpStaticMethodCall`, `PhpMethodReference`, `PhpInstantiation`, `PhpPropertyAccess` (read/write via `PhpAccessKind`), `PhpStaticPropertyAccess`, `PhpConstantAccess`, `PhpTypeReference` (signature/docblock kinds), `PhpInstanceofCheck`, `PhpAttributeUsage`, `PhpTraitUse`, `PhpInheritance` (extends/implements), `PhpThrowExpression`. Each defines `descriptionVerb()` for `getDescription()` failure messages.
    - `Core/Domain/Access/PhpAccess` extended from Session 2 stub: full base implementing `HasName`, `HasDescription`, `HasSourceCodeLocation`. Origin is `?PhpMethod` (null for class-level edges — `extends`/`implements`/`use SomeTrait;`/class-level attributes); `getOriginOwner()` always returns the enclosing `PhpClassLike`. Description format: `"<originDesc> <verb> <targetDesc> in <location>"`; class-level edges use `Class|Interface|Trait|Enum <FQCN>` instead of `Method <signature>`.
    - `Core/Domain/Dependency.php`: full impl with `tryCreateFromAccess(PhpAccess): ?Dependency` (skips self-references and unresolved/external targets, picks per-access-kind verb) + `tryCreateFromMemberType()` for member-level signature edges.
    - `Core/Importer/Internal/ClassGraphCreator.php`: second pass. Walks `_getRawAccessRecords()` per class, resolves targets against the imported set (imported → real `PhpAccessTarget` with `resolveMember()` filled in via class+traits+parents+interfaces hierarchy walk; named-but-not-imported → target with `getOwner() === null`; unresolved receiver → `PhpUnresolvedTarget`). Builds typed `PhpAccess` instances, materializes reverse access edges (`getAccessesToSelf`), collapses to `Dependency` records (forward + reverse), eagerly populates the structural reverse graph (`PhpClass::_bindSubclasses`, `PhpInterface::_bindImplementors`, `PhpTrait::_bindUsers`). Magic-method flagging post-target-resolution: when target class declares `__call`/`__callStatic`/`__get`/`__set` and the named member doesn't exist, the access's `isMagic()` returns `true` and `resolveMember()` is null. `looksStatic()` heuristic discriminates static vs. instance method calls from the visitor's `receiverExpression` (instance receivers start with `$`/`(`/`new `; everything else is static).
    - `PhpClassLike::_bindAccesses()` + `getAccessesFromSelf/ToSelf/getDirectDependenciesFromSelf/ToSelf` populated. Empty-implementation stubs from Session 1 retired.
    - `PhpMethod::_bindAccesses()` + `getAccessesFromSelf()` per-method slice + helpers `getCallsFromSelf()` (filters method-call/static-call/method-reference/instantiation) and `getInstanceofChecks()`.
    - `ClassFileImporter::importLocations()` now runs `(new ClassGraphCreator($built))->createGraph()` after `bindRawAccessRecords()`.
    - **Tests:** Unit — `tests/Unit/Core/Domain/Access/{PhpAccessTest, PhpAccessTargetTest, PhpPropertyAccessTest}.php` and `tests/Unit/Core/Domain/DependencyTest.php`. Integration — `tests/Integration/{ClassFileImporterAccessesTest, ClassFileImporterEnumsTest, ClassFileImporterMagicMethodsTest, ClassFileImporterComposerAutoloadTest, ImportFixtureProjectTest}.php` covering all 15 access kinds, magic-method flagging, lambda detection, IgnoreDocblockTypes drop, reverse-dep population, interface-extends-interface implementor wiring, FromComposerAutoload PSR-4 resolution, enum case access. Fixtures under `tests/Fixtures/importer/{accesses,enums,magicmethods,composerautoload}/` excluded from PHPStan/Psalm via the existing `excludePaths`/`ignoreFiles` blocks (intentionally ill-typed PHP that the importer parses, not consumes).
    - 239 PHPUnit tests, 692 assertions. PHPStan max clean (`--memory-limit=512M`). Psalm level 1 clean — 100% type inference.
    - **Per-session 3-agent review run** (domain coverage / code review / test parity):
      - Code review 🔴 fixed before commit: `ClassGraphCreator::bindReverseStructural()` was missing the `PhpInterface` arm — interfaces extending other interfaces didn't appear in the parent interface's `getImplementors()`. Added the arm + integration test (`ClassFileImporterEnumsTest::test_interface_extending_interface_appears_in_parents_implementors`).
      - Test parity 🔴 fixed before commit: `PhpPropertyAccessTest` (the `JavaFieldAccessTest` analogue) was missing — added with identity-equals, name-matches-target, and read/write distinction tests.
      - Domain coverage 🟡 deferred (with rationale): nullsafe `?->` distinction (correctly classified as instance call by `looksStatic()`; no separate flag — Phase B if rules need it), intersection-type `instanceof (A&B)` (PHP 8.4-only DNF; uncommon — Phase B), anonymous-class accesses (visitor builds `RawClassFile` for them, but better-reflection's filesystem walk doesn't enumerate anonymous classes, so `bindRawAccessRecords` drops their FQCNs — Phase B importer extension), attribute-parameter type references and `@method`/`@property`-from-docblock magic synthesis (Phase B/D rules layer).
      - Promoted constructor properties: confirmed already working — `ClassLikeConverter` (Session 1) emits `PhpProperty` entries with `isPromoted() === true` for promoted params, and `ClassGraphCreator::lookupProperty()` finds them via the standard hierarchy walk. No code change.
      - Verdict: 🟢 Phase A complete; ready for Checkpoint 1.
  - **Re-estimated from 2 to 3 sessions** during phase-A planning. The access visitor is the irreducible large piece and warrants its own session boundary.
  - Session-scoped plan: `~/.claude/plans/make-a-detailed-implementation-replicated-shore.md`.
  - **Run static analysis with `vendor/bin/phpstan analyse --memory-limit=512M`** — the default 128M is insufficient for this codebase.
  - **Checkpoint 1 reviews ran 2026-04-28.** Three parallel reviews (domain coverage / visitor correctness / test parity). Fixes landed before Phase B starts:
    - 🔴 Bug fix: `ReferenceExtractingVisitor` now walks past `ArrayDimFetch` on assignment LHS — `$this->buckets[$i] = $v` correctly emits `PROPERTY_WRITE`.
    - 🔴 New methods: `PhpClassLike::getTransitiveDependenciesFromSelf()`, `PhpClass::getAllSubclasses()` + `getClassHierarchy()`, `PhpInterface::getAllImplementors()`, `PhpTrait::getAllUsers()`.
    - 🔴 New strategy.md-mandated tests: trait `as`/`insteadof`/trait-on-trait, DNF type tree, intersection-in-param, `PhpClass`-level direct-dependency tests for property/method-signature types.
    - Visitor docblock now explicitly documents the dynamic-dispatch unresolvable contract; dead `ResolverContext::resolveStatic()` removed; anonymous-class drop in `ClassFileImporter` has an explanatory comment.
    - Pre-Phase-B prep landed: `PhpClasses::classesInNamespace()` + `getNamespaces()` (option (a) for the `JavaPackage` analogue), `PhpParameter::getOwner()` + `getIndex()`, `Dependency::equals()` + `hashKey()`.
    - 290 PHPUnit tests, 910+ assertions; PHPStan max + Psalm level 1 clean.
  - **Phase B prep — deferred items (pick up at Phase B kickoff).** These are not blockers but should be on the table when Phase B's plan-mode session starts. None of them re-litigate Checkpoint 1's verdict.
    - **`PhpType::getAllInvolvedRawTypes()`** — Java publishes this on `JavaType`; PHP's `PhpMember`-level walk produces the same answer today. Method shape can land trivially (default = `getErasure()` for leaves; recurse into union/intersection/nullable). Full payoff requires `DocblockTypeExtractor` to preserve generic-argument structure (`array<Foo>` → `Foo` as a `PhpType` node) — a deeper visitor change. Recommendation: add the method shape early in Phase B; defer the visitor change until a rule motivates it.
    - **Per-member `getAccessesToSelf()`** on `PhpProperty`/`PhpConstant`/`PhpEnumCase`/`PhpMethod`. DSL needs `properties().that().areAccessedBy(...)`. Add alongside the predicate that consumes it (~30 LOC, filter on owner's `accessesToSelf` by target name).
    - **PSR-3 logger plumbing for parse-failure traces.** `ClassFileParser::parse()` and `DocblockTypeExtractor::parse()` swallow `Throwable` silently. Thread an opt-in `?LoggerInterface` through `ClassFileImporter` → `ClassFileParser` → `DocblockTypeExtractor`. Default: `NullLogger`. Cheap to add when the first DSL rule lands; matters when Phase B users hit "why isn't my rule firing?"
    - **`PhpClassType::getName()` canonicalization.** Always prepends `\\` today (returns `\Foo\Bar`); inconsistent with `PhpClassLike::getFullName()` which strips the leading `\\` via `ltrim()`. Pick a canonical form for FQCN-as-string outputs in Phase B; the `\\` belongs only in `__toString()` for source-text round-trip.
    - **`isMetaAnnotatedWith()`** (annotations-on-annotations) — walk attributes-of-attributes, plus a visited set for safety. Add with the attribute-predicate DSL.
    - **Multi-attribute-of-same-type semantics.** PHP attributes are repeatable by default. Phase B's `annotatedWith(SomeAttr::class)` should match if *any* repeated occurrence matches. Document + add a test fixture with a doubly-applied attribute.
    - **Two visitor tests still missing**: `test_dynamic_static_method_name_is_dynamic` (`Foo::$method()`); `test_chained_property_fetch_past_first_hop_is_unresolved`. Both <15 LOC; pin behavior we already have.
    - **Inheritance/trait-use `receiverExpression` normalization** (cosmetic — `getDescription()` strings differ for FQN-with-leading-slash vs `use`-resolved sources). Fix when convenient.
  - **Phase D-or-later items (track only).**
    - **`static::` late-binding distinction** — surface `wasLateStatic` flag on `RawAccessRecord` only when a Phase D rule motivates it (e.g., "no `static::`"). `ResolverContext::resolveStatic()` is gone; `static::` collapses to `self::` for now.
    - **Anonymous-class accesses** — visitor produces `RawClassFile`s for them, but `better-reflection`'s filesystem walk doesn't enumerate anonymous classes, so `ClassFileImporter::bindRawAccessRecords` drops them. Phase B importer extension; only worth the work if anonymous-class architecture rules become meaningful.
    - **Union-typed receivers** — `private Foo|Bar $svc; $this->svc->m()` produces no useful access edge. Two-record-per-arm extension is feasible but needs DSL design (any-arm-pass vs all-arms-pass) before wiring.
    - **Multi-hop chained property access** — `$this->a->b->m()` is unresolvable past hop 1 (documented in visitor docblock). A small flow-resolution pass — each hop's declared return type pins the next receiver — would unlock real-world Symfony/Laravel codebases. Phase B-late or Phase D.
    - **PSR-0 / classmap autoloader** — only PSR-4 is exercised today. Add fixtures + tests when motivated; the strategy.md test-strategy section calls these out as required eventually.
- **Phase B — DSL core:** 🟡 in progress (Sessions 1–2 of 4 ✅ done; sessions 3–4 pending).
  - **Re-estimated from 2 to 4 sessions** during phase-B planning. Strategy.md's "2 sessions" estimate was sketched before the full Java predicate inventory was diffed — the work surface (rule engine + 32 syntax-builder interfaces + ~80–100 predicate factories + ~20 conditions + config loader) is much wider than the original sketch. Mirrors Phase A's 2→3 revision.
  - Session-scoped plan: `~/.claude/plans/phase-a-of-the-snuggly-wren.md`.
  - **Session 1 delivered (this commit):**
    - **Phase A deferred prep** (8 items, all front-loaded as the plan called for):
      - `PhpType::getAllInvolvedRawTypes()` — added to interface + 6 impls (PhpClassType/PhpUnionType/PhpIntersectionType/PhpNullableType/PhpPrimitiveType/PhpSelfType). Recurses through composites; today coincides with `getErasure()` since `DocblockTypeExtractor` doesn't preserve generic argument structure (deferred until a rule motivates it).
      - `PhpClassType::getName()` canonicalized — no leading `\\` (matches `PhpClassLike::getFullName()`); `__toString()` keeps the `\\` for source-text round-trip. Constructor `ltrim`s incoming FQCNs so the canonical form is consistent regardless of input. `PhpTypeTest`/`PhpUnionTypeTest`/`PhpIntersectionTypeTest`/`PhpNullableTypeTest`/`PhpMethodTest` updated to match.
      - `CanBeAnnotated::isMetaAnnotatedWith()` — added to interface; cycle-safe walker `PhpClassLike::walkMetaAnnotations` (static, public-`@internal`) used by `PhpClassLike`, `PhpMember`, `PhpParameter`. Walker returns `false` when the registry isn't bound (standalone test instances) — Phase B/D rules that need meta-annotations run after import, when the registry is always bound.
      - **Registry binding mechanism** — new `PhpClassLike::_bindRegistry(PhpClasses)` / `_getRegistry()` `@internal` methods; `ClassFileImporter::importLocations()` binds the imported `PhpClasses` to every class-like at end-of-import. Lets predicates needing cross-class lookup (`isMetaAnnotatedWith`, `metaAnnotatedWith` predicate, future Phase B/D needs) walk the graph.
      - Per-member `getAccessesToSelf()` — base impl on `PhpMember` (filters owner's `accessesToSelf` by target name + `acceptsAccess()` hook); concrete `acceptsAccess()` overrides on `PhpMethod` (PhpMethodTarget), `PhpProperty` (PhpPropertyTarget), `PhpConstant` (PhpConstantTarget), `PhpEnumCase` (PhpConstantTarget — enum cases are syntactically class constants).
      - PSR-3 `LoggerInterface` plumbing — threaded through `ClassFileImporter` → `ClassFileParser` → `DocblockTypeExtractor`. Default `NullLogger`. Public `ClassFileImporter::withLogger()` fluent setter. `psr/log: ^3.0` added to `composer.json`. Parse failures + unreadable files + malformed docblocks now log at `debug`/`warning` levels (silent before).
      - `ReferenceExtractingVisitor::emitClassLevel*` — `receiverExpression` now normalized to `ltrim($targetFqcn, '\\')` for inheritance/trait-use records, so `getDescription()` strings stay consistent regardless of whether the source wrote `\Foo\Bar` or `Bar` (resolved through `use`). Test added.
      - Two missing visitor tests: `test_dynamic_static_method_name_is_dynamic` (`Foo::$method()` → isDynamic=true), `test_chained_property_fetch_past_first_hop_is_unresolved` (`$this->svc->next->run()` → unresolved).
      - Multi-attribute fixture + `PhpClassTest` tests for repeatable-attribute matching (`isAnnotatedWith` matches if any occurrence matches; `getAttributesOfType` returns all). Plus `test_meta_annotation_walks_attributes_of_attributes`, `test_meta_annotation_handles_cycles`, `test_meta_annotation_returns_false_when_registry_unbound`.
    - **`Lang/` rule engine core**: `ArchRule` interface (full surface — `check`, `evaluate`, `because`, `as`, `allowEmptyShould`, `and`), `ArchCondition<T>` abstract base (init/check/finish/and/or/as), `EvaluationResult` (readonly value with priority + events + allowEmptyShould + inputWasEmpty), `ConditionEvent` interface, `ConditionEvents` mutable collection, `SimpleConditionEvent` (factories `violated`/`satisfied`/`violatedMany`), `FailureReport` + `FailureMessages`, `ViolationHandler<T>` interface, `ClassesTransformer<T>` + `AbstractClassesTransformer` (handles `that()`/`as()` plumbing; subclasses implement `doTransform`), `Priority` enum (HIGH|MEDIUM|LOW), `CompositeArchRule` (and-conjunction across multiple rules), `CanBeEvaluated`, `AllowEmptyShould` enum, `ArchRuleViolationException extends ArchUnitException`, `ArchConfiguration` singleton with stack-based `withConfiguration(array, callable)` override and `archRule.failOnEmptyShould` property. `Internal/DefaultArchRule` + `Internal/DescribedList<T>`.
    - **Internal condition impls** (`Lang/Internal/Conditions/`): `NeverCondition`, `AndCondition`, `OrCondition`, `ConditionByPredicate` (lifts a `DescribedPredicate<T>` to `ArchCondition<T>` with `Class <FQCN> does not <verb>` failure messages), `AnyDependencyCondition`, `OnlyDependencyCondition`, `TransitiveDependencyCondition`, `ClassAccessesCondition` (filters access subset of Dependency by access kind — METHOD_CALL/REFERENCE/INSTANTIATION/PROPERTY_*/CONSTANT_ACCESS), `BeAccessedByCondition`, `OnlyHaveDependentClassesCondition`.
    - **Public conditions facade** (`Lang/Conditions/ArchConditions.php`): class-level conditions only this session — `dependOnClassesThat`, `onlyDependOnClassesThat`, `notDependOnClassesThat`, `transitivelyDependOnClassesThat`, `accessClassesThat`, `onlyAccessClassesThat`, `notAccessClassesThat`, `beAccessedByClassesThat`, `onlyBeAccessedByClassesThat`, `onlyHaveDependentClassesThat`, `fromPredicate`, `never`. Member-level conditions (`callMethodsThat`, `accessFieldsWhere`, `onlyCallMethodsThat`, etc.) deferred to Session 2 alongside the member-subject DSL.
    - **Predicate library** (`Lang/Conditions/PhpClassLikePredicates.php`): full Java parity for class-level predicates — name family (`name`/`nameMatching`/`nameStartingWith`/`nameEndingWith`/`nameContaining`), simpleName family (same shape), `fullName`/`fullNameMatching`, namespace family (`resideInNamespace`/`resideInAnyNamespace`/`resideOutsideOfNamespace`/`resideOutsideOfNamespaces` — Java-style `..`/`*` wildcards via `namespaceIdentifierMatches` token-walking matcher), assignability (`assignableTo`/`assignableFrom` with `string|class-string|DescribedPredicate` overloads), `implement`/`extend`/`useTrait`/`belongToAnyOf`/`equivalentTo`, modifier/visibility (`modifier`/`isFinal`/`isAbstract`/`isReadonly`/`isPublic`/`isProtected`/`isPrivate`), kind (`isInterface`/`isEnum`/`isTrait`/`isAnonymous`), annotations (`annotatedWith`/`metaAnnotatedWith` — both with Predicate variant via the registry walker), containment (`containAnyMembersThat`/`containAnyMethodsThat`/`containAnyFieldsThat`).
    - **DSL entry-points** (`Lang/Syntax/ArchRuleDefinition.php`): `classes()`, `noClasses()`, `priority(Priority)`. Members/methods/fields/codeUnits/constructors deferred to Session 2.
    - **Classes-subject syntax** — interfaces in `Lang/Syntax/Elements/`: `GivenObjects<T>`, `GivenConjunction<T>`, `GivenClasses`, `GivenClassesConjunction`, `ClassesThat` (~50 methods covering names/namespaces/assignability/inheritance/modifiers/visibility/kind/annotations/containment + Not-variants), `ClassesShould` (~30 methods + `andShould`/`orShould` conjunction), `ClassesShouldConjunction extends ArchRule`. Internal impls in `Lang/Syntax/Internal/`: `Creator`, `ClassesTransformers` (named impl classes for classes/members/methods/fields — Psalm template binding requires non-anonymous classes), `GivenClassesInternal` (carries `negateConditions` flag for `noClasses()`), `ClassesThatInternal` (predicate accumulator with AND/OR conjunction tracking), `ClassesShouldInternal` (condition accumulator with sticky `negateOuter` flag for `noClasses` propagation; OR-mode via inner anonymous `ClassesShould` impl that delegates to `orAppend`).
    - **Java-only constructs intentionally dropped** (per plan): `arePackagePrivate`, `areRecords`, `areInner/Local/Member/Nested/TopLevelClasses`, `areAnnotations`. `forSubtype()` on `ArchCondition` (Java erasure-only).
    - **Plan deviations**: `GivenClasses` does NOT extend `GivenObjects<PhpClassLike>` — Java's covariant `that()`-no-arg override over a generic `that(predicate)` doesn't translate (PHP has no method overloading). The two paths are independent — `ArchRuleDefinition::all(transformer)` returns the generic `GivenObjects<T>` for raw-predicate use; `classes()` returns the typed `GivenClasses` for the fluent surface. `byFilter(DescribedPredicate)` on `ClassesThat` is the escape hatch for raw predicates.
    - **Tests delivered**: `tests/Unit/Lang/{Priority, AllowEmptyShould, SimpleConditionEvent, ConditionEvents, FailureReport, ArchCondition, ArchConfiguration, CompositeArchRule}Test.php`, `tests/Unit/Lang/Conditions/PhpClassLikePredicatesTest.php` (namespace identifier matcher boundary cases — `..api..`, trailing `..`, `*` segment, root namespace), `tests/Integration/Lang/{ClassesShouldRuleTest, DslChainsTest}.php` (end-to-end against fixture: rule passes, rule fails with violation, `noClasses()` chain, `andShould()` combinator, `because()` description, `as()` override, namespace `resideInAPackage` alias, `allowEmptyShould` toggle).
    - 359 PHPUnit tests, 1061 assertions. PHPStan max clean (`--memory-limit=512M`). Psalm level 1 clean — 100% type inference, no `@psalm-suppress`.
    - **Per-session 3-agent review run** (domain coverage / code review / test parity):
      - Domain coverage 🟡 → fixed: `ClassesShould::notHaveModifier()` and `ClassesShould::notBeMetaAnnotatedWith()` were missing from the interface — added to interface + AND-mode impl + OR-mode inner anonymous class.
      - Code review 🟢: no critical bugs. Verified namespace identifier matcher edge cases (root namespace, `..` greedy match, `*` single-segment, mixed `.`/`\\` separators), OR-precedence in `ClassesThatInternal` (AND-chain accumulated, then OR-conjoined), `noClasses()` negation propagation through `andShould()` (sticky `negateOuter`), exception-safe `withConfiguration` stack (try-finally), cycle-safe meta-annotation walker.
      - Test parity 🟡 → mostly fixed: added `ArchConditionTest` (AND/OR/NOT composition + init lifecycle + description), `CompositeArchRuleTest` (composition / failure / description / static factory), `ArchConfigurationTest` (singleton + override stack + exception safety + missing-key throw), `DslChainsTest` (noClasses chains, andShould, because rendering, as override, package alias). Deferred (correctly — Session 2 scope): `EvaluationResult::filterViolations()` ports, member-level `ArchConditionsTest` ports, member-subject `Given*Test`/`*ThatTest`/`*ShouldTest` files.
      - Verdict: 🟢 Session 1 ready; sessions 2–4 unblocked.
  - **Session 2 delivered (this commit):**
    - **DSL entry-points** added to `ArchRuleDefinition`: `members()`/`noMembers()`, `methods()`/`noMethods()`, `fields()`/`noFields()`, `properties()`/`noProperties()` (PHP-vocab aliases for fields), `codeUnits()`/`noCodeUnits()`, `constructors()`/`noConstructors()`. `Creator` extended in parallel; `ClassesTransformers` gains `codeUnits()` (alias of `methods()`) and `constructors()` (filters to `__construct`).
    - **Subject syntax interfaces** in `Lang/Syntax/Elements/`: full Members triad (`GivenMembers`, `GivenMembersConjunction`, `MembersThat` (~28 methods), `MembersShould` (~30 methods), `MembersShouldConjunction extends ArchRule`). Full Methods triad (`GivenMethods`, `GivenMethodsConjunction`, `MethodsThat` (~46 methods), `MethodsShould` (~46 methods), `MethodsShouldConjunction`). Full Fields triad (`GivenFields`, `GivenFieldsConjunction`, `FieldsThat` (~38 methods), `FieldsShould` (~40 methods), `FieldsShouldConjunction`). Each subject's That/Should declares its full surface independently — no Java-style interface inheritance for the `*That`/`*Should` pair (PHP can't ship covariant return types without redeclaring every base method anyway, so independent interfaces buy nothing).
    - **CodeUnits and Constructors** simplification: both entry-points return `GivenMethods` (PHP has no real `JavaCodeUnit` / `JavaConstructor` distinction — a constructor is just a method named `__construct`). The `codeUnits()` transformer is a relabeled methods transformer; `constructors()` adds an `isConstructor()` filter. Documented in `GivenMethods.php` docblock.
    - **Predicate libraries** (`Lang/Conditions/`): `PhpMemberPredicates` (name family — `name`/`nameMatching`/`nameStartingWith`/`nameEndingWith`/`nameContaining`/`fullName`/`fullNameMatching`; modifier/visibility — `modifier`/`isStatic`/`isFinal`/`isAbstract`/`isPublic`/`isProtected`/`isPrivate`; annotations — `annotatedWith`/`metaAnnotatedWith` with predicate variants; declared-in — `declaredIn`/`declaredInClassesThat`). `PhpMethodPredicates` (`isConstructor`, `isMagic`, `rawReturnType`, `rawParameterTypes`, `anyParameterThat`, `allParameters`, `declaresThrowableOfType`). `PhpPropertyPredicates` (`rawType`, `isReadonly`, `isPromoted`, `isHooked`, `hasReadHook`, `hasWriteHook` — hook predicates compile but `getHooks()` is empty until the importer learns to capture PHP 8.4 property-hook syntax — Phase A deferred).
    - **Internal builders** in `Lang/Syntax/Internal/`: `GivenMembersInternal`, `MembersThatInternal`, `MembersShouldInternal`, `MembersShouldOrInternal`. Same triad for methods (`GivenMethodsInternal`, `MethodsThatInternal`, `MethodsShouldInternal`, `MethodsShouldOrInternal`) and fields (`GivenFieldsInternal`, `FieldsThatInternal`, `FieldsShouldInternal`, `FieldsShouldOrInternal`). All carry the `negateConditions`/`negateOuter` flag for `noXxx()` propagation, mirror the Session 1 `ClassesShouldInternal` pattern.
    - **Type-erasure adapters** (`Internal/PredicateAdapters`, `Internal/MemberConditionAdapters`): lift `DescribedPredicate<PhpMember>` / `ArchCondition<PhpMember>` instances to subject-typed (`<PhpMethod>` / `<PhpProperty>`) so the same `PhpMemberPredicates` factories drive every subject. Closures preserve description and lifecycle (`init`/`check`/`finish`).
    - **New conditions** in `Lang/Internal/Conditions/`: `MemberAccessedByClassesCondition` (any/only modes — walks `PhpMember::getAccessesToSelf()` filtering by origin-owner predicate), `MemberAccessedByMethodsCondition` (filters by origin method, skips class-level edges with null origin). Public factories in `ArchConditions`: `beAccessedByClassesThatMember`, `onlyBeAccessedByClassesThatMember`, `beAccessedByMethodsThat`.
    - **`andShould()` negation-preservation fix** (regression from Session 1): `ClassesShouldInternal::andShould()` was resetting `negateOuter` to `false`, causing `noClasses().should().X().andShould().Y()` to lose the negation on the second clause. Fixed in `ClassesShouldInternal` and applied consistently in the new `MembersShouldInternal`, `MethodsShouldInternal`, `FieldsShouldInternal`. Per-clause negation model preserved (each clause wraps in `NeverCondition` when `negateOuter` is set; AND-conjunction over the clauses gives `NOT (X OR Y)` for `noXxx().X().andShould().Y()` per De Morgan). Regression test added.
    - **Tests delivered**: `tests/Unit/Lang/Conditions/{PhpMemberPredicatesTest, PhpMethodPredicatesTest, PhpPropertyPredicatesTest}.php` (predicate factory unit tests). `tests/Integration/Lang/MembersShouldRuleTest.php` (16 integration tests covering members/methods/fields entry points, name family, modifiers, declaredIn, annotation passthrough, andShould chains, noXxx negation, byCondition escape hatch, descriptions). `tests/Integration/Lang/PhpSpecificMembersDslTest.php` (PHP-specific: hooked DSL chain, promoted+readonly, static methods, areConstructors negation form, orShould combinator). New fixture `tests/Fixtures/dsl/membersample/HookedClass.php` (excluded from PHPStan/Psalm via `excludePaths`/`ignoreFiles`).
    - 401 PHPUnit tests, 1130 assertions. PHPStan max clean (`--memory-limit=512M`). Psalm level 1 clean — 100% type inference.
    - **Per-session 3-agent review run** (domain coverage / code review / test parity):
      - Domain coverage 🟢: confirmed Java surface match for Members/Methods/Fields. Intentional drops (`bePackagePrivate` no PHP analogue; `OnlyBeAccessed*Specification` flattened — Session 3 scope per plan; member-level `accessFieldsWhere`/`callMethodsThat` deferred to Session 3) all documented.
      - Code review 🔴 → fixed: `andShould()` negation-preservation regression in `ClassesShouldInternal` (Session 1 oversight) propagated to all Session 2 internals — fixed across all four files + regression test added. Also verified: `PredicateAdapters`/`MemberConditionAdapters` correctly preserve description and lifecycle (no double-wrapping risk); `ConstructorsTransformerImpl` filters by `isConstructor()` correctly without hierarchy confusion (PHP doesn't inherit constructors); OR-mode delegates route through `orAppend*()` not `append()` in every method.
      - Test parity 🟡 → partly addressed: added name-family integration tests (`haveNameStartingWith`, `haveNameNotContaining`), modifier predicates (`haveModifier`, `beStatic` violation), and `byCondition` escape hatch test. Larger Java parameterized test suites (Java's `MembersShouldTest` / `FieldsShouldTest` / `CodeUnitsShouldTest` parametric data-providers covering modifier + name-pattern combinatorial coverage) and `containNumberOfElements` are correctly Session 4 sweep work.
      - Verdict: 🟢 Session 2 ready; sessions 3–4 unblocked.
  - **Session 2 deviations from plan / known gaps for follow-on**:
    - `MethodsShould` does NOT split into separate `CodeUnitsShould` / `ConstructorsShould` interfaces. Documented in `GivenMethods.php` docblock; the entry-point transformer encodes the subject filter.
    - Member-level conditions (`accessFieldsWhere`, `callMethodsThat`, `onlyCallMethodsThat`, etc.) deferred to Session 3 alongside `OnlyBeAccessedClause` flattening, per the session-scoped plan.
    - PHP 8.4 property hooks (`get`/`set`) compile in DSL but produce empty `getHooks()` from the importer. Phase A importer extension needed before hook predicates fire on parsed code.
- **Phase C — PHPUnit integration:** ⬜ not started.
- **Phase D — library rules (MVP slice):** ⬜ not started.
- **Phase D-rest + E — full parity:** ⬜ not started.

Update this section at the end of every session.

## Foundation libraries (pinned — do not re-litigate)

These choices were made after researching the PHP static-analysis ecosystem. Don't propose alternatives unless something concretely breaks.

- **`nikic/php-parser` ^5** — AST parser. Stock `NameResolver` visitor resolves `use` statements to FQCNs. Non-negotiable; everything else builds on it.
- **`phpstan/phpdoc-parser` ^2** — docblock parsing for `@var`, `@param`, `@return`, `@template`. Reusable as a plain library.
- **`roave/better-reflection` ^6** — reflection on parsed code without autoloading or executing the target. Class/method/property/attribute reflection across a project; handles inheritance and traits. (Note: an `ondrejmirtes/better-reflection` fork exists, used internally by PHPStan's scoped PHAR; we use the upstream Roave package directly.)
- **The `PhpAccess` edge graph is ours to build.** A second-pass visitor over the typed AST emits method-call, property-access, static-access, `new`, and type-reference edges. This is the distinctive work of the port.

**Explicitly rejected:**

- Embedding PHPStan or Psalm as a runtime dependency. Both are wired through heavy DI containers designed for their CLI lifecycle, not library embedding; their internals churn across minor versions.
- PHP's built-in Reflection API. Requires autoloading and executing the target; analyzing a codebase must not execute it.

## Namespace conventions

- Root namespace: **`ArchUnitPhp\`** (`src/` → `ArchUnitPhp\`, `tests/` → `ArchUnitPhp\Tests\`).
- Internal-only classes go under `ArchUnitPhp\Internal\…` and are marked `@internal`. PHP can't enforce package-private; namespace + docblock is how we signal the public contract.
- Java's `com.tngtech.archunit.core.domain.JavaClass` → `ArchUnitPhp\Core\Domain\PhpClass`. Drop the `Java`/`java.` prefix and replace with `Php`/`ArchUnitPhp\` as appropriate.

## Java → PHP translation rules

| Java | PHP | Notes |
|---|---|---|
| Generics `<T>` | `@template` docblocks + concrete subclasses | No runtime generics. PHPStan understands `@template`. |
| Self-bounded `<SELF>` builder chaining | `@return static` + concrete return types | |
| Package-private | `Internal\` sub-namespace + `@internal` | |
| Java annotations | PHP attributes (`#[…]`) | |
| `Class<?>` / `Foo.class` | `class-string` / `Foo::class` | |
| `archunit.properties` | `archunit.php` returning an array | |
| Enums | PHP 8.1 backed enums | |
| ASM bytecode reader | `php-parser` + `better-reflection` + our visitor | |
| JUnit `@AnalyzeClasses` / `@ArchTest` | PHPUnit attributes + a PHPUnit extension | |

The full table lives in the strategy plan.

## Reference paths

The Java references assume the upstream [TNG/ArchUnit](https://github.com/TNG/ArchUnit) repo is cloned as a sibling directory of this one (i.e., `../ArchUnit/` from the repo root).

- **Strategy plan (high-level, multi-phase):** `docs/strategy.md`
- **Java production source:** `../ArchUnit/archunit/src/main/java/`
- **Java tests (the working spec):** `../ArchUnit/archunit/src/test/java/`
- **JUnit 5 integration tests:** `../ArchUnit/archunit-junit5/src/test/`

## Testing rules — non-negotiable

For every PHP production class, port the corresponding Java test class **test-by-test**. Same name (`JavaClassTest` → `PhpClassTest`), same scenario coverage. When a Java test has no PHP analogue (e.g., a generics-erasure quirk), drop it and document the drop in a comment at the top of the PHP test file.

Add **PHP-specific tests** beyond the Java suite for: traits, enums, union/intersection types, attributes, magic methods, dynamic property access, `readonly`, first-class callables, Composer autoloader scenarios.

Each phase's PR/merge requires:
1. Every ported class has a ported test class with parity coverage.
2. PHP-specific tests for any construct the phase touches.
3. PHPUnit suite green on PHP 8.4.
4. PHPStan max + Psalm level 1 clean.

## Subagent reviews

**Per session (every session, not just at phase boundaries).** Before declaring a session done, run a 3-agent review round in parallel scoped to *what was delivered this session*:

1. **Domain / coverage review (Explore)** — does this session's additions cover the relevant Java surface for PHP? Confirm intentional drops; surface accidental gaps and PHP-extras that should be modeled.
2. **Code review (Explore)** — review this session's new production code for correctness, edge cases, PHP-idiomatic concerns, performance. Specific files, not the whole codebase.
3. **Test-parity subset (Explore)** — for each ported class this session that has a Java analogue, diff the PHP test against the Java test. Note ports, deferrals, drops, and gaps.

Cheap insurance: catches design issues before the next session piles work on top. Don't skip — the user has explicitly asked for it as a per-session habit.

**Per phase (formal Checkpoint, per strategy plan).** At the end of each phase, run the wider Checkpoint reviews from `docs/strategy.md` **before** starting the next phase. These are gates: phase-wide test parity, full domain coverage, visitor correctness on hand-picked PHP patterns. Must pass before Phase B/C/D/E starts.

## Don't

- Don't add features beyond what the current phase specifies.
- Don't introduce new runtime dependencies beyond the four foundation libraries above without explicit approval.
- Don't end a session mid-class or mid-test. Stop at sub-step boundaries with green tests, a commit, and an updated phase-status block here.
- Don't re-enter plan mode for resumption sessions within the same phase. Plan mode is for new phases.
- Don't run `composer install` automatically — the user should drive that on their machine.
