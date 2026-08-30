function echapperHTML(texte) {
    const div = document.createElement('div');
    div.textContent = texte || '';
    return div.innerHTML;
}

function formaterMois(moisISO) {
    const [annee, mois] = moisISO.split('-');
    const noms = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
    return noms[parseInt(mois, 10) - 1] + ' ' + annee.slice(2);
}

function formaterDateFR(dateISO) {
    if (!dateISO) return '—';
    const [a, m, j] = dateISO.split('-');
    return `${j}/${m}/${a}`;
}

/** Affiche un message d'erreur à la place d'un graphique qui n'a pas pu être dessiné */
function afficherErreurGraphique(idCanvas, message) {
    const canvas = document.getElementById(idCanvas);
    if (!canvas) return;
    const div = document.createElement('div');
    div.className = 'etat-vide';
    div.textContent = message;
    canvas.replaceWith(div);
}

async function chargerAnalyse() {
    let reponse;
    try {
        reponse = await fetch('api/analysis.php');
    } catch (err) {
        console.error('Impossible de contacter api/analysis.php', err);
        return;
    }

    // Si la session a expiré, exigerConnexion() redirige vers index.php : la réponse
    // n'est alors plus du JSON. On le détecte explicitement plutôt que d'échouer en silence.
    const typeContenu = reponse.headers.get('content-type') || '';
    if (!typeContenu.includes('application/json')) {
        console.error('Réponse inattendue de api/analysis.php (session expirée ?). Redirection...');
        window.location.href = 'index.php';
        return;
    }

    let resultat;
    try {
        resultat = await reponse.json();
    } catch (err) {
        console.error('Réponse invalide de api/analysis.php', err);
        return;
    }

    if (!resultat.success) {
        console.error('api/analysis.php a renvoyé une erreur :', resultat.message);
        return;
    }
    const d = resultat.data;

    // Chaque section est indépendante : une erreur dans l'une (par ex. le graphique,
    // qui dépend de Chart.js) ne doit jamais empêcher les autres de s'afficher -
    // notamment le tableau des équipements prioritaires ci-dessous.
    try {
        remplirClassement('listeBogiesFrequents', d.bogies_plus_frequents, ligne => ({
            libelle: ligne.numero_locomotive,
            valeur: `${ligne.nombre_interventions} intervention(s)`,
        }));
    } catch (err) { console.error('Erreur - locomotives les plus fréquentes', err); }

    try {
        remplirClassement('listePiecesDefaillantes', d.pieces_plus_defaillantes, ligne => ({
            libelle: ligne.element_concerne,
            valeur: `${ligne.nombre_defaillances} défaillance(s)`,
        }));
    } catch (err) { console.error('Erreur - pièces les plus défaillantes', err); }

    try {
        remplirClassement('listeAnomalies', d.anomalies_frequentes, ligne => ({
            libelle: ligne.nature_anomalie,
            valeur: `×${ligne.nombre}`,
        }));
    } catch (err) { console.error('Erreur - anomalies les plus fréquentes', err); }

    try {
        if (typeof Chart === 'undefined') {
            throw new Error("La bibliothèque Chart.js n'a pas pu être chargée (vérifiez la connexion Internet ou le blocage du CDN).");
        }
        dessinerPeriodesPannes(d.periodes_pannes);
    } catch (err) {
        console.error('Erreur - graphique des périodes de pannes', err);
        afficherErreurGraphique('graphiquePannes', 'Graphique indisponible.');
    }

    try {
        remplirTablePriorite(d.priorite_preventive);
    } catch (err) {
        console.error('Erreur - équipements prioritaires', err);
        const corps = document.getElementById('corpsPriorite');
        if (corps) corps.innerHTML = '<tr><td colspan="6" class="etat-vide">Erreur de chargement.</td></tr>';
    }
}

function remplirClassement(idListe, donnees, formateur) {
    const liste = document.getElementById(idListe);
    if (!donnees || donnees.length === 0) {
        liste.innerHTML = '<li class="texte-muted">Aucune donnée disponible.</li>';
        return;
    }
    liste.innerHTML = donnees.map((ligne, index) => {
        const { libelle, valeur } = formateur(ligne);
        return `<li><span><span class="rang">${index + 1}</span>${echapperHTML(libelle)}</span><span class="valeur">${echapperHTML(valeur)}</span></li>`;
    }).join('');
}

function dessinerPeriodesPannes(donnees) {
    const ctx = document.getElementById('graphiquePannes');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: donnees.map(l => formaterMois(l.mois)),
            datasets: [{
                label: 'Pannes (corrective + curative)',
                data: donnees.map(l => l.nombre_pannes),
                backgroundColor: '#F97316',
                borderRadius: 4,
            }],
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

function remplirTablePriorite(donnees) {
    const corps = document.getElementById('corpsPriorite');
    if (!donnees || donnees.length === 0) {
        corps.innerHTML = '<tr><td colspan="6" class="etat-vide">Aucun équipement prioritaire identifié sur la période.</td></tr>';
        return;
    }

    const maxCorrectives = Math.max(...donnees.map(l => l.correctives_12mois));

    corps.innerHTML = donnees.map(ligne => {
        const intensite = Math.round((ligne.correctives_12mois / maxCorrectives) * 100);
        let niveau = 'Modérée', couleur = '#B45309';
        if (intensite >= 75) { niveau = 'Élevée'; couleur = '#B91C1C'; }
        else if (intensite < 40) { niveau = 'Faible'; couleur = '#16803C'; }

        return `<tr>
            <td data-label="Locomotive"><strong>${echapperHTML(ligne.numero_locomotive)}</strong></td>
            <td data-label="Correctives (12 mois)">${ligne.correctives_12mois}</td>
            <td data-label="Dernière préventive">${formaterDateFR(ligne.derniere_preventive)}</td>
            <td data-label="Jours écoulés">${ligne.jours_depuis_preventive !== null ? ligne.jours_depuis_preventive + ' j' : 'Jamais enregistrée'}</td>
            <td data-label="Dernière intervention">${formaterDateFR(ligne.derniere_intervention)}</td>
            <td data-label="Priorité">
                <span style="color:${couleur}; font-weight:700;">${niveau}</span>
                <div class="jauge-barre"><div class="jauge-remplissage" style="width:${intensite}%; background:${couleur};"></div></div>
            </td>
        </tr>`;
    }).join('');
}

chargerAnalyse();
