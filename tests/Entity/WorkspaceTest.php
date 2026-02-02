<?php

namespace App\Tests\Entity;

use App\Entity\Event;
use App\Entity\User;
use App\Entity\Workspace;
use PHPUnit\Framework\TestCase;

class WorkspaceTest extends TestCase
{
    public function testWorkspaceCreation(): void
    {
        $workspace = new Workspace();
        $workspace->setName('Test Workspace');
        $workspace->setDescription('A test workspace description');

        $this->assertNotNull($workspace->getId());
        $this->assertEquals('Test Workspace', $workspace->getName());
        $this->assertEquals('A test workspace description', $workspace->getDescription());
    }

    public function testAddAndRemoveUser(): void
    {
        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $user = new User();
        $user->setEmail('test@example.com');
        $user->setName('Test User');

        $workspace->addUser($user);
        $this->assertCount(1, $workspace->getUsers());
        $this->assertTrue($workspace->getUsers()->contains($user));
        $this->assertTrue($user->hasAccessToWorkspace($workspace));

        $workspace->removeUser($user);
        $this->assertCount(0, $workspace->getUsers());
        $this->assertFalse($user->hasAccessToWorkspace($workspace));
    }

    public function testAddAndRemoveEvent(): void
    {
        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $event = new Event();
        $event->setName('Test Event');
        $event->setDescription('Test description');

        $workspace->addEvent($event);
        $this->assertCount(1, $workspace->getEvents());
        $this->assertTrue($workspace->getEvents()->contains($event));
        $this->assertEquals($workspace, $event->getWorkspace());

        $workspace->removeEvent($event);
        $this->assertCount(0, $workspace->getEvents());
    }

    public function testTimestamps(): void
    {
        $workspace = new Workspace();

        $this->assertInstanceOf(\DateTimeImmutable::class, $workspace->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $workspace->getUpdatedAt());
    }
}
