<!-- Overlay sidebar mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container-fluid">
        <!-- Bouton hamburger sidebar (mobile uniquement) -->
        <button class="btn-sidebar-toggle d-md-none" id="sidebarToggle" aria-label="Menu">
            <i class="bi bi-list"></i>
        </button>

        <a class="navbar-brand" href="<?= url('dashboard.php') ?>">
            <strong>📊 ANKET</strong>
            <span class="d-none d-sm-inline">| Enquêtes Scolaires</span>
        </a>

        <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <form class="d-flex me-auto" role="search" onsubmit="return false;">
                <div class="input-group">
                    <span class="input-group-text bg-dark border-0 text-light"><i class="bi bi-search"></i></span>
                    <input class="form-control bg-dark border-0 text-light" type="search" id="globalSearch"
                           placeholder="Rechercher..." aria-label="Search" autocomplete="off">
                    <div id="searchResults" class="dropdown-menu w-100" style="max-height: 300px; overflow-y: auto;"></div>
                </div>
            </form>
            <ul class="navbar-nav ms-auto align-items-center">
                <?php 
                // Inclure le helper notifications si pas déjà fait
                if (!function_exists('countNotificationsNonLues')) {
                    require_once __DIR__ . '/notifications.php';
                }
                $notif_count = function_exists('countNotificationsNonLues') ? countNotificationsNonLues($_SESSION['utilisateur_id'] ?? 0) : 0;
                ?>
                <li class="nav-item me-3">
                    <a class="nav-link position-relative" href="<?= url('pages/notifications/index.php') ?>">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if ($notif_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                            <?= $notif_count > 99 ? '99+' : $notif_count ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?= $_SESSION['prenom'] ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/profil.php">
                            <i class="bi bi-person"></i> Mon profil
                        </a></li>
                        <li><a class="dropdown-item" href="<?= url('pages/notifications/index.php') ?>">
                            <i class="bi bi-bell"></i> Notifications <?= $notif_count > 0 ? "<span class='badge bg-danger ms-1'>{$notif_count}</span>" : '' ?>
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>">
                            <i class="bi bi-box-arrow-right"></i> Déconnexion
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
(function() {
    // Sync navbar height avec --navbar-height
    function syncNavHeight() {
        var nav = document.querySelector('.navbar.fixed-top');
        if (nav) {
            var h = nav.offsetHeight + 'px';
            document.documentElement.style.setProperty('--navbar-height', h);
        }
    }
    syncNavHeight();
    window.addEventListener('resize', syncNavHeight);

    // Toggle sidebar mobile
    var toggle  = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('sidebarOverlay');
    var sidebar = document.getElementById('mainSidebar');

    function openSidebar() {
        if (sidebar)  sidebar.classList.add('show');
        if (overlay)  overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
        if (sidebar)  sidebar.classList.remove('show');
        if (overlay)  overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (toggle)  toggle.addEventListener('click', openSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Fermer sidebar si resize vers desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) closeSidebar();
    });

    // Fermer sidebar lors d'un clic sur un lien
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(function(a) {
            a.addEventListener('click', function() {
                if (window.innerWidth < 768) closeSidebar();
            });
        });
    }
})();

document.getElementById('globalSearch').addEventListener('input', function() {
    const query = this.value.trim();
    const results = document.getElementById('searchResults');
    
    if (query.length < 2) {
        results.classList.remove('show');
        return;
    }
    
    fetch('<?= url('search.php') ?>?q=' + encodeURIComponent(query))
        .then(r => r.json())
        .then(data => {
            results.innerHTML = '';
            if (data.length === 0) {
                results.innerHTML = '<span class="dropdown-item text-muted">Aucun resultat</span>';
            } else {
                data.forEach(item => {
                    const a = document.createElement('a');
                    a.className = 'dropdown-item';
                    a.href = item.type === 'etablissement' 
                        ? '<?= url('pages/etablissements/detail.php') ?>?id=' + item.id
                        : '<?= url('pages/enquetes/detail.php') ?>?id=' + item.id;
                    a.innerHTML = '<i class="bi bi-' + (item.type === 'etablissement' ? 'building' : 'clipboard-data') + '"></i> ' + 
                                  (item.nom || item.etablissement_nom);
                    results.appendChild(a);
                });
            }
            results.classList.add('show');
        });
});

document.addEventListener('click', function(e) {
    if (!e.target.closest('.input-group')) {
        document.getElementById('searchResults').classList.remove('show');
    }
});
</script>
