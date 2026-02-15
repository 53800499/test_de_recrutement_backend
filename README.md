# 📚 Système de Gestion de Bibliothèque - Backend Symfony

Backend professionnel développé avec **Symfony 7.4** pour un système de gestion de bibliothèque en ligne. L'API RESTful est sécurisée avec JWT et documentée avec Swagger.

## 🎯 Fonctionnalités

- ✅ **Authentification JWT** avec rôles USER et ADMIN
- ✅ **Gestion des livres** (CRUD complet)
- ✅ **Gestion des utilisateurs** (CRUD - Admin uniquement)
- ✅ **Gestion des demandes d'emprunt** avec statuts (pending, accepted, refused)
- ✅ **Statistiques** pour le tableau de bord admin
- ✅ **Documentation API** avec Swagger UI
- ✅ **Pagination, recherche et tri** pour toutes les listes
- ✅ **Validation des données** avec Symfony Validator
- ✅ **Architecture SOLID** avec séparation Controller/Service/Repository

## 🛠️ Technologies

- **Symfony 7.4**
- **Doctrine ORM** avec MySQL
- **LexikJWTAuthenticationBundle** pour l'authentification JWT
- **NelmioApiDocBundle** pour la documentation Swagger
- **Symfony Validator** pour la validation
- **PHP 8.2+**

## 📋 Prérequis

- PHP 8.2 ou supérieur
- Composer
- MySQL 5.7+ ou MariaDB 10.3+
- OpenSSL (pour générer les clés JWT)
- Symfony CLI (optionnel mais recommandé)

## 🚀 Installation

### 1. Cloner le projet

```bash
git clone <repository-url>
cd backend
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer les variables d'environnement

Créez un fichier `.env.local` à la racine du projet :

```env
###> symfony/framework-bundle ###
APP_ENV=dev
APP_SECRET=your-secret-key-here
###< symfony/framework-bundle ###

###> doctrine/doctrine-bundle ###
DATABASE_URL="mysql://user:password@127.0.0.1:3306/library_db?serverVersion=8.0&charset=utf8mb4"
###< doctrine/doctrine-bundle ###

###> lexik/jwt-authentication-bundle ###
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=your-passphrase-here
###< lexik/jwt-authentication-bundle ###
```

**Important :** Remplacez :
- `user` et `password` par vos identifiants MySQL
- `library_db` par le nom de votre base de données
- `your-secret-key-here` par une clé secrète aléatoire
- `your-passphrase-here` par un mot de passe pour les clés JWT

### 4. Générer les clés JWT

```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

**Note :** Lors de la génération de la clé privée, vous devrez entrer un passphrase. Utilisez le même passphrase que celui défini dans `JWT_PASSPHRASE` de votre `.env.local`.

### 5. Créer la base de données

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 6. (Optionnel) Créer un utilisateur admin

Vous pouvez créer un utilisateur admin via la console Symfony :

```bash
php bin/console app:create-admin
```

Ou utiliser l'endpoint `/api/register` puis modifier manuellement le rôle dans la base de données.

## 🏃 Lancer le serveur

### Avec Symfony CLI (recommandé)

```bash
symfony server:start
```

Le serveur sera accessible sur `http://localhost:8000`

### Avec PHP built-in server

```bash
php -S localhost:8000 -t public
```

## 📖 Documentation API

Une fois le serveur lancé, accédez à la documentation Swagger :

- **Swagger UI** : http://localhost:8000/api/doc
- **JSON Schema** : http://localhost:8000/api/doc.json

## 🔐 Authentification

### 1. S'inscrire (Créer un compte)

```bash
POST /api/register
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123",
  "firstName": "John",
  "lastName": "Doe"
}
```

### 2. Se connecter (Obtenir un token JWT)

```bash
POST /api/login_check
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

**Réponse :**
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

### 3. Utiliser le token

Pour toutes les requêtes authentifiées, ajoutez le header :

```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

## 📚 Endpoints API

### Authentification

| Endpoint | Méthode | Rôle | Description |
|----------|---------|------|-------------|
| `/api/register` | POST | PUBLIC | Créer un compte utilisateur |
| `/api/login_check` | POST | PUBLIC | Obtenir un token JWT |
| `/api/profile` | GET | USER/ADMIN | Profil de l'utilisateur connecté |

### Livres

| Endpoint | Méthode | Rôle | Description |
|----------|---------|------|-------------|
| `/api/books` | GET | USER/ADMIN | Liste des livres (pagination, recherche, tri) |
| `/api/books/{id}` | GET | USER/ADMIN | Détails d'un livre |
| `/api/books` | POST | ADMIN | Créer un livre |
| `/api/books/{id}` | PUT | ADMIN | Modifier un livre |
| `/api/books/{id}` | DELETE | ADMIN | Supprimer un livre |

**Paramètres de recherche (GET /api/books) :**
- `page` : Numéro de page (défaut: 1)
- `limit` : Nombre d'éléments par page (défaut: 10)
- `search` : Recherche dans titre, auteur, ISBN
- `sortBy` : Champ de tri (title, author, createdAt, availableCopies)
- `sortOrder` : Ordre de tri (ASC, DESC)

### Utilisateurs

| Endpoint | Méthode | Rôle | Description |
|----------|---------|------|-------------|
| `/api/users` | GET | ADMIN | Liste des utilisateurs |
| `/api/users/{id}` | GET | ADMIN | Détails d'un utilisateur |
| `/api/users` | POST | ADMIN | Créer un utilisateur |
| `/api/users/{id}` | PUT | ADMIN | Modifier un utilisateur |
| `/api/users/{id}` | DELETE | ADMIN | Supprimer un utilisateur |

### Demandes d'emprunt

| Endpoint | Méthode | Rôle | Description |
|----------|---------|------|-------------|
| `/api/borrow-requests` | GET | USER/ADMIN | Liste des demandes (USER voit ses propres demandes) |
| `/api/borrow-requests/{id}` | GET | USER/ADMIN | Détails d'une demande |
| `/api/borrow-requests` | POST | USER | Créer une demande d'emprunt |
| `/api/borrow-requests/{id}` | PUT | ADMIN | Accepter/Refuser une demande |
| `/api/borrow-requests/{id}` | DELETE | ADMIN | Supprimer une demande |

**Statuts des demandes :**
- `pending` : En attente
- `accepted` : Acceptée
- `refused` : Refusée

### Statistiques

| Endpoint | Méthode | Rôle | Description |
|----------|---------|------|-------------|
| `/api/stats` | GET | ADMIN | Toutes les statistiques |
| `/api/stats/books` | GET | ADMIN | Statistiques des livres |
| `/api/stats/users` | GET | ADMIN | Statistiques des utilisateurs |
| `/api/stats/borrow-requests` | GET | ADMIN | Statistiques des demandes |

## 🧪 Tests

```bash
# Lancer tous les tests
php bin/phpunit

# Lancer les tests d'un dossier spécifique
php bin/phpunit tests/Service/
```

## 📁 Structure du projet

```
src/
├── Controller/          # Controllers API
│   ├── AuthController.php
│   ├── BookController.php
│   ├── UserController.php
│   ├── BorrowRequestController.php
│   └── StatsController.php
├── Entity/             # Entités Doctrine
│   ├── User.php
│   ├── Book.php
│   └── BorrowRequest.php
├── Repository/          # Repositories Doctrine
│   ├── UserRepository.php
│   ├── BookRepository.php
│   └── BorrowRequestRepository.php
├── Service/            # Services métier
│   ├── AuthService.php
│   ├── BookService.php
│   ├── UserService.php
│   ├── BorrowRequestService.php
│   └── StatsService.php
└── DTO/                # Data Transfer Objects
    ├── UserDTO.php
    ├── BookDTO.php
    └── BorrowRequestDTO.php
```

## 🔧 Commandes utiles

```bash
# Créer une migration
php bin/console make:migration

# Appliquer les migrations
php bin/console doctrine:migrations:migrate

# Vider le cache
php bin/console cache:clear

# Voir les routes
php bin/console debug:router

# Voir les services
php bin/console debug:container
```

## 🐛 Dépannage

### Erreur : "JWT keys not found"

Assurez-vous d'avoir généré les clés JWT (étape 4 de l'installation) et que les chemins dans `.env.local` sont corrects.

### Erreur : "Database connection failed"

Vérifiez votre `DATABASE_URL` dans `.env.local` et que MySQL est bien démarré.

### Erreur : "Route not found"

Videz le cache : `php bin/console cache:clear`

## 📝 Notes

- Les mots de passe sont hashés avec bcrypt automatiquement
- Les rôles par défaut sont `ROLE_USER` pour les nouveaux utilisateurs
- Les utilisateurs avec `ROLE_ADMIN` ont accès à toutes les fonctionnalités
- Les demandes d'emprunt acceptées réduisent automatiquement le nombre de copies disponibles

## 👥 Auteur

Développé avec ❤️ pour le système de gestion de bibliothèque

## 📄 Licence

Proprietary

