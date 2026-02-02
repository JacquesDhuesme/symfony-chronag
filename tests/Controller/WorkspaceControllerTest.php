<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class WorkspaceControllerTest extends WebTestCase
{
    public function testListWorkspacesWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/workspaces');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testShowWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/workspaces/123e4567-e89b-12d3-a456-426614174000');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testCreateWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/workspaces', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test Workspace',
            'description' => 'Test description',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testUpdateWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('PUT', '/api/workspaces/123e4567-e89b-12d3-a456-426614174000', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Updated Workspace',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testDeleteWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('DELETE', '/api/workspaces/123e4567-e89b-12d3-a456-426614174000');

        $this->assertResponseStatusCodeSame(401);
    }
}
