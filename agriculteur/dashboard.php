<?php
require_once '../config.php';
$base = '..';

if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }

$id_agri = $_SESSION['agriculteur_id'];
$conn    = getConnexion();

$stmt = $conn->prepare("SELECT * FROM agriculteur WHERE id_agriculteur=?");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$agri = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM offre WHERE id_agriculteur=?");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$nb_total = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM offre WHERE id_agriculteur=? AND statut='ouverte'");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$nb_ouvertes = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM candidature c JOIN offre o ON c.id_offre=o.id_offre WHERE o.id_agriculteur=? AND c.decision='en_cours'");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$nb_attente = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM candidature c JOIN offre o ON c.id_offre=o.id_offre WHERE o.id_agriculteur=? AND c.decision='acceptee'");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$nb_acceptes = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$stmt = $conn->prepare("SELECT o.*, (SELECT COUNT(*) FROM candidature c WHERE c.id_offre=o.id_offre) as nb_post FROM offre o WHERE o.id_agriculteur=? ORDER BY o.date_publication DESC LIMIT 5");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$offres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$page_titre = "Dashboard";
require_once '../includes/header.php';
?>

<div class="container page-wrapper">

    <div style="margin-bottom:2rem">
        <h1 style="font-size:1.7rem;color:var(--creme)">Bonjour, <?php echo htmlspecialchars($agri['prenom']); ?> &#x1F44B;</h1>
        <p style="color:var(--gris);margin-top:0.3rem">Voici un aperçu de votre activité</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="nombre"><?php echo $nb_total; ?></div>
            <div class="label">Offres publiées</div>
        </div>
        <div class="stat-card fonce">
            <div class="nombre"><?php echo $nb_ouvertes; ?></div>
            <div class="label">Offres ouvertes</div>
        </div>
        <div class="stat-card terre">
            <div class="nombre"><?php echo $nb_attente; ?></div>
            <div class="label">En attente</div>
        </div>
        <div class="stat-card">
            <div class="nombre"><?php echo $nb_acceptes; ?></div>
            <div class="label">Ouvriers acceptés</div>
        </div>
    </div>

    <div style="display:flex;gap:0.8rem;margin-bottom:2rem;flex-wrap:wrap">
        <a href="ajouter_offre.php" class="btn btn-primary">+ Nouvelle offre</a>
        <a href="mes_offres.php" class="btn btn-secondary">Toutes mes offres</a>
        <a href="profil.php" class="btn btn-secondary">Mon profil</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Dernières offres</h2>
            <p>Les 5 plus récentes</p>
        </div>

        <?php if (empty($offres)): ?>
            <div class="alert alert-info">
                Aucune offre publiée. <a href="ajouter_offre.php">Publier ma première offre</a>
            </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr>
                    <th>Fruit</th><th>Gouvernorat</th><th>Dates</th>
                    <th>Prix/jour</th><th>Postulants</th><th>Statut</th><th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($offres as $o): ?>
                <tr>
                    <td><?php echo htmlspecialchars($o['type_fruit']); ?></td>
                    <td><?php echo htmlspecialchars($o['gouvernorat']); ?></td>
                    <td style="font-size:0.82rem">
                        <?php echo date('d/m/Y', strtotime($o['date_debut'])); ?> &rarr;
                        <?php echo date('d/m/Y', strtotime($o['date_fin'])); ?>
                    </td>
                    <td style="color:var(--terre);font-weight:600"><?php echo number_format($o['prix_journee'],2); ?> DT</td>
                    <td><?php echo $o['nb_post']; ?>/<?php echo $o['nb_ouvriers_demandes']; ?></td>
                    <td>
                        <span class="badge badge-<?php echo $o['statut']; ?>">
                            <?php echo $o['statut'] === 'ouverte' ? 'Ouverte' : 'Clôturée'; ?>
                        </span>
                    </td>
                    <td>
                        <a href="postulants.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-secondary">Postulants</a>
                        <?php if ($o['statut'] === 'cloturee'): ?>
                            <a href="evaluer.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-sm btn-terre" style="margin-left:0.3rem">Évaluer</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="text-align:right;margin-top:1rem">
            <a href="mes_offres.php" class="btn btn-secondary btn-sm">Tout voir &rarr;</a>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
