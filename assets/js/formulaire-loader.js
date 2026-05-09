/**
 * Formulaire Loader - Chargement dynamique des villes et établissements
 */

function initDynamicLoading() {
    const campagneSelect = document.getElementById('campagne_id');
    const villeSelect = document.getElementById('ville_id');
    const etablissementSelect = document.getElementById('etablissement_id');
    
    if (!campagneSelect) return;
    
    // Persistance dans localStorage - clés spécifiques par agent
    const storageKeyPrefix = 'anket_' + (window.currentUserId || 'agent') + '_';
    const savedCampagne = localStorage.getItem(storageKeyPrefix + 'campagne');
    const savedVille = localStorage.getItem(storageKeyPrefix + 'ville');
    const savedEtab = localStorage.getItem(storageKeyPrefix + 'etablissement');
    
    // Restaurer la campagne si sauvegardée
    if (savedCampagne && !campagneSelect.value) {
        // Vérifier que l'option existe
        const campagneOption = Array.from(campagneSelect.options).find(opt => opt.value === savedCampagne);
        if (campagneOption) {
            campagneSelect.value = savedCampagne;
        }
    }
    
    campagneSelect.addEventListener('change', function() {
        const campId = this.value;
        
        // Sauvegarder la campagne
        if (campId) {
            localStorage.setItem(storageKeyPrefix + 'campagne', campId);
        }
        
        // Reset
        villeSelect.innerHTML = '<option value="">Chargement...</option>';
        villeSelect.disabled = true;
        etablissementSelect.innerHTML = '<option value="">Choisir d\'abord une ville</option>';
        etablissementSelect.disabled = true;
        
        if (!campId) {
            villeSelect.innerHTML = '<option value="">Choisir d\'abord une campagne</option>';
            // Nettoyer le localStorage si campagne désélectionnée
            localStorage.removeItem(storageKeyPrefix + 'campagne');
            localStorage.removeItem(storageKeyPrefix + 'ville');
            localStorage.removeItem(storageKeyPrefix + 'etablissement');
            return;
        }
        
        // Charger les villes
        const baseUrl = window.location.origin + '/anket';
        fetch(`${baseUrl}/api/villes-campagne.php?campagne_id=${campId}`)
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">Choisir une ville</option>';
                if (data.success && data.villes) {
                    data.villes.forEach(v => {
                        html += `<option value="${v.id}">${v.nom}</option>`;
                    });
                }
                villeSelect.innerHTML = html;
                villeSelect.disabled = false;
                
                // Auto-select si sauvegardée et existe dans la liste
                if (savedVille) {
                    const villeOption = Array.from(villeSelect.options).find(opt => opt.value === savedVille);
                    if (villeOption) {
                        villeSelect.value = savedVille;
                        villeSelect.dispatchEvent(new Event('change'));
                    }
                }
            })
            .catch(err => {
                console.error('Erreur chargement villes:', err);
                villeSelect.innerHTML = '<option value="">Erreur de chargement</option>';
            });
    });
    
    villeSelect.addEventListener('change', function() {
        const villeId = this.value;
        const campId = campagneSelect.value;
        
        // Sauvegarder
        if (villeId) {
            localStorage.setItem(storageKeyPrefix + 'ville', villeId);
        } else {
            localStorage.removeItem(storageKeyPrefix + 'ville');
            localStorage.removeItem(storageKeyPrefix + 'etablissement');
        }
        
        etablissementSelect.innerHTML = '<option value="">Chargement...</option>';
        etablissementSelect.disabled = true;
        
        if (!villeId || !campId) {
            etablissementSelect.innerHTML = '<option value="">Choisir d\'abord une ville</option>';
            return;
        }
        
        // Charger les établissements
        const baseUrl = window.location.origin + '/anket';
        fetch(`${baseUrl}/api/etablissements-campagne.php?campagne_id=${campId}&ville_id=${villeId}`)
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">Choisir un établissement</option>';
                if (data.success && data.etablissements) {
                    data.etablissements.forEach(e => {
                        html += `<option value="${e.id}">${e.nom}</option>`;
                    });
                }
                etablissementSelect.innerHTML = html;
                etablissementSelect.disabled = false;
                
                // Auto-select si sauvegardé et existe
                if (savedEtab) {
                    const etabOption = Array.from(etablissementSelect.options).find(opt => opt.value === savedEtab);
                    if (etabOption) {
                        etablissementSelect.value = savedEtab;
                    }
                }
            })
            .catch(err => {
                console.error('Erreur chargement établissements:', err);
                etablissementSelect.innerHTML = '<option value="">Erreur de chargement</option>';
            });
    });
    
    etablissementSelect.addEventListener('change', function() {
        if (this.value) {
            localStorage.setItem(storageKeyPrefix + 'etablissement', this.value);
        } else {
            localStorage.removeItem(storageKeyPrefix + 'etablissement');
        }
    });
    
    // Fonction pour réinitialiser les sélections (appelable depuis l'extérieur)
    window.resetFormSelections = function() {
        localStorage.removeItem(storageKeyPrefix + 'campagne');
        localStorage.removeItem(storageKeyPrefix + 'ville');
        localStorage.removeItem(storageKeyPrefix + 'etablissement');
        if (campagneSelect) campagneSelect.value = '';
        if (villeSelect) {
            villeSelect.innerHTML = '<option value="">Choisir d\'abord une campagne</option>';
            villeSelect.disabled = true;
        }
        if (etablissementSelect) {
            etablissementSelect.innerHTML = '<option value="">Choisir d\'abord une ville</option>';
            etablissementSelect.disabled = true;
        }
    };
    
    // Auto-charger si campagne déjà sélectionnée
    if (campagneSelect.value) {
        campagneSelect.dispatchEvent(new Event('change'));
    }
}
