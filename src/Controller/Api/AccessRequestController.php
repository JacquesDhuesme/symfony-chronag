<?php

namespace App\Controller\Api;

use App\Entity\AccessRequest;
use App\Entity\User;
use App\Repository\AccessRequestRepository;
use App\Repository\WorkspaceRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Demandes d\'accès')]
class AccessRequestController extends AbstractController
{
    public function __construct(
        private readonly AccessRequestRepository $accessRequestRepository,
        private readonly WorkspaceRepository $workspaceRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailService $emailService,
    ) {
    }

    #[Route('/api/workspaces/{id}/request-access', name: 'api_workspace_request_access', methods: ['POST'])]
    #[OA\Post(
        summary: 'Demander l\'accès à un workspace',
        description: 'Crée une demande d\'accès à un workspace'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Demande envoyée',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Demande d\'accès envoyée.'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Demande déjà existante')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function requestAccess(string $id): JsonResponse
    {
        $workspace = $this->workspaceRepository->find($id);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        /** @var User $user */
        $user = $this->getUser();

        // Check if user already has access
        if ($user->hasAccessToWorkspace($workspace)) {
            return $this->json([
                'error' => true,
                'message' => 'Vous avez déjà accès à ce workspace.',
                'code' => 400,
            ], Response::HTTP_BAD_REQUEST);
        }

        // Check if there's already a pending request
        $existingRequest = $this->accessRequestRepository->findPendingByUserAndWorkspace($user, $workspace);
        if ($existingRequest) {
            return $this->json([
                'error' => true,
                'message' => 'Une demande d\'accès est déjà en cours pour ce workspace.',
                'code' => 400,
            ], Response::HTTP_BAD_REQUEST);
        }

        $accessRequest = new AccessRequest();
        $accessRequest->setUser($user);
        $accessRequest->setWorkspace($workspace);

        $this->entityManager->persist($accessRequest);
        $this->entityManager->flush();

        // Send email notification to workspace admins
        $this->emailService->sendAccessRequestNotification($accessRequest);

        return $this->json([
            'message' => 'Demande d\'accès envoyée.',
        ]);
    }
}
