<?php

namespace App\Dto;

use App\Entity\CheckStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Request body of PUT /api/devices/{slug}/checks/{controlId}.
 *
 * Only the shape is validated here. Whether the symptoms belong to the control's kind depends on the device
 * file and is checked by CheckApiController.
 */
final class CheckInput
{
    /**
     * @param list<string> $symptoms
     */
    public function __construct(
        #[Assert\Choice(callback: [CheckStatus::class, 'values'])]
        public readonly string $status = 'untested',
        #[Assert\All([new Assert\Type('string')])]
        #[Assert\Count(max: 20)]
        public readonly array $symptoms = [],
        #[Assert\Length(max: 500)]
        public readonly string $note = '',
    ) {
    }
}
