<?php
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

$uri    = $_SERVER['REQUEST_URI'] ?? '';
$ref    = $_SERVER['HTTP_REFERER'] ?? '';
$ip     = $_SERVER['REMOTE_ADDR'] ?? '';
$ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';

if ($pdo) {
    $stmt = $pdo->prepare("INSERT INTO logs_actions (action, entite_type, details, adresse_ip) VALUES (?, ?, ?, ?)");
    $details = json_encode([
        'url'        => $uri,
        'referer'    => $ref,
        'user_agent' => $ua,
        'type'       => '404'
    ], JSON_UNESCAPED_UNICODE);
    $stmt->execute(['erreur_404', 'system', $details, $ip]);
}

http_response_code(404);
?><!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Page introuvable — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>body{background:#f8fafc;min-height:100vh;display:flex;align-items:center;justify-content:center}</style></head>
<body><div class="text-center px-3"><i class="bi bi-exclamation-circle display-1 text-muted mb-4"></i><h1 class="fw-bold">404 — Page introuvable</h1><p class="text-muted mb-4">La page que vous cherchez n'existe pas ou a été déplacée.</p><div class="d-flex justify-content-center gap-2"><a href="<?= APP_URL ?>/" class="btn btn-primary"><i class="bi bi-house me-1"></i> Accueil</a><a href="<?= url('index.php') ?>" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-in-right me-1"></i> Connexion</a></div><p class="small text-muted mt-4">URL demandée : <code class="text-break"><?= htmlspecialchars($uri) ?></code></p></div></body></html>
