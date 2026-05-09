@echo off
REM Script cron job pour import Google Sheets planifie
REM Ce script peut etre execute par le Planificateur de taches Windows

cd /d C:\xampp\htdocs\anket\database

REM Executer le script d'import
C:\xampp\php\php.exe import_hygiene_from_google_sheets.php

REM Log de l'execution
echo %date% %time% - Import Google Sheets execute >> C:\xampp\htdocs\anket\logs\google_sheets_import.log
