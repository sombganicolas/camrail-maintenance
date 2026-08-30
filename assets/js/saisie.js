const formulaire = document.getElementById('formSaisie');

// Champs simples envoyés tels quels au serveur (ids = noms de colonnes)
const champsTextuels = ['date_intervention', 'date_sortie_locomotive', 'numero_locomotive',
    'nombre_moteurs_bogie', 'type_maintenance', 'atelier', 'element_concerne',
    'nature_anomalie', 'intervention_realisee', 'technicien_responsable', 'statut', 'observations'];

// --- Génération dynamique des groupes de champs répétables -------------------
// Bogies : toujours 2 par locomotive. Moteurs/essieux : 4 ou 6 selon nombre_moteurs_bogie.
const NB_BOGIES = 2;

function nombreComposants() {
    return document.getElementById('nombre_moteurs_bogie').value === '3' ? 6 : 4;
}

/**
 * (Re)construit les N champs texte d'un groupe (bogie/moteur/essieu, entrée/sortie)
 * en conservant les valeurs déjà saisies si l'on réduit puis ré-augmente le nombre.
 */
function genererChamps(idConteneur, idBase, nombre, libelle, exemple) {
    const conteneur = document.getElementById(idConteneur);
    const valeursExistantes = Array.from(conteneur.querySelectorAll('input')).map(i => i.value);

    conteneur.innerHTML = '';
    for (let i = 1; i <= nombre; i++) {
        const div = document.createElement('div');
        div.className = 'sous-champ';

        const label = document.createElement('label');
        label.setAttribute('for', `${idBase}_${i}`);
        label.textContent = `${libelle} ${i}`;

        const input = document.createElement('input');
        input.type = 'text';
        input.id = `${idBase}_${i}`;
        input.placeholder = exemple ? `ex : ${exemple}${String(i).padStart(2, '0')}` : '';
        if (valeursExistantes[i - 1]) input.value = valeursExistantes[i - 1];

        div.appendChild(label);
        div.appendChild(input);
        conteneur.appendChild(div);
    }
}

function regenererTousLesGroupes() {
    const nb = nombreComposants();
    genererChamps('conteneurBogiesEntree', 'numero_bogie_entree', NB_BOGIES, 'Bogie', 'ORBO 0000');
    genererChamps('conteneurBogiesSortie', 'numero_bogie_sortie', NB_BOGIES, 'Bogie', 'ORBO 0000');
    genererChamps('conteneurMoteursEntree', 'numero_moteur_entree', nb, 'Moteur', 'ORMT 0000');
    genererChamps('conteneurMoteursSortie', 'numero_moteur_sortie', nb, 'Moteur', 'ORMT 0000');
    genererChamps('conteneurEssieuxEntree', 'numero_essieu_entree', nb, 'Essieu', 'ORES 0000');
    genererChamps('conteneurEssieuxSortie', 'numero_essieu_sortie', nb, 'Essieu', 'ORES 0000');
}

document.getElementById('nombre_moteurs_bogie').addEventListener('change', regenererTousLesGroupes);
regenererTousLesGroupes();

/** Lit les N champs d'un groupe et retourne un tableau de valeurs (chaînes vides incluses) */
function lireChamps(idBase, nombreMax) {
    const valeurs = [];
    for (let i = 1; i <= nombreMax; i++) {
        const input = document.getElementById(`${idBase}_${i}`);
        valeurs.push(input ? input.value.trim() : '');
    }
    return valeurs;
}

/** Remplit les N champs d'un groupe à partir d'un tableau de valeurs reçu du serveur */
function remplirChamps(idBase, valeurs) {
    (valeurs || []).forEach((v, index) => {
        const input = document.getElementById(`${idBase}_${index + 1}`);
        if (input) input.value = v || '';
    });
}

function viderErreurs() {
    document.querySelectorAll('.message-erreur').forEach(el => el.textContent = '');
    document.querySelectorAll('.invalide').forEach(el => el.classList.remove('invalide'));
}

function afficherErreurs(erreurs) {
    Object.entries(erreurs).forEach(([champ, message]) => {
        const input = document.getElementById(champ);
        if (!input) return;
        input.classList.add('invalide');
        const conteneur = input.closest('.champ');
        const zoneErreur = conteneur ? conteneur.querySelector('.message-erreur') : null;
        if (zoneErreur) zoneErreur.textContent = message;
    });
}

function recupererValeursFormulaire() {
    const valeurs = { csrf_token: JETON_CSRF };
    champsTextuels.forEach(champ => {
        const input = document.getElementById(champ);
        valeurs[champ] = input ? input.value : '';
    });

    const nb = nombreComposants();
    valeurs.numero_bogie_entree = lireChamps('numero_bogie_entree', NB_BOGIES);
    valeurs.numero_bogie_sortie = lireChamps('numero_bogie_sortie', NB_BOGIES);
    valeurs.numero_moteur_entree = lireChamps('numero_moteur_entree', nb);
    valeurs.numero_moteur_sortie = lireChamps('numero_moteur_sortie', nb);
    valeurs.numero_essieu_entree = lireChamps('numero_essieu_entree', nb);
    valeurs.numero_essieu_sortie = lireChamps('numero_essieu_sortie', nb);

    return valeurs;
}

function reinitialiserModeCreation() {
    document.getElementById('id_intervention').value = '';
    document.getElementById('indicateurModification').style.display = 'none';
    document.getElementById('btnAnnulerModif').style.display = 'none';
    document.getElementById('btnEnregistrer').textContent = "Enregistrer l'intervention";
    viderErreurs();
    regenererTousLesGroupes();
}

document.getElementById('btnAnnulerModif').addEventListener('click', () => {
    formulaire.reset();
    reinitialiserModeCreation();
});

formulaire.addEventListener('submit', async function (e) {
    e.preventDefault();
    viderErreurs();

    const alerteSucces = document.getElementById('alerteSucces');
    const alerteErreur = document.getElementById('alerteErreurGlobale');
    alerteSucces.classList.remove('visible');
    alerteErreur.classList.remove('visible');

    const idIntervention = document.getElementById('id_intervention').value;
    const valeurs = recupererValeursFormulaire();
    const estModification = !!idIntervention;

    if (estModification) {
        valeurs.id_intervention = parseInt(idIntervention, 10);
    }

    const btn = document.getElementById('btnEnregistrer');
    btn.disabled = true;

    try {
        const reponse = await fetch('api/interventions.php', {
            method: estModification ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(valeurs),
        });
        const resultat = await reponse.json();

        if (resultat.success) {
            alerteSucces.textContent = resultat.message;
            alerteSucces.classList.add('visible');
            if (!estModification) {
                formulaire.reset();
                regenererTousLesGroupes();
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else if (resultat.data && resultat.data.erreurs) {
            afficherErreurs(resultat.data.erreurs);
            alerteErreur.textContent = 'Veuillez corriger les champs signalés.';
            alerteErreur.classList.add('visible');
        } else {
            alerteErreur.textContent = resultat.message || "Une erreur est survenue lors de l'enregistrement.";
            alerteErreur.classList.add('visible');
        }
    } catch (err) {
        alerteErreur.textContent = 'Erreur de connexion au serveur.';
        alerteErreur.classList.add('visible');
    } finally {
        btn.disabled = false;
    }
});

/** Pré-remplissage du formulaire en mode modification, appelé depuis liste.php via ?id=X */
async function chargerPourModification(id) {
    try {
        const reponse = await fetch(`api/interventions.php?id=${id}`);
        const resultat = await reponse.json();
        if (!resultat.success) return;

        const ligne = resultat.data;
        document.getElementById('id_intervention').value = ligne.id_intervention;
        document.getElementById('date_intervention').value = ligne.date_intervention;
        document.getElementById('date_sortie_locomotive').value = ligne.date_sortie_locomotive || '';
        document.getElementById('numero_locomotive').value = ligne.numero_locomotive;
        document.getElementById('nombre_moteurs_bogie').value = ligne.nombre_moteurs_bogie || '2';
        document.getElementById('type_maintenance').value = ligne.type_maintenance;
        document.getElementById('atelier').value = ligne.atelier;
        document.getElementById('element_concerne').value = ligne.element_concerne;

        regenererTousLesGroupes();

        remplirChamps('numero_bogie_entree', ligne.numero_bogie_entree);
        remplirChamps('numero_bogie_sortie', ligne.numero_bogie_sortie);
        remplirChamps('numero_moteur_entree', ligne.numero_moteur_entree);
        remplirChamps('numero_moteur_sortie', ligne.numero_moteur_sortie);
        remplirChamps('numero_essieu_entree', ligne.numero_essieu_entree);
        remplirChamps('numero_essieu_sortie', ligne.numero_essieu_sortie);

        document.getElementById('nature_anomalie').value = ligne.nature_anomalie;
        document.getElementById('intervention_realisee').value = ligne.intervention_realisee;
        document.getElementById('technicien_responsable').value = ligne.technicien_responsable;
        document.getElementById('statut').value = ligne.statut;
        document.getElementById('observations').value = ligne.observations || '';

        document.getElementById('indicateurModification').style.display = 'inline';
        document.getElementById('idEnModification').textContent = ligne.id_intervention;
        document.getElementById('btnAnnulerModif').style.display = 'inline-flex';
        document.getElementById('btnEnregistrer').textContent = 'Mettre à jour l\'intervention';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
        console.error('Erreur de chargement de l\'intervention', err);
    }
}

// Si l'URL contient ?id=X, on bascule automatiquement en mode modification
const paramsURL = new URLSearchParams(window.location.search);
if (paramsURL.get('id')) {
    chargerPourModification(paramsURL.get('id'));
}
