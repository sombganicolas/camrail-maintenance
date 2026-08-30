<?php
require_once __DIR__ . '/includes/auth.php';

if (estConnecte()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — CAMRAIL Maintenance Bogies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="page-connexion">
    <div class="carte-connexion">
        <div class="connexion-brand">
            <div class="brand-mark"><img src="logo\Image1.png" alt="logo"></div>
            <h2>CAMRAIL</h2>
            <p>Système de gestion de maintenance des bogies</p>
        </div>

        <div class="alerte alerte-erreur" id="alerteErreur"></div>

        <form id="formConnexion" autocomplete="on">
            <div class="champ" style="margin-bottom:16px;">
                <label for="identifiant">Identifiant</label>
                <input type="text" id="identifiant" name="identifiant" required autofocus placeholder="ex : chef.section">
            </div>
            <div class="champ" style="margin-bottom:22px;">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primaire" style="width:100%;" id="btnConnexion">
                Se connecter
            </button>
        </form>

        <div class="comptes-demo">
            <strong>Comptes de démonstration</strong> (mot de passe : camrail2026)<br>
            admin — Administrateur<br>
            chef.atelier — Chef d'atelier<br>
            technicien1 — Technicien
        </div>
    </div>
</div>
<script src="assets/js/login.js"></script>
</body>
</html>
