<?php

namespace App\Tests\Device;

use App\Device\DeviceCatalog;
use App\Device\InvalidDeviceException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

final class DeviceCatalogTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/device-catalog-test-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testShippedXdjRrFileIsValidAndComplete(): void
    {
        $catalog = new DeviceCatalog(\dirname(__DIR__, 2).'/devices');
        $device = $catalog->get('xdj-rr');

        self::assertNotNull($device);
        self::assertSame('Pioneer XDJ-RR', $device->name());
        self::assertCount(118, $device->controls());
        self::assertSame(['No reaction', 'Triggers twice', 'Needs a hard press', 'LED dead'], $device->symptomsOf('d1-pad1'));
        self::assertSame('MODE 5', $device->controls()['d1-pad1']['mode']);
        self::assertSame([], $device->symptomsOf('no-such-control'));

        $client = $device->clientData();
        self::assertSame('xdj-rr', $client['slug']);
        self::assertSame(['slug', 'kinds', 'modes', 'map'], array_keys($client));
    }

    public function testMinimalDefinitionLoads(): void
    {
        $catalog = $this->catalogWith('mini', self::minimalDefinition());

        self::assertSame(['mini'], array_keys($catalog->all()));
        self::assertTrue($catalog->get('mini')?->hasControl('play'));
        self::assertNull($catalog->get('other'));
    }

    public function testEmptyOptionalTextCountsAsItsDefault(): void
    {
        $definition = self::minimalDefinition();
        $definition['summary'] = null;
        $definition['footer'] = null;
        $definition['intro']['note'] = null;
        $definition['kinds']['button'] += ['hint' => null, 'placeholder' => null];
        $definition['modes'][0] += ['how' => null, 'scale' => ['marks' => ['000'], 'label' => null]];
        $definition['modes'][0]['groups'][0]['items'][0]['extra'] = null;
        $definition['map'] += ['description' => null, 'heat_legend' => null];

        $device = $this->catalogWith('mini', $definition)->get('mini');

        self::assertNotNull($device);
        self::assertSame('', $device->summary());
        self::assertSame('What you saw', $device->definition()['kinds']['button']['placeholder']);
        self::assertStringNotContainsString('null', json_encode($device->definition(), \JSON_THROW_ON_ERROR));
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function brokenDefinitions(): iterable
    {
        yield 'missing title' => [static function (array $d): array {
            unset($d['title']);

            return $d;
        }, 'title'];
        yield 'unknown kind' => [static function (array $d): array {
            $d['modes'][0]['groups'][0]['items'][0]['kind'] = 'lever';

            return $d;
        }, 'unknown kind "lever"'];
        yield 'duplicate control id' => [static function (array $d): array {
            $d['modes'][0]['groups'][0]['items'][] = ['id' => 'play', 'name' => 'Again', 'kind' => 'button'];

            return $d;
        }, 'Control id "play" is used twice'];
        yield 'duplicate mode key' => [static function (array $d): array {
            $d['modes'][] = $d['modes'][0];

            return $d;
        }, 'Mode key "m1" is used twice'];
        yield 'duplicate panel key' => [static function (array $d): array {
            $d['map']['panels'][] = $d['map']['panels'][0];

            return $d;
        }, 'Panel key "front" is used twice'];
        yield 'invalid control id' => [static function (array $d): array {
            $d['modes'][0]['groups'][0]['items'][0]['id'] = 'Play Button';

            return $d;
        }, 'must be 1 to 64 characters'];
        yield 'shape names an unknown control' => [static function (array $d): array {
            $d['map']['panels'][0]['shapes'][] = ['type' => 'round', 'id' => 'ghost', 'cx' => 5, 'cy' => 5, 'r' => 3];

            return $d;
        }, 'unknown control "ghost"'];
        yield 'control missing from the map' => [static function (array $d): array {
            $d['modes'][0]['groups'][0]['items'][] = ['id' => 'stop', 'name' => 'Stop', 'kind' => 'button'];

            return $d;
        }, 'Control "stop" is neither on a map panel nor in map.off_panel'];
        yield 'shape lacks a field' => [static function (array $d): array {
            unset($d['map']['panels'][0]['shapes'][0]['w']);

            return $d;
        }, 'lacks "w"'];
        yield 'decoration with an id' => [static function (array $d): array {
            $d['map']['panels'][0]['shapes'][] = ['type' => 'decor', 'id' => 'play', 'x' => 1, 'y' => 1, 'w' => 2, 'h' => 2];

            return $d;
        }, 'must not have an id'];
        yield 'unknown shape type' => [static function (array $d): array {
            $d['map']['panels'][0]['shapes'][0]['type'] = 'lever';

            return $d;
        }, 'lever'];
        yield 'panel outside the grid areas' => [static function (array $d): array {
            $d['map']['panels'][0]['area'] = 'zz';

            return $d;
        }, 'uses the area "zz"'];
        yield 'uneven grid rows' => [static function (array $d): array {
            $d['map']['areas'] = ['main main', 'main'];

            return $d;
        }, 'row 2 has 1 cells'];
        yield 'off panel names an unknown control' => [static function (array $d): array {
            $d['map']['off_panel'] = [['id' => 'ghost', 'label' => 'Ghost']];

            return $d;
        }, 'map.off_panel names the unknown control "ghost"'];
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $break
     */
    #[DataProvider('brokenDefinitions')]
    public function testBrokenDefinitionFailsWithReason(callable $break, string $expectedMessage): void
    {
        $catalog = $this->catalogWith('broken', $break(self::minimalDefinition()));

        $this->expectException(InvalidDeviceException::class);
        $this->expectExceptionMessage($expectedMessage);
        $catalog->all();
    }

    public function testYamlSyntaxErrorNamesTheFile(): void
    {
        file_put_contents($this->directory.'/typo.yaml', "name: [unclosed\n");

        $this->expectException(InvalidDeviceException::class);
        $this->expectExceptionMessage('Device file typo.yaml is invalid');
        (new DeviceCatalog($this->directory))->all();
    }

    public function testFileMustHoldAMapping(): void
    {
        file_put_contents($this->directory.'/prose.yaml', "just a sentence\n");

        $this->expectException(InvalidDeviceException::class);
        $this->expectExceptionMessage('The file does not hold a mapping.');
        (new DeviceCatalog($this->directory))->all();
    }

    public function testFileNameMustBeASlug(): void
    {
        file_put_contents($this->directory.'/Bad_Name.yaml', Yaml::dump(self::minimalDefinition(), 8));

        $this->expectException(InvalidDeviceException::class);
        $this->expectExceptionMessage('The file name must be');
        (new DeviceCatalog($this->directory))->all();
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function catalogWith(string $slug, array $definition): DeviceCatalog
    {
        file_put_contents(\sprintf('%s/%s.yaml', $this->directory, $slug), Yaml::dump($definition, 8));

        return new DeviceCatalog($this->directory);
    }

    /**
     * @return array<string, mixed>
     */
    private static function minimalDefinition(): array
    {
        return [
            'name' => 'Mini player',
            'title' => 'Mini player check',
            'intro' => ['title' => 'Start', 'steps' => ['Switch it on.']],
            'kinds' => ['button' => ['symptoms' => ['No reaction']]],
            'modes' => [[
                'key' => 'm1',
                'badge' => 'MODE 1',
                'title' => 'Buttons',
                'groups' => [['name' => 'Front', 'items' => [['id' => 'play', 'name' => 'Play', 'kind' => 'button']]]],
            ]],
            'map' => [
                'columns' => '1fr',
                'areas' => ['main'],
                'panels' => [[
                    'key' => 'front',
                    'title' => 'Front',
                    'area' => 'main',
                    'width' => 100,
                    'height' => 50,
                    'shapes' => [['type' => 'button', 'id' => 'play', 'x' => 10, 'y' => 10, 'w' => 30, 'h' => 15, 'label' => 'PLAY']],
                ]],
            ],
        ];
    }
}
