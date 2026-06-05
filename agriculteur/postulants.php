<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }
$id_agri  = $_SESSION['agriculteur_id'];
$id_offre = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$conn     = getConnexion();

$stmt = $conn->prepare("SELECT * FROM offre WHERE id_offre=? AND id_agriculteur=?");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$offre) { $conn->close(); header('Location: mes_offres.php'); exit; }

$message = '';

if (isset($_GET['action']) && isset($_GET['candidat'])) {
    $action    = $_GET['action'];
    $id_cand   = (int)$_GET['candidat'];
    if ($action === 'accepter') {
        $st = $conn->prepare("SELECT COUNT(*) FROM candidature WHERE id_offre=? AND decision='acceptee'");
        $st->bind_param("i", $id_offre);
        $st->execute();
        $nb_acc = (int)$st->get_result()->fetch_row()[0];
        $st->close();
        if ($nb_acc >= (int)$offre['nb_ouvriers_demandes']) {
            $message = "err:Le quota est déjà atteint.";
            $st2 = $conn->prepare("UPDATE offre SET statut='cloturee' WHERE id_offre=?");
            $st2->bind_param("i", $id_offre);
            $st2->execute();
            $st2->close();
        } else {
            $st2 = $conn->prepare("UPDATE candidature SET decision='acceptee' WHERE id_offre=? AND id_ouvrier=?");
            $st2->bind_param("ii", $id_offre, $id_cand);
            $st2->execute();
            $st2->close();
            $st3 = $conn->prepare("SELECT COUNT(*) FROM candidature WHERE id_offre=? AND decision='acceptee'");
            $st3->bind_param("i", $id_offre);
            $st3->execute();
            $nouveau = (int)$st3->get_result()->fetch_row()[0];
            $st3->close();
            if ($nouveau >= (int)$offre['nb_ouvriers_demandes']) {
                $st4 = $conn->prepare("UPDATE offre SET statut='cloturee' WHERE id_offre=?");
                $st4->bind_param("i", $id_offre);
                $st4->execute();
                $st4->close();
                $message = "ok:Candidature acceptée. Quota atteint — offre clôturée automatiquement.";
            } else {
                $message = "ok:Candidature acceptée.";
            }
        }
        $stmt = $conn->prepare("SELECT * FROM offre WHERE id_offre=? AND id_agriculteur=?");
        $stmt->bind_param("ii", $id_offre, $id_agri);
        $stmt->execute();
        $offre = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } elseif ($action === 'refuser') {
        $st2 = $conn->prepare("UPDATE candidature SET decision='refusee' WHERE id_offre=? AND id_ouvrier=?");
        $st2->bind_param("ii", $id_offre, $id_cand);
        $st2->execute();
        $st2->close();
        $message = "ok:Candidature refusée.";
        // Recharger l'offre pour avoir le statut à jour
        $stmt = $conn->prepare("SELECT * FROM offre WHERE id_offre=? AND id_agriculteur=?");
        $stmt->bind_param("ii", $id_offre, $id_agri);
        $stmt->execute();
        $offre = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT c.*, o.nom, o.prenom, o.photo, o.description, ROUND(AVG(e.note),1) as moy, GROUP_CONCAT(e.commentaire SEPARATOR ' | ') as commentaires FROM candidature c JOIN ouvrier o ON o.id_ouvrier=c.id_ouvrier LEFT JOIN evaluation e ON e.id_ouvrier=o.id_ouvrier WHERE c.id_offre=? GROUP BY c.id_candidature ORDER BY c.date_postulation ASC");
$stmt->bind_param("i", $id_offre);
$stmt->execute();
$postulants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$nb_acceptes = 0;
foreach ($postulants as $p) { if ($p['decision']==='acceptee') $nb_acceptes++; }

$page_titre = "Postulants";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <div style="margin-bottom:1.5rem">
        <a href="mes_offres.php" style="font-size:0.85rem;color:var(--gris)">&larr; Mes offres</a>
        <h1 style="font-size:1.5rem;color:var(--creme);margin-top:0.3rem">
            Postulants — <?php echo htmlspecialchars($offre['type_fruit']); ?> à <?php echo htmlspecialchars($offre['gouvernorat']); ?>
        </h1>
        <p style="color:var(--gris);font-size:0.88rem">
            <?php echo date('d/m/Y',strtotime($offre['date_debut'])); ?> &rarr; <?php echo date('d/m/Y',strtotime($offre['date_fin'])); ?>
            &middot; <?php echo number_format($offre['prix_journee'],2); ?> DT/jour
            &middot; <?php echo $nb_acceptes; ?>/<?php echo $offre['nb_ouvriers_demandes']; ?> acceptés
            &middot; <span class="badge badge-<?php echo $offre['statut']; ?>"><?php echo $offre['statut']==='ouverte'?'Ouverte':'Clôturée'; ?></span>
        </p>
    </div>

    <?php if ($message): ?>
        <?php $parts = explode(':', $message, 2); ?>
        <div class="alert alert-<?php echo $parts[0]==='ok'?'success':'danger'; ?>"><?php echo htmlspecialchars($parts[1]); ?></div>
    <?php endif; ?>

    <?php if (empty($postulants)): ?>
        <div class="card" style="text-align:center;padding:2.5rem">
            <p style="color:var(--gris)">Aucun postulant pour cette offre.</p>
        </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:1.2rem">
        <?php foreach ($postulants as $p): ?>
        <div class="card" style="padding:1.3rem">
            <div style="display:flex;align-items:center;gap:0.9rem;margin-bottom:0.9rem">
                <?php if (!empty($p['photo']) && file_exists('../' . $p['photo'])): ?>
                    <img src="../<?php echo htmlspecialchars($p['photo']); ?>" class="photo-profil" alt="Photo">
                <?php else: ?>
                    <div style="width:56px;height:56px;border-radius:50%;background:var(--noir-bord);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0">&#x1F464;</div>
                <?php endif; ?>
                <div style="flex:1;min-width:0">
                    <div style="font-weight:600;color:var(--creme)"><?php echo htmlspecialchars($p['prenom'].' '.$p['nom']); ?></div>
                    <?php if ($p['moy'] !== null): ?>
                        <div style="font-size:0.82rem;color:var(--gris)"><?php echo $p['moy']; ?>/10
                            <?php $e=round($p['moy']/2); echo str_repeat('&#9733;',$e).str_repeat('&#9734;',5-$e); ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size:0.78rem;color:var(--gris)">Pas encore noté</div>
                    <?php endif; ?>
                </div>
                <span class="badge badge-<?php echo $p['decision']; ?>">
                    <?php
                    if ($p['decision']==='en_cours')     echo 'En attente';
                    elseif ($p['decision']==='acceptee') echo 'Accepté';
                    else                                  echo 'Refusé';
                    ?>
                </span>
            </div>

            <?php if (!empty($p['description'])): ?>
                <p style="font-size:0.83rem;color:var(--gris);margin-bottom:0.7rem;line-height:1.5">
                    <?php echo htmlspecialchars(mb_substr($p['description'],0,110)); ?><?php echo mb_strlen($p['description'])>110?'…':''; ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($p['commentaires'])): ?>
                <div style="background:var(--olive-glow);border-left:2px solid var(--olive);padding:0.5rem 0.7rem;border-radius:0 6px 6px 0;font-size:0.78rem;color:var(--olive);margin-bottom:0.7rem">
                    <?php echo htmlspecialchars(mb_substr($p['commentaires'],0,90)); ?>…
                </div>
            <?php endif; ?>

            <div style="font-size:0.78rem;color:var(--gris);margin-bottom:0.7rem">
                Postulé le <?php echo date('d/m/Y',strtotime($p['date_postulation'])); ?>
            </div>

            <?php if ($p['decision']==='en_cours' && $offre['statut']==='ouverte'): ?>
            <div style="display:flex;gap:0.5rem">
                <a href="?id=<?php echo $id_offre; ?>&action=accepter&candidat=<?php echo $p['id_ouvrier']; ?>"
                   class="btn btn-sm btn-primary"
                   onclick="return confirm('Accepter <?php echo htmlspecialchars($p['prenom']); ?> ?')">&#x2713; Accepter</a>
                <a href="?id=<?php echo $id_offre; ?>&action=refuser&candidat=<?php echo $p['id_ouvrier']; ?>"
                   class="btn btn-sm btn-danger"
                   onclick="return confirm('Refuser <?php echo htmlspecialchars($p['prenom']); ?> ?')">&#x2717; Refuser</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once '../includes/footer.php'; ?>
