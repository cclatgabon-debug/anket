/**
 * JavaScript principal de l'application ANKET
 */

// =====================================================
// CORRECTIF GLOBAL STABILITÉ DES MODALS BOOTSTRAP
// =====================================================
(function fixModalStability() {
    // Neutraliser le padding-right injecté par Bootstrap sur body et navbar
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                const target = mutation.target;
                if (target.tagName === 'BODY' || target.classList.contains('navbar')) {
                    if (target.style.paddingRight) {
                        target.style.paddingRight = '0px';
                    }
                }
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        observer.observe(document.body, { attributes: true, attributeFilter: ['style', 'class'] });
        const navbar = document.querySelector('.navbar');
        if (navbar) observer.observe(navbar, { attributes: true, attributeFilter: ['style'] });

        // Fixer la position de chaque modal-dialog lors de l'ouverture
        document.querySelectorAll('.modal').forEach(function(modal) {
            modal.addEventListener('show.bs.modal', function() {
                const dialog = modal.querySelector('.modal-dialog');
                if (dialog) {
                    dialog.style.transform = 'none';
                    dialog.style.transition = 'none';
                    dialog.style.marginTop = '';
                }
            });
        });
    });
})();

document.addEventListener('DOMContentLoaded', function() {
    
    // =====================================================
    // AUTO-HIDE FLASH MESSAGES
    // =====================================================
    
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            } else {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });
    
    // =====================================================
    // CONFIRMATION SUPPRESSION
    // =====================================================
    
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            const message = this.dataset.confirm || 'Confirmer la suppression ?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
    
    // =====================================================
    // TOOLTIPS
    // =====================================================
    
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(tooltipTriggerEl => {
        new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // =====================================================
    // DROPDOWN AJAX (chargement dynamique)
    // =====================================================
    
    window.loadEtablissements = function(campagneId, targetSelectId) {
        const targetSelect = document.getElementById(targetSelectId);
        if (!targetSelect) return;
        
        targetSelect.innerHTML = '<option value="">Chargement...</option>';
        targetSelect.disabled = true;
        
        fetch(`../../api/etablissements-campagne.php?campagne_id=${campagneId}`)
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">Choisir un etablissement...</option>';
                
                if (data.length === 0) {
                    options = '<option value="">Aucun etablissement disponible</option>';
                } else {
                    data.forEach(etab => {
                        options += `<option value="${etab.campagne_etablissement_id}">${etab.nom} (${etab.ville_nom})</option>`;
                    });
                }
                
                targetSelect.innerHTML = options;
                targetSelect.disabled = false;
            })
            .catch(error => {
                console.error('Erreur:', error);
                targetSelect.innerHTML = '<option value="">Erreur de chargement</option>';
            });
    };
    
    // =====================================================
    // TABLE SORTING
    // =====================================================
    
    const sortableTables = document.querySelectorAll('.table-sortable');
    sortableTables.forEach(table => {
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const column = header.dataset.sort;
                const order = header.dataset.order === 'asc' ? 'desc' : 'asc';
                
                // Reset autres headers
                headers.forEach(h => {
                    h.dataset.order = '';
                    h.querySelector('.sort-icon')?.remove();
                });
                
                header.dataset.order = order;
                header.innerHTML += ` <span class="sort-icon">${order === 'asc' ? '▲' : '▼'}</span>`;
                
                // Trier
                const tbody = table.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));
                
                rows.sort((a, b) => {
                    const aVal = a.querySelector(`td:nth-child(${header.cellIndex + 1})`)?.textContent?.trim() || '';
                    const bVal = b.querySelector(`td:nth-child(${header.cellIndex + 1})`)?.textContent?.trim() || '';
                    
                    const aNum = parseFloat(aVal.replace(/[^\d.-]/g, ''));
                    const bNum = parseFloat(bVal.replace(/[^\d.-]/g, ''));
                    
                    if (!isNaN(aNum) && !isNaN(bNum)) {
                        return order === 'asc' ? aNum - bNum : bNum - aNum;
                    }
                    
                    return order === 'asc' 
                        ? aVal.localeCompare(bVal) 
                        : bVal.localeCompare(aVal);
                });
                
                rows.forEach(row => tbody.appendChild(row));
            });
        });
    });
    
    // =====================================================
    // PRINT HANDLER
    // =====================================================
    
    document.querySelectorAll('[data-print]').forEach(btn => {
        btn.addEventListener('click', () => window.print());
    });
    
    // =====================================================
    // FORM VALIDATION
    // =====================================================
    
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const required = form.querySelectorAll('[required]');
            let valid = true;
            
            required.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires');
            }
        });
    });
    
    // =====================================================
    // NUMBER INPUTS: Prevent negative values
    // =====================================================
    
    document.querySelectorAll('input[type="number"][min="0"]').forEach(input => {
        input.addEventListener('change', function() {
            if (this.value < 0) this.value = 0;
        });
    });
    
});

// =====================================================
// UTILITAIRES GLOBALES
// =====================================================

/**
 * Formate un nombre avec espaces
 */
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}
