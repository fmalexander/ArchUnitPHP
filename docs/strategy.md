# Port ArchUnit (Java) to PHP — High-Level Plan

## Context

ArchUnit is a Java library for writing executable architecture tests — you assert properties like "classes in `com.example.api` may only depend on `com.example.domain`" as unit tests. The Java codebase is ~50k LOC across 321 source files, organized as: `core/domain` (class model) + `core/importer` (ASM bytecode parsing) + `lang` (fluent DSL + rule engine) + `library` (pre-built rules: layered/onion architectures, cycle detection, freeze, PlantUML, metrics) + JUnit 4/5 integrations.

**Goal.** A PHP port that runs on PHP 8.4+ and analyzes codebases written in PHP 8.0+. Same mental model, same DSL ergonomics, idiomatic PHP underneath.

**This file is a strategy plan only** — architectural decisions, Java→PHP translation choices, implementation order, and checkpoint placement. No per-file detail yet; that comes when each phase starts.

### Confirmed scope (from clarifying questions)

- **First release = MVP** (phases A–C + minimal D). **Eventual goal = full parity** with Java ArchUnit. The plan is staged so MVP ships independently and later phases extend it without rework.
- **Test-runner integration: PHPUnit only.** Pest is out of scope; any future Pest adapter would be a thin layer on top and is not in this plan.
- **PHP-specific constructs** (traits, enums, union/intersection types, first-class callables) are **first-class in the domain model from day one**. Phase A budgets for this; deferring would force painful retrofits in phase D.
- **Test parity with Java ArchUnit, or better.** Every Java test that is semantically meaningful in PHP gets a PHP counterpart. PHP-specific constructs (traits, enums, unions, attributes, magic methods, dynamic properties) get *additional* tests with no Java equivalent. See "Test strategy" below.

---

## Can this be done in one session? No.

Rough sizing: Java is 50k LOC / 321 files; a faithful PHP port lands at roughly 25–40k LOC. Even a lean MVP (core model + parser + DSL basics + layered architecture + PHPUnit integration) is well past what fits in one session with the iteration and review needed to get the DSL feel right.

Recommendation: **multi-session, with phase boundaries as natural commit/review points.** The phases below are designed so each can be delivered, reviewed, and merged independently — and so a paused session can resume cleanly at a phase boundary.

Realistic session count:
- **MVP (phases A–C + MVP slice of D)**: 4–6 sessions → tagged first release
- **Full parity with Java ArchUnit** (MVP + remainder of D + phase E): 8–12 sessions total

### Multi-session orchestration (how to drive me through this)

**Phase 0 — kickoff session (one-time, ~30 min).** Before phase A starts, do this once:
1. Initialize the git repo at the root of this project.
2. Write a **`CLAUDE.md`** at the repo root that pins, for every future session: foundation libraries (with rationale, so we don't re-litigate `nikic/php-parser` vs PHPStan-as-library every time), namespace conventions, the path to this strategy plan, the path to the Java reference (`../ArchUnit/archunit/src/main/java/`), the per-phase status (initially: "Phase 0 done, Phase A not started"), and "how to resume" — first thing to do in a session is read `CLAUDE.md`, then this strategy plan, then the most recent commit messages.
3. Stub the `composer.json`, dev dependencies (`phpstan/phpstan`, `vimeo/psalm`, `phpunit/phpunit`), and a minimal CI workflow.

**Per-phase session pattern.** At the start of each phase's first session:
1. Enter plan mode (`/plan`) with: "we are starting phase X per `docs/strategy.md` — produce a detailed implementation plan for this phase only, referencing the corresponding Java sources." This produces a phase-scoped plan with concrete files, types, and method signatures.
2. Approve the phase plan, exit plan mode, execute.
3. End the session at a natural sub-step boundary — never mid-class, never mid-test. Always end with: green tests, a commit, and an updated `CLAUDE.md` status block ("Phase B halfway: DSL entry points + predicates done, conditions next").

**Inside a phase.** For phases that span multiple sessions (A, B, D), don't re-enter plan mode for resumption sessions — just read `CLAUDE.md`, the phase plan from session 1 of that phase, and recent commits, then continue. Plan mode is for new phases, not for picking up mid-phase.

**Subagent checkpoints (the four marked 🔍 below) are gates.** Don't start the next phase until the checkpoint reviews land and any blockers are resolved. The checkpoint is a separate session step, not a side activity during execution.

---

## Key architectural decisions

### Foundation: what we build on

Based on research into the PHP static-analysis ecosystem, the foundation is:

- **`nikic/php-parser` 5.x** — AST parser, handles PHP up through 8.4. Stock `NameResolver` visitor resolves `use` statements to FQCNs. Non-negotiable; everything else in PHP static analysis is built on it.
- **`phpstan/phpdoc-parser`** — parses docblocks for `@var`, `@param`, `@return`, `@template`. Usable as a plain library.
- **`phpstan/better-reflection`** (the PHPStan-maintained fork of Roave/BetterReflection) — reflection on parsed code *without autoloading or executing* the target codebase. Provides class/method/property/attribute reflection across a project, handles inheritance and traits.
- **We build the `PhpAccess` edge graph ourselves** — a second-pass visitor over the typed AST emits method-call, property-access, static-access, `new`, and type-reference edges. This is the distinctive work of the port; no existing PHP tool publishes these edges as a reusable library.

**Explicitly rejected**: embedding PHPStan's or Psalm's analyzer as a runtime dependency. Both are wired through heavy DI containers designed for their CLI lifecycle, not library embedding, and their internals churn across minor versions.

**Prior art we're NOT copying**: `deptrac` (YAML config, class-ref granularity only) and `phparkitect` (fluent DSL but shallow model). Neither matches ArchUnit's combination of full type graph + `JavaAccess`-level edges + fluent predicate composition.

### Namespace, packaging, versioning

- Root namespace: **`ArchUnitPhp\`** (disambiguates from any future official `ArchUnit\` namespace upstream might claim, and signals this is the PHP port).
- Composer packages, split along Java ArchUnit's module boundaries:
  - `archunit/archunit` — core + lang + library (analogous to the `archunit` Java module)
  - `archunit/phpunit` — PHPUnit integration (analogous to `archunit-junit5`)
- Target: PHP 8.4+ runtime, analyzes PHP 8.0+.
- License: Apache-2.0 (matches upstream ArchUnit).

### Java → PHP translation choices

| Java construct | PHP mapping | Notes |
|---|---|---|
| Generics (`ArchCondition<T>`, `DescribedPredicate<T>`) | `@template` docblock generics + concrete subtypes for common cases | No runtime generics in PHP. PHPStan/Psalm understand `@template`; we accept `mixed` in signatures and keep the DSL safe through concrete classes (`ClassesShould`, `MethodsShould`, …) rather than one generic `Should<T>`. |
| Self-bounded types (`<SELF extends ...>`) for builder chaining | `@return static` docblocks + concrete return types | Fluent DSL works; static analysis stays honest. |
| Package-private visibility | `public` class in an `Internal\` sub-namespace + `@internal` docblock | PHP only has public/protected/private. Top-level namespace separation is how PHP libraries signal the public contract. |
| Java annotations (`@PublicAPI`, `@ArchTest`) | PHP attributes (`#[PublicApi]`, `#[ArchTest]`) — PHP 8.0+ | One-to-one. |
| `java.util.Predicate<T>` | `DescribedPredicate` interface with `__invoke(mixed $input): bool` | PHP callables are not enough — we need `getDescription()` for violation messages. |
| Stream / `Iterable<JavaClass>` filtering | Custom `PhpClasses` collection implementing `IteratorAggregate` with fluent `that()`/`filter()` | Avoid pulling in illuminate/collections or league/iter. |
| `Class<?>` arguments (e.g. `annotatedWith(Deprecated.class)`) | `class-string` parameters, passed via `::class` | Idiomatic. |
| `archunit.properties` | `archunit.php` returning an array (and env var overrides) | PHP convention. |
| Java enums | PHP 8.1 backed enums | One-to-one. |
| Immutable value objects | `readonly` properties (8.1+); `readonly class` where the whole class is immutable (8.2+) | PHP 8.4 allows this pervasively. |
| Interfaces with default methods | Traits + interface pair | PHP has no default interface methods. |
| ASM bytecode reader | `php-parser` + `better-reflection` + our own reference-extractor visitor | The big structural replacement. |
| JUnit `@AnalyzeClasses` / `@ArchTest` + runner | PHPUnit attributes + a PHPUnit extension that caches imported `PhpClasses` per test class | Cache keyed on analyzed paths + file mtimes. |
| JDK classpath resolution | Composer autoloader + explicit path roots (`src/`, `vendor/` filter options) | No JDK equivalent; "third-party classes" = `vendor/`. |

### Test strategy: parity-or-better with the Java suite

Java ArchUnit's test suite lives at `../ArchUnit/archunit/src/test/java/` (plus `archunit-junit5/src/test/`, `archunit-example/`, `archunit-integration-test/`). Total: hundreds of test classes, several thousand assertions. It's the clearest specification of intended behavior — tighter than the docs.

**Approach.** For every Java production class we port, the **corresponding Java test class is the working spec.** We port it test-by-test, naming the PHP test the same (`JavaClassTest` → `PhpClassTest`), keeping the same scenario coverage, and adapting language-specific cases (e.g., a Java generics test becomes a PHP `@template`-on-docblock test or is dropped if it has no PHP analogue — and the drop is documented in a comment at the top of the test file).

**What to add on top.** Anywhere a PHP-specific construct is touched, add tests with no Java counterpart:
- Traits: `use`, conflict resolution (`insteadof`, `as`), trait-on-trait, abstract methods in traits.
- Enums: backed vs pure, `cases()`, enums as type-hints, enums implementing interfaces.
- Union and intersection types: `A|B`, `A&B`, `A&B|null`, in parameters, properties, return types, docblocks.
- PHP attributes: targeted at class/method/property/parameter, repeatable, with `#[Attribute(...)]` arguments.
- Magic methods: `__call`, `__get`, `__set`, `__invoke` — what should access-tracking do? (Document the answer.)
- Dynamic property access: `$obj->{$name}`, `$obj->$name` — explicitly out of scope, with a test asserting we surface "unresolved" rather than guess.
- First-class callable syntax: `$obj->method(...)`, `Foo::bar(...)`.
- `readonly` properties (8.1) and `readonly class` (8.2).
- Composer autoloader-driven import (PSR-4 / PSR-0 / classmap fallback).

**Coverage gaps in upstream.** A subagent review (see Checkpoint 5 below) examines the Java test suite for missing-coverage areas — areas where ArchUnit's behavior is described in docs/code but not pinned by tests. Where we find gaps, we close them in the PHP port and document the gap. This is a worthwhile by-product: the PHP port becomes a cleaner spec than upstream.

**Test infrastructure.** Mirror the Java patterns: each test class is single-subject; integration tests live under `tests/integration/`; "example" projects under `tests/Fixtures/` (analogous to Java's `archunit-example` and `archunit-integration-test` modules) provide sample PHP code for the importer to chew on.

**Per-phase test rule.** Each phase's PR/merge requires:
1. Every ported production class has a ported test class with parity coverage.
2. PHP-specific test additions for any construct the phase touches (e.g., trait support → trait tests in phase A).
3. PHPUnit suite green on PHP 8.4.
4. PHPStan level max + Psalm `errorLevel="1"` clean (the port should pass its own tools' strictest checks).

### Things that don't translate cleanly — explicit calls

- **Package-private APIs.** ArchUnit leans on package-private to hide internals. PHP can't enforce this; we'll use `Internal\` sub-namespaces + `@internal` + a self-hosted arch test that forbids external code from importing `ArchUnitPhp\Internal\…`.
- **Type erasure quirks.** Several Java APIs (`forSubtype()`, variance helpers) exist only because of erasure. Port them as no-ops or drop them.
- **`Class<?>` literals** become `::class` strings. Predicates like `annotatedWith(Deprecated.class)` become `annotatedWith(\Deprecated::class)`; docblock-only annotations (`@deprecated`) need a separate predicate.
- **PHP-specific constructs the Java version doesn't model** — traits, union/intersection types, first-class callable syntax, enums-as-types, magic methods, dynamic properties. The domain model needs first-class slots for these from day one; bolting them on later will hurt.

---

## Implementation order

Five phases. Phase boundaries are natural stop/resume points and the right moments for subagent review.

### Phase A — Foundation & parser (3 sessions)

Stand up the domain model and the import pipeline. No DSL yet.

> **Note:** Originally estimated as 2 sessions; revised to 3 during phase-A planning. The access-extraction visitor is the single hardest piece in the entire port (no PHP library publishes class-to-class edges as a reusable visitor) and benefits from its own session boundary. Session 1 = base + domain skeleton + first-pass importer; Session 2 = access visitor + raw records; Session 3 = graph creator + edge wiring + test parity. Detailed plan in the `~/.claude/plans/` workspace.

1. Repo skeleton: composer, PHPStan + Psalm configs, PHPUnit, CI, `Apache-2.0` license, README stub.
2. `base/` — `DescribedPredicate`, `DescribedFunction`, small utilities.
3. `core/domain/` skeleton — `PhpClass`, `PhpInterface`, `PhpTrait`, `PhpEnum`, `PhpMember`, `PhpMethod`, `PhpProperty`, `PhpEnumCase`, `PhpNamespace`, `PhpAccess`, `Dependency`, `PhpType` (with union/intersection/nullable variants), `SourceCodeLocation`, and the `HasName` / `HasModifiers` / `HasAnnotations` / `HasSourceCodeLocation` / `HasType` interfaces. Readonly wherever possible. **PHP extras (traits, enums, union/intersection types, first-class callable syntax targets, attributes) are modeled explicitly from day one — not as flags on `PhpClass`.**
4. `core/importer/` — `ClassFileImporter` equivalent on `php-parser` + `better-reflection`. Options: include/exclude paths, exclude tests, exclude `vendor/`.
5. Reference-extraction visitor — traverses each class body and emits `PhpAccess` edges (method call, property access, static access, `new`, type reference in signatures + docblocks). The heart of the parser; budget time for this.
6. `PhpClasses` collection with iteration, filtering, lookup by FQCN.

**🔍 Checkpoint 1 — after Phase A.** Three reviews in parallel:
- **Explore subagent**: "Does the domain model cover everything the Java `JavaClass` surface covers that matters for PHP (traits, enums, union types, attributes)? What's missing?"
- **Code-reviewer subagent**: Review the reference-extraction visitor specifically for correctness on a handful of hand-picked PHP patterns (inheritance, trait use, type-hinted parameters, `@var` resolution, dynamic method calls — confirm the last one is explicitly documented as unresolvable rather than silently wrong).
- **Test-parity subagent (Explore)**: For each PHP class introduced in this phase, compare its PHP test file against the corresponding Java test in `../ArchUnit/archunit/src/test/java/` (e.g., `JavaClassTest.java` ↔ `PhpClassTest.php`). List: (a) Java test methods with no PHP counterpart and whether each is intentionally dropped, (b) coverage gaps in the upstream Java suite the PHP port should close, (c) PHP-specific tests required for traits/enums/unions/attributes that have no Java analogue. Output an actionable diff, not prose.

### Phase B — DSL core (4 sessions)

Port `lang/` well enough to write non-trivial rules.

> **Note:** Originally estimated as 2 sessions; revised to 4 during phase-B planning (mirroring Phase A's 2→3 revision, same root cause: the strategy-plan estimate was sketched before the full Java predicate inventory was diffed). The work surface is wider than the original list suggests — rule engine + 32 syntax-builder interfaces + ~80–100 predicate factories + ~20 conditions + config loader. Sessions 1–3 ship the rule engine + classes / members / methods / fields subjects + access-target conditions + `OnlyBeAccessedClause` flattening + `archunit.php` config loader. Session 4 is the parity sweep + Checkpoint 2 prep (multi-attribute fixture, dogfood test scaffold, `containNumberOfElements`, `EvaluationResult::filterDescriptionsMatching`, `ArchRuleDefinition::all/no/theClass/noClass`). Detailed plan in the `~/.claude/plans/` workspace.

1. `ArchRule` interface, `EvaluationResult`, `ConditionEvent` / `ConditionEvents`, `FailureReport`, `ViolationHandler`.
2. `ArchCondition` base class; `SimpleConditionEvent`; AND/OR/NOT composition.
3. DSL entry points: `ArchRuleDefinition::classes()`, `::noClasses()`, `::methods()`, `::properties()` (PHP equivalent of fields), `::theClass()`.
4. Syntax builders: `ClassesThat`, `ClassesShould`, `ClassesShouldConjunction`, `MethodsThat`/`Should`, etc. Hand-written, concrete-typed.
5. Predicate library — the common ones first: `resideInNamespace`, `haveNameMatching`, `beAnnotatedWith` (PHP attribute), `implement`, `extend`, `useTrait`, `haveModifier`, `bePublic`/`Protected`/`Private`, `beFinal`, `beReadonly`, `beAnEnum`, `beATrait`.
6. Condition library — `dependOnClassesThat`, `onlyDependOnClassesThat`, `accessClassesThat`, `callMethodsThat`, etc.
7. `ArchConfiguration` + `archunit.php` config loader. Thread-local override via a test-scope stack.

**🔍 Checkpoint 2 — after Phase B.** Three reviews:
- **Explore subagent**: "Compare the PHP DSL surface to `com.tngtech.archunit.lang.syntax.ArchRuleDefinition` and `elements/ClassesShould`. Which rules from Java ArchUnit's README examples cannot yet be expressed, and is each absence intentional (phase D) or a gap?"
- **simplify skill**: run on the whole of `lang/` — the builder layer is where gratuitous abstraction creeps in, and PHP's weaker type system makes it tempting to over-engineer around the missing generics.
- **Test-parity subagent (Explore)**: same scope as Checkpoint 1 but for `lang/`. Compare against `../ArchUnit/archunit/src/test/java/com/tngtech/archunit/lang/`. The DSL has the densest test coverage in the Java suite (one test per syntax element × predicate × condition); falling behind here is the single biggest parity risk.

### Phase C — PHPUnit integration + first end-to-end (1 session)

This is where we prove the thing actually works as a testing tool.

1. `#[AnalyzeClasses(paths: […], excludeTests: true)]` attribute.
2. PHPUnit extension that reads the attribute, imports classes once per test class, caches `PhpClasses` keyed on paths + file-hash-sum.
3. `#[ArchTest]` attribute on static methods that take a `PhpClasses` parameter.
4. End-to-end: a small PHP example project (the port's own `examples/` dir) with a few rules that pass and one that deliberately fails. Rules exercise namespace, inheritance, attribute-based, trait-usage, and `dependOnClassesThat` predicates.

**🔍 Checkpoint 3 — after Phase C.** Three reviews:
- **general-purpose agent**: runs the example project, confirms rules fire, confirms failure messages are readable and point to file + line.
- **Code-reviewer subagent**: specifically reviews the PHPUnit extension for: caching correctness (stale-cache risk), test-isolation bugs, failure-message quality.
- **Test-parity subagent (Explore)**: compare PHPUnit-extension tests against `../ArchUnit/archunit-junit5/src/test/`. Confirm parity of: cache hit/miss scenarios, `#[AnalyzeClasses]` option handling, `#[ArchTest]` discovery, error reporting on misconfigured tests.

**🎯 This is the MVP cutoff for a first tagged release.** A user can write meaningful architecture tests at this point. Further phases extend toward full Java ArchUnit parity, which is the eventual goal.

### Phase D — Library rules (2–3 sessions for MVP slice; more for full parity)

Port the high-leverage library rules. The first four are the MVP slice; 5–7 round out D; full-parity items (PlantUML, metrics, modules) are listed under Phase E.

**MVP slice of D (ships with the first release):**

1. **`Architectures::layeredArchitecture()`** — the single most-used ArchUnit feature.
2. **`DependencyRules`** — `NO_CLASSES_SHOULD_DEPEND_ON_UPPER_PACKAGES` analogue for namespaces.
3. **`GeneralCodingRules`** — port the spirit, not the letter. Java's examples (no `java.util.logging`, no generic exception catching) are Java-flavored; the PHP version covers PHP-flavored smells: no direct `$_GET`/`$_POST`/`$_REQUEST` outside designated layers, no `var_dump`/`dd`, no `die`/`exit`, no `eval`, no error-suppression with `@`, no `global` keyword.
4. **`Architectures::onionArchitecture()`.**

**Remainder of D (post-MVP, on the road to full parity):**

5. **Slices** (`dependencies/Slices`) — group-by-pattern, detect cycles between groups.
6. **Cycle detection** (`cycle_detection/`) — extract from slices, expose standalone.
7. **Freeze** (`freeze/FreezingArchRule`) — violation-store decorator, file-backed by default.

**🔍 Checkpoint 4 — after Phase D.** Two reviews:
- **general-purpose agent**: side-by-side — take 5–10 rules from Java ArchUnit's user guide, express each in PHP, diff the ergonomics. Surface any DSL gaps before they harden.
- **Test-parity subagent (Explore)**: compare each ported library rule's tests against the corresponding Java tests under `archunit/src/test/java/com/tngtech/archunit/library/`. Layered architecture and slices have unusually deep edge-case coverage in the Java suite — confirm the PHP port matches.

**🔍 Checkpoint 5 — final test-parity sweep before MVP release.** One review:
- **Test-parity subagent (Explore)**: Whole-suite diff. Walk every Java test file under `../ArchUnit/archunit/src/test/java/` and confirm a PHP counterpart exists, is intentionally dropped (with documented reason), or is scheduled for phase E. Also: list any behaviors in Java production code that lack tests on either side — close those gaps in the PHP port. Output: a markdown checklist of test-file pairs (Java path ↔ PHP path ↔ status) that becomes part of the v1 release notes.

### Phase E — Full-parity items (post-MVP, session-by-session)

These complete the journey to full Java ArchUnit parity:

- **`library/plantuml/`** — PlantUML diagram parser; rules defined visually, enforced against code.
- **`library/metrics/`** — Lakos metrics, cumulative component dependency, afferent/efferent coupling.
- **`library/modules/`** — ArchModules API for declaring and enforcing module boundaries.
- **Generated API docs** — the Java project publishes a user guide; the PHP port should too.
- **Example projects** — small Symfony and Laravel apps with architecture tests, as reference material.
- **Performance pass** — profile the importer on a 10k-class codebase, fix hotspots, add a benchmark suite.

---

## Files & starting points (for Phase A kickoff)

When Phase A begins, the entry points to mirror from Java:
- `com/tngtech/archunit/core/domain/JavaClass.java` → `src/Core/Domain/PhpClass.php`
- `com/tngtech/archunit/core/domain/properties/*` → `src/Core/Domain/Properties/*`
- `com/tngtech/archunit/core/importer/ClassFileImporter.java` → `src/Core/Importer/ClassFileImporter.php`
- `com/tngtech/archunit/core/importer/JavaClassProcessor.java` → `src/Core/Importer/ReferenceExtractingVisitor.php` (different shape — PHP-Parser visitor rather than ASM ClassVisitor)
- `com/tngtech/archunit/base/DescribedPredicate.java` → `src/Base/DescribedPredicate.php`

All Java paths above are under `../ArchUnit/archunit/src/main/java/`.

Target directory for the PHP port: this repository (currently empty).

---

## Verification

- Each phase ends with its own PHPUnit suite green on PHP 8.4, plus PHPStan max + Psalm level 1 clean.
- Each phase's PR/merge requires **test parity** with the corresponding Java tests (per "Test strategy" above) — verified by the per-phase test-parity subagent review.
- After Phase C: the example project in `examples/` runs via `vendor/bin/phpunit examples/` and produces readable pass/fail output.
- After Phase D: the port runs against **itself** — we write ArchUnit-PHP rules that test ArchUnit-PHP's own internal boundaries (`ArchUnitPhp\Internal\*` not imported outside the package, `ArchUnitPhp\Core\Domain` doesn't depend on `ArchUnitPhp\Lang`, etc.). Classic dogfooding.
- Subagent checkpoints as listed above — five of them, concentrated at phase boundaries, including a final whole-suite test-parity sweep before the MVP release.
