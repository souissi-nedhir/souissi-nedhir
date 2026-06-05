<?php
require_once 'config.php';
$base = '.';

if (!empty($_SESSION['agriculteur_id'])) { header('Location: agriculteur/dashboard.php'); exit; }
if (!empty($_SESSION['ouvrier_id']))     { header('Location: ouvrier/dashboard.php'); exit; }

$conn           = getConnexion();
$nb_offres      = $conn->query("SELECT COUNT(*) FROM offre WHERE statut='ouverte'")->fetch_row()[0];
$nb_agriculteurs= $conn->query("SELECT COUNT(*) FROM agriculteur")->fetch_row()[0];
$nb_ouvriers    = $conn->query("SELECT COUNT(*) FROM ouvrier")->fetch_row()[0];
$conn->close();

$page_titre = "Accueil";
require_once 'includes/header.php';
?>

<section class="hero">
    <h1>La <em>récolte</em>,<br>organisée simplement</h1>
    <p>La plateforme qui connecte agriculteurs et ouvriers pour les saisons d'olives, agrumes et tomates en Tunisie.</p>
    <div class="hero-btns">
        <a href="inscription_agriculteur.php" class="btn btn-primary" style="padding:0.8rem 2rem;font-size:0.95rem">Je suis agriculteur</a>
        <a href="inscription_ouvrier.php" class="btn btn-secondary" style="padding:0.8rem 2rem;font-size:0.95rem">Je cherche du travail</a>
    </div>
</section>

<div class="container page-wrapper">

    <div class="stats-grid" style="margin-bottom:3rem">
        <div class="stat-card">
            <div class="nombre"><?php echo $nb_offres; ?></div>
            <div class="label">Offres ouvertes</div>
        </div>
        <div class="stat-card terre">
            <div class="nombre"><?php echo $nb_agriculteurs; ?></div>
            <div class="label">Agriculteurs</div>
        </div>
        <div class="stat-card fonce">
            <div class="nombre"><?php echo $nb_ouvriers; ?></div>
            <div class="label">Ouvriers inscrits</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:3rem">
        <div class="card">
            <div style="font-size:1.8rem;margin-bottom:0.8rem">&#x1F9D1;&#x200D;&#x1F33E;</div>
            <h3 style="font-size:1rem;color:var(--olive);margin-bottom:0.8rem;font-family:'Syne',sans-serif">Pour les agriculteurs</h3>
            <ol style="padding-left:1.1rem;color:var(--gris);font-size:0.88rem;line-height:2.2">
                <li>Créez votre compte gratuitement</li>
                <li>Publiez vos offres de récolte</li>
                <li>Consultez les profils des postulants</li>
                <li>Acceptez ou refusez les candidatures</li>
                <li>Évaluez les ouvriers après le chantier</li>
            </ol>
            <a href="inscription_agriculteur.php" class="btn btn-primary btn-sm" style="margin-top:1rem">Commencer</a>
        </div>
        <div class="card">
            <div style="font-size:1.8rem;margin-bottom:0.8rem">&#x1F477;</div>
            <h3 style="font-size:1rem;color:var(--terre);margin-bottom:0.8rem;font-family:'Syne',sans-serif">Pour les ouvriers</h3>
            <ol style="padding-left:1.1rem;color:var(--gris);font-size:0.88rem;line-height:2.2">
                <li>Inscrivez-vous avec votre photo</li>
                <li>Parcourez les offres disponibles</li>
                <li>Filtrez par fruit, région ou prix</li>
                <li>Postulez en un seul clic</li>
                <li>Suivez vos gains et évaluations</li>
            </ol>
            <a href="inscription_ouvrier.php" class="btn btn-terre btn-sm" style="margin-top:1rem">Commencer</a>
        </div>
    </div>

    <div style="text-align:center">
        <a href="connexion.php" class="btn btn-secondary" style="font-size:0.95rem;padding:0.75rem 2rem">
            Déjà inscrit ? Se connecter
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
