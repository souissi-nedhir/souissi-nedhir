<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['ouvrier_id'])) { header('Location: ../connexion.php'); exit; }
$id_ouv = $_SESSION['ouvrier_id'];
$conn   = getConnexion();

$stmt = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier=?");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$ouv = $stmt->get_result()->fetch_assoc();
$stmt->close();

$st = $conn->prepare("SELECT COUNT(*) FROM candidature WHERE id_ouvrier=?");
$st->bind_param("i", $id_ouv);
$st->execute();
$nb_cands = $st->get_result()->fetch_row()[0];
$st->close();

$st = $conn->prepare("SELECT COUNT(*) FROM candidature WHERE id_ouvrier=? AND decision='acceptee'");
$st->bind_param("i", $id_ouv);
$st->execute();
$nb_acc = $st->get_result()->fetch_row()[0];
$st->close();

$st = $conn->prepare("SELECT COALESCE(SUM(remuneration),0) FROM evaluation WHERE id_ouvrier=?");
$st->bind_param("i", $id_ouv);
$st->execute();
$gains = $st->get_result()->fetch_row()[0];
$st->close();

$st = $conn->prepare("SELECT ROUND(AVG(note),1) FROM evaluation WHERE id_ouvrier=?");
$st->bind_param("i", $id_ouv);
$st->execute();
$moy = $st->get_result()->fetch_row()[0];
$st->close();

$stmt = $conn->prepare("SELECT c.*,o.type_fruit,o.gouvernorat,o.date_debut,o.date_fin,o.prix_journee,o.statut as so FROM candidature c JOIN offre o ON o.id_offre=c.id_offre WHERE c.id_ouvrier=? ORDER BY c.date_postulation DESC LIMIT 5");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$derniers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$page_titre = "Dashboard";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <div style="margin-bottom:2rem">
        <h1 style="font-size:1.7rem;color:var(--creme)">Bonjour, <?php echo htmlspecialchars($ouv['prenom']); ?> &#x1F44B;</h1>
        <p style="color:var(--gris);margin-top:0.3rem">Voici un aperçu de votre activité</p>
    </div>
    <div class="stats-grid">
        <div class="stat-card"><div class="nombre"><?php echo $nb_cands; ?></div><div class="label">Candidatures</div></div>
        <div class="stat-card fonce"><div class="nombre"><?php echo $nb_acc; ?></div><div class="label">Acceptées</div></div>
        <div class="stat-card terre"><div class="nombre"><?php echo number_format($gains,0); ?> DT</div><div class="label">Gains totaux</div></div>
        <div class="stat-card"><div class="nombre"><?php echo $moy !== null ? $moy.'/10' : '—'; ?></div><div class="label">Moyenne notes</div></div>
    </div>
    <div style="display:flex;gap:0.8rem;margin-bottom:2rem;flex-wrap:wrap">
        <a href="offres.php" class="btn btn-primary">Voir les offres</a>
        <a href="mes_candidatures.php" class="btn btn-secondary">Mes candidatures</a>
        <a href="profil.php" class="btn btn-secondary">Mon profil</a>
    </div>
    <div class="card">
        <div class="card-header"><h2>Dernières candidatures</h2></div>
        <?php if (empty($derniers)): ?>
            <div class="alert alert-info">Aucune candidature. <a href="offres.php">Parcourir les offres</a></div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Fruit</th><th>Gouvernorat</th><th>Période</th><th>Prix/jour</th><th>Décision</th></tr></thead>
                <tbody>
                <?php foreach ($derniers as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['type_fruit']); ?></td>
                    <td><?php echo htmlspecialchars($c['gouvernorat']); ?></td>
                    <td style="font-size:0.82rem"><?php echo date('d/m/Y',strtotime($c['date_debut'])); ?> &rarr; <?php echo date('d/m/Y',strtotime($c['date_fin'])); ?></td>
                    <td style="color:var(--terre);font-weight:600"><?php echo number_format($c['prix_journee'],2); ?> DT</td>
                    <td>
                        <span class="badge badge-<?php echo $c['decision']; ?>">
                            <?php if ($c['decision']==='en_cours') echo 'En attente'; elseif ($c['decision']==='acceptee') echo 'Accepté'; else echo 'Refusé'; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="text-align:right;margin-top:1rem">
            <a href="mes_candidatures.php" class="btn btn-secondary btn-sm">Tout voir &rarr;</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
