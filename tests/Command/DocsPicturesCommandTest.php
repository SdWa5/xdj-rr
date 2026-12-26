<?php

namespace App\Tests\Command;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class DocsPicturesCommandTest extends KernelTestCase
{
    private const string DOCS = __DIR__.'/../../docs';

    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/'.uniqid('docs-pictures-', true);
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->folder.'/*') ?: []);
        rmdir($this->folder);
        parent::tearDown();
    }

    public function testTheRepositoryHoldsWhatTheTemplatesDraw(): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('app:docs:pictures'));
        $tester->execute(['--output' => $this->folder]);

        $tester->assertCommandIsSuccessful();
        self::assertSame($this->pictures($this->folder), $this->pictures(self::DOCS.'/pictures'));
    }

    public function testEveryPictureIsWellFormedAndHasALightTwin(): void
    {
        $pictures = $this->pictures(self::DOCS.'/pictures');
        self::assertNotEmpty($pictures);

        foreach ($pictures as $name => $drawing) {
            $svg = new \DOMDocument();
            self::assertTrue($svg->loadXML($drawing), $name);
            self::assertGreaterThan(0, (int) $svg->documentElement?->getAttribute('width'), $name);
            self::assertGreaterThan(0, (int) $svg->documentElement?->getAttribute('height'), $name);
            self::assertArrayHasKey(str_replace(['-light', '.svg'], ['', '-light.svg'], $name), $pictures);
        }
    }

    public function testThePageShowsEveryPictureAndNumbersTheTableLikeTheUnit(): void
    {
        $page = (string) file_get_contents(self::DOCS.'/mods.md');
        $pictures = $this->pictures(self::DOCS.'/pictures');

        preg_match_all('/]\(pictures\/([\w-]+\.svg)\)/', $page, $shown);
        $drawn = array_filter(array_keys($pictures), static fn (string $name): bool => !str_ends_with($name, '-light.svg'));
        self::assertEqualsCanonicalizing(array_values($drawn), $shown[1]);

        preg_match_all('/^\| (\d+) \|/m', $page, $rows);
        preg_match_all('/<text[^>]*>(\d+)<\/text>/', $pictures['unit.svg'], $pins);
        self::assertSame(range(1, 9), array_values(array_unique(array_map(intval(...), $rows[1]))));
        self::assertEqualsCanonicalizing(array_values(array_unique($rows[1])), array_values(array_unique($pins[1])));
    }

    /**
     * @return array<string, string> The drawings of a folder by file name
     */
    private function pictures(string $folder): array
    {
        $pictures = [];
        foreach (glob($folder.'/*.svg') ?: [] as $file) {
            $pictures[basename($file)] = (string) file_get_contents($file);
        }

        return $pictures;
    }
}
