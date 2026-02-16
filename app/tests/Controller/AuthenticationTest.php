<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthenticationTest extends WebTestCase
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

    public function testLoginWithValidCredentials(): void
    {
        // Create a test user
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setRole('CARER');
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'SecurePass123!'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Test login
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
        ]));

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $responseData = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('token', $responseData);
        $this->assertArrayHasKey('user', $responseData);
        $this->assertArrayHasKey('expiresIn', $responseData);
        $this->assertEquals(3600, $responseData['expiresIn']);

        // Verify user data
        $this->assertEquals('test@example.com', $responseData['user']['email']);
        $this->assertEquals('CARER', $responseData['user']['role']);
        $this->assertEquals('John', $responseData['user']['firstName']);
        $this->assertEquals('Doe', $responseData['user']['lastName']);
        $this->assertTrue($responseData['user']['isActive']);
    }

    public function testLoginWithInvalidCredentials(): void
    {
        // Create a test user
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setRole('CARER');
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'SecurePass123!'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Test login with wrong password
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'WrongPassword',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLoginWithNonExistentUser(): void
    {
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'nonexistent@example.com',
            'password' => 'SomePassword123!',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLoginUpdatesLastLoginTimestamp(): void
    {
        // Create a test user
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setRole('CARER');
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'SecurePass123!'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $userId = $user->getId();

        // Login
        $this->client->request('POST', '/api/v1/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
        ]));

        $this->assertResponseIsSuccessful();

        // Refresh user from database
        $this->entityManager->clear();
        $updatedUser = $this->entityManager->getRepository(User::class)->find($userId);

        $this->assertNotNull($updatedUser->getLastLoginAt());
    }
}
