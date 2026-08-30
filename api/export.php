<?php
/**
 * API export.php - Génère un fichier .xlsx des interventions
 * Respecte les mêmes filtres que la liste (paramètres GET identiques à interventions.php)
 * Utilisation : GET /api/export.php?date_debut=...&element=...
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../classes/XLSXWriter.php';

exigerConnexion();
$pdo = getConnexionDB();

[$whereSQL, $params] = construireFiltres($_GET);

$sql = "SELECT * FROM interventions
        $whereSQL
        ORDER BY date_intervention DESC, id_intervention DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

/** Formatte une date ISO (YYYY-MM-DD) en JJ/MM/AAAA, ou chaîne vide si absente */
function formaterDateExport(?string $dateISO): string
{
    return $dateISO ? date('d/m/Y', strtotime($dateISO)) : '';
}

$writer = new XLSXWriter();
$writer->setNomFeuille('Interventions Bogies');

// En-têtes : informations générales, puis 2 bogies (entrée/sortie), puis 6 moteurs
// (entrée/sortie), puis 6 essieux (entrée/sortie) - les emplacements 5 et 6 restent
// vides pour les locomotives à bogies 2 moteurs (4 au total).
$entetes = [
    'Date entrée', 'Date sortie', 'Locomotive', 'Nb moteurs/bogie',
];
for ($i = 1; $i <= 2; $i++) { $entetes[] = "Bogie entrée $i"; }
for ($i = 1; $i <= 2; $i++) { $entetes[] = "Bogie sortie $i"; }
for ($i = 1; $i <= 6; $i++) { $entetes[] = "Moteur entrée $i"; }
for ($i = 1; $i <= 6; $i++) { $entetes[] = "Moteur sortie $i"; }
for ($i = 1; $i <= 6; $i++) { $entetes[] = "Essieu entrée $i"; }
for ($i = 1; $i <= 6; $i++) { $entetes[] = "Essieu sortie $i"; }
$entetes = array_merge($entetes, [
    'Type maintenance', 'Atelier', 'Élément concerné', "Nature de l'anomalie",
    'Intervention réalisée', 'Technicien', 'Statut', 'Observation',
]);
$writer->setEnTetes($entetes);

foreach ($lignes as $ligne) {
    $rangee = [
        formaterDateExport($ligne['date_intervention']),
        formaterDateExport($ligne['date_sortie_locomotive'] ?? null),
        $ligne['numero_locomotive'],
        $ligne['nombre_moteurs_bogie'] ?? '',
    ];
    for ($i = 1; $i <= 2; $i++) { $rangee[] = $ligne["numero_bogie_entree_$i"] ?? ''; }
    for ($i = 1; $i <= 2; $i++) { $rangee[] = $ligne["numero_bogie_sortie_$i"] ?? ''; }
    for ($i = 1; $i <= 6; $i++) { $rangee[] = $ligne["numero_moteur_entree_$i"] ?? ''; }
    for ($i = 1; $i <= 6; $i++) { $rangee[] = $ligne["numero_moteur_sortie_$i"] ?? ''; }
    for ($i = 1; $i <= 6; $i++) { $rangee[] = $ligne["numero_essieu_entree_$i"] ?? ''; }
    for ($i = 1; $i <= 6; $i++) { $rangee[] = $ligne["numero_essieu_sortie_$i"] ?? ''; }
    $rangee = array_merge($rangee, [
        $ligne['type_maintenance'],
        $ligne['atelier'],
        $ligne['element_concerne'],
        $ligne['nature_anomalie'],
        $ligne['intervention_realisee'],
        $ligne['technicien_responsable'],
        $ligne['statut'],
        $ligne['observations'] ?? '',
    ]);
    $writer->ajouterLigne($rangee);
}

journaliser($_SESSION['id_utilisateur'], 'EXPORT', 'Export Excel de ' . count($lignes) . ' intervention(s)');

$nomFichier = 'camrail_maintenance_bogies_' . date('Y-m-d_His') . '.xlsx';
$writer->generer($nomFichier);
