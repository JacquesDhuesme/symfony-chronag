<?php

namespace App\Controller\Api;

use App\DTO\Request\AccessRequestStatusRequest;
use App\Entity\User;
use App\Enum\AccessRequestStatus;
use App\Repository\AccessRequestRepository;
use App\Repository\UserRepository;
use App\Repository\WorkspaceRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/superadmin')]
#[IsGranted('ROLE_SUPERADMIN')]
#[OA\Tag(name: 'SuperAdmin')]
class SuperAdminController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly WorkspaceRepository $workspaceRepository,
        private readonly AccessRequestRepository $accessRequestRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailService $emailService,
    ) {
    }

    #[Route('/users', name: 'api_superadmin_users', methods: ['GET'])]
    #[OA\Get(
        summary: 'Liste des utilisateurs',
        description: 'Retourne la liste de tous les utilisateurs avec leurs workspaces (SUPERADMIN uniquement)'
    )]
    #[OA\Response(
        response: 200,
        description: 'Liste des utilisateurs',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'string'),
                    new OA\Property(property: 'email', type: 'string'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'role', type: 'string'),
                    new OA\Property(
                        property: 'workspaces',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'id', type: 'string'),
                                new OA\Property(property: 'name', type: 'string'),
                            ]
                        )
                    ),
                ]
            )
        )
    )]
    public function listUsers(): JsonResponse
    {
        $users = $this->userRepository->findAllWithWorkspaces();

        $data = array_map(fn(User $u) => [
            'id' => $u->getId()->toString(),
            'email' => $u->getEmail(),
            'name' => $u->getName(),
            'role' => $u->getRole()->value,
            'workspaces' => array_map(fn($w) => [
                'id' => $w->getId()->toString(),
                'name' => $w->getName(),
            ], $u->getWorkspaces()->toArray()),
        ], $users);

        return $this->json($data);
    }

    #[Route('/users/{userId}/workspaces/{workspaceId}', name: 'api_superadmin_add_user_workspace', methods: ['POST'])]
    #[OA\Post(
        summary: 'Ajouter un utilisateur à un workspace',
        description: 'Ajoute un utilisateur à un workspace (SUPERADMIN uniquement)'
    )]
    #[OA\Parameter(
        name: 'userId',
        in: 'path',
        description: 'ID de l\'utilisateur',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Parameter(
        name: 'workspaceId',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Utilisateur ajouté au workspace',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Utilisateur ajouté au workspace.'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'L\'utilisateur est déjà membre de ce workspace')]
    #[OA\Response(response: 404, description: 'Utilisateur ou workspace non trouvé')]
    public function addUserToWorkspace(string $userId, string $workspaceId): JsonResponse
    {
        $user = $this->userRepository->find($userId);
        if (!$user) {
            return $this->json([
                'error' => true,
                'message' => 'Utilisateur non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $workspace = $this->workspaceRepository->find($workspaceId);
        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        if ($user->hasAccessToWorkspace($workspace)) {
            return $this->json([
                'error' => true,
                'message' => 'L\'utilisateur est déjà membre de ce workspace.',
                'code' => 400,
            ], Response::HTTP_BAD_REQUEST);
        }

        $user->addWorkspace($workspace);
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Utilisateur ajouté au workspace.',
        ]);
    }

    #[Route('/users/{userId}/workspaces/{workspaceId}', name: 'api_superadmin_remove_user_workspace', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Retirer un utilisateur d\'un workspace',
        description: 'Retire un utilisateur d\'un workspace (SUPERADMIN uniquement)'
    )]
    #[OA\Parameter(
        name: 'userId',
        in: 'path',
        description: 'ID de l\'utilisateur',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Parameter(
        name: 'workspaceId',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Utilisateur retiré du workspace',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Utilisateur retiré du workspace.'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'L\'utilisateur n\'est pas membre de ce workspace')]
    #[OA\Response(response: 404, description: 'Utilisateur ou workspace non trouvé')]
    public function removeUserFromWorkspace(string $userId, string $workspaceId): JsonResponse
    {
        $user = $this->userRepository->find($userId);
        if (!$user) {
            return $this->json([
                'error' => true,
                'message' => 'Utilisateur non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $workspace = $this->workspaceRepository->find($workspaceId);
        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        if (!$user->hasAccessToWorkspace($workspace)) {
            return $this->json([
                'error' => true,
                'message' => 'L\'utilisateur n\'est pas membre de ce workspace.',
                'code' => 400,
            ], Response::HTTP_BAD_REQUEST);
        }

        $user->removeWorkspace($workspace);
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Utilisateur retiré du workspace.',
        ]);
    }

    #[Route('/access-requests', name: 'api_superadmin_access_requests', methods: ['GET'])]
    #[OA\Get(
        summary: 'Liste des demandes d\'accès',
        description: 'Retourne la liste de toutes les demandes d\'accès (SUPERADMIN uniquement)'
    )]
    #[OA\Response(
        response: 200,
        description: 'Liste des demandes d\'accès',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'string'),
                    new OA\Property(
                        property: 'user',
                        properties: [
                            new OA\Property(property: 'id', type: 'string'),
                            new OA\Property(property: 'email', type: 'string'),
                            new OA\Property(property: 'name', type: 'string'),
                        ],
                        type: 'object'
                    ),
                    new OA\Property(
                        property: 'workspace',
                        properties: [
                            new OA\Property(property: 'id', type: 'string'),
                            new OA\Property(property: 'name', type: 'string'),
                        ],
                        type: 'object'
                    ),
                    new OA\Property(property: 'status', type: 'string'),
                    new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                ]
            )
        )
    )]
    public function listAccessRequests(): JsonResponse
    {
        $requests = $this->accessRequestRepository->findAllWithRelations();

        $data = array_map(fn($r) => [
            'id' => $r->getId()->toString(),
            'user' => [
                'id' => $r->getUser()->getId()->toString(),
                'email' => $r->getUser()->getEmail(),
                'name' => $r->getUser()->getName(),
            ],
            'workspace' => [
                'id' => $r->getWorkspace()->getId()->toString(),
                'name' => $r->getWorkspace()->getName(),
            ],
            'status' => $r->getStatus()->value,
            'createdAt' => $r->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], $requests);

        return $this->json($data);
    }

    #[Route('/access-requests/{id}', name: 'api_superadmin_update_access_request', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Traiter une demande d\'accès',
        description: 'Approuve ou rejette une demande d\'accès (SUPERADMIN uniquement)'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID de la demande d\'accès',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: AccessRequestStatusRequest::class))
    )]
    #[OA\Response(
        response: 200,
        description: 'Demande traitée',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Demande d\'accès approuvée.'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides ou demande déjà traitée')]
    #[OA\Response(response: 404, description: 'Demande d\'accès non trouvée')]
    public function updateAccessRequest(
        string $id,
        #[MapRequestPayload] AccessRequestStatusRequest $request
    ): JsonResponse {
        $accessRequest = $this->accessRequestRepository->find($id);

        if (!$accessRequest) {
            return $this->json([
                'error' => true,
                'message' => 'Demande d\'accès non trouvée.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        if ($accessRequest->getStatus() !== AccessRequestStatus::PENDING) {
            return $this->json([
                'error' => true,
                'message' => 'Cette demande a déjà été traitée.',
                'code' => 400,
            ], Response::HTTP_BAD_REQUEST);
        }

        $status = $request->getStatusEnum();

        if ($status === AccessRequestStatus::APPROVED) {
            $accessRequest->approve();
            // Add user to workspace
            $user = $accessRequest->getUser();
            $workspace = $accessRequest->getWorkspace();
            $user->addWorkspace($workspace);
            $message = 'Demande d\'accès approuvée.';
        } else {
            $accessRequest->reject();
            $message = 'Demande d\'accès rejetée.';
        }

        $this->entityManager->flush();

        // Send notification email
        $this->emailService->sendAccessRequestProcessedNotification($accessRequest);

        return $this->json([
            'message' => $message,
        ]);
    }
}
