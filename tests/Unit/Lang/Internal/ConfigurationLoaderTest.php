<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Internal;

use ArchUnitPhp\Lang\ArchConfiguration;
use ArchUnitPhp\Lang\Internal\ConfigurationLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConfigurationLoader::class)]
final class ConfigurationLoaderTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $envSnapshot = [];

    /** @var list<string> */
    private array $tempPaths = [];

    private string $cwdSnapshot = '';

    #[\Override]
    protected function setUp(): void
    {
        $cwd = getcwd();
        $this->cwdSnapshot = $cwd !== false ? $cwd : sys_get_temp_dir();
        $this->envSnapshot = [
            'ARCHUNIT_CONFIG' => getenv('ARCHUNIT_CONFIG'),
            'ARCHUNIT_ARCH_RULE_FAIL_ON_EMPTY_SHOULD' => getenv('ARCHUNIT_ARCH_RULE_FAIL_ON_EMPTY_SHOULD'),
            'ARCHUNIT_FOO_BAR' => getenv('ARCHUNIT_FOO_BAR'),
        ];
        foreach (array_keys($this->envSnapshot) as $key) {
            putenv($key);
        }
    }

    #[\Override]
    protected function tearDown(): void
    {
        foreach ($this->envSnapshot as $key => $value) {
            if ($value === false) {
                putenv($key);
            } else {
                putenv("$key=$value");
            }
        }
        chdir($this->cwdSnapshot);
        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            } elseif (is_dir($path)) {
                @rmdir($path);
            }
        }
        $this->tempPaths = [];
        ArchConfiguration::reset();
    }

    public function test_returns_empty_map_when_nothing_is_configured(): void
    {
        $tmp = $this->makeIsolatedDir();
        chdir($tmp);

        self::assertSame([], ConfigurationLoader::resolve());
    }

    public function test_loads_archunit_php_from_explicit_env_var(): void
    {
        $configPath = $this->writeConfig(['my.key' => 'value-from-file']);
        putenv("ARCHUNIT_CONFIG=$configPath");

        $resolved = ConfigurationLoader::resolve();

        self::assertSame('value-from-file', $resolved['my.key'] ?? null);
    }

    public function test_walks_upwards_for_archunit_php(): void
    {
        $tmp = $this->makeIsolatedDir();
        $nested = $tmp . DIRECTORY_SEPARATOR . 'src';
        mkdir($nested);
        $this->tempPaths[] = $nested;

        $configPath = $tmp . DIRECTORY_SEPARATOR . 'archunit.php';
        file_put_contents($configPath, "<?php\nreturn ['walk.up' => 'yes'];\n");
        $this->tempPaths[] = $configPath;

        chdir($nested);

        self::assertSame('yes', ConfigurationLoader::resolve()['walk.up'] ?? null);
    }

    public function test_walk_stops_at_composer_json_repo_root(): void
    {
        $tmp = $this->makeIsolatedDir();
        $repo = $tmp . DIRECTORY_SEPARATOR . 'repo';
        $deeper = $repo . DIRECTORY_SEPARATOR . 'src';
        mkdir($repo);
        $this->tempPaths[] = $repo;
        mkdir($deeper);
        $this->tempPaths[] = $deeper;

        // composer.json marks repo root; archunit.php sits OUTSIDE it.
        file_put_contents($repo . DIRECTORY_SEPARATOR . 'composer.json', '{}');
        $this->tempPaths[] = $repo . DIRECTORY_SEPARATOR . 'composer.json';
        file_put_contents($tmp . DIRECTORY_SEPARATOR . 'archunit.php', "<?php\nreturn ['outside' => 'true'];\n");
        $this->tempPaths[] = $tmp . DIRECTORY_SEPARATOR . 'archunit.php';

        chdir($deeper);

        self::assertArrayNotHasKey('outside', ConfigurationLoader::resolve());
    }

    public function test_env_var_overrides_file_value(): void
    {
        $configPath = $this->writeConfig(['archRule.failOnEmptyShould' => 'true']);
        putenv("ARCHUNIT_CONFIG=$configPath");
        putenv('ARCHUNIT_ARCH_RULE_FAIL_ON_EMPTY_SHOULD=false');

        $resolved = ConfigurationLoader::resolve();

        self::assertSame('false', $resolved['archRule.failOnEmptyShould'] ?? null);
    }

    public function test_env_var_normalizes_unknown_keys_using_lowercase_dot_form(): void
    {
        putenv('ARCHUNIT_CONFIG=' . $this->writeConfig([]));
        putenv('ARCHUNIT_FOO_BAR=baz');

        $resolved = ConfigurationLoader::resolve();

        self::assertSame('baz', $resolved['foo.bar'] ?? null);
    }

    public function test_returns_empty_when_explicit_path_unreadable(): void
    {
        putenv('ARCHUNIT_CONFIG=/nonexistent/path/archunit.php');
        $tmp = $this->makeIsolatedDir();
        chdir($tmp);

        self::assertSame([], ConfigurationLoader::resolve());
    }

    public function test_archunit_php_returning_non_array_is_ignored(): void
    {
        $tmp = $this->makeIsolatedDir();
        chdir($tmp);
        $configPath = $tmp . DIRECTORY_SEPARATOR . 'archunit.php';
        file_put_contents($configPath, "<?php\nreturn 'not-an-array';\n");
        $this->tempPaths[] = $configPath;

        self::assertSame([], ConfigurationLoader::resolve());
    }

    public function test_arch_configuration_picks_up_env_var_after_reload(): void
    {
        $tmp = $this->makeIsolatedDir();
        chdir($tmp);
        ArchConfiguration::reset();

        putenv('ARCHUNIT_ARCH_RULE_FAIL_ON_EMPTY_SHOULD=false');
        ArchConfiguration::reset();

        self::assertFalse(ArchConfiguration::get()->archRuleFailOnEmptyShould());
    }

    /**
     * @param array<string, string> $config
     */
    private function writeConfig(array $config): string
    {
        $tmp = $this->makeIsolatedDir();
        $configPath = $tmp . DIRECTORY_SEPARATOR . 'archunit.php';
        $exported = var_export($config, true);
        file_put_contents($configPath, "<?php\nreturn $exported;\n");
        $this->tempPaths[] = $configPath;
        return $configPath;
    }

    private function makeIsolatedDir(): string
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'archunit-php-config-' . uniqid('', true);
        mkdir($base);
        $this->tempPaths[] = $base;
        return $base;
    }
}
