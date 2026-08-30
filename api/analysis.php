<?php
/**
 * API analysis.php - Analyse des données historiques pour la maintenance préventive
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

exigerConnexion();
$pdo = getConnexionDB();

// --- 1. Bogies ayant le plus d'interventions --------------------------------
$bogiesPlusFrequents = $pdo->query(
    'SELECT numero_locomotive, COUNT(*) AS nombre_interventions,
            SUM(CASE WHEN type_maintenance IN ("Corrective","Curative") THEN 1 ELSE 0 END) AS nb_correctives,
            MAX(date_intervention) AS derniere_intervention
     FROM interventions
     GROUP BY numero_locomotive
     ORDER BY nombre_interventions DESC
     LIMIT 10'
)->fetchAll();

// --- 2. Pièces (éléments) les plus défaillantes -----------------------------
// "Défaillante" = concernée par une intervention Corrective ou Curative
$piecesPlusDefaillantes = $pdo->query(
    'SELECT element_concerne, COUNT(*) AS nombre_defaillances
     FROM interventions
     WHERE type_maintenance IN ("Corrective","Curative")
     GROUP BY element_concerne
     ORDER BY nombre_defaillances DESC
     LIMIT 10'
)->fetchAll();

// --- 3. Anomalies les plus fréquentes (regroupement textuel approximatif) --
$anomaliesFrequentes = $pdo->query(
    'SELECT nature_anomalie, COUNT(*) AS nombre
     FROM interventions
     GROUP BY nature_anomalie
     ORDER BY nombre DESC
     LIMIT 10'
)->fetchAll();

// --- 4. Périodes où les pannes augmentent (corrective + curative / mois) ---
$periodesPannes = $pdo->query(
    "SELECT DATE_FORMAT(date_intervention, '%Y-%m') AS mois, COUNT(*) AS nombre_pannes
     FROM interventions
     WHERE type_maintenance IN ('Corrective','Curative')
     GROUP BY mois
     ORDER BY mois ASC"
)->fetchAll();

// --- 5. Équipements nécessitant une maintenance préventive prioritaire -----
// Score de priorité = nb interventions correctives/curatives récentes (12 mois)
// pondéré par l'ancienneté depuis la dernière préventive.
$scorePriorite = $pdo->query(
    "SELECT
        numero_locomotive,
        SUM(CASE WHEN type_maintenance IN ('Corrective','Curative')
                 AND date_intervention >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 THEN 1 ELSE 0 END) AS correctives_12mois,
        MAX(CASE WHEN type_maintenance = 'Préventive' THEN date_intervention END) AS derniere_preventive,
        MAX(date_intervention) AS derniere_intervention
     FROM interventions
     GROUP BY numero_locomotive
     HAVING correctives_12mois > 0
     ORDER BY correctives_12mois DESC, derniere_preventive ASC
     LIMIT 10"
)->fetchAll();

// Calcul du nombre de jours depuis la dernière préventive (en PHP, pour rester portable)
foreach ($scorePriorite as &$ligne) {
    if (!empty($ligne['derniere_preventive'])) {
        $jours = (strtotime('now') - strtotime($ligne['derniere_preventive'])) / 86400;
        $ligne['jours_depuis_preventive'] = (int)round($jours);
    } else {
        $ligne['jours_depuis_preventive'] = null; // jamais eu de préventive enregistrée
    }
}
unset($ligne);

reponseJSON(true, [
    'bogies_plus_frequents'    => $bogiesPlusFrequents,
    'pieces_plus_defaillantes' => $piecesPlusDefaillantes,
    'anomalies_frequentes'     => $anomaliesFrequentes,
    'periodes_pannes'          => $periodesPannes,
    'priorite_preventive'      => $scorePriorite,
]);
