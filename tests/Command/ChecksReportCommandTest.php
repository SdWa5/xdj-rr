<?php

namespace App\Tests\Command;

use App\Entity\CheckResult;
use App\Entity\CheckStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ChecksReportCommandTest extends KernelTestCase
{
    private CommandTester $tester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->getConnection()->executeStatement('DELETE FROM check_result');

        $now = new \DateTimeImmutable('2026-11-15 10:00:00');
        $ok = new CheckResult('xdj-rr', 'ch1-hi');
        $ok->update(CheckStatus::Ok, [], '', $now);
        $fault = new CheckResult('xdj-rr', 'd1-pad1');
        $fault->update(CheckStatus::Fault, ['Triggers twice'], 'every third press', $now);
        $stale = new CheckResult('xdj-rr', 'removed-control');
        $stale->update(CheckStatus::Fault, [], '', $now);
        foreach ([$ok, $fault, $stale] as $result) {
            $entityManager->persist($result);
        }
        $entityManager->flush();

        $this->tester = new CommandTester((new Application($kernel))->find('app:checks:report'));
    }

    public function testTableListsFaultsFirst(): void
    {
        $this->tester->execute(['device' => 'xdj-rr']);

        $this->tester->assertCommandIsSuccessful();
        $display = $this->tester->getDisplay();
        self::assertStringContainsString('2 of 118 controls checked, faults: 1.', $display);
        self::assertLessThan(strpos($display, 'EQ HI'), strpos($display, 'Pad 1'));
        self::assertStringNotContainsString('removed-control', $display);
    }

    public function testJsonFormat(): void
    {
        $this->tester->execute(['device' => 'xdj-rr', '--format' => 'json']);

        $this->tester->assertCommandIsSuccessful();
        $report = json_decode($this->tester->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['device' => 'xdj-rr', 'total' => 118, 'checked' => 2, 'faults' => 1], array_slice($report, 0, 4));
        self::assertSame(['d1-pad1', 'ch1-hi'], array_column($report['checks'], 'id'));
        self::assertSame(['Triggers twice'], $report['checks'][0]['symptoms']);
    }

    public function testUnknownDeviceIsInvalid(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute(['device' => 'no-such-device']));
        self::assertStringContainsString('Known: xdj-rr', $this->tester->getDisplay());
    }

    public function testUnknownFormatIsInvalid(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute(['device' => 'xdj-rr', '--format' => 'xml']));
    }
}
