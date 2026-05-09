<?php
/**
 * Déconnexion
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

deconnexion();
rediriger('index.php', 'Vous avez été déconnecté', 'info');
