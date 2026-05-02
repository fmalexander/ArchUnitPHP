# ArchUnitPhp Examples

A small sample project showing how to write architecture tests with
ArchUnitPhp from a real PHPUnit suite.

## Layout

```
src/
├── Api/            # delivery / HTTP layer
├── Application/    # use cases, application services
├── Domain/         # entities, value objects, ports (interfaces)
└── Infrastructure/ # adapters (repository implementations, etc.)
tests/
└── ArchitectureTest.php
```

`Domain/` carries an `#[HighRisk]` attribute, a `Persistable` trait, and an
`OrderRepository` interface — all referenced by rules in
`tests/ArchitectureTest.php`.

## Running

```sh
composer install
vendor/bin/phpunit
```

You should see five passing tests and one **deliberate failure**:

```
testApiDoesNotReachIntoInfrastructure
Architecture Violation [Priority: MEDIUM] - Rule 'no classes that reside in
namespace 'Example\Api\..' should depend on classes that reside in namespace
'Example\Infrastructure\..', because Controllers should depend on Application
services, not Infrastructure adapters' was violated …
```

This is intentional: `Api/OrderController.php` constructs
`Infrastructure/InMemoryOrderRepository` directly, breaking the layered
architecture. Remove the `new InMemoryOrderRepository()` (and inject the
dependency instead) to make the rule pass.

## What each rule shows

- **`testApiClassesResideInApiNamespace`** — naming + namespace.
- **`testRepositoryImplementationsLiveInInfrastructure`** — interface
  implementation as a class predicate.
- **`testHighRiskMarkerIsOnlyOnDomainClasses`** — PHP attribute as a class
  predicate.
- **`testPersistableTraitIsOnlyUsedInDomain`** — trait usage as a class
  predicate.
- **`testDomainHasNoOutboundDependencies`** — outbound-dependency rule across
  namespaces.
- **`testApiDoesNotReachIntoInfrastructure`** — the deliberate failure;
  showcases violation rendering.
