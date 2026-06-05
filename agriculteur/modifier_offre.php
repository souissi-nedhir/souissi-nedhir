<?php
require_once '../config.php';
$base = '..';

if (empty($_SESSION['agriculteur_id'])) { 
    header('Location: ../connexion.php'); 
    exit; 
}

$id_agri = $_SESSION['agriculteur_id'];
$id_offre = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$conn = getConnexion();

// Fetch the existing offer data
$stmt = $conn->prepare("SELECT o.*, (SELECT COUNT(*) FROM candidature c WHERE c.id_offre = o.id_offre) as nb_post FROM offre o WHERE o.id_offre=? AND o.id_agriculteur=?");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$offre) {
    die("Offre introuvable ou vous n'avez pas la permission de la modifier.");
}
if ($offre['nb_post'] > 0) {
    die("Action refusée : Impossible de modifier une offre lorsqu'il y a déjà des postulants.");
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date_debut = trim($_POST['date_debut']);
    $date_fin = trim($_POST['date_fin']);
    $date_limite = trim($_POST['date_limite_postul']);
    $prix = floatval($_POST['prix_journee']);
    $nb_ouvriers = intval($_POST['nb_ouvriers_demandes']);

    if(empty($date_debut) || empty($date_fin) || empty($date_limite) || $prix <= 0 || $nb_ouvriers <= 0) {
        $message = "Veuillez remplir correctement tous les champs requis.";
    } else {
        $stmt = $conn->prepare("UPDATE offre SET date_debut=?, date_fin=?, date_limite_postul=?, prix_journee=?, nb_ouvriers_demandes=? WHERE id_offre=? AND id_agriculteur=?");
        $stmt->bind_param("sssdiis", $date_debut, $date_fin, $date_limite, $prix, $nb_ouvriers, $id_offre, $id_agri);
        if($stmt->execute()) {
            $message = "ok:Les modifications ont été sauvegardées avec succès.";
            // Update the array so the form shows new valid data
            $offre['date_debut'] = $date_debut;
            $offre['date_fin'] = $date_fin;
            $offre['date_limite_postul'] = $date_limite;
            $offre['prix_journee'] = $prix;
            $offre['nb_ouvriers_demandes'] = $nb_ouvriers;
        } else {
            $message = "Une erreur est survenue lors de la modification.";
        }
        $stmt->close();
    }
}
$conn->close();

$page_titre = "Modifier l'offre";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <a href="mes_offres.php" style="font-size:0.85rem;color:var(--gris);display:inline-block;margin-bottom:1rem;">&larr; Retour à mes offres</a>
    <div class="card form-container">
        <h2>Modifier l'offre: <?php echo htmlspecialchars($offre['type_fruit']); ?></h2>
        
        <?php if ($message): ?>
            <?php 
            $parts = explode(':', $message, 2); 
            $is_ok = $parts[0] === 'ok';
            $msg_text = $is_ok ? $parts[1] : $message;
            ?>
            <div class="alert alert-<?php echo $is_ok ? 'success' : 'danger'; ?>">
                <?php echo htmlspecialchars($msg_text); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label>Date de début</label>
                <input type="date" name="date_debut" class="form-control" value="<?php echo htmlspecialchars($offre['date_debut']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Date de fin</label>
                <input type="date" name="date_fin" class="form-control" value="<?php echo htmlspecialchars($offre['date_fin']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Date limite de postulation</label>
                <input type="date" name="date_limite_postul" class="form-control" value="<?php echo htmlspecialchars($offre['date_limite_postul']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Prix par jour (DT)</label>
                <input type="number" step="0.5" name="prix_journee" class="form-control" value="<?php echo htmlspecialchars($offre['prix_journee']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Nombre d'ouvriers demandés</label>
                <input type="number" name="nb_ouvriers_demandes" class="form-control" value="<?php echo htmlspecialchars($offre['nb_ouvriers_demandes']); ?>" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:1rem;">Enregistrer les modifications</button>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
