<?php

namespace App\Tests\Entity;

use App\Entity\Event;
use App\Entity\Workspace;
use PHPUnit\Framework\TestCase;

class EventTest extends TestCase
{
    public function testEventCreation(): void
    {
        $event = new Event();
        $event->setName('Test Event');
        $event->setDescription('Test event description');

        $this->assertNotNull($event->getId());
        $this->assertEquals('Test Event', $event->getName());
        $this->assertEquals('Test event description', $event->getDescription());
    }

    public function testEventWorkspaceRelation(): void
    {
        $event = new Event();
        $event->setName('Test Event');
        $event->setDescription('Test description');

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $this->assertNull($event->getWorkspace());

        $event->setWorkspace($workspace);
        $this->assertEquals($workspace, $event->getWorkspace());
    }

    public function testTimestamps(): void
    {
        $event = new Event();

        $this->assertInstanceOf(\DateTimeImmutable::class, $event->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $event->getUpdatedAt());
    }
}
