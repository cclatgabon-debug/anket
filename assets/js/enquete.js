/**
 * Validation et calculs pour le formulaire d'enquête
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // =====================================================
    // VALIDATION DES TOTALS
    // =====================================================
    
    const effectifInput = document.getElementById('effectif_enquete');
    const sexeInputs = document.querySelectorAll('.sexe-input');
    const ageInputs = document.querySelectorAll('.age-input');
    const niveauInputs = document.querySelectorAll('.niveau-input');
    
    const totalSexeSpan = document.getElementById('total_sexe');
    const totalAgeSpan = document.getElementById('total_age');
    const totalNiveauSpan = document.getElementById('total_niveau');
    const alerteSexe = document.getElementById('alerte_sexe');
    
    function calculerTotal(inputs) {
        let total = 0;
        inputs.forEach(input => {
            total += parseInt(input.value) || 0;
        });
        return total;
    }
    
    function mettreAJourTotals() {
        const effectif = parseInt(effectifInput?.value) || 0;
        const totalSexe = calculerTotal(sexeInputs);
        const totalAge = calculerTotal(ageInputs);
        const totalNiveau = calculerTotal(niveauInputs);
        
        // Mise à jour des affichages
        if (totalSexeSpan) totalSexeSpan.textContent = totalSexe;
        if (totalAgeSpan) totalAgeSpan.textContent = totalAge;
        if (totalNiveauSpan) totalNiveauSpan.textContent = totalNiveau;
        
        // Alerte si différence avec effectif
        if (alerteSexe && effectif > 0) {
            if (totalSexe !== effectif) {
                alerteSexe.classList.remove('d-none');
                alerteSexe.textContent = `⚠️ Différent de l'effectif (${effectif})`;
            } else {
                alerteSexe.classList.add('d-none');
            }
        }
        
        // Coloration des inputs
        sexeInputs.forEach(input => {
            input.classList.toggle('is-warning', totalSexe !== effectif && effectif > 0);
        });
    }
    
    // Écouteurs
    if (effectifInput) {
        effectifInput.addEventListener('input', mettreAJourTotals);
    }
    
    sexeInputs.forEach(input => {
        input.addEventListener('input', mettreAJourTotals);
    });
    
    ageInputs.forEach(input => {
        input.addEventListener('input', mettreAJourTotals);
    });
    
    niveauInputs.forEach(input => {
        input.addEventListener('input', mettreAJourTotals);
    });
    
    // =====================================================
    // CALCUL AUTO TAUX DE RÉPONSE
    // =====================================================
    
    const popTotalInput = document.querySelector('input[name="effectif_total_population"]');
    const enqueteInput = document.querySelector('input[name="effectif_enquete"]');
    const tauxReponseInput = document.querySelector('input[name="taux_reponse"]');
    
    function calculerTauxReponse() {
        const popTotal = parseInt(popTotalInput?.value) || 0;
        const enquete = parseInt(enqueteInput?.value) || 0;
        
        if (popTotal > 0 && tauxReponseInput) {
            const taux = (enquete / popTotal) * 100;
            tauxReponseInput.value = taux.toFixed(2);
        }
    }
    
    if (popTotalInput && enqueteInput) {
        popTotalInput.addEventListener('input', calculerTauxReponse);
        enqueteInput.addEventListener('input', calculerTauxReponse);
    }
    
    // =====================================================
    // CHARGEMENT DYNAMIQUE ÉTABLISSEMENTS
    // =====================================================
    
    const campagneSelect = document.getElementById('campagne_select');
    const etablissementSelect = document.getElementById('etablissement_select');
    
    if (campagneSelect && etablissementSelect) {
        campagneSelect.addEventListener('change', function() {
            const campagneId = this.value;
            
            // Réinitialiser
            etablissementSelect.innerHTML = '<option value="">Chargement...</option>';
            etablissementSelect.disabled = true;
            
            if (!campagneId) {
                etablissementSelect.innerHTML = '<option value="">Sélectionnez d\'abord une campagne</option>';
                return;
            }
            
            // Appel AJAX
            fetch(`../../api/etablissements-campagne.php?campagne_id=${campagneId}`)
                .then(response => response.json())
                .then(data => {
                    let options = '<option value="">Choisir un établissement...</option>';
                    
                    if (data.length === 0) {
                        options = '<option value="">Aucun établissement disponible</option>';
                    } else {
                        data.forEach(etab => {
                            options += `<option value="${etab.campagne_etablissement_id}">${etab.nom} (${etab.ville_nom})</option>`;
                        });
                    }
                    
                    etablissementSelect.innerHTML = options;
                    etablissementSelect.disabled = false;
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    etablissementSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                });
        });
    }
    
    // =====================================================
    // VALIDATION AVANT SOUMISSION
    // =====================================================
    
    const form = document.getElementById('enqueteForm');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const effectif = parseInt(effectifInput?.value) || 0;
            const totalSexe = calculerTotal(sexeInputs);
            
            // Vérifier cohérence sexe
            if (effectif > 0 && totalSexe !== effectif) {
                if (!confirm(`Le total par sexe (${totalSexe}) ne correspond pas à l'effectif interrogé (${effectif}). Continuer quand même ?`)) {
                    e.preventDefault();
                    return false;
                }
            }
            
            // Vérifier valeurs négatives
            const allNumberInputs = form.querySelectorAll('input[type="number"]');
            for (let input of allNumberInputs) {
                const val = parseInt(input.value);
                if (val < 0) {
                    alert('Les valeurs ne peuvent pas être négatives');
                    input.focus();
                    e.preventDefault();
                    return false;
                }
            }
            
            return true;
        });
    }
    
    // =====================================================
    // CALCULS POURCENTAGES EN TEMPS RÉEL (optionnel)
    // =====================================================
    
    // Pourrait ajouter des barres de progression ou indicateurs visuels
    // montrant les pourcentages de consommation
    
    function ajouterIndicateurPourcentage(input, label) {
        const parent = input.closest('.col-md-3, .col-md-4, .col-md-6');
        if (!parent) return;
        
        const indicator = document.createElement('div');
        indicator.className = 'form-text text-muted pourcentage-indicator';
        indicator.style.fontSize = '0.8rem';
        parent.appendChild(indicator);
        
        input.addEventListener('input', function() {
            const effectif = parseInt(enqueteInput?.value) || 0;
            const val = parseInt(this.value) || 0;
            
            if (effectif > 0) {
                const pct = ((val / effectif) * 100).toFixed(1);
                indicator.textContent = `${pct}% de l'effectif`;
                
                // Coloration selon le niveau
                indicator.className = 'form-text pourcentage-indicator ' + 
                    (pct > 20 ? 'text-danger fw-bold' : 
                     pct > 10 ? 'text-warning' : 'text-muted');
            }
        });
    }
    
    // Ajouter indicateurs aux champs de consommation
    const consommationInputs = document.querySelectorAll('input[name^="tabac_"], input[name^="chicha_"], input[name^="puff_"], input[name^="vape_"], input[name^="kobolo_"], input[name^="cannabis_"]');
    consommationInputs.forEach(input => {
        if (input.name.includes('_nb')) {
            ajouterIndicateurPourcentage(input);
        }
    });
});
