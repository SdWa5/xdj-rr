<?php

namespace App\Entity;

use App\Repository\CheckResultRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The marked result of one control of one device: status, the symptom chips picked for a fault, and a note.
 *
 * Device and control are stored by their ids from the device file, so renaming a control in the file keeps its
 * result while changing its id drops it from the page.
 */
#[ORM\Entity(repositoryClass: CheckResultRepository::class)]
#[ORM\Table(name: 'check_result')]
#[ORM\UniqueConstraint(name: 'uniq_check_result_device_control', columns: ['device', 'control_id'])]
class CheckResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 16, enumType: CheckStatus::class)]
    private CheckStatus $status = CheckStatus::Untested;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $symptoms = [];

    #[ORM\Column(length: 500)]
    private string $note = '';

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\Column(length: 64)]
        private string $device,
        #[ORM\Column(length: 64)]
        private string $controlId,
    ) {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @param list<string> $symptoms
     */
    public function update(CheckStatus $status, array $symptoms, string $note, \DateTimeImmutable $now): void
    {
        $this->status = $status;
        $this->symptoms = $symptoms;
        $this->note = $note;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDevice(): string
    {
        return $this->device;
    }

    public function getControlId(): string
    {
        return $this->controlId;
    }

    public function getStatus(): CheckStatus
    {
        return $this->status;
    }

    /**
     * @return list<string>
     */
    public function getSymptoms(): array
    {
        return $this->symptoms;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return array{status: string, symptoms: list<string>, note: string, updatedAt: string}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'symptoms' => $this->symptoms,
            'note' => $this->note,
            'updatedAt' => $this->updatedAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
