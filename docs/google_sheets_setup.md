# Configuration Google Sheets API pour ANKET

## Vue d'ensemble
Ce guide explique comment configurer l'intégration entre ANKET et Google Sheets API pour un import automatique des données.

## Étape 1 : Créer un projet Google Cloud

1. Aller sur [Google Cloud Console](https://console.cloud.google.com/)
2. Connectez-vous avec votre compte Google
3. Cliquez sur le sélecteur de projet en haut à gauche
4. Cliquez sur "Nouveau projet"
5. Nommez le projet (ex: "ANKET Integration")
6. Cliquez sur "Créer"

## Étape 2 : Activer l'API Google Sheets

1. Dans le menu de gauche, allez dans "API et services" → "Bibliothèque"
2. Recherchez "Google Sheets API"
3. Cliquez sur "Google Sheets API"
4. Cliquez sur "Activer"

## Étape 3 : Créer des identifiants OAuth 2.0

1. Dans le menu de gauche, allez dans "API et services" → "Identifiants"
2. Cliquez sur "Créer des identifiants" → "ID client OAuth"
3. Sélectionnez "Application Web"
4. Remplissez le formulaire :
   - **Nom** : ANKET Integration
   - **Origines JavaScript autorisées** : `http://localhost`
   - **URI de redirection autorisés** : `http://localhost/anket/config/google_sheets_oauth.php`
5. Cliquez sur "Créer"
6. Copiez l'**ID client** et le **Secret client** (ne les partagez pas !)

## Étape 4 : Configurer ANKET

1. Ouvrez le fichier `config/google_sheets.php`
2. Remplissez les champs :
   ```php
   'client_id' => 'VOTRE_ID_CLIENT_ICI',
   'client_secret' => 'VOTRE_SECRET_CLIENT_ICI',
   ```
3. Configurez le Google Sheet cible :
   ```php
   'spreadsheet_id' => 'ID_DU_GOOGLE_SHEET',
   'sheet_name' => 'Nom de la feuille',
   'range' => 'A1:Z', // Plage de données
   ```
4. Configurez l'import :
   ```php
   'campagne_id' => 5, // ID de la campagne cible
   'saisi_par' => 1, // ID de l'utilisateur
   ```

## Étape 5 : Obtenir l'ID du Google Sheet

1. Ouvrez votre Google Sheet
2. L'ID se trouve dans l'URL entre `/d/` et `/edit`
   - Exemple : `https://docs.google.com/spreadsheets/d/1BxiMVs0XRA5nFMdKvBdBZjGMUUqptbfs74NYvQEw/edit`
   - ID : `1BxiMVs0XRA5nFMdKvBdBZjGMUUqptbfs74NYvQEw`

## Étape 6 : Authentifier via OAuth 2.0

1. Ouvrez dans votre navigateur : `http://localhost/anket/config/google_sheets_auth.php` (à créer)
2. Ou appelez la fonction `getGoogleSheetsAuthUrl()` depuis un script PHP
3. Autorisez l'application à accéder à vos Google Sheets
4. Après autorisation, vous serez redirigé vers le callback OAuth
5. Les tokens seront automatiquement enregistrés dans le fichier de configuration

## Étape 7 : Adapter le script d'import

1. Ouvrez `database/import_hygiene_from_google_sheets.php`
2. Adaptez le mapping des colonnes selon votre structure Google Sheet
3. Les colonnes sont accessibles via `$row[index]` où index est la position (0-based)
4. Testez le script manuellement :
   ```bash
   cd C:\xampp\htdocs\anket\database
   C:\xampp\php\php.exe import_hygiene_from_google_sheets.php
   ```

## Étape 8 : Configurer le planificateur de tâches (Windows)

1. Ouvrez le "Planificateur de tâches Windows"
2. Cliquez sur "Créer une tâche de base"
3. **Nom** : Import Google Sheets ANKET
4. **Déclencheur** : "Quotidien" ou "Hebdomadaire" selon vos besoins
5. **Action** : Démarrer un programme
   - Programme : `C:\xampp\htdocs\anket\database\cron_import_google_sheets.bat`
6. Cliquez sur "Terminer"

## Étape 9 : Partager le Google Sheet

1. Ouvrez votre Google Sheet
2. Cliquez sur "Partager" en haut à droite
3. Ajoutez l'email du compte de service OAuth (optionnel)
4. Donnez les droits "Éditeur" ou "Lecteur"

## Fichiers créés

- `config/google_sheets.php` : Configuration API
- `config/google_sheets_oauth.php` : Callback OAuth
- `includes/google_sheets_api.php` : Fonctions API Google Sheets
- `database/import_hygiene_from_google_sheets.php` : Script d'import
- `database/cron_import_google_sheets.bat` : Script cron job Windows

## Dépannage

### Erreur "Token d'accès non disponible"
- Vérifiez que vous avez complété l'étape 6 (authentification OAuth)
- Vérifiez que le fichier `config/google_sheets.php` contient les tokens

### Erreur "Aucune donnée trouvée"
- Vérifiez que l'ID du Google Sheet est correct
- Vérifiez que le nom de la feuille est correct
- Vérifiez que la plage de données est correcte

### Erreur HTTP 403
- Vérifiez que l'API Google Sheets est activée dans Google Cloud Console
- Vérifiez que les scopes OAuth sont corrects

### Erreur HTTP 401
- Le token est expiré. Le script essaiera de le rafraîchir automatiquement.
- Si l'échec persiste, réauthentifiez via OAuth.

## Sécurité

- Ne communiquez jamais votre `client_secret` ou les tokens
- Utilisez des comptes de service dédiés pour la production
- Limitez les scopes OAuth au minimum nécessaire
- Activez l'authentification à deux facteurs sur votre compte Google

## Support

Pour toute question ou problème, consultez la documentation Google Sheets API :
https://developers.google.com/sheets/api
