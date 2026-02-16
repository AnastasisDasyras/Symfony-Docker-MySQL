<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Clean database
        $this->entityManager->createQuery('DELETE FROM App\Entity\User')->execute();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }

    private function createAdminUser(): User
    {
        $admin = new User();
        $admin->setEmail('admin@example.com');
        $admin->setRole('ADMIN');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'AdminPass123!'));

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        return $admin;
    }

    private function getAdminToken(): string
    {
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'admin@example.com',
            'password' => 'AdminPass123!',
        ]));

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        return $responseData['token'];
    }

    public function testCreateUserAsAdmin(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'carer@example.com',
            'password' => 'CarerPass123!',
            'role' => 'CARER',
            'firstName' => 'Jane',
            'lastName' => 'Smith',
            'phoneNumber' => '+447700900123',
            'isActive' => true,
        ]));

        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals('carer@example.com', $responseData['email']);
        $this->assertEquals('CARER', $responseData['role']);
        $this->assertEquals('Jane', $responseData['firstName']);
        $this->assertEquals('Smith', $responseData['lastName']);
        $this->assertEquals('+447700900123', $responseData['phoneNumber']);
        $this->assertTrue($responseData['isActive']);
        $this->assertArrayHasKey('createdAt', $responseData);

        // Verify user was created in database
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'carer@example.com']);
        $this->assertNotNull($user);
        $this->assertEquals(\App\Enum\UserRole::CARER, $user->getRole());
    }

    public function testCreateUserWithoutAuthentication(): void
    {
        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'carer@example.com',
            'password' => 'CarerPass123!',
            'role' => 'CARER',
            'firstName' => 'Jane',
            'lastName' => 'Smith',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCreateUserAsNonAdmin(): void
    {
        // Create a carer user
        $carer = new User();
        $carer->setEmail('carer@example.com');
        $carer->setRole('CARER');
        $carer->setFirstName('Carer');
        $carer->setLastName('User');
        $carer->setPassword($this->passwordHasher->hashPassword($carer, 'CarerPass123!'));

        $this->entityManager->persist($carer);
        $this->entityManager->flush();

        // Get carer token
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'carer@example.com',
            'password' => 'CarerPass123!',
        ]));

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $token = $responseData['token'];

        // Try to create user as carer
        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'newuser@example.com',
            'password' => 'NewPass123!',
            'role' => 'CARER',
            'firstName' => 'New',
            'lastName' => 'User',
        ]));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateUserWithMissingFields(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'incomplete@example.com',
            // Missing required fields
        ]));

        $this->assertResponseStatusCodeSame(400);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('VALIDATION_ERROR', $responseData['error']);
    }

    public function testCreateUserWithDuplicateEmail(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        // Create first user
        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'duplicate@example.com',
            'password' => 'Pass123!',
            'role' => 'CARER',
            'firstName' => 'First',
            'lastName' => 'User',
        ]));

        $this->assertResponseStatusCodeSame(201);

        // Try to create second user with same email
        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'duplicate@example.com',
            'password' => 'Pass123!',
            'role' => 'CARER',
            'firstName' => 'Second',
            'lastName' => 'User',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('VALIDATION_ERROR', $responseData['error']);
        $this->assertStringContainsString('already exists', $responseData['message']);
    }

    public function testCreateUserWithInvalidRole(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'Pass123!',
            'role' => 'INVALID_ROLE',
            'firstName' => 'Test',
            'lastName' => 'User',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('VALIDATION_ERROR', $responseData['error']);
    }

    public function testCreateUserWithShortPassword(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        $this->client->request('POST', '/api/v1/users', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'short',
            'role' => 'CARER',
            'firstName' => 'Test',
            'lastName' => 'User',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('VALIDATION_ERROR', $responseData['error']);
        $this->assertStringContainsString('at least 8 characters', $responseData['message']);
    }

    public function testCreateUserWithAllRoles(): void
    {
        $this->createAdminUser();
        $token = $this->getAdminToken();

        $roles = ['CARER', 'MANAGER', 'ADMIN'];

        foreach ($roles as $role) {
            $this->client->request('POST', '/api/v1/users', [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            ], json_encode([
                'email' => 'test-' . strtolower($role) . '@example.com',
                'password' => 'Pass123!',
                'role' => $role,
                'firstName' => 'Test',
                'lastName' => $role,
            ]));

            $this->assertResponseStatusCodeSame(201);

            $responseData = json_decode($this->client->getResponse()->getContent(), true);
            $this->assertEquals($role, $responseData['role']);
        }
    }
}
