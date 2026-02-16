<?php

namespace App\Controller;

use App\DTO\Request\CreateUserRequest;
use App\DTO\Response\UserResponse;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1')]
class UserController extends AbstractController
{
    #[Route('/users', name: 'api_users_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, UserService $userService): JsonResponse
    {
        $dto = CreateUserRequest::fromRequest($request);
        $user = $userService->createUser($dto);

        return $this->json(UserResponse::fromEntity($user)->toArray(), Response::HTTP_CREATED);
    }
}
