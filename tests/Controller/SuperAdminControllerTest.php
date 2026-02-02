<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SuperAdminControllerTest extends WebTestCase
{
    public function testListUsersWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/superadmin/users');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAddUserToWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/superadmin/users/user-id/workspaces/workspace-id');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testRemoveUserFromWorkspaceWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('DELETE', '/api/superadmin/users/user-id/workspaces/workspace-id');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testListAccessRequestsWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/superadmin/access-requests');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testUpdateAccessRequestWithoutAuth(): void
    {
        $client = static::createClient();

        $client->request('PUT', '/api/superadmin/access-requests/request-id', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'status' => 'APPROVED',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }
}
