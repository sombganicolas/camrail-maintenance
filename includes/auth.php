<?php
/**
 * Gestion des sessions et du contrôle d'accès par rôle
 * CAMRAIL - Gestion de maintenance des bogies
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/** Vérifie que l'utilisateur est connecté, sinon redirige vers la connexion. */
function exigerConnexion(): void
{
    if (empty($_SESSION['id_utilisateur'])) {
        header('Location: ' . chemin_base() . '/index.php');
        exit;
    }
}

/**
 * Vérifie que l'utilisateur connecté possède l'un des rôles autorisés.
 * @param string[] $rolesAutorises
 */
function exigerRole(array $rolesAutorises): void
{
    exigerConnexion();
    if (!in_array($_SESSION['role'], $rolesAutorises, true)) {
        http_response_code(403);
        die('Accès refusé : votre rôle (' . htmlspecialchars($_SESSION['role']) . ") ne permet pas d'accéder à cette page.");
    }
}

/** Retourne true si l'utilisateur est connecté */
function estConnecte(): bool
{
    return !empty($_SESSION['id_utilisateur']);
}

/** Calcule le chemin de base de l'application (utile si le dossier n'est pas à la racine du serveur web) */
function chemin_base(): string
{
    // Racine de l'application = dossier contenant index.php (un niveau au-dessus de /includes ou /api)
    return '';
}

/** Enregistre une action dans le journal d'activité */
function journaliser(?int $idUtilisateur, string $action, ?string $detail = null): void
{
    try {
        $pdo = getConnexionDB();
        $stmt = $pdo->prepare(
            'INSERT INTO journal_activite (id_utilisateur, action, detail) VALUES (:id, :action, :detail)'
        );
        $stmt->execute(['id' => $idUtilisateur, 'action' => $action, 'detail' => $detail]);
    } catch (Exception $e) {
        // La journalisation ne doit jamais bloquer l'application
    }
}
