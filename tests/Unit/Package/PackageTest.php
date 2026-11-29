<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, ParameterBag, layout, language files and media,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Tests\Unit\Package;

use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const NAME = 'plg_system_qlaccessibility';

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/qlaccessibility.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'qlaccessibility.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $file, string $tag = 'en-GB'): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$tag/$file is not a valid ini file");

        return $strings;
    }

    /** @return list<\SimpleXMLElement> */
    private static function fields(): array
    {
        return self::manifest()->xpath('//fields[@name="params"]//field[@type!="note" and @type!="spacer"]');
    }

    private static function getter(string $param): string
    {
        return 'get' . str_replace(' ', '', ucwords(str_replace('_', ' ', $param)));
    }

    public function testManifestIsASystemPluginWithServiceProvider(): void
    {
        $xml = self::manifest();

        $this->assertSame('plugin', (string) $xml['type']);
        $this->assertSame('system', (string) $xml['group']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Plugin\System\Qlaccessibility', (string) $xml->namespace);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@plugin="qlaccessibility"]')[0]);
        $provider = (string) file_get_contents(self::ROOT . '/services/provider.php');
        $this->assertStringContainsString("PluginHelper::getPlugin('system', 'qlaccessibility')", $provider);
        $this->assertStringContainsString('use Hoochicken\Plugin\System\Qlaccessibility\Extension\Qlaccessibility;', $provider);
    }

    public function testFilesFoldersAndMediaListedInManifestExist(): void
    {
        $xml = self::manifest();
        foreach ($xml->files->children() as $node) {
            $this->assertFileExists(self::ROOT . '/' . $node);
        }
        foreach ($xml->media->children() as $node) {
            $this->assertFileExists(self::ROOT . '/media/' . $node);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
        $this->assertSame(self::NAME, (string) $xml->media['destination']);
    }

    public function testAssetRegistryPointsToExistingFiles(): void
    {
        $registry = json_decode((string) file_get_contents(self::ROOT . '/media/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(self::NAME, $registry['name']);
        $this->assertSame((string) self::manifest()->version, $registry['version']);
        $types = [];
        foreach ($registry['assets'] as $asset) {
            $this->assertSame(self::NAME, $asset['name']);
            // "<ext>/<file>.<css|js>" is served from media/<ext>/<css|js>/<file>
            [$extension, $file] = explode('/', $asset['uri'], 2);
            $this->assertSame(self::NAME, $extension);
            $folder = 'style' === $asset['type'] ? 'css' : 'js';
            $this->assertFileExists(self::ROOT . "/media/$folder/$file");
            $types[] = $asset['type'];
        }
        $this->assertEqualsCanonicalizing(['style', 'script'], $types);
    }

    public function testAllLanguageKeysAreTranslated(): void
    {
        $sources = file_get_contents(self::ROOT . '/qlaccessibility.xml');
        foreach (['src', 'tmpl'] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . "/$folder", \FilesystemIterator::SKIP_DOTS)) as $file) {
                $sources .= file_get_contents((string) $file);
            }
        }
        preg_match_all('/\bPLG_SYSTEM_QLACCESSIBILITY[A-Z0-9_]*/', $sources, $matches);

        foreach (['en-GB', 'de-DE'] as $tag) {
            $strings = self::ini(self::NAME . '.ini', $tag) + self::ini(self::NAME . '.sys.ini', $tag);
            $missing = array_diff(array_unique($matches[0]), array_keys($strings));
            $this->assertSame([], array_values($missing), "language keys used but not translated in $tag");
        }
    }

    public function testLanguagesHaveTheSameKeys(): void
    {
        foreach ([self::NAME . '.ini', self::NAME . '.sys.ini'] as $file) {
            $this->assertSame(array_keys(self::ini($file)), array_keys(self::ini($file, 'de-DE')), $file);
        }
        $this->assertArrayHasKey('PLG_SYSTEM_QLACCESSIBILITY_DESCRIPTION', self::ini(self::NAME . '.sys.ini'));
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/' . self::NAME . '.xml');
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertSame('qlaccessibility', (string) $update->update->element);
        $this->assertSame('system', (string) $update->update->folder);
        $this->assertStringContainsString("/hoochicken/plg_system_qlaccessibility/archive/refs/tags/v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
        $this->assertSame('8.3', (string) $update->update->php_minimum);
        $this->assertStringContainsString('hoochicken/plg_system_qlaccessibility/main/_jupdate/' . self::NAME . '.xml', (string) self::manifest()->updateservers->server);
    }

    public function testEveryParamHasAGetterWithTheManifestDefault(): void
    {
        $class = new \ReflectionClass(ParameterBag::class);
        $names = [];
        foreach (self::fields() as $field) {
            $name = (string) $field['name'];
            $names[] = $name;
            $getter = self::getter($name);
            $this->assertTrue($class->hasMethod($getter), "ParameterBag::$getter() missing");

            $parameter = $class->getMethod($getter)->getParameters()[0] ?? null;
            $this->assertNotNull($parameter, "ParameterBag::$getter() has no \$default");
            $expected = (string) $field['default'];
            $actual = $parameter->getDefaultValue();
            $this->assertSame(
                $expected,
                \is_bool($actual) ? ($actual ? '1' : '0') : (\is_float($actual) ? rtrim(rtrim(number_format($actual, 3, '.', ''), '0'), '.') : (string) $actual),
                "default of $name: manifest and ParameterBag::$getter() differ",
            );
        }
        $this->assertSame(array_unique($names), $names, 'duplicate param names');
    }

    public function testDefaultsOfTheGettersAreValidValues(): void
    {
        // a default outside its own whitelist / range would silently be "corrected"
        $bag = new ParameterBag(new \Joomla\Registry\Registry([]));
        $filled = [];
        foreach (self::fields() as $field) {
            $filled[(string) $field['name']] = (string) $field['default'];
        }
        $explicit = new ParameterBag(new \Joomla\Registry\Registry($filled));
        foreach (self::fields() as $field) {
            $getter = self::getter((string) $field['name']);
            $this->assertSame($bag->$getter(), $explicit->$getter(), "$getter(): the manifest default is not accepted as a value");
        }
    }

    public function testListOptionsAreAcceptedByTheParameterBag(): void
    {
        foreach (self::manifest()->xpath('//field[@type="list"]') as $field) {
            $name = (string) $field['name'];
            $getter = self::getter($name);
            foreach ($field->option as $option) {
                $value = (string) $option['value'];
                $result = (new ParameterBag(new \Joomla\Registry\Registry([$name => $value])))->$getter();
                $this->assertSame($value, \is_float($result) ? (string) $result : $result, "$name: option '$value' is rejected");
            }
        }
    }

    public function testPluginLanguageKeyIsTheExtensionName(): void
    {
        $this->assertSame('PLG_SYSTEM_QLACCESSIBILITY', (string) self::manifest()->name);
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $relative = substr($path, \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$path];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
