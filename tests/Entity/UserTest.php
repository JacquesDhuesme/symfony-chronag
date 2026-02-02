<?php

namespace App\Tests\Entity;

use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\UserRole;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testUserCreation(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setName('Test User');
        $user->setPassword('hashedpassword');

        $this->assertNotNull($user->getId());
        $this->assertEquals('test@example.com', $user->getEmail());
        $this->assertEquals('Test User', $user->getName());
        $this->assertEquals('hashedpassword', $user->getPassword());
        $this->assertEquals(UserRole::USER, $user->getRole());
    }

    public function testUserIdentifier(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');

        $this->assertEquals('test@example.com', $user->getUserIdentifier());
    }

    public function testUserRoles(): void
    {
        $user = new User();

        // Default role
        $this->assertContains('ROLE_USER', $user->getRoles());

        // Admin role
        $user->setRole(UserRole::ADMIN);
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_USER', $user->getRoles());

        // SuperAdmin role
        $user->setRole(UserRole::SUPERADMIN);
        $this->assertContains('ROLE_SUPERADMIN', $user->getRoles());
    }

    public function testIsAdmin(): void
    {
        $user = new User();

        $this->assertFalse($user->isAdmin());

        $user->setRole(UserRole::ADMIN);
        $this->assertTrue($user->isAdmin());

        $user->setRole(UserRole::SUPERADMIN);
        $this->assertTrue($user->isAdmin());
    }

    public function testIsSuperAdmin(): void
    {
        $user = new User();

        $this->assertFalse($user->isSuperAdmin());

        $user->setRole(UserRole::SUPERADMIN);
        $this->assertTrue($user->isSuperAdmin());

        $user->setRole(UserRole::ADMIN);
        $this->assertFalse($user->isSuperAdmin());
    }

    public function testWorkspaceAccess(): void
    {
        $user = new User();
        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $this->assertFalse($user->hasAccessToWorkspace($workspace));

        $user->addWorkspace($workspace);
        $this->assertTrue($user->hasAccessToWorkspace($workspace));
        $this->assertCount(1, $user->getWorkspaces());

        $user->removeWorkspace($workspace);
        $this->assertFalse($user->hasAccessToWorkspace($workspace));
        $this->assertCount(0, $user->getWorkspaces());
    }

    public function testTimestamps(): void
    {
        $user = new User();

        $this->assertInstanceOf(\DateTimeImmutable::class, $user->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $user->getUpdatedAt());
    }
}
