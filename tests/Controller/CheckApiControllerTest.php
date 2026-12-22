<?php

namespace App\Tests\Controller;

use App\Entity\CheckResult;
use App\Entity\CheckStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CheckApiControllerTest extends WebTestCase
{
    private const API = '/api/devices/xdj-rr/checks';

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->executeStatement('DELETE FROM check_result');
    }

    public function testEmptyListIsAnObject(): void
    {
        $this->client->request('GET', self::API);

        self::assertResponseIsSuccessful();
        self::assertSame('{"device":"xdj-rr","checks":{}}', $this->client->getResponse()->getContent());
    }

    public function testFaultIsStoredAndListed(): void
    {
        $saved = $this->put('d1-pad1', ['status' => 'fault', 'symptoms' => ['Triggers twice', 'Triggers twice'], 'note' => '  every third press ']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('fault', $saved['status']);
        self::assertSame(['Triggers twice'], $saved['symptoms']);
        self::assertSame('every third press', $saved['note']);

        $checks = $this->listChecks();
        self::assertSame(['d1-pad1'], array_keys($checks));
        self::assertSame('fault', $checks['d1-pad1']['status']);
    }

    public function testChangingAResultUpdatesTheSameRow(): void
    {
        $this->put('ch1-hi', ['status' => 'fault', 'symptoms' => ['Jumps']]);
        $this->put('ch1-hi', ['status' => 'ok']);

        $checks = $this->listChecks();
        self::assertCount(1, $checks);
        self::assertSame(['status' => 'ok', 'symptoms' => []], array_intersect_key($checks['ch1-hi'], ['status' => 1, 'symptoms' => 1]));
    }

    public function testChangingAResultMovesItsDate(): void
    {
        $before = new \DateTimeImmutable('2026-11-15 10:00:00');
        $this->store('ch1-hi', $before);
        self::assertSame($before->format(\DateTimeInterface::ATOM), $this->listChecks()['ch1-hi']['updatedAt']);

        $saved = $this->put('ch1-hi', ['status' => 'ok']);

        self::assertGreaterThan($before, new \DateTimeImmutable($saved['updatedAt']));
    }

    public function testResultOfARemovedControlIsNotListed(): void
    {
        $this->store('removed-control', new \DateTimeImmutable());

        self::assertSame([], $this->listChecks());
    }

    public function testBlankResultDeletesTheRow(): void
    {
        $this->put('ch1-hi', ['status' => 'ok']);
        $this->put('ch1-hi', ['status' => 'untested']);

        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->listChecks());
    }

    public function testUntestedWithNoteIsKept(): void
    {
        $this->put('ch1-hi', ['status' => 'untested', 'note' => 'check after cleaning']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('untested', $this->listChecks()['ch1-hi']['status']);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, int}>
     */
    public static function rejectedWrites(): iterable
    {
        yield 'missing status' => ['ch1-hi', ['note' => 'dark since May'], 422];
        yield 'misspelt status' => ['ch1-hi', ['state' => 'fault', 'symptoms' => [], 'note' => ''], 422];
        yield 'symptoms without a fault' => ['ch1-hi', ['status' => 'ok', 'symptoms' => ['Jumps']], 422];
        yield 'symptom of another kind' => ['ch1-hi', ['status' => 'fault', 'symptoms' => ['LED dead']], 422];
        yield 'unknown status' => ['ch1-hi', ['status' => 'broken'], 422];
        yield 'note too long' => ['ch1-hi', ['status' => 'fault', 'note' => str_repeat('x', 501)], 422];
        yield 'symptoms not strings' => ['ch1-hi', ['status' => 'fault', 'symptoms' => [42]], 422];
        yield 'too many symptoms' => ['ch1-hi', ['status' => 'fault', 'symptoms' => array_fill(0, 21, 'Jumps')], 422];
        yield 'unknown control' => ['no-such-control', ['status' => 'ok'], 404];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('rejectedWrites')]
    public function testInvalidWriteIsRejectedAndNothingStored(string $controlId, array $body, int $status): void
    {
        $this->put($controlId, $body);

        self::assertResponseStatusCodeSame($status);
        self::assertSame([], $this->listChecks());
    }

    public function testUnknownDeviceIs404(): void
    {
        $this->client->request('GET', '/api/devices/no-such-device/checks');

        self::assertResponseStatusCodeSame(404);
    }

    private function store(string $controlId, \DateTimeImmutable $updatedAt): void
    {
        $result = new CheckResult('xdj-rr', $controlId);
        $result->update(CheckStatus::Fault, [], '', $updatedAt);
        $this->entityManager->persist($result);
        $this->entityManager->flush();
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function put(string $controlId, array $body): array
    {
        $this->client->request('PUT', self::API.'/'.$controlId, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
        $content = (string) $this->client->getResponse()->getContent();

        return '' === $content ? [] : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function listChecks(): array
    {
        $this->client->request('GET', self::API);

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['checks'];
    }
}
