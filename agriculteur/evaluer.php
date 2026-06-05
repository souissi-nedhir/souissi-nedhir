<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }
$id_agri  = $_SESSION['agriculteur_id'];
$id_offre = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$conn     = getConnexion();

$stmt = $conn->prepare("SELECT * FROM offre WHERE id_offre=? AND id_agriculteur=? AND statut='cloturee'");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$offre) { $conn->close(); header('Location: mes_offres.php'); exit; }

$message = '';
$erreurs = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes        = isset($_POST['note'])        ? $_POST['note']        : array();
    $commentaires = isset($_POST['commentaire']) ? $_POST['commentaire'] : array();
    $remunerations= isset($_POST['remuneration'])? $_POST['remuneration']: array();
    $nb_ok = 0;
    foreach ($notes as $id_ouv => $note_val) {
        $id_ouv    = (int)$id_ouv;
        $note_val  = (int)$note_val;
        $comment   = trim(isset($commentaires[$id_ouv]) ? $commentaires[$id_ouv] : '');
        $remun     = (float)(isset($remunerations[$id_ouv]) ? $remunerations[$id_ouv] : 0);
        if ($note_val < 0 || $note_val > 10) { $erreurs[] = "Note invalide pour l'ouvrier #$id_ouv."; continue; }
        $stmt = $conn->prepare("INSERT INTO evaluation (id_offre,id_ouvrier,note,commentaire,remuneration) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE note=VALUES(note),commentaire=VALUES(commentaire),remuneration=VALUES(remuneration)");
        $stmt->bind_param("iiisd", $id_offre, $id_ouv, $note_val, $comment, $remun);
        $stmt->execute();
        $stmt->close();
        $nb_ok++;
    }
    if (empty($erreurs)) $message = "ok:$nb_ok évaluation(s) enregistrée(s).";
}

$stmt = $conn->prepare("SELECT c.id_ouvrier,c.decision,o.nom,o.prenom,o.photo,e.note,e.commentaire,e.remuneration FROM candidature c JOIN ouvrier o ON o.id_ouvrier=c.id_ouvrier LEFT JOIN evaluation e ON e.id_offre=c.id_offre AND e.id_ouvrier=c.id_ouvrier WHERE c.id_offre=? AND c.decision='acceptee' ORDER BY o.nom ASC");
$stmt->bind_param("i", $id_offre);
$stmt->execute();
$ouvriers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$nb_jours = max(1, round((strtotime($offre['date_fin']) - strtotime($offre['date_debut'])) / 86400) + 1);
$remun_sugg = $nb_jours * $offre['prix_journee'];

$page_titre = "Évaluer les ouvriers";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
<div style="max-width:760px;margin:0 auto">
    <div style="margin-bottom:1.5rem">
        <a href="mes_offres.php" style="font-size:0.85rem;color:var(--gris)">&larr; Mes offres</a>
        <h1 style="font-size:1.5rem;color:var(--creme);margin-top:0.3rem">
            Évaluer — <?php echo htmlspecialchars($offre['type_fruit']); ?> à <?php echo htmlspecialchars($offre['gouvernorat']); ?>
        </h1>
        <p style="color:var(--gris);font-size:0.88rem">
            <?php echo date('d/m/Y',strtotime($offre['date_debut'])); ?> &rarr;
            <?php echo date('d/m/Y',strtotime($offre['date_fin'])); ?>
            (<?php echo $nb_jours; ?> jours &middot; <?php echo number_format($offre['prix_journee'],2); ?> DT/jour)
        </p>
    </div>

    <?php if ($message): ?>
        <?php $parts=explode(':',$message,2); ?>
        <div class="alert alert-<?php echo $parts[0]==='ok'?'success':'danger'; ?>"><?php echo htmlspecialchars($parts[1]); ?></div>
    <?php endif; ?>
    <?php foreach($erreurs as $err): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div>
    <?php endforeach; ?>

    <div class="alert alert-info" style="margin-bottom:1.5rem">
        Rémunération suggérée : <strong><?php echo number_format($remun_sugg,2); ?> DT</strong>
        (<?php echo $nb_jours; ?> jours &times; <?php echo number_format($offre['prix_journee'],2); ?> DT)
    </div>

    <form method="POST">
    <?php foreach ($ouvriers as $ouv): ?>
    <div class="card" style="margin-bottom:1rem;padding:1.3rem">
        <div style="display:flex;align-items:center;gap:0.9rem;margin-bottom:1rem">
            <?php if (!empty($ouv['photo']) && file_exists('../'.$ouv['photo'])): ?>
                <img src="../<?php echo htmlspecialchars($ouv['photo']); ?>" class="photo-profil-sm" alt="">
            <?php else: ?>
                <div style="width:38px;height:38px;border-radius:50%;background:var(--noir-bord);display:flex;align-items:center;justify-content:center;flex-shrink:0">&#x1F464;</div>
            <?php endif; ?>
            <strong style="color:var(--creme)"><?php echo htmlspecialchars($ouv['prenom'].' '.$ouv['nom']); ?></strong>
            <span class="badge badge-<?php echo $ouv['decision']; ?>" style="margin-left:auto">
                <?php if ($ouv['decision']==='acceptee') echo 'Accepté'; elseif ($ouv['decision']==='refusee') echo 'Refusé'; else echo 'En attente'; ?>
            </span>
            <?php if ($ouv['note'] !== null): ?>
                <span style="font-size:0.78rem;color:var(--vert-ok)">&#x2713; Évalué</span>
            <?php endif; ?>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Note (0 à 10) *</label>
                <input type="number" name="note[<?php echo $ouv['id_ouvrier']; ?>]" class="form-control"
                       min="0" max="10" value="<?php echo $ouv['note'] !== null ? $ouv['note'] : ''; ?>" placeholder="Ex: 8">
            </div>
            <div class="form-group">
                <label>Rémunération (DT)</label>
                <input type="number" name="remuneration[<?php echo $ouv['id_ouvrier']; ?>]" class="form-control"
                       min="0" step="0.5" value="<?php echo $ouv['remuneration'] !== null ? $ouv['remuneration'] : number_format($remun_sugg,2,'.',''); ?>">
            </div>
        </div>
        <div class="form-group" style="margin-bottom:0">
            <label>Commentaire</label>
            <textarea name="commentaire[<?php echo $ouv['id_ouvrier']; ?>]" class="form-control" rows="2" style="resize:vertical"
                      placeholder="Ex: Très bon travail, ponctuel et sérieux."><?php echo htmlspecialchars($ouv['commentaire'] !== null ? $ouv['commentaire'] : ''); ?></textarea>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!empty($ouvriers)): ?>
        <div style="display:flex;gap:0.8rem;margin-top:0.5rem">
            <button type="submit" class="btn btn-primary">Enregistrer les évaluations</button>
            <a href="mes_offres.php" class="btn btn-secondary">Annuler</a>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Aucun ouvrier à évaluer.</div>
    <?php endif; ?>
    </form>
</div>
</div>
<?php require_once '../includes/footer.php'; ?>
