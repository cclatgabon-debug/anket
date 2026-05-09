<?php
/**
 * Logs système
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRole('admin_national');

global $pdo;
$flash = getFlashMessage();

// Pagination
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 50;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_action = trim($_GET['action'] ?? '');
$filtre_user   = trim($_GET['user'] ?? '');
$where = []; $params = [];
if ($filtre_action) { $where[] = "l.action LIKE ?"; $params[] = "%$filtre_action%"; }
if ($filtre_user)   { $where[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)"; $params = array_merge($params, ["%$filtre_user%","%$filtre_user%","%$filtre_user%"]); }
$wc = $where ? 'WHERE '.implode(' AND ', $where) : '';

// Vérifier si la table existe
$table_exists = $pdo->query("SHOW TABLES LIKE 'logs_actions'")->fetchColumn();

$logs = [];
$total = 0;
if ($table_exists) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM logs_actions l LEFT JOIN utilisateurs u ON l.utilisateur_id=u.id $wc");
    $s->execute($params);
    $total = (int)$s->fetchColumn();

    $s = $pdo->prepare("SELECT l.*, u.prenom, u.nom as user_nom, u.email
        FROM logs_actions l LEFT JOIN utilisateurs u ON l.utilisateur_id=u.id
        $wc ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset");
    $s->execute($params);
    $logs = $s->fetchAll();
}

$total_pages = max(1, ceil($total / $limit));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs système - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <div>
                        <h1 class="h2"><i class="bi bi-journal-text me-2"></i>Logs système</h1>
                        <small class="text-muted"><?= number_format($total) ?> entrée(s)</small>
                    </div>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if (!$table_exists): ?>
                <div class="alert alert-warning d-flex gap-2">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
                    <div>La table <code>logs</code> n'existe pas encore en base de données. Les actions seront loguées automatiquement dès qu'elle sera créée.</div>
                </div>
                <?php else: ?>

                <!-- Filtres -->
                <form method="GET" class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small">Action</label>
                                <input type="text" name="action" class="form-control form-control-sm" placeholder="connexion, saisie..." value="<?= htmlspecialchars($filtre_action) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Utilisateur</label>
                                <input type="text" name="user" class="form-control form-control-sm" placeholder="Nom, email..." value="<?= htmlspecialchars($filtre_user) ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                            </div>
                            <div class="col-md-2">
                                <a href="<?= url('pages/admin/logs.php') ?>" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-x me-1"></i>Réinit.</a>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="card shadow-sm border-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Date</th>
                                    <th>Utilisateur</th>
                                    <th>Action</th>
                                    <th>Entité</th>
                                    <th class="pe-3">Détails</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($logs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Aucun log trouvé</td></tr>
                            <?php endif; ?>
                            <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="ps-3 text-muted small font-monospace"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
                                <td>
                                    <?php if ($l['user_nom']): ?>
                                    <span class="fw-semibold small"><?= htmlspecialchars($l['prenom'].' '.$l['user_nom']) ?></span>
                                    <div class="text-muted" style="font-size:.7rem"><?= htmlspecialchars($l['email'] ?? '') ?></div>
                                    <?php else: ?>
                                    <span class="text-muted small">Système</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match(true) {
                                        str_contains($l['action'],'connexion') => 'primary',
                                        str_contains($l['action'],'creer'), str_contains($l['action'],'saisie') => 'success',
                                        str_contains($l['action'],'supprimer') => 'danger',
                                        str_contains($l['action'],'modifier') => 'warning',
                                        default => 'secondary'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($l['action']) ?></span>
                                </td>
                                <td class="small"><?= htmlspecialchars($l['entite'] ?? '—') ?> <?= $l['entite_id'] ? '#'.$l['entite_id'] : '' ?></td>
                                <td class="pe-3 small text-muted"><?= htmlspecialchars(mb_strimwidth($l['details'] ?? '', 0, 80, '…')) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($total_pages > 1): ?>
                    <div class="card-footer">
                        <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&action=<?= urlencode($filtre_action) ?>&user=<?= urlencode($filtre_user) ?>">‹</a></li><?php endif; ?>
                            <li class="page-item active"><span class="page-link"><?= $page ?> / <?= $total_pages ?></span></li>
                            <?php if ($page < $total_pages): ?><li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&action=<?= urlencode($filtre_action) ?>&user=<?= urlencode($filtre_user) ?>">›</a></li><?php endif; ?>
                        </ul></nav>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
