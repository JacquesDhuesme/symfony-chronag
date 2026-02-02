<?php

namespace App\Service;

use App\Entity\AccessRequest;
use App\Entity\ContactRequest;
use App\Enum\AccessRequestStatus;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class EmailService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $fromAddress,
        private readonly string $adminEmail,
    ) {
    }

    public function sendContactRequestNotification(ContactRequest $contactRequest): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, 'Chronag'))
            ->to($this->adminEmail)
            ->subject('Nouvelle demande de contact')
            ->htmlTemplate('emails/contact_request.html.twig')
            ->context([
                'contactRequest' => $contactRequest,
            ]);

        $this->mailer->send($email);
    }

    public function sendAccessRequestNotification(AccessRequest $accessRequest): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, 'Chronag'))
            ->to($this->adminEmail)
            ->subject('Nouvelle demande d\'accès à un workspace')
            ->htmlTemplate('emails/access_request.html.twig')
            ->context([
                'accessRequest' => $accessRequest,
            ]);

        $this->mailer->send($email);
    }

    public function sendAccessRequestProcessedNotification(AccessRequest $accessRequest): void
    {
        $user = $accessRequest->getUser();
        $workspace = $accessRequest->getWorkspace();

        $subject = $accessRequest->getStatus() === AccessRequestStatus::APPROVED
            ? 'Votre demande d\'accès a été approuvée'
            : 'Votre demande d\'accès a été refusée';

        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, 'Chronag'))
            ->to($user->getEmail())
            ->subject($subject)
            ->htmlTemplate('emails/access_request_processed.html.twig')
            ->context([
                'accessRequest' => $accessRequest,
                'user' => $user,
                'workspace' => $workspace,
            ]);

        $this->mailer->send($email);
    }
}
