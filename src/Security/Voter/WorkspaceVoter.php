<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Workspace;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class WorkspaceVoter extends Voter
{
    public const VIEW = 'WORKSPACE_VIEW';
    public const EDIT = 'WORKSPACE_EDIT';
    public const DELETE = 'WORKSPACE_DELETE';
    public const CREATE = 'WORKSPACE_CREATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($attribute === self::CREATE) {
            return true;
        }

        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Workspace;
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
            self::CREATE => $user->isAdmin(),
            self::VIEW => $this->canView($subject, $user),
            self::EDIT => $this->canEdit($subject, $user),
            self::DELETE => false, // Only SuperAdmin can delete
            default => false,
        };
    }

    private function canView(Workspace $workspace, User $user): bool
    {
        return $user->hasAccessToWorkspace($workspace);
    }

    private function canEdit(Workspace $workspace, User $user): bool
    {
        return $user->isAdmin() && $user->hasAccessToWorkspace($workspace);
    }
}
