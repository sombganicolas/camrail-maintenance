<?php
// $titrePage doit être défini par la page appelante avant l'inclusion
$titrePage = $titrePage ?? 'CAMRAIL Maintenance';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titrePage) ?> — CAMRAIL Maintenance Bogies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<div class="app-main">
    <header class="topbar">
        <button class="btn-icon" id="btnMenuMobile" aria-label="Ouvrir le menu">☰</button>
        <h1 class="topbar-title"><?= e($titrePage) ?></h1>
        <div class="topbar-user">
            <div class="user-badge">
                <span class="user-role role-<?= e(str_replace(' ', '', $_SESSION['role'] ?? '')) ?>"><?= e($_SESSION['role'] ?? '') ?></span>
                <span class="user-name"><?= e($_SESSION['nom_complet'] ?? '') ?></span>
            </div>
            <a href="logout.php" class="btn-deconnexion" title="Se déconnecter">⏻</a>
        </div>
    </header>
    <main class="app-content">
