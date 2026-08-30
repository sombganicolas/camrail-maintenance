let etat = {
    page: 1,
    parPage: 10,
    tri: 'date_intervention',
    ordre: 'DESC',
    idASupprimer: null,
};

function classeBadgeStatut(statut) {
    return 'badge badge-' + statut.replace(/\s+/g, '');
}
function classeBadgeType(type) {
    return 'badge badge-type-' + type;
}

function construireParametres() {
    const params = new URLSearchParams();
    params.set('page', etat.page);
    params.set('par_page', etat.parPage);
    params.set('tri', etat.tri);
    params.set('ordre', etat.ordre);

    const recherche = document.getElementById('fRecherche').value.trim();
    const dateDebut = document.getElementById('fDateDebut').value;
    const dateFin = document.getElementById('fDateFin').value;
    const locomotive = document.getElementById('fLocomotive').value.trim();
    const element = document.getElementById('fElement').value;
    const type = document.getElementById('fType').value;
    const technicien = document.getElementById('fTechnicien').value.trim();
    const statut = document.getElementById('fStatut').value;

    if (recherche) params.set('recherche', recherche);
    if (dateDebut) params.set('date_debut', dateDebut);
    if (dateFin) params.set('date_fin', dateFin);
    if (locomotive) params.set('locomotive', locomotive);
    if (element) params.set('element', element);
    if (type) params.set('type_maintenance', type);
    if (technicien) params.set('technicien', technicien);
    if (statut) params.set('statut', statut);

    return params;
}

function echapperHTML(texte) {
    const div = document.createElement('div');
    div.textContent = texte || '';
    return div.innerHTML;
}

function formaterDateFR(dateISO) {
    const [a, m, j] = dateISO.split('-');
    return `${j}/${m}/${a}`;
}

/** Joint un tableau de valeurs (numéros de bogie/moteur/essieu) pour affichage condensé dans la liste */
function formaterListeComposants(valeurs) {
    if (!Array.isArray(valeurs)) return '—';
    const remplis = valeurs.filter(v => v && v.trim() !== '');
    if (remplis.length === 0) return '—';
    return remplis.map(v => echapperHTML(v)).join(', ');
}

async function chargerInterventions() {
    const corps = document.getElementById('corpsTableau');
    corps.innerHTML = '<tr><td colspan="17" class="etat-vide">Chargement...</td></tr>';

    try {
        const params = construireParametres();
        const reponse = await fetch(`api/interventions.php?${params.toString()}`);
        const resultat = await reponse.json();

        if (!resultat.success) {
            corps.innerHTML = `<tr><td colspan="17" class="etat-vide">${echapperHTML(resultat.message || 'Erreur de chargement.')}</td></tr>`;
            return;
        }

        const { lignes, total, page, total_pages } = resultat.data;

        if (lignes.length === 0) {
            corps.innerHTML = '<tr><td colspan="17"><div class="etat-vide"><div class="icone">☐</div>Aucune intervention ne correspond aux critères.</div></td></tr>';
        } else {
            corps.innerHTML = lignes.map(ligne => {
                const bogiesEntree = formaterListeComposants(ligne.numero_bogie_entree);
                const bogiesSortie = formaterListeComposants(ligne.numero_bogie_sortie);
                const moteursEntree = formaterListeComposants(ligne.numero_moteur_entree);
                const moteursSortie = formaterListeComposants(ligne.numero_moteur_sortie);
                const essieuxEntree = formaterListeComposants(ligne.numero_essieu_entree);
                const essieuxSortie = formaterListeComposants(ligne.numero_essieu_sortie);
                return `
                <tr>
                    <td data-label="Date entrée">${formaterDateFR(ligne.date_intervention)}</td>
                    <td data-label="Date sortie">${ligne.date_sortie_locomotive ? formaterDateFR(ligne.date_sortie_locomotive) : '—'}</td>
                    <td data-label="Locomotive"><strong>${echapperHTML(ligne.numero_locomotive)}</strong></td>
                    <td data-label="Bogies — entrée" title="${bogiesEntree}">${bogiesEntree}</td>
                    <td data-label="Bogies — sortie" title="${bogiesSortie}">${bogiesSortie}</td>
                    <td data-label="Maintenance"><span class="${classeBadgeType(ligne.type_maintenance)}">${echapperHTML(ligne.type_maintenance)}</span></td>
                    <td data-label="Élément">${echapperHTML(ligne.element_concerne)}</td>
                    <td data-label="Moteurs — entrée" title="${moteursEntree}">${moteursEntree}</td>
                    <td data-label="Moteurs — sortie" title="${moteursSortie}">${moteursSortie}</td>
                    <td data-label="Essieux — entrée" title="${essieuxEntree}">${essieuxEntree}</td>
                    <td data-label="Essieux — sortie" title="${essieuxSortie}">${essieuxSortie}</td>
                    <td data-label="Anomalie" title="${echapperHTML(ligne.nature_anomalie)}">${echapperHTML(ligne.nature_anomalie)}</td>
                    <td data-label="Intervention" title="${echapperHTML(ligne.intervention_realisee)}">${echapperHTML(ligne.intervention_realisee)}</td>
                    <td data-label="Technicien">${echapperHTML(ligne.technicien_responsable)}</td>
                    <td data-label="Statut"><span class="${classeBadgeStatut(ligne.statut)}">${echapperHTML(ligne.statut)}</span></td>
                    <td data-label="Observation" title="${echapperHTML(ligne.observations || '')}">${echapperHTML(ligne.observations || '—')}</td>
                    <td data-label="Action" class="col-actions">
                        <button class="btn btn-secondaire btn-sm" onclick="window.location.href='saisie.php?id=${ligne.id_intervention}'">Modifier</button>
                        ${['Administrateur', 'Chef section'].includes(ROLE_UTILISATEUR)
                            ? `<button class="btn btn-danger btn-sm" onclick="ouvrirModalSuppression(${ligne.id_intervention})">Supprimer</button>`
                            : ''}
                    </td>
                </tr>
            `;
            }).join('');
        }

        document.getElementById('infoPagination').textContent =
            total > 0 ? `${total} intervention(s) — page ${page} sur ${total_pages}` : '';

        genererBoutonsPagination(page, total_pages);
        mettreAJourEnTeteTri();
    } catch (err) {
        corps.innerHTML = '<tr><td colspan="17" class="etat-vide">Erreur de connexion au serveur.</td></tr>';
    }
}

function genererBoutonsPagination(pageActuelle, totalPages) {
    const conteneur = document.getElementById('boutonsPagination');
    if (totalPages <= 1) { conteneur.innerHTML = ''; return; }

    let html = `<button ${pageActuelle === 1 ? 'disabled' : ''} onclick="allerPage(${pageActuelle - 1})">‹</button>`;
    const debut = Math.max(1, pageActuelle - 2);
    const fin = Math.min(totalPages, pageActuelle + 2);
    for (let p = debut; p <= fin; p++) {
        html += `<button class="${p === pageActuelle ? 'active' : ''}" onclick="allerPage(${p})">${p}</button>`;
    }
    html += `<button ${pageActuelle === totalPages ? 'disabled' : ''} onclick="allerPage(${pageActuelle + 1})">›</button>`;
    conteneur.innerHTML = html;
}

function allerPage(page) {
    etat.page = page;
    chargerInterventions();
}

function mettreAJourEnTeteTri() {
    document.querySelectorAll('th[data-tri]').forEach(th => {
        th.classList.toggle('tri-actif', th.dataset.tri === etat.tri);
    });
}

document.querySelectorAll('th[data-tri]').forEach(th => {
    th.addEventListener('click', () => {
        const colonne = th.dataset.tri;
        if (etat.tri === colonne) {
            etat.ordre = etat.ordre === 'ASC' ? 'DESC' : 'ASC';
        } else {
            etat.tri = colonne;
            etat.ordre = 'ASC';
        }
        etat.page = 1;
        chargerInterventions();
    });
});

let minuteurRecherche = null;
['fRecherche', 'fLocomotive', 'fTechnicien'].forEach(id => {
    document.getElementById(id).addEventListener('input', () => {
        clearTimeout(minuteurRecherche);
        minuteurRecherche = setTimeout(() => { etat.page = 1; chargerInterventions(); }, 350);
    });
});
['fDateDebut', 'fDateFin', 'fElement', 'fType', 'fStatut'].forEach(id => {
    document.getElementById(id).addEventListener('change', () => { etat.page = 1; chargerInterventions(); });
});

document.getElementById('btnReinitialiserFiltres').addEventListener('click', () => {
    ['fRecherche', 'fDateDebut', 'fDateFin', 'fLocomotive', 'fTechnicien'].forEach(id => document.getElementById(id).value = '');
    ['fElement', 'fType', 'fStatut'].forEach(id => document.getElementById(id).value = '');
    etat.page = 1;
    chargerInterventions();
});

document.getElementById('btnExporter').addEventListener('click', () => {
    const params = construireParametres();
    params.delete('page');
    params.delete('par_page');
    window.location.href = `api/export.php?${params.toString()}`;
});

// --- Suppression -------------------------------------------------------------
function ouvrirModalSuppression(id) {
    etat.idASupprimer = id;
    document.getElementById('modalSuppression').classList.add('visible');
}
document.getElementById('btnAnnulerSuppression').addEventListener('click', () => {
    document.getElementById('modalSuppression').classList.remove('visible');
    etat.idASupprimer = null;
});
document.getElementById('btnConfirmerSuppression').addEventListener('click', async () => {
    if (!etat.idASupprimer) return;
    try {
        const reponse = await fetch('api/interventions.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_intervention: etat.idASupprimer, csrf_token: JETON_CSRF }),
        });
        const resultat = await reponse.json();
        if (resultat.success) {
            chargerInterventions();
        } else {
            alert(resultat.message || 'Suppression impossible.');
        }
    } catch (err) {
        alert('Erreur de connexion au serveur.');
    } finally {
        document.getElementById('modalSuppression').classList.remove('visible');
        etat.idASupprimer = null;
    }
});

chargerInterventions();
