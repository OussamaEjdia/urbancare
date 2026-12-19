# URBANCARE — Documentation Technique Complète, Audit & Rapport Académique

> **Nature du document :** Analyse technique exhaustive, audit de sécurité, documentation d'architecture, rapport académique (PFE / Rapport de Stage) et guide de soutenance.  
> **Projet analysé :** `UrbanCare` — Application web de signalement et de gestion des problèmes urbains.  
> **Périmètre :** Analyse stricte du code source réel présent dans le dépôt (`c:\Users\DELL\Desktop\projet in\urbancare`). Aucune fonctionnalité fictive n'a été ajoutée.

---

## Table des Matières

1. [Présentation Générale et Contexte du Projet](#1-présentation-générale-et-contexte-du-projet)
2. [Analyse Fonctionnelle](#2-analyse-fonctionnelle)
3. [Architecture Technique Complète](#3-architecture-technique-complète)
4. [Structure Complète du Projet](#4-structure-complète-du-projet)
5. [Analyse de la Base de Données](#5-analyse-de-la-base-de-données)
6. [Analyse du Backend](#6-analyse-du-backend)
7. [Documentation des API et Routes](#7-documentation-des-api-et-routes)
8. [Analyse du Frontend](#8-analyse-du-frontend)
9. [Système de Cartographie et Géolocalisation](#9-système-de-cartographie-et-géolocalisation)
10. [Workflow de Gestion des Signalements](#10-workflow-de-gestion-des-signalements)
11. [Système de Notifications et Communication](#11-système-de-notifications-et-communication)
12. [Audit de Sécurité](#12-audit-de-sécurité)
13. [Docker et Déploiement](#13-docker-et-déploiement)
14. [Environnement de Développement](#14-environnement-de-développement)
15. [Tests et Analyse Qualité](#15-tests-et-analyse-qualité)
16. [Diagrammes UML (Mermaid)](#16-diagrammes-uml-mermaid)
17. [Rapport Académique Complet (Français)](#17-rapport-académique-complet-français)
18. [Glossaire Technique](#18-glossaire-technique)
19. [Préparation à la Soutenance Orale](#19-préparation-à-la-soutenance-orale)

---

## 1. Présentation Générale et Contexte du Projet

### 1.1 Introduction générale
**UrbanCare** est une application web citoyenne et municipale développée avec **Laravel 12** (PHP 8.2+) et **Vite / Leaflet / Chart.js**. Elle permet aux citoyens de déclarer des incidents urbains géolocalisés (voirie, éclairage public, déchets, eau, espaces verts, etc.) et offre aux agents municipaux ainsi qu'aux administrateurs une plateforme centralisée pour valider, affecter, suivre, traiter et clôturer ces signalements.

### 1.2 Contexte et Problématique
Dans de nombreuses municipalités, la remontée des incidents urbains repose encore sur des canaux traditionnels fragmentés (appels téléphoniques, guichets physiques, courriels non structurés, réseaux sociaux). Cela entraîne :
- Une perte d'information et l'absence de géolocalisation précise.
- Une difficulté pour les citoyens de suivre l'état d'avancement de leur demande.
- Un manque de traçabilité interne entre les services municipaux et les agents de terrain.
- L'absence d'indicateurs statistiques fiables pour orienter les décisions publiques.

### 1.3 Objectifs du projet
- **Objectif général :** Digitaliser et fluidifier la chaîne de traitement des problèmes urbains entre citoyens et administration locale.
- **Objectifs spécifiques :**
  1. Offrir un portail public transparent (carte interactive et liste des signalements).
  2. Permettre aux citoyens de soumettre un signalement avec photos, catégorie, quartier et coordonnées GPS exactes.
  3. Mettre en place un workflow strict à 5 statuts (`RECEIVED`, `VALIDATED`, `IN_PROGRESS`, `RESOLVED`, `REJECTED`).
  4. Doter les agents municipaux d'un espace d'intervention avec dépôt de photos de résolution.
  5. Fournir aux administrateurs un tableau de bord analytique (Chart.js), une gestion des utilisateurs/services/territoires et des exports (CSV / PDF).

### 1.4 Utilisateurs cibles
1. **Visiteur public (non authentifié) :** Consulte la page d'accueil, la carte publique et les signalements visibles.
2. **Citoyen / Déclarant (`declarant`) :** Crée et suit ses signalements, commente et reçoit des notifications.
3. **Agent municipal (`agent`) :** Traite les signalements affectés, démarre les interventions, ajoute des photos après intervention et résout les incidents.
4. **Administrateur (`admin`) :** Valide ou rejette les signalements, les affecte aux services/agents, gère les référentiels (villes, quartiers, catégories, services, utilisateurs), consulte les statistiques et exporte les données.

---

## 2. Analyse Fonctionnelle

### 2.1 Rôles implémentés (`App\Enums\UserRole`)
Le système repose sur 3 rôles stricts stockés dans la colonne `users.role` :
- `declarant` (Citoyen / Déclarant)
- `agent` (Agent municipal)
- `admin` (Administrateur)

### 2.2 Fonctionnalités par rôle

#### Citoyen (`declarant`)
- Inscription, connexion, déconnexion, réinitialisation de mot de passe.
- Gestion du profil (`ProfileController`) : mise à jour des informations et du mot de passe.
- Création d'un signalement (`Citizen\ReportController@create` / `store`) : titre, description, catégorie, quartier, adresse, coordonnées GPS via carte Leaflet (`map-picker`), priorité, et photos initiales.
- Modification d'un signalement (`edit` / `update`) **uniquement** tant que le statut est `RECEIVED`.
- Suivi de ses signalements (`index`, `show`), consultation de l'historique des statuts, ajout de commentaires publics, consultation des notifications.

#### Agent municipal (`agent`)
- Tableau de bord dédié (`Agent\DashboardController`).
- Consultation des signalements qui lui sont affectés ou liés à son service (`department_id`).
- Démarrage d'une intervention (`Agent\ReportController@start` : `VALIDATED` → `IN_PROGRESS`).
- Upload de photos de résolution (`uploadResolutionImages`).
- Clôture / résolution (`resolve` : `IN_PROGRESS` → `RESOLVED`) avec note de résolution.
- Ajout de commentaires publics ou de notes internes (`is_internal = true`).
- Consultation de l'historique des interventions (`history`).

#### Administrateur (`admin`)
- Tableau de bord analytique complet (`Admin\DashboardController` + `AdminStatisticsService` + Chart.js).
- Carte de supervision globale (`Admin\ReportController@map`).
- Validation (`validateReport`), rejet avec motif obligatoire (`reject`), affectation à un service/agent (`assign`), démarrage (`start`) et résolution (`resolve`).
- Gestion CRUD des utilisateurs (`Admin\UserController`) et activation/désactivation (`toggleActive`).
- Gestion des services/départements (`Admin\DepartmentController`), catégories (`Admin\CategoryController`), villes et quartiers (`Admin\LocationController`).
- Exports CSV et PDF (`Admin\ExportController` via `barryvdh/laravel-dompdf`).
- Paramètres système (`Admin\SettingController`).

### 2.3 Matrice des Exigences Fonctionnelles et Non Fonctionnelles

| ID | Exigence | Description | Acteur | Statut d'implémentation |
|---|---|---|---|---|
| RF-01 | Authentification & Profil | Inscription, connexion, déconnexion, mot de passe oublié, profil | Tous | Implémenté |
| RF-02 | Création de signalement | Formulaire avec catégorie, quartier, GPS Leaflet et photos | Citoyen | Implémenté |
| RF-03 | Modification limitée | Édition autorisée uniquement au statut `RECEIVED` | Citoyen / Admin | Implémenté |
| RF-04 | Validation & Rejet | Passage de `RECEIVED` à `VALIDATED` ou `REJECTED` (motif requis) | Admin | Implémenté |
| RF-05 | Affectation | Attribution à un département et/ou un agent (`report_assignments`) | Admin | Implémenté |
| RF-06 | Traitement terrain | Démarrage (`IN_PROGRESS`), photos après intervention, résolution (`RESOLVED`) | Agent / Admin | Implémenté |
| RF-07 | Commentaires & Notes | Commentaires publics et notes internes (`is_internal`) | Citoyen / Agent / Admin | Implémenté |
| RF-08 | Notifications | Notifications base de données + e-mails en file d'attente | Système | Implémenté |
| RF-09 | Statistiques & Exports | Graphiques Chart.js, export CSV et PDF (DomPDF) | Admin | Implémenté |
| RNF-01 | Sécurité des médias | Stockage privé (`report-photos`) servi via contrôleur autorisé | Système | Implémenté |
| RNF-02 | Limitation de débit | Rate limiting sur login, inscription, géocodage, soumission | Système | Implémenté |
| RNF-03 | Internationalisation | Changement de langue (`fr` / `ar` / `en` via `SetLocale`) | Tous | Implémenté |

### 2.4 Règles Métier Vérifiées
1. **Création :** Tout utilisateur actif (`is_active = true`) peut créer un signalement (`ReportPolicy::create`). Le statut initial est toujours `RECEIVED`, avec une référence unique `URB-XXXX`.
2. **Modification :** Un citoyen ne peut modifier son signalement que s'il en est l'auteur et que le statut est `RECEIVED`. L'administrateur peut modifier à tout moment (`ReportPolicy::update`).
3. **Transitions de statut (`ReportStatus::allowedTransitions()`) :**
   - `RECEIVED` → `VALIDATED` ou `REJECTED`
   - `VALIDATED` → `IN_PROGRESS` ou `REJECTED`
   - `IN_PROGRESS` → `RESOLVED` ou `REJECTED`
   - `RESOLVED` et `REJECTED` sont des états terminaux (aucune transition possible).
4. **Rejet :** Un motif (`rejection_reason`) non vide est obligatoire (`ReportWorkflowService::rejectReport`).
5. **Notifications :** Déclenchées de manière asynchrone après commit SQL (`DB::afterCommit`) via les événements `ReportCreated`, `ReportAssigned`, `ReportStatusChanged` et le listener `SendReportNotificationListener`.

---

## 3. Architecture Technique Complète

UrbanCare suit une **architecture monolithique modulaire MVC** basée sur **Laravel 12** :
- **Couche Présentation (Frontend) :** Vues **Blade** rendues côté serveur, enrichies par **Vite 7**, **CSS modulaire** (thème clair/sombre), **Leaflet 1.9.4** pour la cartographie et **Chart.js 4.6.2** pour les graphiques.
- **Couche Contrôleurs & Requêtes :** Contrôleurs organisés par espace (`Public`, `Citizen`, `Agent`, `Admin`, `Auth`, `Api`), appuyés par des `FormRequest` dédiés pour la validation et `ReportPolicy` pour l'autorisation.
- **Couche Services (Logique Métier) :** `ReportWorkflowService`, `ReportStorageService`, `ReportNotificationService`, `GeocodingService`, `AdminStatisticsService`.
- **Couche Données :** **Eloquent ORM** connecté à **SQLite** (par défaut en local) ou **MySQL**.
- **Couche Asynchrone :** File d'attente Laravel (`jobs` table) pour l'envoi des e-mails (`ReportStatusMail`) et notifications.

```mermaid
flowchart TB
    Client["Navigateur Web (Blade + Vite + Leaflet + Chart.js)"]
    Routes["Routeur Laravel (routes/web.php)"]
    MW["Middlewares (auth, active.user, role, throttle)"]
    Ctrl["Contrôleurs (Public / Citizen / Agent / Admin / Api)"]
    Pol["Policies (ReportPolicy, UserPolicy)"]
    Svc["Services Métier (Workflow, Storage, Notification, Geocoding, Stats)"]
    ORM["Modèles Eloquent"]
    DB[("Base de Données (SQLite / MySQL)")]
    Disk[("Stockage Privé (report-photos)")]
    Queue["Queue Worker (jobs -> Mail / Notifications)"]
    Ext["Services Externes (OSM Tiles, Esri Imagery, Nominatim)"]

    Client -->|"HTTP / JSON"| Routes
    Routes --> MW --> Ctrl
    Ctrl --> Pol
    Ctrl --> Svc
    Svc --> ORM --> DB
    Svc --> Disk
    Svc -->|"Events"| Queue
    Client -->|"Tuiles Carte"| Ext
    Svc -->|"Géocodage"| Ext
```

---

## 4. Structure Complète du Projet

```text
urbancare/
├── app/
│   ├── Console/Commands/       # CreateAdminUser, SecureReportImages
│   ├── Enums/                  # UserRole, ReportStatus, ReportPriority, ReportImageType
│   ├── Events/                 # ReportCreated, ReportAssigned, ReportStatusChanged
│   ├── Http/
│   │   ├── Controllers/        # Public, Citizen, Agent, Admin, Auth, Api, Profile, Notification, ReportImage
│   │   ├── Middleware/         # EnsureUserIsActive, RoleMiddleware, SetLocale
│   │   └── Requests/           # FormRequests (Auth, Report)
│   ├── Listeners/              # SendReportNotificationListener
│   ├── Mail/                   # ReportStatusMail
│   ├── Models/                 # User, Report, Category, Department, City, Neighborhood, etc.
│   ├── Notifications/          # ReportStatusNotification, ReportResolvedNotification
│   ├── Policies/               # ReportPolicy, UserPolicy
│   └── Services/               # ReportWorkflowService, ReportStorageService, GeocodingService, etc.
├── database/
│   ├── migrations/             # 15 fichiers de migration (schéma complet)
│   └── seeders/                # CategorySeeder, CityAndNeighborhoodSeeder, DepartmentSeeder, UserSeeder, etc.
├── resources/
│   ├── css/                    # base.css, public.css, citizen.css, agent.css, admin.css, responsive.css
│   ├── js/                     # app.js, bootstrap.js, maps.js (Leaflet), charts.js (Chart.js)
│   └── views/                  # Layouts, composants Blade, vues Public/Citizen/Agent/Admin/Auth/Errors
├── routes/
│   ├── web.php                 # Routes web et endpoints JSON (/api/map/*, /api/geocode/*)
│   └── console.php             # Commandes console
├── tests/
│   ├── Feature/                # UrbanCareCoreTest.php
│   ├── Unit/                   # ExampleTest.php
│   └── browser/                # responsive.mjs & README.md
├── composer.json               # Dépendances PHP (Laravel 12, DomPDF, PHPUnit 11)
├── package.json                # Dépendances JS (Vite 7, Leaflet 1.9.4, Chart.js 4.6.2, Axios)
├── Start-UrbanCare.bat         # Script de démarrage rapide Windows (Laravel + Vite + Queue)
└── vite.config.js              # Configuration Vite
```

---

## 5. Analyse de la Base de Données

Le SGBD configuré par défaut dans le projet est **SQLite** (`database/database.sqlite`), avec compatibilité complète **MySQL** (notamment via XAMPP).

### 5.1 Liste des tables principales
1. `users` : Utilisateurs (citoyens, agents, administrateurs) avec `role`, `department_id`, `city_id`, `locale`, `is_active`.
2. `departments` : Services municipaux (`name`, `slug`, `code`, `email`, `phone`, `is_active`).
3. `cities` : Villes (`name`, `slug`, `region`, `latitude`, `longitude`, `is_active`).
4. `neighborhoods` : Quartiers rattachés à une ville (`city_id`, `name`, `slug`, `postal_code`, `latitude`, `longitude`).
5. `categories` : Catégories de problèmes (`name`, `slug`, `icon`, `color`, `default_department_id`, `sort_order`).
6. `reports` : Signalements urbains (`reference`, `reporter_id`, `category_id`, `neighborhood_id`, `department_id`, `assigned_agent_id`, `resolved_by_id`, `title`, `description`, `address`, `latitude`, `longitude`, `priority`, `status`, timestamps de cycle de vie).
7. `report_images` : Photos associées (`report_id`, `user_id`, `image_path`, `image_type` : `initial` / `resolution`).
8. `comments` : Commentaires et notes internes (`report_id`, `user_id`, `content`, `is_internal`).
9. `report_status_histories` : Historique complet des changements de statut (`report_id`, `changed_by`, `from_status`, `to_status`, `comment`).
10. `report_assignments` : Historique des affectations (`report_id`, `department_id`, `agent_id`, `assigned_by`, `is_current`).
11. `notifications` : Notifications Laravel (UUID, morph `notifiable`, `data`, `read_at`).
12. `system_settings` & `audit_logs` : Paramètres globaux et journal d'audit des actions sensibles.

### 5.2 Diagramme Entité-Association (ERD)

```mermaid
erDiagram
    USERS ||--o{ REPORTS : "déclare (reporter_id)"
    USERS ||--o{ REPORTS : "traite (assigned_agent_id)"
    USERS ||--o{ COMMENTS : "écrit"
    USERS ||--o{ REPORT_IMAGES : "téléverse"
    DEPARTMENTS ||--o{ USERS : "emploie"
    DEPARTMENTS ||--o{ CATEGORIES : "gère par défaut"
    DEPARTMENTS ||--o{ REPORTS : "reçoit"
    CITIES ||--o{ NEIGHBORHOODS : "contient"
    NEIGHBORHOODS ||--o{ REPORTS : "localise"
    CATEGORIES ||--o{ REPORTS : "catégorise"
    REPORTS ||--o{ REPORT_IMAGES : "possède"
    REPORTS ||--o{ COMMENTS : "contient"
    REPORTS ||--o{ REPORT_STATUS_HISTORIES : "trace"
    REPORTS ||--o{ REPORT_ASSIGNMENTS : "suit"
```

---

## 6. Analyse du Backend

- **Langage & Framework :** PHP ^8.2, Laravel ^12.0.
- **Contrôleurs clés :**
  - `PublicController` : Pages publiques (`home`, `about`, `map`, `reports`, `showReport`, `switchLocale`).
  - `Citizen\ReportController` : CRUD limité et commentaires du déclarant.
  - `Agent\ReportController` : Traitement terrain (`start`, `uploadResolutionImages`, `resolve`, `storeComment`).
  - `Admin\ReportController` : Supervision (`validateReport`, `reject`, `assign`, `start`, `resolve`, `map`).
  - `Admin\ExportController` : Génération CSV et PDF (`barryvdh/laravel-dompdf`).
  - `ReportImageController` : Diffusion sécurisée des images depuis le disque privé `report-photos` après vérification de `ReportPolicy::viewImage`.
- **Service central (`ReportWorkflowService`) :** Encapsule toutes les transitions de statut dans des transactions `DB::transaction` avec verrouillage pessimiste (`lockForUpdate()`), journalisation dans `report_status_histories` et `audit_logs`, puis émission d'événements après commit.

---

## 7. Documentation des API et Routes

Les endpoints JSON internes utilisés par le frontend (Leaflet) sont définis dans `routes/web.php` sous le préfixe `/api` :

| Méthode | Endpoint | Contrôleur | Authentification | Rôle / Objectif |
|---|---|---|---|---|
| `GET` | `/api/map/reports` | `Api\MapController@reports` | Public (filtré selon rôle) | Retourne les signalements géolocalisés au format JSON pour Leaflet |
| `GET` | `/api/locations/neighborhoods` | `Api\MapController@neighborhoods` | Public | Liste les quartiers actifs (filtrable par ville) |
| `GET` | `/api/geocode/search` | `Api\GeocodingController@search` | Public (`throttle:geocoding`) | Recherche d'adresse (base locale + Nominatim OSM) |
| `GET` | `/api/geocode/reverse` | `Api\GeocodingController@reverse` | Public (`throttle:geocoding`) | Géocodage inverse (lat/lng → adresse) |

---

## 8. Analyse du Frontend

- **Moteur de templates :** Laravel Blade (`resources/views/`).
- **Bundler :** Vite 7 (`vite.config.js`).
- **Styles :** CSS natif modulaire (`base.css`, `public.css`, `citizen.css`, `agent.css`, `admin.css`, `responsive.css`) avec support du mode sombre (`data-theme="dark"`).
- **Cartographie :** Leaflet 1.9.4 (`resources/js/maps.js`) avec deux composants Blade réutilisables : `map-explorer.blade.php` (consultation/filtrage) et `map-picker.blade.php` (sélection de position à la création).
- **Visualisation :** Chart.js 4.6.2 (`resources/js/charts.js`) pour les graphiques du tableau de bord administrateur (par catégorie, par quartier, par statut, évolution mensuelle).

---

## 9. Système de Cartographie et Géolocalisation

- **Fonds de carte :** OpenStreetMap (standard) et Esri World Imagery (satellite, configurable via `VITE_SATELLITE_TILE_URL`).
- **Flux de géolocalisation lors d'un signalement :**
  1. Le citoyen ouvre `/citoyen/signaler`.
  2. Le composant `map-picker` initialise Leaflet centré sur le Maroc (`[31.7917, -7.0926]`).
  3. Le citoyen clique sur la carte, utilise la géolocalisation du navigateur ou recherche une adresse via `/api/geocode/search`.
  4. Les coordonnées `latitude` et `longitude` (précision `decimal(10,7)`) sont renseignées dans le formulaire et validées côté serveur.
  5. À l'enregistrement, elles sont stockées dans `reports` et affichées sur la carte publique et la carte admin.

```mermaid
sequenceDiagram
    participant C as Citoyen
    participant L as Leaflet (map-picker)
    participant API as GeocodingController
    participant BE as Citizen\ReportController
    participant DB as Base de données

    C->>L: Ouvre /citoyen/signaler
    C->>L: Clique sur la carte ou recherche une adresse
    L->>API: GET /api/geocode/reverse ou /search
    API-->>L: Adresse + Coordonnées (lat, lng)
    C->>BE: POST /citoyen/signaler (avec lat, lng, photos)
    BE->>DB: INSERT INTO reports
    DB-->>BE: Signalement créé (URB-XXXX)
```

---

## 10. Workflow de Gestion des Signalements

Le cycle de vie réel implémenté dans `App\Enums\ReportStatus` comporte **5 statuts** :

```mermaid
stateDiagram-v2
    [*] --> RECEIVED : Création par le citoyen
    RECEIVED --> VALIDATED : Validation (Admin)
    RECEIVED --> REJECTED : Rejet avec motif (Admin)
    VALIDATED --> IN_PROGRESS : Démarrage intervention (Agent / Admin)
    VALIDATED --> REJECTED : Rejet avec motif (Admin)
    IN_PROGRESS --> RESOLVED : Résolution + note (Agent / Admin)
    IN_PROGRESS --> REJECTED : Rejet avec motif (Admin)
    RESOLVED --> [*]
    REJECTED --> [*]
```

---

## 11. Système de Notifications et Communication

- **Notifications in-app :** Stockées dans la table `notifications` via `ReportStatusNotification` et `ReportResolvedNotification`. Consultables dans `/notifications` avec marquage lu/non-lu.
- **Notifications par e-mail :** `ReportStatusMail` envoyé via `ReportNotificationService::dispatchEmail()` sur la file d'attente Laravel (`queue:work`). Si le mailer est `log` ou non configuré, le service journalise proprement l'état sans prétendre à un envoi SMTP réel.
- **Communication :** Système de commentaires sur chaque signalement (`comments`), avec distinction entre commentaires publics (visibles par le citoyen) et notes internes (`is_internal = true`, réservées aux agents et administrateurs).
- **Limitation identifiée :** Pas de WebSockets / temps réel (Pusher/Reverb) ; les notifications nécessitent un rechargement de page.

---

## 12. Audit de Sécurité

| Sujet de sécurité | Implémentation constatée | Niveau de risque | Preuve dans le code | Recommandation |
|---|---|---|---|---|
| Contrôle d'accès (RBAC) | Middlewares `auth`, `active.user`, `role:...` + `ReportPolicy` | Faible | `RoleMiddleware.php`, `ReportPolicy.php` | Maintenir la couverture de tests sur les policies |
| Stockage des photos | Disque privé `report-photos` non exposé directement dans `public/` | Faible | `ReportStorageService.php`, `ReportImageController.php` | Conserver ce mécanisme |
| Protection CSRF & XSS | Tokens `@csrf` Laravel, échappement Blade `{{ }}` et `escapeHtml()` dans `maps.js` | Faible | `resources/js/maps.js` | Continuer à éviter `{!! !!}` |
| Rate Limiting | Limitation sur login, inscription, reset password, soumission, géocodage | Faible | `routes/web.php` (`throttle:*`) | Configurer Redis en production pour le cache/rate-limit |
| Dépendances locales | Dossier `vendor/` absent dans l'état actuel du workspace | Moyen (opérationnel) | Exécution `php artisan test` | Exécuter `composer install` avant déploiement |

---

## 13. Docker et Déploiement

**Constat réel :** Aucun fichier `Dockerfile`, `docker-compose.yml` ou `.dockerignore` n'est présent dans le projet. Le déploiement local est assuré par `Start-UrbanCare.bat` (Windows) ou `composer run dev`, qui lancent :
1. `php artisan serve --host=127.0.0.1 --port=8000`
2. `npm run dev -- --host 127.0.0.1`
3. `php artisan queue:work`

*(Note : `laravel/sail` figure dans `require-dev` de `composer.json`, mais aucune configuration Docker/Sail n'a été générée.)*

---

## 14. Environnement de Développement

- **OS :** Windows (script `Start-UrbanCare.bat` fourni).
- **Backend :** PHP 8.2+, Composer, Laravel 12.
- **Frontend :** Node.js, npm, Vite 7.
- **Base de données :** SQLite (`database/database.sqlite`) ou MySQL (XAMPP).
- **Commandes de démarrage :**
  - `composer install` et `npm install`
  - `cp .env.example .env` puis `php artisan key:generate`
  - `php artisan migrate`
  - `Start-UrbanCare.bat` ou `composer run dev`

---

## 15. Tests et Analyse Qualité

- **Tests automatisés présents :**
  - `tests/Feature/UrbanCareCoreTest.php` (tests fonctionnels du cœur applicatif).
  - `tests/Unit/ExampleTest.php`.
  - `tests/browser/responsive.mjs` (vérification responsive multi-viewports).
- **État d'exécution vérifié :** Lors de l'audit, la commande `php artisan test` a échoué car `vendor/autoload.php` n'est pas installé dans ce répertoire. Aucun test n'est donc déclaré « réussi » sans exécution réelle préalable.

---

## 16. Diagrammes UML (Mermaid)

### 16.1 Diagramme de Cas d'Utilisation

```mermaid
flowchart LR
    Citoyen((Citoyen))
    Agent((Agent))
    Admin((Administrateur))

    subgraph UrbanCare
        UC1[Créer un signalement géolocalisé]
        UC2[Suivre ses signalements]
        UC3[Valider / Rejeter un signalement]
        UC4[Affecter à un service / agent]
        UC5[Démarrer et résoudre avec photos]
        UC6[Consulter statistiques et exporter CSV/PDF]
    end

    Citoyen --> UC1
    Citoyen --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC6
    Agent --> UC5
```

### 16.2 Diagramme de Séquence — Traitement par l'Agent

```mermaid
sequenceDiagram
    participant A as Agent Municipal
    participant C as Agent\ReportController
    participant S as ReportWorkflowService
    participant DB as Base de Données

    A->>C: POST /agent/signalements/{id}/demarrer
    C->>S: startProgress(report, agent)
    S->>DB: UPDATE status = IN_PROGRESS + Historique
    A->>C: POST /agent/signalements/{id}/photos-resolution
    C->>DB: INSERT report_images (type=resolution)
    A->>C: POST /agent/signalements/{id}/resoudre
    C->>S: resolveReport(report, agent, note)
    S->>DB: UPDATE status = RESOLVED + Notification Citoyen
```

---

## 17. Rapport Académique Complet (Français)

### Introduction Générale
La gestion des infrastructures et de la propreté urbaine constitue un défi quotidien pour les collectivités territoriales. Le projet **UrbanCare** s'inscrit dans une démarche de modernisation des services publics locaux (*Smart City* / *e-Gouvernance*) en proposant une plateforme web unifiée reliant les citoyens, les agents de terrain et l'administration municipale.

### Chapitre 1 — Présentation Générale du Projet
- **Contexte :** Digitalisation de la relation citoyen-municipalité.
- **Problématique :** Comment centraliser, géolocaliser et tracer efficacement les signalements urbains tout en garantissant la transparence vis-à-vis du citoyen ?
- **Solution proposée :** Une application web Laravel 12 dotée d'une carte interactive Leaflet, d'un workflow strict de traitement et d'un tableau de bord décisionnel.

### Chapitre 2 — Analyse et Conception
L'application adopte une méthodologie itérative orientée objet et une architecture **MVC** complétée par une couche **Services** et **Policies**. La base de données relationnelle (12 tables métier principales) garantit l'intégrité référentielle entre utilisateurs, territoires (villes/quartiers), catégories, services et signalements.

### Chapitre 3 — Réalisation Technique
Le backend s'appuie sur **PHP 8.2 / Laravel 12** avec des transitions atomiques (`DB::transaction` + `lockForUpdate`), un stockage privé des médias (`report-photos`) et une file d'attente pour les e-mails. Le frontend utilise **Blade**, **Vite 7**, **Leaflet 1.9.4** (OpenStreetMap + Esri Satellite) et **Chart.js 4.6.2**.

### Chapitre 4 — Tests et Validation
La qualité est encadrée par des tests PHPUnit (`UrbanCareCoreTest.php`) et des scripts de vérification responsive (`tests/browser/responsive.mjs`). Les limites actuelles concernent l'absence de conteneurisation Docker prête à l'emploi et l'absence de notifications temps réel par WebSockets.

### Conclusion Générale
UrbanCare répond pleinement aux objectifs de traçabilité, de géolocalisation et de gestion multi-rôles des incidents urbains, tout en offrant une base solide pour des évolutions futures (application mobile, WebSockets, déploiement Docker).

---

## 18. Glossaire Technique

| Terme anglais | Équivalent français | Explication simple | Utilisation dans UrbanCare |
|---|---|---|---|
| **MVC (Model-View-Controller)** | Modèle-Vue-Contrôleur | Patron d'architecture séparant données, interface et logique | Structure principale de Laravel 12 |
| **ORM (Eloquent)** | Mapping Objet-Relationnel | Manipulation de la base de données via des objets PHP | Modèles `Report`, `User`, `Category`, etc. |
| **Policy** | Politique d'autorisation | Classe définissant qui peut effectuer quelle action | `ReportPolicy`, `UserPolicy` |
| **Rate Limiting** | Limitation de débit | Protection contre les abus et attaques par force brute | Middlewares `throttle:*` sur login et géocodage |
| **Geocoding** | Géocodage | Conversion entre adresse textuelle et coordonnées GPS | `GeocodingService` (local + Nominatim OSM) |
| **Queue Worker** | Travailleur de file d'attente | Processus exécutant les tâches lourdes en arrière-plan | Envoi des e-mails via `php artisan queue:work` |

---

## 19. Préparation à la Soutenance Orale

### A. Discours de présentation (2 minutes)
> « Bonjour membres du jury. Je vous présente **UrbanCare**, une application web de signalement et de gestion des problèmes urbains développée avec **Laravel 12**, **Leaflet** et **Chart.js**. Face au manque de traçabilité des signalements traditionnels, UrbanCare offre un portail citoyen pour déclarer des incidents géolocalisés avec photos, un espace agent pour intervenir sur le terrain avec preuves de résolution, et un espace administrateur pour valider, affecter, suivre les statistiques et exporter des rapports PDF/CSV. »

### B. Questions fréquentes du jury (extraits clés)
1. **Pourquoi avoir choisi Laravel 12 ?**  
   Pour sa robustesse, son écosystème complet (Eloquent, Policies, Notifications, Queues, Validation) et sa rapidité de développement sécurisé.
2. **Comment garantissez-vous qu'un citoyen ne modifie pas un signalement déjà pris en charge ?**  
   Via `ReportPolicy::update()`, qui restreint la modification par le déclarant au seul statut `RECEIVED`.
3. **Comment sont sécurisées les photos des signalements ?**  
   Elles sont stockées sur un disque privé (`report-photos`) hors du dossier `public/` et servies uniquement via `ReportImageController` après vérification des droits.
4. **Comment fonctionne la carte sans dépendre uniquement d'Internet ?**  
   `GeocodingService` interroge d'abord les villes et quartiers locaux en base de données avant de solliciter l'API Nominatim d'OpenStreetMap (avec cache 24h).
5. **Quelles sont les limites actuelles et perspectives ?**  
   L'absence de conteneurisation Docker et de notifications temps réel (WebSockets), qui constituent les axes d'amélioration prioritaires pour la version suivante.

---

*Document généré par analyse directe du code source de `urbancare`.*
