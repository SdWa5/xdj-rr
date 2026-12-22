<?php

namespace App\Command;

use App\Device\DeviceCatalog;
use App\Repository\CheckResultRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Prints the marked results of a device, as a table for people or as JSON for scripts and agents.
 *
 * Notes are free text, so they go out escaped or raw. The console formatter would swallow tags like <info>.
 */
#[AsCommand(name: 'app:checks:report', description: 'Lists the marked controls of a device, faults first')]
final class ChecksReportCommand
{
    public function __construct(
        private readonly DeviceCatalog $catalog,
        private readonly CheckResultRepository $results,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Device slug, the file name in devices/ without .yaml')]
        string $device,
        #[Option(description: 'Output format: table or json')]
        string $format = 'table',
    ): int {
        $definition = $this->catalog->get($device);
        if (null === $definition) {
            $io->error(\sprintf('There is no device "%s". Known: %s.', $device, implode(', ', array_keys($this->catalog->all()))));

            return Command::INVALID;
        }
        if (!\in_array($format, ['table', 'json'], true)) {
            $io->error('The format must be table or json.');

            return Command::INVALID;
        }

        $controls = $definition->controls();
        $rows = [];
        foreach ($this->results->findByDeviceIndexed($device) as $controlId => $result) {
            if (!isset($controls[$controlId])) {
                continue;
            }
            $rows[] = $controls[$controlId] + $result->toArray();
        }
        // Faults first, then by the order of the device file
        $order = array_flip(array_keys($controls));
        usort($rows, static fn (array $left, array $right): int => [('fault' === $left['status']) ? 0 : 1, $order[$left['id']]]
            <=> [('fault' === $right['status']) ? 0 : 1, $order[$right['id']]]);

        $faults = \count(array_filter($rows, static fn (array $row): bool => 'fault' === $row['status']));
        $checked = \count(array_filter($rows, static fn (array $row): bool => 'untested' !== $row['status']));

        if ('json' === $format) {
            $io->writeln(json_encode([
                'device' => $device,
                'total' => \count($controls),
                'checked' => $checked,
                'faults' => $faults,
                'checks' => array_map(static fn (array $row): array => [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'group' => $row['group'],
                    'mode' => $row['mode'],
                    'status' => $row['status'],
                    'symptoms' => $row['symptoms'],
                    'note' => $row['note'],
                    'updatedAt' => $row['updatedAt'],
                ], $rows),
            ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }

        $io->title($definition->title());
        $io->text(\sprintf('%d of %d controls checked, faults: %d.', $checked, \count($controls), $faults));
        if ([] !== $rows) {
            $io->table(
                ['Mode', 'Group', 'Control', 'Status', 'Symptoms', 'Note'],
                array_map(static fn (array $row): array => array_map(OutputFormatter::escape(...), [
                    $row['mode'],
                    $row['group'],
                    $row['name'],
                    $row['status'],
                    implode(', ', $row['symptoms']),
                    $row['note'],
                ]), $rows),
            );
        }

        return Command::SUCCESS;
    }
}
