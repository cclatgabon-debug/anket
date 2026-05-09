# Configuration de la synchronisation automatique Google Sheets

## Vue d'ensemble
Ce document explique comment configurer la synchronisation automatique des données Google Sheets toutes les 10 minutes sur Windows.

## Prérequis
- Windows avec accès administrateur
- XAMPP installé avec PHP
- Accès au Planificateur de tâches Windows

## Étape 1: Vérifier le fichier batch
Le fichier `database/sync_google_sheets.bat` a été créé automatiquement. Il contient :
```batch
@echo off
cd /d C:\xampp\htdocs\anket\database
C:\xampp\php\php.exe sync_google_sheets_auto.php >> sync_log.txt 2>&1
```

## Étape 2: Configurer le Planificateur de tâches Windows

### Méthode via l'interface graphique

1. **Ouvrir le Planificateur de tâches**
   - Appuyez sur `Win + R`
   - Tapez `taskschd.msc`
   - Appuyez sur Entrée

2. **Créer une nouvelle tâche**
   - Cliquez sur "Créer une tâche de base" dans le panneau de droite
   - Ou "Créer une tâche" pour plus d'options

3. **Configurer la tâche**
   - **Nom** : `Synchronisation Google Sheets ANKET`
   - **Description** : Import automatique des données Google Sheets toutes les 10 minutes
   - **Sécurité** : Cochez "Exécuter avec les privilèges les plus élevés"
   - **Configurer pour** : Windows 10 ou Windows Server 2016

4. **Déclencheur (Trigger)**
   - Onglet "Déclencheurs"
   - Cliquez sur "Nouveau"
   - **Commencer la tâche** : Selon une planification
   - **Paramètres** :
     - Répéter la tâche tous les : 10 minutes
     - Pendant une durée de : Indéfiniment
   - Cochez "Activé"
   - Cliquez sur OK

5. **Action**
   - Onglet "Actions"
   - Cliquez sur "Nouveau"
   - **Type d'action** : Démarrer un programme
   - **Programme ou script** : `C:\xampp\htdocs\anket\database\sync_google_sheets.bat`
   - **Commencer dans** : `C:\xampp\htdocs\anket\database`
   - Cliquez sur OK

6. **Conditions**
   - Onglet "Conditions"
   - Décochez "Démarrer la tâche uniquement si l'ordinateur est alimenté par le secteur"
   - Cochez "Réveiller l'ordinateur pour exécuter cette tâche" (si nécessaire)

7. **Paramètres**
   - Onglet "Paramètres"
   - Cochez "Autoriser l'exécution de la tâche à la demande"
   - Cochez "Exécuter la tâche dès que possible après une planification manquée"
   - Cochez "Si la tâche échoue, redémarrer toutes les 5 minutes"
   - Nombre de tentatives de redémarrage : 3

8. **Enregistrer**
   - Cliquez sur OK
   - Entrez votre mot de passe administrateur si demandé

## Méthode via ligne de commande (PowerShell)

```powershell
# Créer la tâche planifiée
$action = New-ScheduledTaskAction -Execute "C:\xampp\htdocs\anket\database\sync_google_sheets.bat" -WorkingDirectory "C:\xampp\htdocs\anket\database"
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 10) -RepetitionDuration ([TimeSpan]::MaxValue)
$principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable

Register-ScheduledTask -TaskName "Synchronisation Google Sheets ANKET" -Action $action -Trigger $trigger -Principal $principal -Settings $settings -Description "Import automatique des données Google Sheets toutes les 10 minutes"
```

## Vérification

### Tester la tâche manuellement
1. Dans le Planificateur de tâches, cliquez avec le bouton droit sur la tâche
2. Sélectionnez "Exécuter"
3. Vérifiez le fichier `database/sync_log.txt` pour voir le résultat

### Vérifier les logs
Les logs de synchronisation sont stockés dans deux endroits :
- **Fichier texte** : `database/sync_log.txt`
- **Base de données** : Table `sync_logs`

Pour consulter les logs dans la base de données :
```sql
SELECT * FROM sync_logs ORDER BY date_sync DESC LIMIT 10;
```

## Désactivation/Suppression

### Désactiver temporairement
1. Cliquez avec le bouton droit sur la tâche
2. Sélectionnez "Désactiver"

### Supprimer définitivement
1. Cliquez avec le bouton droit sur la tâche
2. Sélectionnez "Supprimer"
3. Confirmez

## Synchronisation manuelle

Pour effectuer une synchronisation manuelle depuis l'interface admin :
1. Connectez-vous en tant qu'administrateur national
2. Allez dans le tableau de bord (dashboard)
3. Cliquez sur le bouton "Synchro Google" dans la section "Actions rapides"

## Dépannage

### La tâche ne s'exécute pas
1. Vérifiez que le Planificateur de tâches Windows est en cours d'exécution
2. Vérifiez les permissions sur le fichier batch
3. Consultez l'historique de la tâche dans le Planificateur de tâches
4. Vérifiez le fichier `sync_log.txt` pour les erreurs

### Erreur PHP
1. Vérifiez que PHP est dans le PATH système
2. Vérifiez que le chemin vers PHP est correct dans le fichier batch
3. Testez manuellement : `C:\xampp\php\php.exe C:\xampp\htdocs\anket\database\sync_google_sheets_auto.php`

### Erreur de connexion Google Sheets
1. Vérifiez que le token OAuth est valide
2. Réauthentifiez si nécessaire via `google_oauth_callback.php`
3. Vérifiez la configuration dans `config/google_sheets.php`

## Notes importantes

- La synchronisation automatique ne dupliquera pas les données déjà importées
- Chaque synchronisation crée un enregistrement dans la table `sync_logs`
- Le fichier `sync_log.txt` contient les logs détaillés de chaque exécution
- Assurez-vous que le serveur XAMPP est en cours d'exécution pour que la synchronisation fonctionne
