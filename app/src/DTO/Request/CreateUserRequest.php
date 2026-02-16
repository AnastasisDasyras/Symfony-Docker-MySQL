<?php

namespace App\DTO\Request;

use App\Enum\UserRole;
use App\Exception\ValidationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Email is required')]
        #[Assert\Email]
        public readonly string $email,

        #[Assert\NotBlank(message: 'Password is required')]
        #[Assert\Length(min: 8, minMessage: 'Password must be at least 8 characters')]
        public readonly string $password,

        #[Assert\NotBlank(message: 'Role is required')]
        #[Assert\Choice(callback: [UserRole::class, 'values'], message: 'Role must be one of: CARER, MANAGER, ADMIN')]
        public readonly string $role,

        #[Assert\NotBlank(message: 'FirstName is required')]
        #[Assert\Length(max: 100)]
        public readonly string $firstName,

        #[Assert\NotBlank(message: 'LastName is required')]
        #[Assert\Length(max: 100)]
        public readonly string $lastName,

        #[Assert\Regex(pattern: '/^\+?[1-9]\d{1,14}$/', message: 'Phone number must be in E.164 format')]
        public readonly ?string $phoneNumber = null,

        public readonly ?bool $isActive = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            throw new ValidationException('Invalid JSON payload');
        }

        $requiredFields = ['email', 'password', 'role', 'firstName', 'lastName'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new ValidationException(
                    'Invalid request parameters',
                    [['field' => $field, 'message' => ucfirst($field) . ' is required']],
                );
            }
        }

        return new self(
            email: $data['email'],
            password: $data['password'],
            role: $data['role'],
            firstName: $data['firstName'],
            lastName: $data['lastName'],
            phoneNumber: $data['phoneNumber'] ?? null,
            isActive: $data['isActive'] ?? null,
        );
    }
}
