<?php
if (!isset($page_titre)) { $page_titre = "Uber-Cueillette"; }
if (!isset($base))       { $base = '.'; }

$acteur = null;
if (!empty($_SESSION['agriculteur_id'])) {
    $acteur = 'agriculteur';
} elseif (!empty($_SESSION['ouvrier_id'])) {
    $acteur = 'ouvrier';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_titre); ?> — Uber-Cueillette</title>
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="<?php echo $base; ?>/index.php" class="navbar-brand">
        Uber<span class="dot">·</span>Cueillette
    </a>
    <ul class="navbar-nav">
        <?php if ($acteur === 'agriculteur'): ?>
            <li><a href="<?php echo $base; ?>/agriculteur/dashboard.php">Dashboard</a></li>
            <li><a href="<?php echo $base; ?>/agriculteur/mes_offres.php">Mes offres</a></li>
            <li><a href="<?php echo $base; ?>/agriculteur/ajouter_offre.php">+ Offre</a></li>
            <li><a href="<?php echo $base; ?>/agriculteur/profil.php">Profil</a></li>
            <li><a href="<?php echo $base; ?>/deconnexion.php" class="btn-logout">Déconnexion</a></li>
        <?php elseif ($acteur === 'ouvrier'): ?>
            <li><a href="<?php echo $base; ?>/ouvrier/dashboard.php">Dashboard</a></li>
            <li><a href="<?php echo $base; ?>/ouvrier/offres.php">Offres</a></li>
            <li><a href="<?php echo $base; ?>/ouvrier/mes_candidatures.php">Candidatures</a></li>
            <li><a href="<?php echo $base; ?>/ouvrier/profil.php">Profil</a></li>
            <li><a href="<?php echo $base; ?>/deconnexion.php" class="btn-logout">Déconnexion</a></li>
        <?php else: ?>
            <li><a href="<?php echo $base; ?>/connexion.php">Connexion</a></li>
            <li><a href="<?php echo $base; ?>/inscription_agriculteur.php">Agriculteur</a></li>
            <li><a href="<?php echo $base; ?>/inscription_ouvrier.php">Ouvrier</a></li>
        <?php endif; ?>
    </ul>
</nav>
