<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }
$id_agri = $_SESSION['agriculteur_id'];
$conn    = getConnexion();
$message = '';

// Suppression
if (isset($_GET['supprimer'])) {
    $id_offre = (int)$_GET['supprimer'];
    $stmt = $conn->prepare("SELECT o.id_offre, (SELECT COUNT(*) FROM candidature c WHERE c.id_offre=o.id_offre) as nb FROM offre o WHERE o.id_offre=? AND o.id_agriculteur=?");
    $stmt->bind_param("ii", $id_offre, $id_agri);
    $stmt->execute();
    $offre = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($offre && $offre['nb'] == 0) {
        $stmt = $conn->prepare("DELETE FROM offre WHERE id_offre=?");
        $stmt->bind_param("i", $id_offre);
        $stmt->execute();
        $stmt->close();
        $message = "ok:L'offre a été supprimée.";
    } else {
        $message = "err:Impossible de supprimer une offre avec des postulants.";
    }
}

// Clôture manuelle
if (isset($_GET['cloturer'])) {
    $id_offre = (int)$_GET['cloturer'];
    $stmt = $conn->prepare("UPDATE offre SET statut='cloturee' WHERE id_offre=? AND id_agriculteur=?");
    $stmt->bind_param("ii", $id_offre, $id_agri);
    $stmt->execute();
    $stmt->close();
    $message = "ok:L'offre a été clôturée manuellement.";
}

// Clôture automatique des offres expirées
$stmt = $conn->prepare("SELECT o.id_offre, o.nb_ouvriers_demandes, (SELECT COUNT(*) FROM candidature c WHERE c.id_offre=o.id_offre AND c.decision='acceptee') as nb_acc FROM offre o WHERE o.id_agriculteur=? AND o.statut='ouverte'");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$ouvertes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
foreach ($ouvertes as $ov) {
    if ($ov['nb_acc'] >= $ov['nb_ouvriers_demandes']) {
        $stmt = $conn->prepare("UPDATE offre SET statut='cloturee' WHERE id_offre=?");
        $stmt->bind_param("i", $ov['id_offre']);
        $stmt->execute();
        $stmt->close();
    }
}
// Clôturer les offres dont la date limite est dépassée
$stmt = $conn->prepare("UPDATE offre SET statut='cloturee' WHERE id_agriculteur=? AND statut='ouverte' AND date_limite_postul < CURDATE()");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("SELECT o.*, COUNT(c.id_candidature) as nb_post, SUM(CASE WHEN c.decision='acceptee' THEN 1 ELSE 0 END) as nb_acc FROM offre o LEFT JOIN candidature c ON c.id_offre=o.id_offre WHERE o.id_agriculteur=? GROUP BY o.id_offre ORDER BY o.date_publication DESC");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$offres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$page_titre = "Mes offres";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;flex-wrap:wrap;gap:1rem">
        <div>
            <a href="dashboard.php" style="font-size:0.85rem;color:var(--gris)">&larr; Dashboard</a>
            <h1 style="font-size:1.7rem;color:var(--creme);margin-top:0.3rem">Mes offres de récolte</h1>
        </div>
        <a href="ajouter_offre.php" class="btn btn-primary">+ Nouvelle offre</a>
    </div>

    <?php if ($message): ?>
        <?php $parts = explode(':', $message, 2); ?>
        <div class="alert alert-<?php echo $parts[0]==='ok'?'success':'danger'; ?>"><?php echo htmlspecialchars($parts[1]); ?></div>
    <?php endif; ?>

    <?php if (empty($offres)): ?>
        <div class="card" style="text-align:center;padding:3rem">
            <p style="color:var(--gris);margin-bottom:1rem">Aucune offre publiée.</p>
            <a href="ajouter_offre.php" class="btn btn-primary">Publier ma première offre</a>
        </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.2rem">
        <?php foreach ($offres as $o): ?>
        <?php
        $nb_acc  = (int)$o['nb_acc'];
        $nb_dem  = (int)$o['nb_ouvriers_demandes'];
        $nb_post = (int)$o['nb_post'];
        $pct     = $nb_dem > 0 ? min(100, round($nb_acc / $nb_dem * 100)) : 0;
        ?>
        <div class="offre-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem">
                <span class="fruit-tag"><?php echo htmlspecialchars($o['type_fruit']); ?></span>
                <span class="badge badge-<?php echo $o['statut']; ?>"><?php echo $o['statut']==='ouverte'?'Ouverte':'Clôturée'; ?></span>
            </div>
            <h3><?php echo htmlspecialchars($o['gouvernorat']); ?></h3>
            <p style="font-size:0.82rem;color:var(--gris);margin:0.2rem 0 0.5rem"><?php echo htmlspecialchars($o['adresse_recolte']); ?></p>
            <div class="meta">
                <span>&#x1F4C5; <?php echo date('d/m/Y',strtotime($o['date_debut'])); ?> &rarr; <?php echo date('d/m/Y',strtotime($o['date_fin'])); ?></span>
                <span>&#x23F0; Limite : <?php echo date('d/m/Y',strtotime($o['date_limite_postul'])); ?></span>
            </div>
            <div class="prix"><?php echo number_format($o['prix_journee'],2); ?> <span>DT / jour</span></div>

            <div style="margin:0.8rem 0">
                <div style="font-size:0.78rem;color:var(--gris);margin-bottom:0.3rem">
                    <?php echo $nb_post; ?> postulant(s) &middot; <?php echo $nb_acc; ?>/<?php echo $nb_dem; ?> accepté(s)
                </div>
                <div class="progress-bar">
                    <div class="fill" style="width:<?php echo $pct; ?>%"></div>
                </div>
            </div>

            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.8rem">
                <a href="postulants.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-secondary">Postulants (<?php echo $nb_post; ?>)</a>
                <?php if ($o['statut']==='cloturee'): ?>
                    <a href="evaluer.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-terre">Évaluer</a>
                <?php else: ?>
                    <?php if ($nb_post == 0): ?>
                        <a href="modifier_offre.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-primary">Modifier</a>
                    <?php endif; ?>
                    <a href="?cloturer=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Voulez-vous vraiment clôturer cette offre ?')">Clôturer</a>
                <?php endif; ?>
                <?php if ($nb_post == 0): ?>
                    <a href="?supprimer=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette offre ?')">Supprimer</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once '../includes/footer.php'; ?>
