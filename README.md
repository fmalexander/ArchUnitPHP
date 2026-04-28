# ArchUnitPhp

Architecture testing framework for PHP. A port of [ArchUnit](https://github.com/TNG/ArchUnit) (Java).

> **Status: pre-alpha.** Phase 0 scaffolding only — no public API yet. See [the strategy plan](https://github.com/) for the multi-phase port plan.

## Requirements

- Runtime: PHP 8.4 or higher
- Analyzes: PHP 8.0 or higher

## Goal

Write executable architecture rules as PHPUnit tests:

```php
ArchRuleDefinition::classes()
    ->that()->resideInNamespace('App\\Api\\..')
    ->should()->onlyDependOnClassesThat()->resideInNamespace('App\\Domain\\..')
    ->because('the API layer depends on the domain layer, never the other way round');
```

The framework parses your PHP source (without executing it), builds a typed graph of classes / interfaces / traits / enums and the references between them, then evaluates rules against that graph.

## License

Apache License 2.0 — same as upstream ArchUnit. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
