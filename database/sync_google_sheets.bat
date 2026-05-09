@echo off
REM Synchronisation automatique Google Sheets - toutes les 10 minutes
REM Ce fichier est exécuté par le Planificateur de tâches Windows

cd /d C:\xampp\htdocs\anket\database
C:\xampp\php\php.exe sync_google_sheets_auto.php >> sync_log.txt 2>&1
