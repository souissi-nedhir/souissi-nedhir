<?php
session_start();
$base = '.';
$page_titre = "Centre d'aide";
require_once 'includes/header.php';
?>
<div class="container page-wrapper">
    <h1 style="color:var(--creme); margin-bottom: 2rem;">Centre d'aide - Foire Aux Questions (FAQ)</h1>
    
    <div class="card" style="margin-bottom: 1.5rem;">
        <h2 style="color:var(--vert-moyen); border-bottom: 1px solid var(--gris); padding-bottom: 0.5rem; margin-bottom: 1rem;">Pour les Agriculteurs</h2>
        <h4 style="color:var(--creme);">Comment publier une offre ?</h4>
        <p style="color:var(--gris); margin-bottom: 1rem;">Connectez-vous à votre compte agriculteur, allez sur votre "Dashboard" et cliquez sur le bouton "Nouvelle offre". Remplissez les détails (fruit, dates, prix, etc.) et validez.</p>

        <h4 style="color:var(--creme);">Puis-je modifier une offre ?</h4>
        <p style="color:var(--gris); margin-bottom: 1rem;">Oui, rendez-vous dans la rubrique "Mes offres", et cliquez sur le bouton "Modifier" à côté de l'offre concernée pour changer la date, le prix ou le nombre d'ouvriers.</p>

        <h4 style="color:var(--creme);">Comment accepter un ouvrier ?</h4>
        <p style="color:var(--gris); margin-bottom: 1rem;">Dans "Mes offres", cliquez sur "Postulants". Vous verrez la liste des ouvriers intéressés. Vous pouvez voir leur profil et décider de les accepter ou de les refuser.</p>
    </div>

    <div class="card">
        <h2 style="color:var(--terre); border-bottom: 1px solid var(--gris); padding-bottom: 0.5rem; margin-bottom: 1rem;">Pour les Ouvriers</h2>
        <h4 style="color:var(--creme);">Comment trouver du travail ?</h4>
        <p style="color:var(--gris); margin-bottom: 1rem;">Une fois connecté(e), cliquez sur "Toutes les offres" dans le menu. Vous verrez la liste des offres disponibles. Cliquez sur "Postuler" pour envoyer votre candidature.</p>

        <h4 style="color:var(--creme);">Comment savoir si je suis accepté(e) ?</h4>
        <p style="color:var(--gris); margin-bottom: 1rem;">Allez dans "Mes candidatures". Vous pourrez y suivre l'état de vos demandes : "En attente", "Acceptée" ou "Refusée".</p>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
