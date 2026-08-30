const PALETTE = ['#2C5282', '#F97316', '#16803C', '#1D5FA8', '#B45309', '#5B6B7C', '#B91C1C', '#3B6BA5', '#C2410C', '#9AA9B8'];

/** Affiche un message d'erreur à la place d'un graphique qui n'a pas pu être dessiné */
function afficherErreurGraphique(idCanvas, message) {
    const canvas = document.getElementById(idCanvas);
    if (!canvas) return;
    const div = document.createElement('div');
    div.className = 'etat-vide';
    div.textContent = message;
    canvas.replaceWith(div);
}

/** Exécute une fonction de dessin de graphique de façon isolée : une erreur ici ne doit
 *  jamais empêcher les autres graphiques (ou sections) de la page de s'afficher. */
function dessinerEnSecurite(idCanvas, fonction, donnees) {
    try {
        if (typeof Chart === 'undefined') {
            throw new Error("La bibliothèque Chart.js n'a pas pu être chargée (vérifiez la connexion Internet ou le blocage du CDN).");
        }
        fonction(donnees);
    } catch (err) {
        console.error(`Erreur lors de l'affichage du graphique #${idCanvas}`, err);
        afficherErreurGraphique(idCanvas, 'Graphique indisponible.');
    }
}

async function chargerTableauDeBord() {
    let reponse;
    try {
        reponse = await fetch('api/dashboard.php');
    } catch (err) {
        console.error('Impossible de contacter api/dashboard.php', err);
        return;
    }

    // Si la session a expiré, exigerConnexion() redirige vers index.php : la réponse
    // n'est alors plus du JSON. On le détecte explicitement plutôt que d'échouer en silence.
    const typeContenu = reponse.headers.get('content-type') || '';
    if (!typeContenu.includes('application/json')) {
        console.error('Réponse inattendue de api/dashboard.php (session expirée ?). Redirection...');
        window.location.href = 'index.php';
        return;
    }

    let resultat;
    try {
        resultat = await reponse.json();
    } catch (err) {
        console.error('Réponse invalide de api/dashboard.php', err);
        return;
    }

    if (!resultat.success) {
        console.error('api/dashboard.php a renvoyé une erreur :', resultat.message);
        return;
    }

    const d = resultat.data;
    document.getElementById('kpiTotal').textContent = d.total_interventions;
    document.getElementById('kpiPreventive').textContent = d.total_preventive;
    document.getElementById('kpiCorrective').textContent = d.total_corrective;
    document.getElementById('kpiBogies').textContent = d.total_locomotives_suivies;

    // Chaque graphique est indépendant : si l'un échoue, les trois autres s'affichent quand même.
    dessinerEnSecurite('graphiqueEvolution', dessinerEvolutionMensuelle, d.evolution_mensuelle);
    dessinerEnSecurite('graphiqueTypes', dessinerRepartitionTypes, d.repartition_types);
    dessinerEnSecurite('graphiqueElements', dessinerAnomaliesParElement, d.anomalies_par_element);
    dessinerEnSecurite('graphiqueStatuts', dessinerRepartitionStatuts, d.repartition_statuts);
}

function formaterMois(moisISO) {
    const [annee, mois] = moisISO.split('-');
    const noms = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
    return noms[parseInt(mois, 10) - 1] + ' ' + annee.slice(2);
}

function dessinerEvolutionMensuelle(donnees) {
    const ctx = document.getElementById('graphiqueEvolution');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: donnees.map(l => formaterMois(l.mois)),
            datasets: [{
                label: "Nombre d'interventions",
                data: donnees.map(l => l.nombre),
                borderColor: '#2C5282',
                backgroundColor: 'rgba(44,82,130,0.12)',
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#F97316',
                pointRadius: 4,
            }],
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

function dessinerRepartitionTypes(donnees) {
    const ctx = document.getElementById('graphiqueTypes');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: donnees.map(l => l.type_maintenance),
            datasets: [{ data: donnees.map(l => l.nombre), backgroundColor: PALETTE }],
        },
        options: { plugins: { legend: { position: 'bottom' } } },
    });
}

function dessinerAnomaliesParElement(donnees) {
    const ctx = document.getElementById('graphiqueElements');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: donnees.map(l => l.element_concerne),
            datasets: [{ label: "Nombre d'anomalies", data: donnees.map(l => l.nombre), backgroundColor: '#2C5282', borderRadius: 4 }],
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

function dessinerRepartitionStatuts(donnees) {
    const couleurs = { 'Terminé': '#16803C', 'En cours': '#1D5FA8', 'En attente': '#B45309' };
    const ctx = document.getElementById('graphiqueStatuts');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: donnees.map(l => l.statut),
            datasets: [{ data: donnees.map(l => l.nombre), backgroundColor: donnees.map(l => couleurs[l.statut] || '#9AA9B8') }],
        },
        options: { plugins: { legend: { position: 'bottom' } } },
    });
}

chargerTableauDeBord();
