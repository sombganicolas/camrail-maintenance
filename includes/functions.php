<?php
/**
 * Fonctions utilitaires - CAMRAIL Gestion de maintenance des bogies
 */

// ----------------------------------------------------------------------------
// Référentiels (listes déroulantes) - centralisés ici pour cohérence
// front-end / back-end
// ----------------------------------------------------------------------------
function listeTypesMaintenance(): array
{
    return ['Préventive', 'Corrective', 'Curative', 'Inspection'];
}

function listeElementsConcernes(): array
{
    return ['Bogie', 'Essieu', 'Roue', "Boîte d'essieu", 'Mèche lubrifiante','semelle', 'Moteur', 'Radiateur', 'Suspension', 'Frein', 'Autre'];
}

function listeStatuts(): array
{
    return ['Terminé', 'En cours', 'En attente'];
}

function listeRoles(): array
{
    return ['Administrateur', 'Chef section', 'AHQ','Mécanicien','Stagiaire professionnel'];
}

/** Rôles autorisés à modifier/supprimer les saisies d'un autre agent */
function listeRolesEncadrement(): array
{
    return ['Administrateur', 'Chef section'];
}

// ----------------------------------------------------------------------------
// Référentiels bogies / moteurs / essieux (chaque locomotive = 2 bogies,
// et 4 (bogies à 2 moteurs) ou 6 (bogies à 3 moteurs) moteurs/essieux au total)
// ----------------------------------------------------------------------------
function listeNombresMoteurs(): array
{
    return ['2', '3'];
}

/** Nombre total de moteurs/essieux à saisir pour la locomotive (4 ou 6) selon le nombre de moteurs par bogie (2 ou 3) */
function nombreTotalMoteursEssieux(?string $nombreMoteursBogie): int
{
    return $nombreMoteursBogie === '3' ? 6 : 4;
}

/**
 * Construit la clause WHERE + les paramètres liés à partir des filtres GET.
 * Utilisée à la fois par api/interventions.php (liste) et api/export.php (Excel)
 * pour garantir que les deux appliquent strictement les mêmes filtres.
 * NB : chaque occurrence d'un même paramètre dans le SQL doit avoir un nom UNIQUE
 * (recherche_1, recherche_2, ...) car les vraies requêtes préparées (PDO::ATTR_EMULATE_PREPARES
 * = false) ne supportent pas la réutilisation d'un même paramètre nommé à plusieurs endroits
 * de la requête - c'est ce qui provoquait l'échec silencieux de la recherche.
 */
function construireFiltres(array $get): array
{
    $conditions = [];
    $params = [];

    if (!empty($get['date_debut'])) {
        $conditions[] = 'date_intervention >= :date_debut';
        $params['date_debut'] = $get['date_debut'];
    }
    if (!empty($get['date_fin'])) {
        $conditions[] = 'date_intervention <= :date_fin';
        $params['date_fin'] = $get['date_fin'];
    }
    if (!empty($get['locomotive'])) {
        $conditions[] = 'numero_locomotive LIKE :locomotive';
        $params['locomotive'] = '%' . $get['locomotive'] . '%';
    }
    if (!empty($get['element']) && estValeurAutorisee($get['element'], listeElementsConcernes())) {
        $conditions[] = 'element_concerne = :element';
        $params['element'] = $get['element'];
    }
    if (!empty($get['type_maintenance']) && estValeurAutorisee($get['type_maintenance'], listeTypesMaintenance())) {
        $conditions[] = 'type_maintenance = :type_maintenance';
        $params['type_maintenance'] = $get['type_maintenance'];
    }
    if (!empty($get['technicien'])) {
        $conditions[] = 'technicien_responsable LIKE :technicien';
        $params['technicien'] = '%' . $get['technicien'] . '%';
    }
    if (!empty($get['statut']) && estValeurAutorisee($get['statut'], listeStatuts())) {
        $conditions[] = 'statut = :statut';
        $params['statut'] = $get['statut'];
    }
    if (!empty($get['recherche'])) {
        // Colonnes scrutées par la recherche libre, y compris les numéros de bogie/moteur/essieu
        $colonnesRecherche = ['numero_locomotive', 'nature_anomalie', 'intervention_realisee', 'technicien_responsable'];
        for ($i = 1; $i <= 2; $i++) {
            $colonnesRecherche[] = "numero_bogie_entree_$i";
            $colonnesRecherche[] = "numero_bogie_sortie_$i";
        }
        for ($i = 1; $i <= 6; $i++) {
            $colonnesRecherche[] = "numero_moteur_entree_$i";
            $colonnesRecherche[] = "numero_moteur_sortie_$i";
            $colonnesRecherche[] = "numero_essieu_entree_$i";
            $colonnesRecherche[] = "numero_essieu_sortie_$i";
        }
        $sousConditions = [];
        $valeurRecherche = '%' . $get['recherche'] . '%';
        foreach ($colonnesRecherche as $index => $colonne) {
            $nomParam = "recherche_$index";
            $sousConditions[] = "$colonne LIKE :$nomParam";
            $params[$nomParam] = $valeurRecherche;
        }
        $conditions[] = '(' . implode(' OR ', $sousConditions) . ')';
    }

    $whereSQL = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';
    return [$whereSQL, $params];
}

/**
 * Convertit une ligne `interventions` brute (colonnes plates numero_bogie_entree_1,
 * numero_bogie_entree_2, numero_moteur_entree_1..6, etc.) en un tableau où ces
 * colonnes sont regroupées en listes (numero_bogie_entree, numero_moteur_entree, ...),
 * tronquées au nombre réel de moteurs/essieux (4 ou 6) de la locomotive.
 * Utilisé par l'API pour renvoyer une structure exploitable directement en JS.
 */
function convertirLigneEnTableaux(array $ligne): array
{
    $resultat = $ligne;
    $nb = nombreTotalMoteursEssieux($ligne['nombre_moteurs_bogie'] ?? null);

    $groupes = [
        'numero_bogie_entree'  => 2,
        'numero_bogie_sortie'  => 2,
        'numero_moteur_entree' => 6,
        'numero_moteur_sortie' => 6,
        'numero_essieu_entree' => 6,
        'numero_essieu_sortie' => 6,
    ];

    foreach ($groupes as $prefixe => $maxColonnes) {
        $valeurs = [];
        for ($i = 1; $i <= $maxColonnes; $i++) {
            $cle = "{$prefixe}_$i";
            $valeurs[] = $ligne[$cle] ?? null;
            unset($resultat[$cle]);
        }
        // Les groupes moteur/essieu sont tronqués au nombre réel (4 ou 6) ; les bogies restent à 2.
        if ($maxColonnes === 6) {
            $valeurs = array_slice($valeurs, 0, $nb);
        }
        $resultat[$prefixe] = $valeurs;
    }

    return $resultat;
}

// ----------------------------------------------------------------------------
// Sécurité
// ----------------------------------------------------------------------------

/** Génère (ou réutilise) un jeton CSRF pour la session en cours */
function jetonCSRF(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Vérifie la validité d'un jeton CSRF transmis par le client */
function verifierCSRF(?string $jetonRecu): bool
{
    return !empty($jetonRecu) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $jetonRecu);
}

/** Échappe une valeur pour affichage HTML sûr */
function e(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

/** Envoie une réponse JSON standardisée et termine le script */
function reponseJSON(bool $succes, $donnees = null, ?string $message = null, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $succes,
        'message' => $message,
        'data'    => $donnees,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Valide qu'une valeur appartient bien à une liste autorisée (protection contre valeurs forgées) */
function estValeurAutorisee(string $valeur, array $listeAutorisee): bool
{
    return in_array($valeur, $listeAutorisee, true);
}
