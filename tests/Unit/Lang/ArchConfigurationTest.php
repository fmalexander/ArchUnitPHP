<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\ArchConfiguration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArchConfiguration::class)]
final class ArchConfigurationTest extends TestCase
{
    #[\Override]
    protected function setUp(): void
    {
        ArchConfiguration::reset();
    }

    #[\Override]
    protected function tearDown(): void
    {
        ArchConfiguration::reset();
    }

    public function test_default_failOnEmptyShould_is_true(): void
    {
        self::assertTrue(ArchConfiguration::get()->archRuleFailOnEmptyShould());
    }

    public function test_set_property_overrides_default(): void
    {
        ArchConfiguration::get()->setProperty('archRule.failOnEmptyShould', 'false');
        self::assertFalse(ArchConfiguration::get()->archRuleFailOnEmptyShould());
    }

    public function test_with_configuration_isolates_overrides_to_callback(): void
    {
        $before = ArchConfiguration::get()->archRuleFailOnEmptyShould();

        $insideCallback = ArchConfiguration::get()->withConfiguration(
            ['archRule.failOnEmptyShould' => 'false'],
            static fn (ArchConfiguration $config): bool => $config->archRuleFailOnEmptyShould(),
        );

        self::assertFalse($insideCallback);
        self::assertSame($before, ArchConfiguration::get()->archRuleFailOnEmptyShould(), 'state restored after callback');
    }

    public function test_with_configuration_restores_state_on_exception(): void
    {
        ArchConfiguration::get()->setProperty('archRule.failOnEmptyShould', 'true');

        try {
            ArchConfiguration::get()->withConfiguration(
                ['archRule.failOnEmptyShould' => 'false'],
                static function (): never {
                    throw new \RuntimeException('boom');
                },
            );
        } catch (\RuntimeException) {
            // expected — fall through to the post-finally state assertion
        }
        self::assertTrue(ArchConfiguration::get()->archRuleFailOnEmptyShould(), 'restored even after exception');
    }

    public function test_get_property_throws_for_missing_key(): void
    {
        $this->expectException(\OutOfBoundsException::class);
        ArchConfiguration::get()->getProperty('nope.does.not.exist');
    }

    public function test_get_property_or_default_returns_default(): void
    {
        self::assertSame('default', ArchConfiguration::get()->getPropertyOrDefault('nope', 'default'));
    }
}
