<?php
/**
 * Gestion des templates de Procès-Verbaux
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRole('admin_national');
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Templates PV - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-file-earmark-break me-2"></i>Templates Procès-Verbaux</h1>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="alert alert-info border-0 d-flex gap-2 align-items-start">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 mt-1"></i>
                    <div>
                        <strong>Templates de PV</strong> — Cette section permettra de personnaliser les modèles de procès-verbaux générés automatiquement après validation d'une enquête.
                        <br><span class="text-muted small">Fonctionnalité en cours de développement.</span>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white fw-semibold">
                        <i class="bi bi-file-earmark-text me-2"></i>Templates disponibles
                    </div>
                    <div class="card-body">
                        <?php
                        $pv_dir = __DIR__ . '/../../templates/pv/';
                        $templates = file_exists($pv_dir) ? glob($pv_dir . '*.html') : [];
                        if (empty($templates)):
                        ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-x fs-1 d-block mb-3"></i>
                            Aucun template trouvé dans <code>templates/pv/</code>
                        </div>
                        <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($templates as $tpl): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div><i class="bi bi-file-earmark-code me-2 text-primary"></i><?= htmlspecialchars(basename($tpl)) ?></div>
                                <span class="badge bg-light text-dark"><?= round(filesize($tpl)/1024, 1) ?> Ko</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
