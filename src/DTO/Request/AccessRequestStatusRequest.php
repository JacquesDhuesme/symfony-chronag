<?php

namespace App\DTO\Request;

use App\Enum\AccessRequestStatus;
use Symfony\Component\Validator\Constraints as Assert;

class AccessRequestStatusRequest
{
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(
        choices: ['APPROVED', 'REJECTED'],
        message: 'Le statut doit être APPROVED ou REJECTED.'
    )]
    public ?string $status = null;

    public function getStatusEnum(): AccessRequestStatus
    {
        return AccessRequestStatus::from($this->status);
    }
}
