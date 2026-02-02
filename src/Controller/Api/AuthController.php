<?php

namespace App\Controller\Api;

use App\DTO\Request\RegisterRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
#[OA\Tag(name: 'Authentification')]
class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    #[OA\Post(
        summary: 'Authentification utilisateur',
        description: 'Connecte un utilisateur et retourne un token JWT'
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'user@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Authentification réussie',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(
                    property: 'user',
                    properties: [
                        new OA\Property(property: 'id', type: 'string'),
                        new OA\Property(property: 'email', type: 'string'),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'role', type: 'string'),
                    ],
                    type: 'object'
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 401,
        description: 'Identifiants invalides'
    )]
    public function login(): JsonResponse
    {
        // This method is handled by Lexik JWT Authentication Bundle
        // The route is configured in security.yaml
        throw new \LogicException('This method should not be reached.');
    }

    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    #[OA\Post(
        summary: 'Inscription utilisateur',
        description: 'Crée un nouveau compte utilisateur'
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: RegisterRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Inscription réussie',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Inscription réussie.'),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Données invalides'
    )]
    #[OA\Response(
        response: 409,
        description: 'Email déjà utilisé'
    )]
    public function register(
        #[MapRequestPayload] RegisterRequest $request,
        RateLimiterFactory $loginLimiter,
        Request $httpRequest
    ): JsonResponse {
        // Rate limiting
        $limiter = $loginLimiter->create($httpRequest->getClientIp());
        if (!$limiter->consume(1)->isAccepted()) {
            return $this->json([
                'error' => true,
                'message' => 'Trop de tentatives. Veuillez réessayer plus tard.',
                'code' => 429,
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        // Check if email already exists
        $existingUser = $this->userRepository->findByEmail($request->email);
        if ($existingUser) {
            return $this->json([
                'error' => true,
                'message' => 'Cette adresse email est déjà utilisée.',
                'code' => 409,
            ], Response::HTTP_CONFLICT);
        }

        $user = new User();
        $user->setEmail($request->email);
        $user->setName($request->name);
        $user->setPassword($this->passwordHasher->hashPassword($user, $request->password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Inscription réussie.',
        ], Response::HTTP_CREATED);
    }

    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    #[OA\Get(
        summary: 'Profil utilisateur',
        description: 'Retourne les informations de l\'utilisateur connecté'
    )]
    #[OA\Response(
        response: 200,
        description: 'Profil utilisateur',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'id', type: 'string'),
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'role', type: 'string'),
            ]
        )
    )]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->json([
            'id' => $user->getId()->toString(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'role' => $user->getRole()->value,
        ]);
    }
}
