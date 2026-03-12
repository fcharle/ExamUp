# ExamUp

ExamUp est une plateforme web de gestion d'examens en ligne destinée aux établissements scolaires.

Elle permet aux enseignants de créer et corriger des examens, aux étudiants de les passer en ligne, et aux administrateurs de gérer les classes, les matières et les utilisateurs.

La plateforme inclut également des fonctionnalités avancées comme :

- génération de questions avec **IA**
- analyse des résultats d'examen
- conseils pédagogiques personnalisés
- messagerie interne entre utilisateurs
- statistiques pédagogiques

ExamUp a été conçu pour offrir une solution moderne et complète de gestion d’évaluations scolaires.

---

## Screenshots

**Page d'accueil**
![Page d'accueil](screenshots/Page%20d%27acceuil.png)

**Tableau de bord administrateur**
![Tableau de bord administrateur](screenshots/BoardAdmin.png)

**Tableau de bord enseignant**
![Tableau de bord enseignant](screenshots/Message.png)

**Création d'un examen**
![Création d'un examen](screenshots/CreationExam.png)

---

## Table des matières

- Fonctionnalités
- Stack technique
- Prérequis
- Installation
- Configuration
- Comptes de démonstration
- Structure des rôles
- Architecture base de données
- API IA (Anthropic / Claude)
- Scheduler
- Commandes utiles

---

# Fonctionnalités

## Espace Administrateur

- Tableau de bord global
- Gestion des utilisateurs
- Activation de compte par lien sécurisé
- Gestion des classes
- Attribution des élèves et enseignants
- Gestion de la banque de matières
- Affectation des matières aux classes
- Recherche globale

---

## Espace Enseignant

- Tableau de bord personnalisé

### Banque de questions
- création de questions réutilisables
- QCM
- texte libre
- code
- difficulté
- catégorie
- points

### Gestion d'examens

- création
- édition
- publication
- archivage

Fonctionnalités avancées :

- pool de questions
- tirage aléatoire configurable (`question_count`)

### Assignation d'examens

- mode **deadline**
- mode **surveillé** avec plage horaire

### Correction

- correction manuelle
- suggestion de note avec IA
- workflow "corriger le suivant"
- correction par lot

### Statistiques

- moyenne
- min / max
- taux de réussite
- analyse par question

### Conseils pédagogiques

- création de conseils personnalisés
- priorité
- suivi par étudiant

### Mes élèves

- vue grille de tous les étudiants
- accès direct à la messagerie

### Assistant IA

- génération automatique de questions
- génération de brouillon d'examen
- analyse de résultats

---

## Espace Étudiant

- tableau de bord avec alertes

### Mes matières
- liste des matières
- page détail

### Mes examens
- examens à venir
- examens en cours
- examens terminés

### Passation d'examen

- timer temps réel
- sauvegarde automatique
- soumission automatique à expiration

### Consultation de copie

- visualisation des réponses
- commentaires du professeur
- correction détaillée

### Bilan IA

analyse personnalisée des performances

### Conseils pédagogiques

statuts :

- non lu
- vu
- fait

---

## Messagerie interne

Disponible pour tous les rôles.

### Conversations privées

- Admin ↔ tous
- Enseignant ↔ Enseignant
- Enseignant ↔ Étudiant (classe commune obligatoire)
- Étudiant ↔ Étudiant (classe commune obligatoire)

### Conversations de groupe

- groupe classe
- groupe classe + matière
- groupe enseignants

Fonctionnalités :

- interface split pane
- badge non-lus
- envoi avec Entrée
- nettoyage automatique en fin d'année scolaire

---

## Fonctionnalités communes

- authentification complète (Laravel Breeze)
- modification du profil
- gestion avatar
- suppression de compte
- notifications internes
- landing page publique

---

# Stack technique

| Couche | Technologie |
|------|------|
| Backend | PHP 8.1+ |
| Framework | Laravel 10 |
| Auth | Laravel Breeze |
| Base de données | MySQL 8 |
| ORM | Eloquent |
| Frontend | Blade |
| CSS | Tailwind CSS |
| JS | Alpine.js |
| Build tool | Vite |
| Code editor | CodeMirror |
| IA | API Anthropic Claude |
| HTTP client | Guzzle |
| Tests | PHPUnit |
| Linter | Laravel Pint |

---

# Prérequis

- PHP >= 8.1
- Composer >= 2
- Node.js >= 18
- npm
- MySQL >= 8
- Compte Anthropic (optionnel pour l'IA)

Extensions PHP requises :
