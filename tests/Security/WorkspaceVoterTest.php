<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\UserRole;
use App\Security\Voter\WorkspaceVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class WorkspaceVoterTest extends TestCase
{
    private WorkspaceVoter $voter;

    protected function setUp(): void
    {
        $this->voter = new WorkspaceVoter();
    }

    private function createToken(User $user): TokenInterface
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        return $token;
    }

    public function testSuperAdminCanDoEverything(): void
    {
        $user = new User();
        $user->setEmail('superadmin@test.com');
        $user->setName('Super Admin');
        $user->setRole(UserRole::SUPERADMIN);

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, null, [WorkspaceVoter::CREATE]));
    }

    public function testAdminCanCreateAndEdit(): void
    {
        $user = new User();
        $user->setEmail('admin@test.com');
        $user->setName('Admin');
        $user->setRole(UserRole::ADMIN);

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        // Add user to workspace
        $user->addWorkspace($workspace);

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, null, [WorkspaceVoter::CREATE]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::DELETE]));
    }

    public function testAdminCannotEditWorkspaceWithoutAccess(): void
    {
        $user = new User();
        $user->setEmail('admin@test.com');
        $user->setName('Admin');
        $user->setRole(UserRole::ADMIN);

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        // User NOT added to workspace

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::EDIT]));
    }

    public function testRegularUserCanOnlyView(): void
    {
        $user = new User();
        $user->setEmail('user@test.com');
        $user->setName('User');
        $user->setRole(UserRole::USER);

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $user->addWorkspace($workspace);

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [WorkspaceVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, null, [WorkspaceVoter::CREATE]));
    }

    public function testRegularUserCannotViewWithoutAccess(): void
    {
        $user = new User();
        $user->setEmail('user@test.com');
        $user->setName('User');
        $user->setRole(UserRole::USER);

        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        // User NOT added to workspace

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [WorkspaceVoter::VIEW]));
    }
}
