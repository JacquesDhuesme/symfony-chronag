<?php

namespace App\Tests\Security;

use App\Entity\Event;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\UserRole;
use App\Security\Voter\EventVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class EventVoterTest extends TestCase
{
    private EventVoter $voter;

    protected function setUp(): void
    {
        $this->voter = new EventVoter();
    }

    private function createToken(User $user): TokenInterface
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        return $token;
    }

    private function createEventWithWorkspace(): array
    {
        $workspace = new Workspace();
        $workspace->setName('Test Workspace');

        $event = new Event();
        $event->setName('Test Event');
        $event->setDescription('Test description');
        $event->setWorkspace($workspace);

        return [$event, $workspace];
    }

    public function testSuperAdminCanDoEverything(): void
    {
        $user = new User();
        $user->setEmail('superadmin@test.com');
        $user->setName('Super Admin');
        $user->setRole(UserRole::SUPERADMIN);

        [$event, $workspace] = $this->createEventWithWorkspace();

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [EventVoter::CREATE]));
    }

    public function testAdminWithAccessCanManageEvents(): void
    {
        $user = new User();
        $user->setEmail('admin@test.com');
        $user->setName('Admin');
        $user->setRole(UserRole::ADMIN);

        [$event, $workspace] = $this->createEventWithWorkspace();
        $user->addWorkspace($workspace);

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $workspace, [EventVoter::CREATE]));
    }

    public function testAdminWithoutAccessCannotManageEvents(): void
    {
        $user = new User();
        $user->setEmail('admin@test.com');
        $user->setName('Admin');
        $user->setRole(UserRole::ADMIN);

        [$event, $workspace] = $this->createEventWithWorkspace();
        // User NOT added to workspace

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [EventVoter::CREATE]));
    }

    public function testRegularUserCanOnlyView(): void
    {
        $user = new User();
        $user->setEmail('user@test.com');
        $user->setName('User');
        $user->setRole(UserRole::USER);

        [$event, $workspace] = $this->createEventWithWorkspace();
        $user->addWorkspace($workspace);

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $event, [EventVoter::VIEW]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::EDIT]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::DELETE]));
        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $workspace, [EventVoter::CREATE]));
    }

    public function testRegularUserCannotViewWithoutAccess(): void
    {
        $user = new User();
        $user->setEmail('user@test.com');
        $user->setName('User');
        $user->setRole(UserRole::USER);

        [$event, $workspace] = $this->createEventWithWorkspace();
        // User NOT added to workspace

        $token = $this->createToken($user);

        $this->assertEquals(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $event, [EventVoter::VIEW]));
    }
}
