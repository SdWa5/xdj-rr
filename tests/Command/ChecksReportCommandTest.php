<?php

namespace App\Tests\Command;

use App\Entity\CheckResult;
use App\Entity\CheckStatus;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ChecksReportCommandTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private CommandTester $tester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->executeStatement('DELETE FROM check_result');

        // The device file lists jog-ucom, d1-pad1, ch1-hi and the database sorts by id. Only faults first and then the
        // order of the device file gives ch1-hi, jog-ucom, d1-pad1.
        $this->store('d1-pad1', CheckStatus::Ok);
        $this->store('jog-ucom', CheckStatus::Ok);
        $this->store('ch1-hi', CheckStatus::Fault, ['Jumps'], 'at 2A0');
        $this->store('removed-control', CheckStatus::Fault);

        $this->tester = new CommandTester((new Application($kernel))->find('app:checks:report'));
    }

    public function testTableListsFaultsFirst(): void
    {
        $this->tester->execute(['device' => 'xdj-rr']);

        $this->tester->assertCommandIsSuccessful();
        $display = $this->tester->getDisplay();
        self::assertStringContainsString('3 of 118 controls checked, faults: 1.', $display);
        self::assertMatchesRegularExpression('/EQ HI.*JOG uCom.*Pad 1/s', $display);
        self::assertStringNotContainsString('removed-control', $display);
    }

    public function testJsonFormat(): void
    {
        $this->tester->execute(['device' => 'xdj-rr', '--format' => 'json']);

        $this->tester->assertCommandIsSuccessful();
        $report = json_decode($this->tester->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['device' => 'xdj-rr', 'total' => 118, 'checked' => 3, 'faults' => 1], array_slice($report, 0, 4));
        self::assertSame(['ch1-hi', 'jog-ucom', 'd1-pad1'], array_column($report['checks'], 'id'));
        self::assertSame(['Jumps'], $report['checks'][0]['symptoms']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notesWithConsoleMarkup(): iterable
    {
        yield 'formatter tags' => ['cable <info> loose </> again'];
        yield 'backslash before a tag' => ['C:\\<b>'];
    }

    #[DataProvider('notesWithConsoleMarkup')]
    public function testNoteIsReportedUnchanged(string $note): void
    {
        $this->store('ch1-low', CheckStatus::Fault, [], $note);

        $this->tester->execute(['device' => 'xdj-rr']);
        self::assertStringContainsString($note, $this->tester->getDisplay());

        $this->tester->execute(['device' => 'xdj-rr', '--format' => 'json']);
        $report = json_decode($this->tester->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertContains($note, array_column($report['checks'], 'note'));
    }

    public function testUnknownDeviceIsInvalid(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute(['device' => 'no-such-device']));
        self::assertMatchesRegularExpression('/Known: .*\bxdj-rr\b/', $this->tester->getDisplay());
    }

    public function testUnknownFormatIsInvalid(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute(['device' => 'xdj-rr', '--format' => 'xml']));
    }

    /**
     * @param list<string> $symptoms
     */
    private function store(string $controlId, CheckStatus $status, array $symptoms = [], string $note = ''): void
    {
        $result = new CheckResult('xdj-rr', $controlId);
        $result->update($status, $symptoms, $note, new \DateTimeImmutable());
        $this->entityManager->persist($result);
        $this->entityManager->flush();
    }
}
