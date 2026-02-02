<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class ExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $request = $event->getRequest();

        // Only handle API requests
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $statusCode = 500;
        $message = 'Une erreur interne s\'est produite.';
        $details = [];

        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
            $message = $this->getHttpExceptionMessage($statusCode, $exception->getMessage());
        }

        // Handle validation errors
        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $statusCode = 400;
            $message = 'Erreur de validation.';
            foreach ($previous->getViolations() as $violation) {
                $details[$violation->getPropertyPath()] = $violation->getMessage();
            }
        }

        $response = new JsonResponse([
            'error' => true,
            'message' => $message,
            'code' => $statusCode,
            'details' => !empty($details) ? $details : null,
        ], $statusCode);

        $event->setResponse($response);
    }

    private function getHttpExceptionMessage(int $statusCode, string $originalMessage): string
    {
        if (!empty($originalMessage) && $originalMessage !== 'Not Found') {
            return $originalMessage;
        }

        return match ($statusCode) {
            400 => 'Requête invalide.',
            401 => 'Authentification requise.',
            403 => 'Accès refusé.',
            404 => 'Ressource non trouvée.',
            405 => 'Méthode non autorisée.',
            409 => 'Conflit.',
            422 => 'Entité non traitable.',
            429 => 'Trop de requêtes. Veuillez réessayer plus tard.',
            default => 'Une erreur s\'est produite.',
        };
    }
}
