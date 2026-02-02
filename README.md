# Chronag API

API REST Symfony pour la gestion d'espaces de travail et d'événements.

## Stack Technique

- PHP 8.2+
- Symfony 7.x
- Doctrine ORM
- LexikJWTAuthenticationBundle (authentification JWT)
- NelmioApiDocBundle (documentation API)
- NelmioCorsBundle (CORS)
- MySQL/PostgreSQL

## Installation

### Prérequis

- PHP 8.2 ou supérieur
- Composer
- MySQL ou PostgreSQL
- OpenSSL (pour la génération des clés JWT)

### Étapes d'installation

1. **Cloner le projet**
   ```bash
   git clone <repository-url>
   cd symfony-chronag
   ```

2. **Installer les dépendances**
   ```bash
   composer install
   ```

3. **Configurer l'environnement**
   ```bash
   cp .env .env.local
   ```
   Modifier `.env.local` avec vos paramètres de base de données et autres configurations.

4. **Générer les clés JWT**
   ```bash
   mkdir -p config/jwt
   openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
   openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
   ```
   Mettre à jour `JWT_PASSPHRASE` dans `.env.local` avec le mot de passe utilisé.

5. **Créer la base de données**
   ```bash
   bin/console doctrine:database:create
   bin/console doctrine:migrations:migrate
   ```

6. **Charger les fixtures (optionnel, pour le développement)**
   ```bash
   bin/console doctrine:fixtures:load
   ```

7. **Démarrer le serveur**
   ```bash
   symfony server:start
   ```

## Utilisateurs de test (fixtures)

| Email | Mot de passe | Rôle |
|-------|--------------|------|
| superadmin@app.com | password | SUPERADMIN |
| admin1@app.com | password | ADMIN |
| admin2@app.com | password | ADMIN |
| user1@app.com - user5@app.com | password | USER |

## Documentation API

Accéder à la documentation Swagger : `http://localhost:8000/api/doc`

## Endpoints API

### Authentification
- `POST /api/auth/login` - Connexion
- `POST /api/auth/register` - Inscription
- `GET /api/auth/me` - Profil utilisateur

### Workspaces
- `GET /api/workspaces` - Liste des workspaces
- `GET /api/workspaces/{id}` - Détail d'un workspace
- `POST /api/workspaces` - Créer un workspace (ADMIN+)
- `PUT /api/workspaces/{id}` - Modifier un workspace (ADMIN+)
- `DELETE /api/workspaces/{id}` - Supprimer un workspace (SUPERADMIN)

### Events
- `GET /api/workspaces/{workspaceId}/events` - Liste des événements
- `GET /api/events/{id}` - Détail d'un événement
- `POST /api/workspaces/{workspaceId}/events` - Créer un événement (ADMIN)
- `PUT /api/events/{id}` - Modifier un événement (ADMIN)
- `DELETE /api/events/{id}` - Supprimer un événement (ADMIN)

### Contact & Access
- `POST /api/contact` - Envoyer une demande de contact
- `POST /api/workspaces/{id}/request-access` - Demander l'accès à un workspace

### SuperAdmin
- `GET /api/superadmin/users` - Liste des utilisateurs
- `POST /api/superadmin/users/{userId}/workspaces/{workspaceId}` - Ajouter un utilisateur à un workspace
- `DELETE /api/superadmin/users/{userId}/workspaces/{workspaceId}` - Retirer un utilisateur d'un workspace
- `GET /api/superadmin/access-requests` - Liste des demandes d'accès
- `PUT /api/superadmin/access-requests/{id}` - Traiter une demande d'accès

## Commandes Console

```bash
# Créer un superadmin
bin/console app:create-superadmin email@example.com password "Nom"

# Lister les demandes de contact en attente
bin/console app:process-contact-requests

# Marquer les demandes comme traitées
bin/console app:process-contact-requests --mark-processed

# Nettoyer les anciens fichiers de cache
bin/console app:cleanup-old-tokens --days=30
```

## Tests

```bash
# Exécuter tous les tests
bin/phpunit

# Exécuter un test spécifique
bin/phpunit tests/Entity/UserTest.php

# Avec couverture de code
bin/phpunit --coverage-html var/coverage
```

## Structure du projet

```
src/
├── Command/           # Commandes console
├── Controller/
│   └── Api/          # Controllers API
├── DataFixtures/     # Fixtures Doctrine
├── DTO/
│   └── Request/      # DTOs de requêtes
├── Entity/           # Entités Doctrine
├── Enum/             # Enums PHP
├── EventListener/    # Event listeners
├── Repository/       # Repositories Doctrine
├── Security/
│   └── Voter/        # Voters de sécurité
└── Service/          # Services métier

templates/
└── emails/           # Templates d'emails

tests/
├── Controller/       # Tests fonctionnels
├── Entity/          # Tests unitaires entités
└── Security/        # Tests unitaires voters
```

## Sécurité

### Rôles
- **USER** : Accès en lecture aux workspaces auxquels il appartient
- **ADMIN** : Peut créer/modifier des workspaces et événements
- **SUPERADMIN** : Accès total, gestion des utilisateurs et demandes d'accès

### Rate Limiting
- Login : 5 tentatives / 15 minutes
- API : 100 requêtes / minute

## Licence

Proprietary
