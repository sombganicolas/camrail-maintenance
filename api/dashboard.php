<?php
/**
 * API dashboard.php - Fournit les indicateurs clés (KPI) et séries pour Chart.js
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

exigerConnexion();
$pdo = getConnexionDB();

// --- KPI principaux ---------------------------------------------------------
$totalInterventions = (int)$pdo->query('SELECT COUNT(*) FROM interventions')->fetchColumn();

$stmtPreventive = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE type_maintenance = 'Préventive'");
$stmtPreventive->execute();
$totalPreventive = (int)$stmtPreventive->fetchColumn();

$stmtCorrective = $pdo->prepare("SELECT COUNT(*) FROM interventions WHERE type_maintenance = 'Corrective'");
$stmtCorrective->execute();
$totalCorrective = (int)$stmtCorrective->fetchColumn();

$totalLocomotivesSuivies = (int)$pdo->query('SELECT COUNT(DISTINCT numero_locomotive) FROM interventions')->fetchColumn();

// --- Anomalies par élément concerné -----------------------------------------
$stmtElements = $pdo->query(
    'SELECT element_concerne, COUNT(*) AS nombre
     FROM interventions
     GROUP BY element_concerne
     ORDER BY nombre DESC'
);
$anomaliesParElement = $stmtElements->fetchAll();

// --- Répartition par type de maintenance (pour graphique en secteurs) ------
$stmtTypes = $pdo->query(
    'SELECT type_maintenance, COUNT(*) AS nombre FROM interventions GROUP BY type_maintenance'
);
$repartitionTypes = $stmtTypes->fetchAll();

// --- Répartition par statut --------------------------------------------------
$stmtStatuts = $pdo->query(
    'SELECT statut, COUNT(*) AS nombre FROM interventions GROUP BY statut'
);
$repartitionStatuts = $stmtStatuts->fetchAll();

// --- Évolution mensuelle (12 derniers mois) ---------------------------------
$stmtMensuel = $pdo->query(
    "SELECT DATE_FORMAT(date_intervention, '%Y-%m') AS mois, COUNT(*) AS nombre
     FROM interventions
     WHERE date_intervention >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY mois
     ORDER BY mois ASC"
);
$evolutionMensuelle = $stmtMensuel->fetchAll();

reponseJSON(true, [
    'total_interventions'   => $totalInterventions,
    'total_preventive'      => $totalPreventive,
    'total_corrective'      => $totalCorrective,
    'total_locomotives_suivies' => $totalLocomotivesSuivies,
    'anomalies_par_element' => $anomaliesParElement,
    'repartition_types'     => $repartitionTypes,
    'repartition_statuts'   => $repartitionStatuts,
    'evolution_mensuelle'   => $evolutionMensuelle,
]);
