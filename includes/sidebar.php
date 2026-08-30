<?php
$pageActuelle = basename($_SERVER['SCRIPT_NAME']);
$role = $_SESSION['role'] ?? '';

function lienActif(string $page, string $pageActuelle): string
{
    return $page === $pageActuelle ? 'active' : '';
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo"><img src="logo/Image1.png" width="100" height="40" alt="logo"></div>
        <div class="brand-text">
            <span class="brand-title">CAMRAIL</span>
            <span class="brand-subtitle">Maintenance Bogies</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-link <?= lienActif('dashboard.php', $pageActuelle) ?>">
            <span class="nav-icon">▣</span> Tableau de bord
        </a>
        <a href="saisie.php" class="nav-link <?= lienActif('saisie.php', $pageActuelle) ?>">
            <span class="nav-icon">✎</span> Nouvelle saisie
        </a>
        <a href="liste.php" class="nav-link <?= lienActif('liste.php', $pageActuelle) ?>">
            <span class="nav-icon">☰</span> Interventions
        </a>
        <a href="analyse.php" class="nav-link <?= lienActif('analyse.php', $pageActuelle) ?>">
            <span class="nav-icon">◈</span> Analyse historique
        </a>
        <?php if ($role === 'Administrateur'): ?>
        <a href="utilisateurs.php" class="nav-link <?= lienActif('utilisateurs.php', $pageActuelle) ?>">
            <span class="nav-icon">◉</span> Utilisateurs
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <p>Atelier mécanique<br>Direction de la maintenance</p>
    </div>
</aside>
