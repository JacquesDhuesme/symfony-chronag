<?php

namespace App\Controller\Api;

use App\DTO\Request\WorkspaceRequest;
use App\Entity\User;
use App\Entity\Workspace;
use App\Repository\WorkspaceRepository;
use App\Security\Voter\WorkspaceVoter;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/workspaces')]
#[OA\Tag(name: 'Workspaces')]
class WorkspaceController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceRepository $workspaceRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_workspaces_list', methods: ['GET'])]
    #[OA\Get(
        summary: 'Liste des workspaces',
        description: 'Retourne la liste des workspaces accessibles par l\'utilisateur connecté'
    )]
    #[OA\Response(
        response: 200,
        description: 'Liste des workspaces',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'string'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                ]
            )
        )
    )]
    public function list(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        // SuperAdmin sees all workspaces
        if ($user->isSuperAdmin()) {
            $workspaces = $this->workspaceRepository->findAll();
        } else {
            $workspaces = $this->workspaceRepository->findByUser($user);
        }

        $data = array_map(fn(Workspace $w) => [
            'id' => $w->getId()->toString(),
            'name' => $w->getName(),
            'description' => $w->getDescription(),
        ], $workspaces);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'api_workspaces_show', methods: ['GET'])]
    #[OA\Get(
        summary: 'Détail d\'un workspace',
        description: 'Retourne les détails d\'un workspace avec ses événements'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Détail du workspace',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(
                    property: 'events',
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'string'),
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'description', type: 'string'),
                        ]
                    )
                ),
            ]
        )
    )]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function show(string $id): JsonResponse
    {
        $workspace = $this->workspaceRepository->findOneWithEvents($id);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        $events = array_map(fn($e) => [
            'id' => $e->getId()->toString(),
            'name' => $e->getName(),
            'description' => $e->getDescription(),
        ], $workspace->getEvents()->toArray());

        return $this->json([
            'id' => $workspace->getId()->toString(),
            'name' => $workspace->getName(),
            'description' => $workspace->getDescription(),
            'events' => $events,
        ]);
    }

    #[Route('', name: 'api_workspaces_create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Créer un workspace',
        description: 'Crée un nouveau workspace (ADMIN/SUPERADMIN uniquement)'
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: WorkspaceRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Workspace créé',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    public function create(#[MapRequestPayload] WorkspaceRequest $request): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::CREATE, null);

        $workspace = new Workspace();
        $workspace->setName($request->name);
        $workspace->setDescription($request->description);

        // Add creator to the workspace
        /** @var User $user */
        $user = $this->getUser();
        $workspace->addUser($user);

        $this->entityManager->persist($workspace);
        $this->entityManager->flush();

        return $this->json([
            'id' => $workspace->getId()->toString(),
            'name' => $workspace->getName(),
            'description' => $workspace->getDescription(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_workspaces_update', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Modifier un workspace',
        description: 'Modifie un workspace existant (ADMIN/SUPERADMIN uniquement)'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: WorkspaceRequest::class))
    )]
    #[OA\Response(
        response: 200,
        description: 'Workspace modifié',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function update(string $id, #[MapRequestPayload] WorkspaceRequest $request): JsonResponse
    {
        $workspace = $this->workspaceRepository->find($id);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::EDIT, $workspace);

        $workspace->setName($request->name);
        $workspace->setDescription($request->description);

        $this->entityManager->flush();

        return $this->json([
            'id' => $workspace->getId()->toString(),
            'name' => $workspace->getName(),
            'description' => $workspace->getDescription(),
        ]);
    }

    #[Route('/{id}', name: 'api_workspaces_delete', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Supprimer un workspace',
        description: 'Supprime un workspace (SUPERADMIN uniquement)'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(response: 204, description: 'Workspace supprimé')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function delete(string $id): JsonResponse
    {
        $workspace = $this->workspaceRepository->find($id);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(WorkspaceVoter::DELETE, $workspace);

        $this->entityManager->remove($workspace);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
