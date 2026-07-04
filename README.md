# My Cinema

Application web de gestion d'un cinéma (back-office) : le gérant peut créer, modifier, supprimer et
afficher les **films**, les **salles** et le **planning des séances**.

Le projet respecte une architecture **MVC**, sans framework PHP, et communique via une **API REST**
consommée en `fetch` par le frontend.

---

## Technologies utilisées

- **Frontend** : HTML, CSS, JavaScript (Fetch API)
- **Backend** : PHP 8.3+ (sans framework), PDO
- **Base de données** : MySQL

---

## Architecture du projet

```
my_cinema/
│
├── backend/
│   ├── config/
│   │   ├── database.php     # Connexion PDO
│   │   └── env.php          # Chargement du fichier .env
│   ├── controllers/         # Logique HTTP (Movie/Room/Screening)
│   ├── models/              # Entités et accès aux données (Movie/Room/Screening)
│   ├── utils/
│   │   └── Response.php     # Helper de réponse JSON
│   ├── .env.example         # Modèle de configuration (à copier en .env)
│   └── index.php            # Point d'entrée unique de l'API
│
├── frontend/
│   ├── asset/
│   │   ├── script.js
│   │   └── style.css
│   └── index.html
│
├── script.sql                # Script de création de la base de données
└── README.md
```

---

## Installation

### Prérequis

- PHP >= 8.3 avec l'extension `pdo_mysql`
- MySQL ou MariaDB
- Le CLI `php` disponible dans le PATH (pour le serveur de développement intégré)

### 1. Cloner le dépôt

```bash
git clone <url-du-depot>
cd my_cinema
```

### 2. Configuration de la base de données

Créez la base et les tables à partir du script fourni à la racine du projet :

```bash
mysql -u root -p < script.sql
```

Ce script crée la base `my_cinema`, les tables `movies`, `rooms` et `screenings` (avec leurs clés
primaires/étrangères), ainsi que quelques données de démonstration.

Copiez ensuite le fichier d'exemple de configuration et adaptez les identifiants à votre environnement :

```bash
cp backend/.env.example backend/.env
```

Éditez `backend/.env` :

```
DB_HOST=127.0.0.1
DB_NAME=my_cinema
DB_USER=votre_utilisateur_mysql
DB_PASS=votre_mot_de_passe
```

Le fichier `backend/.env` n'est pas versionné (voir `.gitignore`) : chaque environnement garde ses
propres identifiants.

### 3. Lancement du projet

Depuis la racine du projet, démarrez le serveur PHP intégré :

```bash
php -S localhost:8000
```

Puis ouvrez dans votre navigateur :

```
http://localhost:8000/frontend/index.html
```

L'API est accessible sous `http://localhost:8000/backend/index.php/api/...`.

---

## Fonctionnalités

### Gestion des films
- Liste paginée des films
- Ajout, modification et suppression d'un film
- La suppression est refusée si des séances sont encore associées au film

### Gestion des salles
- Liste des salles (nom, capacité, type)
- Ajout et modification d'une salle
- Suppression : la salle est supprimée définitivement si aucune séance n'y est rattachée, sinon elle
  est désactivée (**soft delete** via la colonne `active`) afin de préserver l'historique des séances

### Gestion des séances
- Affichage, création, modification et suppression d'une séance
- Vérification des conflits côté back-end : impossible de créer/modifier une séance qui chevauche une
  séance existante dans la même salle, en tenant compte de la durée du film

---

## API

| Méthode | URL                          | Description                          |
|---------|------------------------------|---------------------------------------|
| GET     | `/api/movies?page=&limit=`   | Liste paginée des films               |
| POST    | `/api/movies`                | Créer un film                         |
| PUT     | `/api/movies?id=`            | Modifier un film                      |
| DELETE  | `/api/movies?id=`            | Supprimer un film                     |
| GET     | `/api/rooms`                 | Liste des salles actives              |
| POST    | `/api/rooms`                 | Créer une salle                       |
| PUT     | `/api/rooms?id=`             | Modifier une salle                    |
| DELETE  | `/api/rooms?id=`             | Supprimer / désactiver une salle      |
| GET     | `/api/screenings`            | Liste des séances                     |
| POST    | `/api/screenings`            | Créer une séance                      |
| PUT     | `/api/screenings?id=`        | Modifier une séance                   |
| DELETE  | `/api/screenings?id=`        | Supprimer une séance                  |
