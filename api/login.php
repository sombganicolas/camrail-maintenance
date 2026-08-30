<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reponseJSON(false, null, 'Méthode non supportée.', 405);
}

$brut = file_get_contents('php://input');
$donnees = json_decode($brut, true) ?: [];

$identifiant = trim($donnees['identifiant'] ?? '');
$motDePasse  = $donnees['mot_de_passe'] ?? '';

if ($identifiant === '' || $motDePasse === '') {
    reponseJSON(false, null, 'Veuillez renseigner votre identifiant et votre mot de passe.', 422);
}

$pdo = getConnexionDB();
$stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE identifiant = :identifiant AND actif = 1');
$stmt->execute(['identifiant' => $identifiant]);
$utilisateur = $stmt->fetch();

// Anti-timing-attack : toujours faire un password_verify même si l'utilisateur n'existe pas
$hashReference = $utilisateur['mot_de_passe'] ?? '$2y$10$invalidhashinvalidhashinvalidhashinvalidhashinvalidha';
$motDePasseValide = password_verify($motDePasse, $hashReference);

if (!$utilisateur || !$motDePasseValide) {
    journaliser(null, 'CONNEXION_ECHEC', "Tentative échouée pour l'identifiant : $identifiant");
    reponseJSON(false, null, 'Identifiant ou mot de passe incorrect.', 401);
}

// Connexion réussie : régénération de l'ID de session (protection fixation de session)
session_regenerate_id(true);
$_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
$_SESSION['nom_complet']    = $utilisateur['nom_complet'];
$_SESSION['role']           = $utilisateur['role'];
$_SESSION['atelier']        = $utilisateur['atelier'];

$maj = $pdo->prepare('UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id_utilisateur = :id');
$maj->execute(['id' => $utilisateur['id_utilisateur']]);

journaliser($utilisateur['id_utilisateur'], 'CONNEXION', 'Connexion réussie');

reponseJSON(true, [
    'nom_complet' => $utilisateur['nom_complet'],
    'role'        => $utilisateur['role'],
], 'Connexion réussie.');
