<?php

namespace App\Controller\Api;

use App\DTO\Request\EventRequest;
use App\Entity\Event;
use App\Repository\EventRepository;
use App\Repository\WorkspaceRepository;
use App\Security\Voter\EventVoter;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Events')]
class EventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly WorkspaceRepository $workspaceRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/api/workspaces/{workspaceId}/events', name: 'api_events_list', methods: ['GET'])]
    #[OA\Get(
        summary: 'Liste des événements d\'un workspace',
        description: 'Retourne la liste des événements d\'un workspace'
    )]
    #[OA\Parameter(
        name: 'workspaceId',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Liste des événements',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'string'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string'),
                ]
            )
        )
    )]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function list(string $workspaceId): JsonResponse
    {
        $workspace = $this->workspaceRepository->find($workspaceId);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('WORKSPACE_VIEW', $workspace);

        $events = $this->eventRepository->findByWorkspace($workspace);

        $data = array_map(fn(Event $e) => [
            'id' => $e->getId()->toString(),
            'name' => $e->getName(),
            'description' => $e->getDescription(),
        ], $events);

        return $this->json($data);
    }

    #[Route('/api/events/{id}', name: 'api_events_show', methods: ['GET'])]
    #[OA\Get(
        summary: 'Détail d\'un événement',
        description: 'Retourne les détails d\'un événement'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID de l\'événement',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(
        response: 200,
        description: 'Détail de l\'événement',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(
                    property: 'workspace',
                    properties: [
                        new OA\Property(property: 'id', type: 'string'),
                        new OA\Property(property: 'name', type: 'string'),
                    ],
                    type: 'object'
                ),
            ]
        )
    )]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Événement non trouvé')]
    public function show(string $id): JsonResponse
    {
        $event = $this->eventRepository->findOneWithWorkspace($id);

        if (!$event) {
            return $this->json([
                'error' => true,
                'message' => 'Événement non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(EventVoter::VIEW, $event);

        $workspace = $event->getWorkspace();

        return $this->json([
            'id' => $event->getId()->toString(),
            'name' => $event->getName(),
            'description' => $event->getDescription(),
            'workspace' => [
                'id' => $workspace->getId()->toString(),
                'name' => $workspace->getName(),
            ],
        ]);
    }

    #[Route('/api/workspaces/{workspaceId}/events', name: 'api_events_create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Créer un événement',
        description: 'Crée un nouvel événement dans un workspace (ADMIN du workspace uniquement)'
    )]
    #[OA\Parameter(
        name: 'workspaceId',
        in: 'path',
        description: 'ID du workspace',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: EventRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Événement créé',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Workspace non trouvé')]
    public function create(string $workspaceId, #[MapRequestPayload] EventRequest $request): JsonResponse
    {
        $workspace = $this->workspaceRepository->find($workspaceId);

        if (!$workspace) {
            return $this->json([
                'error' => true,
                'message' => 'Workspace non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(EventVoter::CREATE, $workspace);

        $event = new Event();
        $event->setName($request->name);
        $event->setDescription($request->description);
        $event->setWorkspace($workspace);

        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return $this->json([
            'id' => $event->getId()->toString(),
            'name' => $event->getName(),
            'description' => $event->getDescription(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/api/events/{id}', name: 'api_events_update', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Modifier un événement',
        description: 'Modifie un événement existant (ADMIN du workspace uniquement)'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID de l\'événement',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: EventRequest::class))
    )]
    #[OA\Response(
        response: 200,
        description: 'Événement modifié',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Événement non trouvé')]
    public function update(string $id, #[MapRequestPayload] EventRequest $request): JsonResponse
    {
        $event = $this->eventRepository->find($id);

        if (!$event) {
            return $this->json([
                'error' => true,
                'message' => 'Événement non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(EventVoter::EDIT, $event);

        $event->setName($request->name);
        $event->setDescription($request->description);

        $this->entityManager->flush();

        return $this->json([
            'id' => $event->getId()->toString(),
            'name' => $event->getName(),
            'description' => $event->getDescription(),
        ]);
    }

    #[Route('/api/events/{id}', name: 'api_events_delete', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Supprimer un événement',
        description: 'Supprime un événement (ADMIN du workspace uniquement)'
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID de l\'événement',
        schema: new OA\Schema(type: 'string', format: 'uuid')
    )]
    #[OA\Response(response: 204, description: 'Événement supprimé')]
    #[OA\Response(response: 403, description: 'Accès refusé')]
    #[OA\Response(response: 404, description: 'Événement non trouvé')]
    public function delete(string $id): JsonResponse
    {
        $event = $this->eventRepository->find($id);

        if (!$event) {
            return $this->json([
                'error' => true,
                'message' => 'Événement non trouvé.',
                'code' => 404,
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(EventVoter::DELETE, $event);

        $this->entityManager->remove($event);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
