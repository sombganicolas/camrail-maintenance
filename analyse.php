<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
exigerConnexion();
$titrePage = 'Analyse historique';
require_once __DIR__ . '/includes/header.php';
?>

<p class="texte-muted" style="margin-bottom:20px;">
    Cette page exploite l'historique complet des interventions pour identifier les tendances et prioriser
    la maintenance préventive.
</p>

<div class="grille-graphiques">
    <div class="carte">
        <h3 class="carte-titre">Locomotives ayant le plus d'interventions</h3>
        <ul class="liste-classement" id="listeBogiesFrequents"></ul>
    </div>
    <div class="carte">
        <h3 class="carte-titre">Pièces les plus défaillantes</h3>
        <p class="texte-muted" style="font-size:12.5px; margin-top:-10px; margin-bottom:14px;">Éléments impliqués dans le plus d'interventions correctives/curatives</p>
        <ul class="liste-classement" id="listePiecesDefaillantes"></ul>
    </div>
</div>

<div class="grille-graphiques">
    <div class="carte">
        <h3 class="carte-titre">Anomalies les plus fréquentes</h3>
        <ul class="liste-classement" id="listeAnomalies"></ul>
    </div>
    <div class="carte">
        <h3 class="carte-titre">Périodes où les pannes augmentent</h3>
        <canvas id="graphiquePannes" height="150"></canvas>
    </div>
</div>

<div class="carte">
    <h3 class="carte-titre">Équipements nécessitant une maintenance préventive prioritaire</h3>
    <p class="texte-muted" style="font-size:12.5px; margin-top:-10px; margin-bottom:14px;">
        Classement basé sur le nombre d'interventions correctives/curatives des 12 derniers mois et l'ancienneté depuis la dernière maintenance préventive.
    </p>
    <div class="conteneur-tableau">
        <table class="tableau-donnees">
            <thead>
                <tr>
                    <th>Locomotive</th>
                    <th>Correctives (12 mois)</th>
                    <th>Dernière préventive</th>
                    <th>Jours écoulés</th>
                    <th>Dernière intervention</th>
                    <th>Priorité</th>
                </tr>
            </thead>
            <tbody id="corpsPriorite">
                <tr><td colspan="6" class="etat-vide">Chargement...</td></tr>
            </tbody>
        </table>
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
<script src="assets/js/analyse.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
