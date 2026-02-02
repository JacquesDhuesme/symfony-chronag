<?php

namespace App\Security\Voter;

use App\Entity\Event;
use App\Entity\User;
use App\Entity\Workspace;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class EventVoter extends Voter
{
    public const VIEW = 'EVENT_VIEW';
    public const EDIT = 'EVENT_EDIT';
    public const DELETE = 'EVENT_DELETE';
    public const CREATE = 'EVENT_CREATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($attribute === self::CREATE) {
            return $subject instanceof Workspace;
        }

        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Event;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        // SuperAdmin can do everything
        if ($user->isSuperAdmin()) {
            return true;
        }

        return match ($attribute) {
            self::CREATE => $this->canCreate($subject, $user),
            self::VIEW => $this->canView($subject, $user),
            self::EDIT => $this->canEdit($subject, $user),
            self::DELETE => $this->canDelete($subject, $user),
            default => false,
        };
    }

    private function canCreate(Workspace $workspace, User $user): bool
    {
        return $user->isAdmin() && $user->hasAccessToWorkspace($workspace);
    }

    private function canView(Event $event, User $user): bool
    {
        $workspace = $event->getWorkspace();
        return $workspace && $user->hasAccessToWorkspace($workspace);
    }

    private function canEdit(Event $event, User $user): bool
    {
        $workspace = $event->getWorkspace();
        return $workspace && $user->isAdmin() && $user->hasAccessToWorkspace($workspace);
    }

    private function canDelete(Event $event, User $user): bool
    {
        $workspace = $event->getWorkspace();
        return $workspace && $user->isAdmin() && $user->hasAccessToWorkspace($workspace);
    }
}
