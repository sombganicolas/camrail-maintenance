<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['id_utilisateur'])) {
    journaliser($_SESSION['id_utilisateur'], 'DECONNEXION', 'Déconnexion');
}

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
