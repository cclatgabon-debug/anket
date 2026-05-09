# ANKET - Application de Gestion des Enquêtes Tabagisme

Application web pour la gestion des enquêtes sur le tabagisme et les substances psychoactives en milieu scolaire.

## Fonctionnalités principales

- **Gestion des campagnes d'enquête** : Création, suivi et archivage
- **Gestion des établissements** : Provinces, villes, écoles
- **Saisie des données d'enquête** : Interface complète pour la collecte
- **Calculs statistiques automatiques** : Prévalences, agrégations
- **Génération de PV (Procès-verbaux)** : Documents PDF pour chaque établissement
- **Tableaux de bord** : Visualisations et rapports
- **Gestion des rôles** : Admin national, Coordinateur provincial, Point focal

## Stack technique

- **Frontend** : HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend** : PHP 8+, PDO
- **Base de données** : MySQL 5.7+
- **Librairies** : Chart.js (graphiques), Bootstrap Icons

## Installation

### 1. Prérequis

- XAMPP, WAMP ou LAMP avec PHP 8+
- MySQL 5.7+
- Extension PHP : PDO, PDO_MySQL

### 2. Configuration

```bash
# 1. Cloner dans le dossier htdocs
cd c:/xampp/htdocs
git clone [url] anket

# 2. Créer la base de données
mysql -u root -p
CREATE DATABASE anket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;

# 3. Importer le schéma
mysql -u root -p anket < database/schema.sql

# 4. Configurer
# Modifier includes/config.php selon votre environnement
```

### 3. Accès

- URL : `http://localhost/anket`
- Identifiants par défaut : `admin@anket.gouv` / `password`

## Structure des dossiers

```
anket/
├── index.php               # Page de connexion
├── dashboard.php           # Tableau de bord
├── logout.php              # Déconnexion
├── database/
│   └── schema.sql          # Structure de la BDD
├── includes/
│   ├── config.php          # Configuration
│   ├── functions.php       # Fonctions utilitaires
│   ├── auth.php            # Authentification
│   ├── navbar.php          # Barre de navigation
│   └── sidebar.php         # Menu latéral
├── assets/
│   ├── css/style.css       # Styles personnalisés
│   └── js/                 # Scripts JavaScript
│       ├── main.js
│       └── enquete.js
├── api/
│   └── etablissements-campagne.php  # API AJAX
└── pages/
    ├── campagnes/          # Gestion des campagnes
    ├── etablissements/     # Gestion des établissements
    ├── enquetes/           # Saisie et liste des enquêtes
    ├── pv/                 # Génération des PV
    ├── rapports/           # Tableaux de bord et rapports
    └── admin/              # Administration
```

## Rôles utilisateurs

| Rôle | Permissions |
|------|-------------|
| **Admin national** | Configuration complète, toutes les provinces |
| **Coordinateur provincial** | Campagnes et validations de sa province |
| **Point focal** | Saisie des données pour son établissement uniquement |

## Modules de l'application

### 1. Gestion des campagnes
- Création de campagnes (année, province, période)
- Association des établissements
- Suivi du statut : non commencé → en cours → complété → validé

### 2. Saisie des enquêtes
Formulaire structuré avec :
- **Profil des élèves** : Sexe, âge, niveau d'étude
- **Consommations** : Tabac, Chicha, Puff, VAPE, Kobolo, Cannabis
- **Tabagisme passif** : Exposition dans l'établissement
- **Accessibilité** : Facilité d'accès aux produits
- **Sevrage** : Volonté d'arrêter

Validation en temps réel des totaux (sexe, âge, niveau).

### 3. Génération des PV
Génération automatique avec :
- En-tête officiel (logos)
- Identification complète de l'établissement
- Tableaux de résultats avec pourcentages
- Observations et recommandations
- Zone de signature
- Format optimisé pour impression PDF

### 4. Statistiques et rapports
- Graphiques comparatifs (Chart.js)
- Agrégation par province/national
- Export des données

## Sécurité

- Authentification par session
- Tokens CSRF sur tous les formulaires
- Validation des entrées (prepared statements PDO)
- Gestion des rôles et permissions
- Logs des actions utilisateurs

## Prochaines améliorations

- [ ] Export Excel des données
- [ ] Import de fichiers CSV/Excel
- [ ] Génération PDF avec mPDF
- [ ] Notifications email
- [ ] Mode hors-ligne (PWA)

## Licence

© Ministère de la Santé - République Gabonaise

## Support

Contact : support@anket.gouv
