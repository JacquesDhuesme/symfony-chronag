<?php

namespace App\Controller\Api;

use App\DTO\Request\ContactRequest as ContactRequestDTO;
use App\Entity\ContactRequest;
use App\Repository\ContactRequestRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/contact')]
#[OA\Tag(name: 'Contact')]
class ContactController extends AbstractController
{
    public function __construct(
        private readonly ContactRequestRepository $contactRequestRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailService $emailService,
    ) {
    }

    #[Route('', name: 'api_contact_create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Envoyer une demande de contact',
        description: 'Permet d\'envoyer une demande de contact à l\'équipe'
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ContactRequestDTO::class))
    )]
    #[OA\Response(
        response: 200,
        description: 'Demande envoyée',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Votre demande a été envoyée.'),
            ]
        )
    )]
    #[OA\Response(response: 400, description: 'Données invalides')]
    public function create(#[MapRequestPayload] ContactRequestDTO $request): JsonResponse
    {
        $contactRequest = new ContactRequest();
        $contactRequest->setEmail($request->email);
        $contactRequest->setName($request->name);
        $contactRequest->setMessage($request->message);

        $this->entityManager->persist($contactRequest);
        $this->entityManager->flush();

        // Send email notification
        $this->emailService->sendContactRequestNotification($contactRequest);

        return $this->json([
            'message' => 'Votre demande a été envoyée.',
        ]);
    }
}
