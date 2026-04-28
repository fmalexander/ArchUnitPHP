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
- **Phase A — domain model + importer:** ⬜ not started.
- **Phase B — DSL core:** ⬜ not started.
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

## Subagent checkpoints

At the end of each phase, run the checkpoints listed in the strategy plan **before** starting the next phase. These are gates, not optional. A test-parity subagent review is part of every checkpoint.

## Don't

- Don't add features beyond what the current phase specifies.
- Don't introduce new runtime dependencies beyond the four foundation libraries above without explicit approval.
- Don't end a session mid-class or mid-test. Stop at sub-step boundaries with green tests, a commit, and an updated phase-status block here.
- Don't re-enter plan mode for resumption sessions within the same phase. Plan mode is for new phases.
- Don't run `composer install` automatically — the user should drive that on their machine.
