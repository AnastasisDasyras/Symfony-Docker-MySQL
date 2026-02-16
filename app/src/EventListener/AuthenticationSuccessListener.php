<?php

namespace App\EventListener;

use App\DTO\Response\UserResponse;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;

class AuthenticationSuccessListener
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        // Update last login timestamp
        $user->setLastLoginAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        // Add user data to the response
        $data = $event->getData();
        $data['user'] = UserResponse::fromEntity($user)->toArray();
        $data['expiresIn'] = 3600;

        $event->setData($data);
    }
}
