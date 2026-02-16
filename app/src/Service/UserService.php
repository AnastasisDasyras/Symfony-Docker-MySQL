<?php

namespace App\Service;

use App\DTO\Request\CreateUserRequest;
use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\EmailAlreadyExistsException;
use App\Exception\ValidationException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly UserRepository $userRepository,
    ) {
    }

    public function createUser(CreateUserRequest $dto): User
    {
        $this->validateDto($dto);

        if ($this->userRepository->emailExists($dto->email)) {
            throw new EmailAlreadyExistsException();
        }

        $user = new User();
        $user->setEmail($dto->email);
        $user->setRole(UserRole::from($dto->role));
        $user->setFirstName($dto->firstName);
        $user->setLastName($dto->lastName);
        $user->setPassword($this->passwordHasher->hashPassword($user, $dto->password));

        if ($dto->phoneNumber !== null) {
            $user->setPhoneNumber($dto->phoneNumber);
        }

        if ($dto->isActive !== null) {
            $user->setIsActive($dto->isActive);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $details = [];
            foreach ($errors as $error) {
                $details[] = [
                    'field' => $error->getPropertyPath(),
                    'message' => $error->getMessage(),
                ];
            }

            throw new ValidationException('Invalid request parameters', $details);
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function validateDto(CreateUserRequest $dto): void
    {
        $errors = $this->validator->validate($dto);
        if (count($errors) === 0) {
            return;
        }

        $details = [];
        foreach ($errors as $error) {
            $details[] = [
                'field' => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        $message = count($errors) === 1
            ? $errors[0]->getMessage()
            : 'Invalid request parameters';

        throw new ValidationException($message, $details);
    }
}
