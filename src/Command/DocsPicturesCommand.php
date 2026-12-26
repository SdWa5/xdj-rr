<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

/**
 * Draws the pictures of docs/ as SVG, one for the dark and one for the light mode of the website.
 *
 * Every template templates/docs/NAME.svg.twig becomes NAME.svg and NAME-light.svg. What RRMODS draws itself comes from
 * tools/rrmods/drawn.json.
 */
#[AsCommand(name: 'app:docs:pictures', description: 'Draws the pictures of docs/ from the templates in templates/docs/')]
final class DocsPicturesCommand
{
    private const array MODES = [
        '' => ['ground' => '#08080c', 'ink' => '#f5f5f8', 'muted' => '#a5a5b4', 'line' => '#3f3f4e'],
        '-light' => ['ground' => '#f5f5f8', 'ink' => '#101018', 'muted' => '#55556a', 'line' => '#c4c4d0'],
    ];

    public function __construct(
        private readonly Environment $twig,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Folder for the pictures instead of docs/pictures/')]
        ?string $output = null,
    ): int {
        $output ??= $this->projectDir.'/docs/pictures';
        $rrmods = json_decode((string) file_get_contents($this->projectDir.'/tools/rrmods/drawn.json'), true, flags: \JSON_THROW_ON_ERROR);

        foreach (glob($this->projectDir.'/templates/docs/[!_]*.svg.twig') ?: [] as $template) {
            foreach (self::MODES as $suffix => $mode) {
                $file = $output.'/'.basename($template, '.svg.twig').$suffix.'.svg';
                $drawing = $this->twig->render('docs/'.basename($template), ['mode' => $mode, 'rrmods' => $rrmods]);
                $drawing = ltrim((string) preg_replace('/\n\s*\n/', "\n", $drawing));
                if (false === file_put_contents($file, $drawing)) {
                    $io->error(\sprintf('Cannot write %s.', $file));

                    return Command::FAILURE;
                }
                $io->writeln(\sprintf('%s: %d bytes', basename($file), \strlen($drawing)));
            }
        }

        return Command::SUCCESS;
    }
}
