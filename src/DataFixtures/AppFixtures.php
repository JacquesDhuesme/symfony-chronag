<?php

namespace App\DataFixtures;

use App\Entity\AccessRequest;
use App\Entity\ContactRequest;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Workspace;
use App\Enum\AccessRequestStatus;
use App\Enum\ContactRequestStatus;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Create SuperAdmin
        $superAdmin = $this->createUser(
            $manager,
            'superadmin@app.com',
            'password',
            'Super Admin',
            UserRole::SUPERADMIN
        );

        // Create Admins
        $admin1 = $this->createUser(
            $manager,
            'admin1@app.com',
            'password',
            'Admin One',
            UserRole::ADMIN
        );

        $admin2 = $this->createUser(
            $manager,
            'admin2@app.com',
            'password',
            'Admin Two',
            UserRole::ADMIN
        );

        // Create Regular Users
        $users = [];
        for ($i = 1; $i <= 5; $i++) {
            $users[] = $this->createUser(
                $manager,
                "user{$i}@app.com",
                'password',
                "User {$i}",
                UserRole::USER
            );
        }

        // Create Workspace 1 with 10 users and 5 events
        $workspace1 = new Workspace();
        $workspace1->setName('Workspace Production');
        $workspace1->setDescription('Espace de travail principal pour la production');

        // Add all users to workspace 1
        $workspace1->addUser($superAdmin);
        $workspace1->addUser($admin1);
        $workspace1->addUser($admin2);
        foreach ($users as $user) {
            $workspace1->addUser($user);
        }

        $manager->persist($workspace1);

        // Create 5 events for workspace 1
        for ($i = 1; $i <= 5; $i++) {
            $event = new Event();
            $event->setName("Événement {$i} - Production");
            $event->setDescription("Description détaillée de l'événement {$i} du workspace de production. Cet événement est important pour le suivi des activités.");
            $event->setWorkspace($workspace1);
            $manager->persist($event);
        }

        // Create Workspace 2 with 1 user and 1 event
        $workspace2 = new Workspace();
        $workspace2->setName('Workspace Privé');
        $workspace2->setDescription('Espace de travail privé pour les tests');

        $workspace2->addUser($admin1);

        $manager->persist($workspace2);

        $event2 = new Event();
        $event2->setName('Événement Test');
        $event2->setDescription('Un événement de test dans un workspace privé.');
        $event2->setWorkspace($workspace2);
        $manager->persist($event2);

        // Create Workspace 3 with 3 users and 0 events
        $workspace3 = new Workspace();
        $workspace3->setName('Workspace Collaboration');
        $workspace3->setDescription('Espace de collaboration entre équipes');

        $workspace3->addUser($admin2);
        $workspace3->addUser($users[0]);
        $workspace3->addUser($users[1]);

        $manager->persist($workspace3);

        // Create additional events to reach 10 total
        for ($i = 1; $i <= 4; $i++) {
            $event = new Event();
            $event->setName("Événement Supplémentaire {$i}");
            $event->setDescription("Description de l'événement supplémentaire {$i}. Ces événements permettent de tester la pagination et le filtrage.");
            $event->setWorkspace($workspace1);
            $manager->persist($event);
        }

        // Create some contact requests
        $contactRequest1 = new ContactRequest();
        $contactRequest1->setEmail('contact1@example.com');
        $contactRequest1->setName('Jean Dupont');
        $contactRequest1->setMessage('Je souhaite avoir plus d\'informations sur votre plateforme.');
        $contactRequest1->setStatus(ContactRequestStatus::PENDING);
        $manager->persist($contactRequest1);

        $contactRequest2 = new ContactRequest();
        $contactRequest2->setEmail('contact2@example.com');
        $contactRequest2->setName('Marie Martin');
        $contactRequest2->setMessage('Pouvez-vous me contacter pour discuter d\'un partenariat ?');
        $contactRequest2->setStatus(ContactRequestStatus::PROCESSED);
        $manager->persist($contactRequest2);

        // Create an access request
        $accessRequest = new AccessRequest();
        $accessRequest->setUser($users[4]); // user5
        $accessRequest->setWorkspace($workspace2);
        $accessRequest->setStatus(AccessRequestStatus::PENDING);
        $manager->persist($accessRequest);

        $manager->flush();
    }

    private function createUser(
        ObjectManager $manager,
        string $email,
        string $password,
        string $name,
        UserRole $role
    ): User {
        $user = new User();
        $user->setEmail($email);
        $user->setName($name);
        $user->setRole($role);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $manager->persist($user);

        return $user;
    }
}
