# Nouveau Système de Formulaires Dynamiques - Anket

## 🎯 Objectif

Remplacer les formulaires statiques (tabac, hygiène) par un système dynamique permettant à l'administrateur de créer, modifier et gérer des formulaires sans toucher au code.

---

## 🏗️ Architecture

### Base de données

```
formulaires              → Définition des formulaires
├── code: UNIQUE         → Identifiant (ex: "tabac", "hygiene_2024")
├── nom, description
├── type, categorie
└── est_actif

formulaire_sections      → Sections du formulaire
├── formulaire_id
├── titre, description
├── couleur, ordre
└── est_actif

formulaire_champs        → Champs/questions
├── section_id
├── code: UNIQUE         → Identifiant du champ
├── libelle              → Texte de la question
├── type                 → binaire, choix, checkbox, texte, nombre, date
├── options              → JSON des options (pour choix/checkbox)
├── est_obligatoire
├── placeholder, aide_texte
└── ordre

formulaire_reponses      → Stockage des réponses
├── formulaire_id
├── numero_questionnaire
├── reponses             → JSON complet des réponses
├── metadata             → JSON (sexe, age, niveau...)
└── agent_id, date_saisie

champ_modeles            → Modèles prédéfinis de champs
├── categorie            → identite, tabac, hygiene
├── code, libelle, type
└── options
```

### Fichiers créés

| Fichier | Description |
|---------|-------------|
| `database/migrations/create_dynamic_forms.sql` | Structure SQL complète |
| `database/migrations/seed_formulaire_tabac.php` | Formulaire Tabac par défaut |
| `pages/admin/formulaires.php` | Liste des formulaires (admin) |
| `pages/admin/formulaire-editer.php` | Éditeur visuel de formulaires |
| `pages/admin/formulaire-save.php` | Endpoint AJAX de sauvegarde |
| `pages/enquetes/nouveau.php` | Moteur de rendu des formulaires |
| `assets/js/formulaire-loader.js` | Chargement dynamique villes/établissements |
| `assets/js/formulaire-builder.js` | Éditeur drag-and-drop (à compléter) |

---

## 🚀 Installation

### 1. Créer les tables
```bash
mysql -u root -p anket < database/migrations/create_dynamic_forms.sql
```

### 2. Insérer le formulaire Tabac par défaut
```bash
cd c:/xampp/htdocs/anket
php database/migrations/seed_formulaire_tabac.php
```

### 3. Tester
- Admin: `http://localhost/anket/pages/admin/formulaires.php`
- Formulaire: `http://localhost/anket/pages/enquetes/nouveau.php?form=tabac`

---

## 📋 Utilisation

### Pour l'Administrateur

1. **Accéder à la gestion des formulaires**
   - Menu Admin → "Formulaires"

2. **Créer un nouveau formulaire**
   - Bouton "Nouveau Formulaire"
   - Définir: code, nom, description, type, catégorie
   - Ajouter des sections
   - Ajouter des champs par section
   - Sauvegarder

3. **Éditer un formulaire existant**
   - Cliquer sur l'icône crayon
   - Modifier la structure
   - Les réponses existantes sont préservées

4. **Dupliquer un formulaire**
   - Pour créer une variante (ex: "tabac_2024" basé sur "tabac")

### Types de champs disponibles

| Type | Description | Exemple |
|------|-------------|---------|
| `binaire` | Oui/Non (radio buttons) | "Avez-vous déjà fumé ?" |
| `choix` | Liste déroulante unique | "Niveau scolaire" |
| `checkbox` | Cases à cocher multiples | "Quels sont vos hobbies ?" |
| `texte` | Champ texte libre | "Nom du quartier" |
| `nombre` | Valeur numérique | "Âge" |
| `date` | Date | "Date de naissance" |
| `email` | Adresse email | "Email du parent" |

### Pour l'Agent Recenseur

1. Accéder au formulaire via le code:
   ```
   /pages/enquetes/nouveau.php?form=tabac
   ```

2. Remplir les sections une par une

3. La progression s'affiche en temps réel

4. Sauvegarder → obtention du numéro de questionnaire

---

## 🔧 Configuration avancée

### Créer un formulaire personnalisé par SQL

```sql
-- 1. Créer le formulaire
INSERT INTO formulaires (code, nom, description, type, est_actif) 
VALUES ('hygiene', 'Enquête Hygiène', 'Questionnaire sur l\'hygiène scolaire', 'enquete', 1);

-- 2. Créer une section
INSERT INTO formulaire_sections (formulaire_id, titre, couleur, ordre)
VALUES (LAST_INSERT_ID(), 'I. Conditions sanitaires', 'success', 0);

-- 3. Créer des champs
INSERT INTO formulaire_champs (section_id, code, libelle, type, est_obligatoire, ordre)
VALUES (
    LAST_INSERT_ID(), 
    'q1_eau', 
    'L\'école a-t-elle accès à l\'eau potable ?', 
    'binaire', 
    1, 
    0
);
```

---

## 🔄 Migration depuis l'ancien système

Les anciens formulaires (`questionnaire-tabac.php`, `questionnaire-hygiene.php`) peuvent coexister avec le nouveau système pendant la transition.

Pour migrer les données:
1. Exporter les réponses existantes
2. Les importer dans `formulaire_reponses` avec la structure JSON
3. Désactiver les anciens formulaires quand prêt

---

## 📊 Avantages du nouveau système

✅ **Flexibilité** - Créer des formulaires sans développeur  
✅ **Évolutivité** - Ajouter/modifier des questions facilement  
✅ **Standardisation** - Même moteur pour tous les formulaires  
✅ **Maintenance** - Un seul code à maintenir  
✅ **Analytics** - Structure unifiée pour les statistiques  
✅ **Multi-formulaires** - Gérer plusieurs enquêtes simultanément  

---

## 🐛 Dépannage

### Le formulaire ne s'affiche pas
- Vérifier que `code` correspond bien (ex: `?form=tabac`)
- Vérifier que `est_actif = 1` dans la BDD
- Vérifier les logs d'erreur PHP

### Les sections n'apparaissent pas
- Vérifier que les sections ont `est_actif = 1`
- Vérifier que chaque section a au moins un champ actif

### Les réponses ne s'enregistrent pas
- Vérifier le CSRF token
- Vérifier les permissions de l'utilisateur
- Consulter `error_log`

---

## 📝 TODO Améliorations futures

- [ ] Éditeur drag-and-drop complet
- [ ] Prévisualisation en temps réel
- [ ] Duplication de sections
- [ ] Import/Export de formulaires (JSON)
- [ ] Validation conditionnelle avancée
- [ ] Statistiques et graphiques intégrés
- [ ] Export des réponses (Excel, CSV)
- [ ] API REST pour les formulaires

---

**Date de création:** Mai 2026  
**Version:** 1.0  
**Auteur:** Anket Platform
