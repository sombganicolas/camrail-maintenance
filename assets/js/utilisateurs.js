function echapperHTML(t) { const d = document.createElement('div'); d.textContent = t || ''; return d.innerHTML; }

async function chargerUtilisateurs() {
    const corps = document.getElementById('corpsUtilisateurs');
    try {
        const reponse = await fetch('api/utilisateurs.php');
        const resultat = await reponse.json();
        if (!resultat.success) { corps.innerHTML = `<tr><td colspan="7" class="etat-vide">${echapperHTML(resultat.message)}</td></tr>`; return; }

        corps.innerHTML = resultat.data.map(u => `
            <tr>
                <td data-label="Nom">${echapperHTML(u.nom_complet)}</td>
                <td data-label="Identifiant">${echapperHTML(u.identifiant)}</td>
                <td data-label="Rôle">${echapperHTML(u.role)}</td>
                <td data-label="Atelier">${echapperHTML(u.atelier || '—')}</td>
                <td data-label="Statut"><span class="badge ${u.actif == 1 ? 'badge-Terminé' : 'badge-Enattente'}">${u.actif == 1 ? 'Actif' : 'Inactif'}</span></td>
                <td data-label="Dernière connexion">${u.derniere_connexion ? new Date(u.derniere_connexion).toLocaleString('fr-FR') : 'Jamais'}</td>
                <td data-label="Actions" class="col-actions">
                    <button class="btn btn-secondaire btn-sm" onclick='ouvrirModalModification(${JSON.stringify(u)})'>Modifier</button>
                    ${u.id_utilisateur != ID_UTILISATEUR_COURANT ? `<button class="btn btn-danger btn-sm" onclick="supprimerUtilisateur(${u.id_utilisateur})">Supprimer</button>` : ''}
                </td>
            </tr>
        `).join('');
    } catch (err) {
        corps.innerHTML = '<tr><td colspan="7" class="etat-vide">Erreur de connexion au serveur.</td></tr>';
    }
}

const modal = document.getElementById('modalUtilisateur');

function ouvrirModalCreation() {
    document.getElementById('titreModalUtilisateur').textContent = 'Nouvel utilisateur';
    document.getElementById('formUtilisateur').reset();
    document.getElementById('uf_id').value = '';
    document.getElementById('uf_pass_note').style.display = 'inline';
    document.getElementById('uf_pass').placeholder = '';
    modal.classList.add('visible');
}

function ouvrirModalModification(u) {
    document.getElementById('titreModalUtilisateur').textContent = 'Modifier l\'utilisateur';
    document.getElementById('uf_id').value = u.id_utilisateur;
    document.getElementById('uf_nom').value = u.nom_complet;
    document.getElementById('uf_identifiant').value = u.identifiant;
    document.getElementById('uf_identifiant').disabled = true;
    document.getElementById('uf_role').value = u.role;
    document.getElementById('uf_atelier').value = u.atelier || '';
    document.getElementById('uf_actif').checked = u.actif == 1;
    document.getElementById('uf_pass').value = '';
    document.getElementById('uf_pass_note').style.display = 'none';
    document.getElementById('uf_pass').placeholder = 'Laisser vide pour ne pas changer';
    modal.classList.add('visible');
}

document.getElementById('btnNouvelUtilisateur').addEventListener('click', ouvrirModalCreation);
document.getElementById('btnFermerModalUtilisateur').addEventListener('click', () => {
    modal.classList.remove('visible');
    document.getElementById('uf_identifiant').disabled = false;
});

document.getElementById('formUtilisateur').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('uf_id').value;
    const estModification = !!id;

    const donnees = {
        csrf_token: JETON_CSRF,
        nom_complet: document.getElementById('uf_nom').value,
        identifiant: document.getElementById('uf_identifiant').value,
        mot_de_passe: document.getElementById('uf_pass').value,
        role: document.getElementById('uf_role').value,
        atelier: document.getElementById('uf_atelier').value,
        actif: document.getElementById('uf_actif').checked ? 1 : 0,
    };
    if (estModification) donnees.id_utilisateur = parseInt(id, 10);

    try {
        const reponse = await fetch('api/utilisateurs.php', {
            method: estModification ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(donnees),
        });
        const resultat = await reponse.json();
        if (resultat.success) {
            modal.classList.remove('visible');
            document.getElementById('uf_identifiant').disabled = false;
            chargerUtilisateurs();
        } else {
            alert(resultat.message || 'Erreur lors de l\'enregistrement.');
        }
    } catch (err) {
        alert('Erreur de connexion au serveur.');
    }
});

async function supprimerUtilisateur(id) {
    if (!confirm('Supprimer définitivement cet utilisateur ?')) return;
    try {
        const reponse = await fetch('api/utilisateurs.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id_utilisateur: id, csrf_token: JETON_CSRF }),
        });
        const resultat = await reponse.json();
        if (resultat.success) chargerUtilisateurs();
        else alert(resultat.message);
    } catch (err) {
        alert('Erreur de connexion au serveur.');
    }
}

chargerUtilisateurs();
