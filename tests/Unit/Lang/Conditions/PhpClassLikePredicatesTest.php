<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Conditions;

use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpClassLikePredicates::class)]
final class PhpClassLikePredicatesTest extends TestCase
{
    public function test_namespace_matches_exact(): void
    {
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App\\Foo', 'App\\Foo'));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('App\\Foo', 'App\\Bar'));
    }

    public function test_namespace_dotted_form_equivalent_to_backslash(): void
    {
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App.Foo', 'App\\Foo'));
    }

    public function test_namespace_double_dot_matches_zero_or_more_segments(): void
    {
        // `..api..` matches anywhere `api` appears as a segment.
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('..api..', 'App\\api'));
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('..api..', 'App\\api\\v1'));
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('..api..', 'api\\internal'));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('..api..', 'App\\Service'));
    }

    public function test_namespace_trailing_double_dot_matches_subnamespaces(): void
    {
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App..', 'App'));
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App..', 'App\\Foo'));
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App..', 'App\\Foo\\Bar'));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('App..', 'NotApp'));
    }

    public function test_namespace_single_star_matches_one_segment(): void
    {
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('App.*.Service', 'App\\X\\Service'));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('App.*.Service', 'App\\Service'));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('App.*.Service', 'App\\X\\Y\\Service'));
    }

    public function test_namespace_root_namespace_matches_only_double_dot(): void
    {
        self::assertTrue(PhpClassLikePredicates::namespaceIdentifierMatches('..', ''));
        self::assertFalse(PhpClassLikePredicates::namespaceIdentifierMatches('App', ''));
    }
}
