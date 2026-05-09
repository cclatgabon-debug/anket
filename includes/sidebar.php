<?php
// Détection de la page active
$_sb_self  = $_SERVER['PHP_SELF'];
$_sb_file  = basename($_sb_self);
$_sb_dir   = basename(dirname($_sb_self));
function sbActive(string $file, string $dir = ''): string {
    global $_sb_file, $_sb_dir;
    if ($dir && $_sb_dir !== $dir) return '';
    return $_sb_file === $file ? 'active' : '';
}
function sbActiveDir(string $dir): string {
    global $_sb_dir;
    return $_sb_dir === $dir ? 'active' : '';
}
?>
<nav class="sidebar" id="mainSidebar" role="navigation" aria-label="Navigation principale">

    <!-- Header mobile uniquement -->
    <div class="sidebar-mobile-header">
        <span class="sidebar-brand"><i class="bi bi-bar-chart-fill me-2" style="color:var(--sb-accent)"></i>ANKET</span>
        <button class="btn-close-sidebar" id="sidebarClose" aria-label="Fermer">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Zone scrollable -->
    <div class="sidebar-scroll">
        <ul class="nav flex-column">

            <!-- Tableau de bord -->
            <?php if (!aRole('agent_recenseur')): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('dashboard.php') ?>" href="<?= url('dashboard.php') ?>">
                    <i class="bi bi-speedometer2"></i>Tableau de bord
                </a>
            </li>
            <?php endif; ?>

            <!-- ── AGENT RECENSEUR ─────────────────────────── -->
            <?php if (aRole('agent_recenseur')): ?>
            <li><div class="sidebar-section">Mon espace</div></li>
            
            <li class="nav-item">
                <a class="nav-link <?= sbActive('mes-soumissions.php','enquetes') ?>" href="<?= url('pages/enquetes/mes-soumissions.php?form=tabac') ?>">
                    <i class="bi bi-clipboard-data"></i>Mes soumissions
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('nouveau.php','enquetes') ?>" href="<?= url('pages/enquetes/nouveau.php?form=tabac') ?>">
                    <i class="bi bi-plus-circle"></i>Nouveau questionnaire
                </a>
            </li>
            <?php endif; ?>

            <!-- ── GESTION ─────────────────────────── -->
            <?php if (!aRole('agent_recenseur')): ?>
            <li><div class="sidebar-section">Gestion</div></li>

            <?php if (aRoleParmi(['admin_national', 'coordinateur_provincial'])): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActiveDir('campagnes') ?>" href="<?= url('pages/campagnes/liste.php') ?>">
                    <i class="bi bi-calendar-event"></i>Campagnes
                </a>
            </li>
            <?php endif; ?>

            <?php if (aRole('admin_national')): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActiveDir('provinces') ?>" href="<?= url('pages/provinces/liste.php') ?>">
                    <i class="bi bi-geo-alt"></i>Provinces &amp; Villes
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link <?= sbActiveDir('etablissements') ?>" href="<?= url('pages/etablissements/liste.php') ?>">
                    <i class="bi bi-building"></i>Établissements
                </a>
            </li>
            <?php endif; ?>

            <!-- ── ENQUÊTES ─────────────────────────── -->
            <?php if (!aRole('agent_recenseur')): ?>
            <li><div class="sidebar-section">Formulaires d'enquête</div></li>

            <li class="nav-item">
                <a class="nav-link <?= sbActive('index.php','enquetes') ?>" href="<?= url('pages/enquetes/index.php') ?>">
                    <i class="bi bi-clipboard-check"></i>Accueil formulaires
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= sbActive('questionnaire-tabac.php','enquetes') ?>" href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>">
                    <i class="bi bi-clipboard2-pulse sb-icon-tabac"></i>Questionnaire tabac
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('saisie-rapide.php','enquetes') ?>" href="<?= url('pages/enquetes/saisie-rapide.php') ?>">
                    <i class="bi bi-lightning-charge"></i>Saisie rapide GYTS
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('liste-questionnaires.php','enquetes') ?>" href="<?= url('pages/enquetes/liste-questionnaires.php') ?>">
                    <i class="bi bi-list-check"></i>Liste questionnaires
                </a>
            </li>
            <?php endif; ?>
            <?php if (aRoleParmi(['point_focal', 'coordinateur_provincial', 'admin_national'])): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('import-google-forms.php','enquetes') ?>" href="<?= url('pages/enquetes/import-google-forms.php') ?>">
                    <i class="bi bi-file-earmark-spreadsheet sb-icon-import"></i>Import Google Forms
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('questionnaire-hygiene.php','enquetes') ?>" href="<?= url('pages/enquetes/questionnaire-hygiene.php') ?>">
                    <i class="bi bi-heart-pulse sb-icon-hm"></i>Questionnaire hygiène
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('saisie-hygiene.php','enquetes') ?>" href="<?= url('pages/enquetes/saisie-hygiene.php') ?>">
                    <i class="bi bi-ui-checks sb-icon-hm"></i>Saisie groupée hygiène
                </a>
            </li>
            <?php endif; ?>

            <!-- ── RAPPORTS ─────────────────────────── -->
            <?php if (!aRole('agent_recenseur')): ?>
            <li><div class="sidebar-section">Rapports</div></li>

            <li class="nav-item">
                <a class="nav-link <?= sbActiveDir('pv') ?>" href="<?= url('pages/pv/liste.php') ?>">
                    <i class="bi bi-file-earmark-text"></i>Procès-verbaux
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('carte.php','rapports') ?>" href="<?= url('pages/rapports/carte.php') ?>">
                    <i class="bi bi-map"></i>Carte du Gabon
                </a>
            </li>

            <!-- Tabac & Drogues -->
            <li><div class="sidebar-section sidebar-section--tabac">
                <i class="bi bi-bar-chart-line"></i> Tabac &amp; Drogues
            </div></li>
            <?php
            $tb_pages = ['tableau-bord.php','analyse-croisee.php','global.php','export.php'];
            $tb_section_active = in_array($_sb_file, $tb_pages) && $_sb_dir === 'rapports';
            ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('tableau-bord.php','rapports') ? 'tb-active' : '' ?>" href="<?= url('pages/rapports/tableau-bord.php') ?>">
                    <i class="bi bi-speedometer2 sb-icon-tabac"></i>Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('analyse-croisee.php','rapports') ? 'tb-active' : '' ?>" href="<?= url('pages/rapports/analyse-croisee.php') ?>">
                    <i class="bi bi-intersect sb-icon-tabac"></i>Analyse croisée
                </a>
            </li>
            <?php if (aRoleParmi(ROLES_NATIONAUX)): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('global.php','rapports') ? 'tb-active' : '' ?>" href="<?= url('pages/rapports/global.php') ?>">
                    <i class="bi bi-file-earmark-bar-graph sb-icon-tabac"></i>Rapport global
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('export.php','rapports') ? 'tb-active' : '' ?>" href="<?= url('pages/rapports/export.php') ?>?type=enquetes">
                    <i class="bi bi-file-earmark-excel sb-icon-tabac"></i>Export Excel
                </a>
            </li>
            <?php endif; ?>

            <!-- Hygiène Menstruelle -->
            <?php
            $hm_pages = ['hygiene-menstruelle.php','analyse-croisee-hygiene.php','global-hygiene.php','export-hygiene.php'];
            $hm_section_active = in_array($_sb_file, $hm_pages) && $_sb_dir === 'rapports';
            ?>
            <li><div class="sidebar-section sidebar-section--hm">
                <i class="bi bi-heart-pulse"></i> Hygiène Menstruelle
            </div></li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('hygiene-menstruelle.php','rapports') ? 'hm-active' : '' ?>" href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>">
                    <i class="bi bi-speedometer2 sb-icon-hm"></i>Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('analyse-croisee-hygiene.php','rapports') ? 'hm-active' : '' ?>" href="<?= url('pages/rapports/analyse-croisee-hygiene.php') ?>">
                    <i class="bi bi-intersect sb-icon-hm"></i>Analyse croisée
                </a>
            </li>
            <?php if (aRoleParmi(ROLES_NATIONAUX)): ?>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('global-hygiene.php','rapports') ? 'hm-active' : '' ?>" href="<?= url('pages/rapports/global-hygiene.php') ?>">
                    <i class="bi bi-file-earmark-bar-graph sb-icon-hm"></i>Rapport global
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('export-hygiene.php','rapports') ? 'hm-active' : '' ?>" href="<?= url('pages/rapports/export-hygiene.php') ?>">
                    <i class="bi bi-file-earmark-excel sb-icon-hm"></i>Export Excel
                </a>
            </li>
            <?php endif; ?>

            <!-- ── FORMULAIRES ───────────────────── -->
            <?php if (aRoleParmi(['admin_national', 'coordinateur_provincial'])): ?>
            <li><div class="sidebar-section">Formulaires</div></li>

            <li class="nav-item">
                <a class="nav-link <?= sbActive('formulaires.php','admin') ?>" href="<?= url('pages/admin/formulaires.php') ?>">
                    <i class="bi bi-ui-checks-grid"></i>Gestion Formulaires
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?= url('pages/enquetes/nouveau.php?form=tabac') ?>">
                    <i class="bi bi-clipboard-check"></i>Nouveau Questionnaire
                </a>
            </li>
            <?php endif; ?>

            <!-- ── CONFIGURATION ───────────────────── -->
            <?php if (aRole('admin_national')): ?>
            <li><div class="sidebar-section">Configuration</div></li>

            <li class="nav-item">
                <a class="nav-link <?= sbActive('utilisateurs.php','admin') ?>" href="<?= url('pages/admin/utilisateurs.php') ?>">
                    <i class="bi bi-people"></i>Utilisateurs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('provinces.php','admin') ?>" href="<?= url('pages/admin/provinces.php') ?>">
                    <i class="bi bi-geo"></i>Provinces
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('templates-pv.php','admin') ?>" href="<?= url('pages/admin/templates-pv.php') ?>">
                    <i class="bi bi-file-earmark-break"></i>Templates PV
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= sbActive('logs.php','admin') ?>" href="<?= url('pages/admin/logs.php') ?>">
                    <i class="bi bi-journal-text"></i>Logs système
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>

        </ul>
    </div>

    <!-- Footer utilisateur -->
    <div class="sidebar-footer">
        <div class="sb-avatar"><i class="bi bi-person-fill"></i></div>
        <div style="min-width:0">
            <div class="sb-user-name"><?= htmlspecialchars(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?></div>
            <div class="sb-user-role"><?= htmlspecialchars($_SESSION['role'] ?? '') ?></div>
        </div>
    </div>

</nav>

<script>
(function() {
    var closeBtn = document.getElementById('sidebarClose');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            var sidebar = document.getElementById('mainSidebar');
            var overlay = document.getElementById('sidebarOverlay');
            if (sidebar) sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
})();
</script>
