<?php
/**
 * API utilisateurs.php - CRUD des comptes utilisateurs
 * Accès strictement réservé au rôle Administrateur.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

exigerRole(['Administrateur']);
$pdo = getConnexionDB();
$methode = $_SERVER['REQUEST_METHOD'];

switch ($methode) {
    case 'GET':
        $stmt = $pdo->query('SELECT id_utilisateur, nom_complet, identifiant, role, atelier, actif, derniere_connexion FROM utilisateurs ORDER BY nom_complet');
        reponseJSON(true, $stmt->fetchAll());
        break;

    case 'POST':
        $d = recupererCorpsJSON();
        if (!verifierCSRF($d['csrf_token'] ?? null)) {
            reponseJSON(false, null, 'Jeton de sécurité invalide.', 419);
        }
        $erreurs = validerUtilisateur($d, true);
        if ($erreurs) reponseJSON(false, ['erreurs' => $erreurs], 'Formulaire invalide.', 422);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = :identifiant');
        $stmt->execute(['identifiant' => $d['identifiant']]);
        if ($stmt->fetchColumn() > 0) {
            reponseJSON(false, ['erreurs' => ['identifiant' => 'Cet identifiant est déjà utilisé.']], 'Identifiant déjà utilisé.', 422);
        }

        $hash = password_hash($d['mot_de_passe'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO utilisateurs (nom_complet, identifiant, mot_de_passe, role, atelier) VALUES (:nom, :id_login, :pass, :role, :atelier)');
        $stmt->execute([
            'nom' => trim($d['nom_complet']),
            'id_login' => trim($d['identifiant']),
            'pass' => $hash,
            'role' => $d['role'],
            'atelier' => $d['atelier'] ?? null,
        ]);
        journaliser($_SESSION['id_utilisateur'], 'CREATION_UTILISATEUR', 'Compte créé : ' . $d['identifiant']);
        reponseJSON(true, ['id' => $pdo->lastInsertId()], 'Utilisateur créé avec succès.');
        break;

    case 'PUT':
        $d = recupererCorpsJSON();
        if (!verifierCSRF($d['csrf_token'] ?? null)) {
            reponseJSON(false, null, 'Jeton de sécurité invalide.', 419);
        }
        $id = (int)($d['id_utilisateur'] ?? 0);
        if ($id <= 0) reponseJSON(false, null, 'Identifiant invalide.', 400);

        $erreurs = validerUtilisateur($d, false);
        if ($erreurs) reponseJSON(false, ['erreurs' => $erreurs], 'Formulaire invalide.', 422);

        if (!empty($d['mot_de_passe'])) {
            $hash = password_hash($d['mot_de_passe'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom_complet=:nom, role=:role, atelier=:atelier, actif=:actif, mot_de_passe=:pass WHERE id_utilisateur=:id');
            $stmt->execute(['nom' => trim($d['nom_complet']), 'role' => $d['role'], 'atelier' => $d['atelier'] ?? null, 'actif' => !empty($d['actif']) ? 1 : 0, 'pass' => $hash, 'id' => $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom_complet=:nom, role=:role, atelier=:atelier, actif=:actif WHERE id_utilisateur=:id');
            $stmt->execute(['nom' => trim($d['nom_complet']), 'role' => $d['role'], 'atelier' => $d['atelier'] ?? null, 'actif' => !empty($d['actif']) ? 1 : 0, 'id' => $id]);
        }

        journaliser($_SESSION['id_utilisateur'], 'MODIFICATION_UTILISATEUR', "Compte #$id modifié");
        reponseJSON(true, null, 'Utilisateur mis à jour avec succès.');
        break;

    case 'DELETE':
        $d = recupererCorpsJSON();
        if (!verifierCSRF($d['csrf_token'] ?? null)) {
            reponseJSON(false, null, 'Jeton de sécurité invalide.', 419);
        }
        $id = (int)($d['id_utilisateur'] ?? 0);
        if ($id === (int)$_SESSION['id_utilisateur']) {
            reponseJSON(false, null, 'Vous ne pouvez pas supprimer votre propre compte.', 400);
        }
        $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $id]);
        journaliser($_SESSION['id_utilisateur'], 'SUPPRESSION_UTILISATEUR', "Compte #$id supprimé");
        reponseJSON(true, null, 'Utilisateur supprimé avec succès.');
        break;

    default:
        reponseJSON(false, null, 'Méthode non supportée.', 405);
}

function recupererCorpsJSON(): array
{
    $donnees = json_decode(file_get_contents('php://input'), true);
    return is_array($donnees) ? $donnees : [];
}

function validerUtilisateur(array $d, bool $creation): array
{
    $erreurs = [];
    if (empty($d['nom_complet'])) $erreurs['nom_complet'] = 'Le nom complet est obligatoire.';
    if ($creation && empty($d['identifiant'])) $erreurs['identifiant'] = "L'identifiant est obligatoire.";
    if ($creation && (empty($d['mot_de_passe']) || strlen($d['mot_de_passe']) < 6)) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if (!$creation && !empty($d['mot_de_passe']) && strlen($d['mot_de_passe']) < 6) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if (empty($d['role']) || !estValeurAutorisee($d['role'], listeRoles())) {
        $erreurs['role'] = 'Rôle invalide.';
    }
    return $erreurs;
}
