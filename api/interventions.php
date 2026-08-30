<?php
/**
 * API interventions.php
 * Méthodes :
 *   GET    -> liste paginée + filtrée, ou un enregistrement (?id=X)
 *   POST   -> création d'une intervention
 *   PUT    -> modification d'une intervention (id requis)
 *   DELETE -> suppression d'une intervention (id requis) - Administrateur / Chef section uniquement
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

exigerConnexion();
$pdo = getConnexionDB();
$methode = $_SERVER['REQUEST_METHOD'];

switch ($methode) {
    case 'GET':
        listerInterventions($pdo);
        break;
    case 'POST':
        creerIntervention($pdo);
        break;
    case 'PUT':
        modifierIntervention($pdo);
        break;
    case 'DELETE':
        supprimerIntervention($pdo);
        break;
    default:
        reponseJSON(false, null, 'Méthode non supportée.', 405);
}

// ============================================================================
// GET - Liste, filtres, pagination, tri
// ============================================================================
function listerInterventions(PDO $pdo): void
{
    // Cas particulier : récupération d'un enregistrement unique par id (pour pré-remplir le formulaire de modification)
    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare('SELECT * FROM interventions WHERE id_intervention = :id');
        $stmt->execute(['id' => (int)$_GET['id']]);
        $ligne = $stmt->fetch();
        if (!$ligne) {
            reponseJSON(false, null, 'Intervention introuvable.', 404);
        }
        reponseJSON(true, convertirLigneEnTableaux($ligne));
    }

    $page      = max(1, (int)($_GET['page'] ?? 1));
    $parPage   = min(100, max(5, (int)($_GET['par_page'] ?? 10)));
    $offset    = ($page - 1) * $parPage;

    $tri = $_GET['tri'] ?? 'date_intervention';
    $ordre = (strtoupper($_GET['ordre'] ?? 'DESC') === 'ASC') ? 'ASC' : 'DESC';
    $colonnesTriables = ['date_intervention', 'date_sortie_locomotive', 'numero_locomotive', 'type_maintenance', 'element_concerne', 'technicien_responsable', 'statut'];
    if (!in_array($tri, $colonnesTriables, true)) {
        $tri = 'date_intervention';
    }

    [$whereSQL, $params] = construireFiltres($_GET);

    // Total pour la pagination
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM interventions $whereSQL");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetchColumn();

    $sql = "SELECT * FROM interventions $whereSQL ORDER BY $tri $ordre, id_intervention DESC LIMIT :limite OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $cle => $valeur) {
        $stmt->bindValue(":$cle", $valeur);
    }
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $lignes = array_map('convertirLigneEnTableaux', $stmt->fetchAll());

    reponseJSON(true, [
        'lignes'      => $lignes,
        'total'       => $total,
        'page'        => $page,
        'par_page'    => $parPage,
        'total_pages' => (int)ceil($total / $parPage),
    ]);
}

// ============================================================================
// POST - Création
// ============================================================================
function creerIntervention(PDO $pdo): void
{
    $donnees = recupererCorpsJSON();
    if (!verifierCSRF($donnees['csrf_token'] ?? null)) {
        reponseJSON(false, null, 'Jeton de sécurité invalide. Rechargez la page.', 419);
    }

    $erreurs = validerDonneesIntervention($donnees);
    if ($erreurs) {
        reponseJSON(false, ['erreurs' => $erreurs], 'Formulaire invalide.', 422);
    }

    $colonnesRepetables = extraireColonnesRepetables($donnees);

    $champsBase = [
        'date_intervention'      => $donnees['date_intervention'],
        'date_sortie_locomotive' => !empty($donnees['date_sortie_locomotive']) ? $donnees['date_sortie_locomotive'] : null,
        'numero_locomotive'      => trim($donnees['numero_locomotive']),
        'nombre_moteurs_bogie'   => $donnees['nombre_moteurs_bogie'],
        'type_maintenance'       => $donnees['type_maintenance'],
        'atelier'                => trim($donnees['atelier']),
        'element_concerne'       => $donnees['element_concerne'],
        'nature_anomalie'        => trim($donnees['nature_anomalie']),
        'intervention_realisee'  => trim($donnees['intervention_realisee']),
        'technicien_responsable' => trim($donnees['technicien_responsable']),
        'statut'                 => $donnees['statut'],
        'observations'           => isset($donnees['observations']) ? trim($donnees['observations']) : null,
        'id_utilisateur_saisie'  => $_SESSION['id_utilisateur'],
    ];

    $toutesLesColonnes = array_merge($champsBase, $colonnesRepetables);
    $nomsColonnes = array_keys($toutesLesColonnes);
    $placeholders = array_map(fn($c) => ":$c", $nomsColonnes);

    $sql = 'INSERT INTO interventions (' . implode(', ', $nomsColonnes) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($toutesLesColonnes);

    $id = $pdo->lastInsertId();
    journaliser($_SESSION['id_utilisateur'], 'CREATION', "Intervention #$id créée (locomotive {$donnees['numero_locomotive']})");
    reponseJSON(true, ['id' => $id], 'Intervention enregistrée avec succès.');
}

// ============================================================================
// PUT - Modification
// ============================================================================
function modifierIntervention(PDO $pdo): void
{
    $donnees = recupererCorpsJSON();
    if (!verifierCSRF($donnees['csrf_token'] ?? null)) {
        reponseJSON(false, null, 'Jeton de sécurité invalide. Rechargez la page.', 419);
    }

    $id = (int)($donnees['id_intervention'] ?? 0);
    if ($id <= 0) {
        reponseJSON(false, null, 'Identifiant invalide.', 400);
    }

    // Agent de terrain (hors encadrement) : ne peut modifier que ses propres saisies
    if (!in_array($_SESSION['role'], listeRolesEncadrement(), true)) {
        $verif = $pdo->prepare('SELECT id_utilisateur_saisie FROM interventions WHERE id_intervention = :id');
        $verif->execute(['id' => $id]);
        $proprietaire = $verif->fetchColumn();
        if ((int)$proprietaire !== (int)$_SESSION['id_utilisateur']) {
            reponseJSON(false, null, "Vous ne pouvez modifier que vos propres saisies.", 403);
        }
    }

    $erreurs = validerDonneesIntervention($donnees);
    if ($erreurs) {
        reponseJSON(false, ['erreurs' => $erreurs], 'Formulaire invalide.', 422);
    }

    $colonnesRepetables = extraireColonnesRepetables($donnees);

    $champsBase = [
        'date_intervention'      => $donnees['date_intervention'],
        'date_sortie_locomotive' => !empty($donnees['date_sortie_locomotive']) ? $donnees['date_sortie_locomotive'] : null,
        'numero_locomotive'      => trim($donnees['numero_locomotive']),
        'nombre_moteurs_bogie'   => $donnees['nombre_moteurs_bogie'],
        'type_maintenance'       => $donnees['type_maintenance'],
        'atelier'                => trim($donnees['atelier']),
        'element_concerne'       => $donnees['element_concerne'],
        'nature_anomalie'        => trim($donnees['nature_anomalie']),
        'intervention_realisee'  => trim($donnees['intervention_realisee']),
        'technicien_responsable' => trim($donnees['technicien_responsable']),
        'statut'                 => $donnees['statut'],
        'observations'           => isset($donnees['observations']) ? trim($donnees['observations']) : null,
    ];

    $toutesLesColonnes = array_merge($champsBase, $colonnesRepetables);
    $assignations = array_map(fn($c) => "$c = :$c", array_keys($toutesLesColonnes));

    $sql = 'UPDATE interventions SET ' . implode(', ', $assignations) . ' WHERE id_intervention = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($toutesLesColonnes, ['id' => $id]));

    journaliser($_SESSION['id_utilisateur'], 'MODIFICATION', "Intervention #$id modifiée");
    reponseJSON(true, null, 'Intervention mise à jour avec succès.');
}

// ============================================================================
// DELETE - Suppression (Administrateur / Chef section uniquement)
// ============================================================================
function supprimerIntervention(PDO $pdo): void
{
    if (!in_array($_SESSION['role'], listeRolesEncadrement(), true)) {
        reponseJSON(false, null, "Seuls l'administrateur et le chef de section peuvent supprimer une intervention.", 403);
    }

    $donnees = recupererCorpsJSON();
    if (!verifierCSRF($donnees['csrf_token'] ?? null)) {
        reponseJSON(false, null, 'Jeton de sécurité invalide. Rechargez la page.', 419);
    }

    $id = (int)($donnees['id_intervention'] ?? 0);
    if ($id <= 0) {
        reponseJSON(false, null, 'Identifiant invalide.', 400);
    }

    $stmt = $pdo->prepare('DELETE FROM interventions WHERE id_intervention = :id');
    $stmt->execute(['id' => $id]);

    journaliser($_SESSION['id_utilisateur'], 'SUPPRESSION', "Intervention #$id supprimée");
    reponseJSON(true, null, 'Intervention supprimée avec succès.');
}

// ============================================================================
// Helpers
// ============================================================================
function recupererCorpsJSON(): array
{
    $brut = file_get_contents('php://input');
    $donnees = json_decode($brut, true);
    return is_array($donnees) ? $donnees : [];
}

function validerDonneesIntervention(array $d): array
{
    $erreurs = [];

    if (empty($d['date_intervention']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date_intervention'])) {
        $erreurs['date_intervention'] = "Date d'entrée invalide.";
    }
    if (!empty($d['date_sortie_locomotive']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date_sortie_locomotive'])) {
        $erreurs['date_sortie_locomotive'] = 'Date de sortie invalide.';
    }
    if (empty($d['numero_locomotive']) || mb_strlen(trim($d['numero_locomotive'])) < 1) {
        $erreurs['numero_locomotive'] = 'Le numéro de la locomotive est obligatoire.';
    }
    if (empty($d['nombre_moteurs_bogie']) || !estValeurAutorisee($d['nombre_moteurs_bogie'], listeNombresMoteurs())) {
        $erreurs['nombre_moteurs_bogie'] = 'Le nombre de moteurs par bogie (2 ou 3) est obligatoire.';
    }
    if (empty($d['type_maintenance']) || !estValeurAutorisee($d['type_maintenance'], listeTypesMaintenance())) {
        $erreurs['type_maintenance'] = 'Type de maintenance invalide.';
    }
    if (empty($d['atelier'])) {
        $erreurs['atelier'] = "L'atelier est obligatoire.";
    }
    if (empty($d['element_concerne']) || !estValeurAutorisee($d['element_concerne'], listeElementsConcernes())) {
        $erreurs['element_concerne'] = 'Élément concerné invalide.';
    }
    if (empty($d['nature_anomalie'])) {
        $erreurs['nature_anomalie'] = "La nature de l'anomalie est obligatoire.";
    }
    if (empty($d['intervention_realisee'])) {
        $erreurs['intervention_realisee'] = "L'intervention réalisée est obligatoire.";
    }
    if (empty($d['technicien_responsable'])) {
        $erreurs['technicien_responsable'] = 'Le technicien responsable est obligatoire.';
    }
    if (empty($d['statut']) || !estValeurAutorisee($d['statut'], listeStatuts())) {
        $erreurs['statut'] = 'Statut invalide.';
    }

    return $erreurs;
}

/**
 * Convertit les données reçues du formulaire (tableaux numero_bogie_entree[],
 * numero_moteur_entree[], etc.) en colonnes plates numero_bogie_entree_1,
 * numero_bogie_entree_2, numero_moteur_entree_1..6, etc. prêtes pour PDO.
 * Les emplacements au-delà du nombre de moteurs/essieux réel (4 ou 6) sont
 * mis à NULL, de même que les champs vides.
 */
function extraireColonnesRepetables(array $d): array
{
    $nb = ($d['nombre_moteurs_bogie'] ?? '2') === '3' ? 6 : 4;
    $colonnes = [];

    for ($i = 1; $i <= 2; $i++) {
        $colonnes["numero_bogie_entree_$i"] = valeurOuNull($d['numero_bogie_entree'][$i - 1] ?? null);
        $colonnes["numero_bogie_sortie_$i"] = valeurOuNull($d['numero_bogie_sortie'][$i - 1] ?? null);
    }

    for ($i = 1; $i <= 6; $i++) {
        $colonnes["numero_moteur_entree_$i"] = $i <= $nb ? valeurOuNull($d['numero_moteur_entree'][$i - 1] ?? null) : null;
        $colonnes["numero_moteur_sortie_$i"] = $i <= $nb ? valeurOuNull($d['numero_moteur_sortie'][$i - 1] ?? null) : null;
        $colonnes["numero_essieu_entree_$i"] = $i <= $nb ? valeurOuNull($d['numero_essieu_entree'][$i - 1] ?? null) : null;
        $colonnes["numero_essieu_sortie_$i"] = $i <= $nb ? valeurOuNull($d['numero_essieu_sortie'][$i - 1] ?? null) : null;
    }

    return $colonnes;
}

function valeurOuNull($v): ?string
{
    if (!is_string($v)) return null;
    $v = trim($v);
    return $v !== '' ? $v : null;
}
