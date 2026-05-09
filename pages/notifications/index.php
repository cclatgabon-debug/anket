<?php
/**
 * Centre de notifications
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/notifications.php';

exigerConnexion();

$utilisateur = getUtilisateurConnecte();
$utilisateur_id = getUtilisateurId();

// Actions
$action = $_GET['action'] ?? '';
$notif_id = (int)($_GET['id'] ?? 0);

if ($action === 'lire' && $notif_id > 0) {
    marquerCommeLue($notif_id, $utilisateur_id);
    rediriger('pages/notifications/index.php');
} elseif ($action === 'lire_toutes') {
    marquerToutesCommeLues($utilisateur_id);
    setFlashMessage('Toutes les notifications marquées comme lues', 'success');
    rediriger('pages/notifications/index.php');
} elseif ($action === 'supprimer' && $notif_id > 0) {
    supprimerNotification($notif_id, $utilisateur_id);
    setFlashMessage('Notification supprimée', 'success');
    rediriger('pages/notifications/index.php');
}

// Récupérer toutes les notifications
$notifications = getNotifications($utilisateur_id, 50);
$non_lues = countNotificationsNonLues($utilisateur_id);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><i class="bi bi-bell"></i> Notifications 
                        <?php if ($non_lues > 0): ?>
                        <span class="badge bg-danger"><?= $non_lues ?></span>
                        <?php endif; ?>
                    </h4>
                    <div>
                        <?php if ($non_lues > 0): ?>
                        <a href="?action=lire_toutes" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-check-all"></i> Tout marquer comme lu
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="list-group list-group-flush">
                        <?php if (empty($notifications)): ?>
                        <div class="list-group-item text-center py-5 text-muted">
                            <i class="bi bi-bell-slash fs-1"></i>
                            <p class="mt-2">Aucune notification</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($notifications as $n): 
                            $icon = [
                                'nouvelle_enquete' => 'clipboard2-pulse text-primary',
                                'validation' => 'check-circle text-success',
                                'alerte' => 'exclamation-triangle text-warning',
                                'info' => 'info-circle text-info'
                            ][$n['type']] ?? 'info-circle text-secondary';
                        ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start <?= $n['lue'] ? '' : 'bg-light' ?>">
                            <div class="d-flex gap-3">
                                <div class="fs-4"><i class="bi bi-<?= $icon ?>"></i></div>
                                <div>
                                    <h6 class="mb-1 <?= $n['lue'] ? '' : 'fw-bold' ?>"><?= nettoyer($n['titre']) ?></h6>
                                    <p class="mb-1 text-muted small"><?= nettoyer($n['message']) ?></p>
                                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></small>
                                </div>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <?php if ($n['lien']): ?>
                                <a href="<?= $n['lien'] ?>" class="btn btn-outline-primary" title="Voir">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (!$n['lue']): ?>
                                <a href="?action=lire&id=<?= $n['id'] ?>" class="btn btn-outline-success" title="Marquer comme lu">
                                    <i class="bi bi-check"></i>
                                </a>
                                <?php endif; ?>
                                <a href="?action=supprimer&id=<?= $n['id'] ?>" class="btn btn-outline-danger" title="Supprimer"
                                   onclick="return confirm('Supprimer cette notification ?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
