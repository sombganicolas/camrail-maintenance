<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigerConnexion();
$titrePage = 'Tableau de bord';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grille-kpi" id="grilleKPI">
    <div class="carte-kpi">
        <div class="kpi-label">Total interventions</div>
        <div class="kpi-valeur" id="kpiTotal">—</div>
    </div>
    <div class="carte-kpi accent-bleu-clair">
        <div class="kpi-label">Maintenances préventives</div>
        <div class="kpi-valeur" id="kpiPreventive">—</div>
    </div>
    <div class="carte-kpi accent-orange">
        <div class="kpi-label">Maintenances correctives</div>
        <div class="kpi-valeur" id="kpiCorrective">—</div>
    </div>
    <div class="carte-kpi accent-vert">
        <div class="kpi-label">Locomotives suivies</div>
        <div class="kpi-valeur" id="kpiBogies">—</div>
    </div>
</div>

<div class="grille-graphiques">
    <div class="carte">
        <h3 class="carte-titre">Évolution mensuelle des interventions</h3>
        <canvas id="graphiqueEvolution" height="110"></canvas>
    </div>
    <div class="carte">
        <h3 class="carte-titre">Répartition par type de maintenance</h3>
        <canvas id="graphiqueTypes" height="110"></canvas>
    </div>
</div>

<div class="grille-graphiques">
    <div class="carte">
        <h3 class="carte-titre">Anomalies par élément concerné</h3>
        <canvas id="graphiqueElements" height="130"></canvas>
    </div>
    <div class="carte">
        <h3 class="carte-titre">Répartition par statut</h3>
        <canvas id="graphiqueStatuts" height="130"></canvas>
    </div>
</div>

<!--
    Chargement de Chart.js : on essaie d'abord la copie locale (assets/js/vendor/),
    utile si le poste n'a pas d'accès Internet complet. Si elle n'existe pas encore
    (voir assets/js/vendor/LISEZ-MOI.txt), on retombe automatiquement sur les CDN
    externes (cdnjs -> jsDelivr -> unpkg).
-->
<script src="assets/js/vendor/chart.umd.min.js"
        onerror="this.onerror=function(){this.onerror=function(){this.onerror=null;this.src='https://unpkg.com/chart.js@4.4.4/dist/chart.umd.min.js';};this.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js';};this.src='https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js';"></script>
<script src="assets/js/dashboard.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
