<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class EventControllerTest extends WebTestCase
{
    public function testListEventsWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/workspaces/123e4567-e89b-12d3-a456-426614174000/events');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testShowEventWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/events/123e4567-e89b-12d3-a456-426614174000');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCreateEventWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/workspaces/123e4567-e89b-12d3-a456-426614174000/events', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test Event',
            'description' => 'Test description',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testUpdateEventWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('PUT', '/api/events/123e4567-e89b-12d3-a456-426614174000', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Updated Event',
            'description' => 'Updated description',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testDeleteEventWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('DELETE', '/api/events/123e4567-e89b-12d3-a456-426614174000');

        $this->assertResponseStatusCodeSame(401);
    }
}
