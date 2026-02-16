<?php

namespace App\DTO\Response;

use App\Entity\User;

final readonly class UserResponse
{
    public function __construct(
        public int $id,
        public string $email,
        public string $role,
        public string $firstName,
        public string $lastName,
        public ?string $phoneNumber,
        public bool $isActive,
        public array $assignedClients,
        public string $createdAt,
        public ?string $updatedAt,
        public ?string $lastLoginAt,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self(
            id: $user->getId(),
            email: $user->getEmail(),
            role: $user->getRole()->value,
            firstName: $user->getFirstName(),
            lastName: $user->getLastName(),
            phoneNumber: $user->getPhoneNumber(),
            isActive: $user->isActive(),
            assignedClients: $user->getAssignedClients(),
            createdAt: $user->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            updatedAt: $user->getUpdatedAt()?->format('Y-m-d\TH:i:s\Z'),
            lastLoginAt: $user->getLastLoginAt()?->format('Y-m-d\TH:i:s\Z'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'role' => $this->role,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'phoneNumber' => $this->phoneNumber,
            'isActive' => $this->isActive,
            'assignedClients' => $this->assignedClients,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
            'lastLoginAt' => $this->lastLoginAt,
        ];
    }
}
