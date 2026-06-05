<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['ouvrier_id'])) { header('Location: ../connexion.php'); exit; }
$id_ouv  = $_SESSION['ouvrier_id'];
$conn    = getConnexion();
$message = '';

if (isset($_GET['postuler'])) {
    $id_offre = (int)$_GET['postuler'];
    $stmt = $conn->prepare("SELECT id_offre FROM offre WHERE id_offre=? AND statut='ouverte' AND date_limite_postul >= CURDATE()");
    $stmt->bind_param("i", $id_offre);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res->fetch_assoc()) {
        $message = "err:Cette offre n'est plus disponible.";
    } else {
        $stmt2 = $conn->prepare("SELECT id_candidature FROM candidature WHERE id_offre=? AND id_ouvrier=?");
        $stmt2->bind_param("ii", $id_offre, $id_ouv);
        $stmt2->execute();
        if ($stmt2->get_result()->fetch_assoc()) {
            $message = "info:Vous avez déjà postulé à cette offre.";
        } else {
            $stmt3 = $conn->prepare("INSERT INTO candidature (id_offre,id_ouvrier) VALUES (?,?)");
            $stmt3->bind_param("ii", $id_offre, $id_ouv);
            $stmt3->execute();
            $stmt3->close();
            $message = "ok:Candidature envoyée !";
        }
        $stmt2->close();
    }
    $stmt->close();
}

$fruits       = getFruits();
$gouvernorats = getGouvernorats();
$filtre_fruit = isset($_GET['fruit'])       ? trim($_GET['fruit'])       : '';
$filtre_gouv  = isset($_GET['gouvernorat']) ? trim($_GET['gouvernorat']) : '';
$tri_prix     = isset($_GET['tri'])         ? trim($_GET['tri'])         : '';

$sql    = "SELECT o.*,a.nom as an,a.prenom as ap,(SELECT COUNT(*) FROM candidature c WHERE c.id_offre=o.id_offre AND c.decision='acceptee') as nb_acc,(SELECT id_candidature FROM candidature c2 WHERE c2.id_offre=o.id_offre AND c2.id_ouvrier=?) as deja FROM offre o JOIN agriculteur a ON a.id_agriculteur=o.id_agriculteur WHERE o.statut='ouverte' AND o.date_limite_postul>=CURDATE()";
$types  = "i";
$params = array($id_ouv);

if (!empty($filtre_fruit) && in_array($filtre_fruit, $fruits)) {
    $sql .= " AND o.type_fruit=?";
    $types .= "s";
    $params[] = $filtre_fruit;
}
if (!empty($filtre_gouv) && in_array($filtre_gouv, $gouvernorats)) {
    $sql .= " AND o.gouvernorat=?";
    $types .= "s";
    $params[] = $filtre_gouv;
}
if ($tri_prix === 'asc')       $sql .= " ORDER BY o.prix_journee ASC";
elseif ($tri_prix === 'desc')  $sql .= " ORDER BY o.prix_journee DESC";
else                           $sql .= " ORDER BY o.date_publication DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$offres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$page_titre = "Offres disponibles";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <div style="margin-bottom:1.5rem">
        <h1 style="font-size:1.7rem;color:var(--creme)">Offres de récolte</h1>
        <p style="color:var(--gris)"><?php echo count($offres); ?> offre(s) disponible(s)</p>
    </div>

    <?php if ($message): ?>
        <?php $parts=explode(':',$message,2); ?>
        <?php $cls = $parts[0]==='ok'?'success':($parts[0]==='info'?'info':'danger'); ?>
        <div class="alert alert-<?php echo $cls; ?>"><?php echo htmlspecialchars($parts[1]); ?></div>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="card" style="margin-bottom:1.5rem;padding:1.2rem">
        <form method="GET" style="display:flex;gap:0.8rem;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin-bottom:0;min-width:150px">
                <label>Fruit</label>
                <select name="fruit" class="form-control" style="padding:0.55rem 0.8rem">
                    <option value="">Tous</option>
                    <?php foreach ($fruits as $f): ?>
                        <option value="<?php echo $f; ?>" <?php echo $filtre_fruit===$f?'selected':''; ?>><?php echo $f; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;min-width:160px">
                <label>Gouvernorat</label>
                <select name="gouvernorat" class="form-control" style="padding:0.55rem 0.8rem">
                    <option value="">Tous</option>
                    <?php foreach ($gouvernorats as $g): ?>
                        <option value="<?php echo $g; ?>" <?php echo $filtre_gouv===$g?'selected':''; ?>><?php echo $g; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;min-width:160px">
                <label>Trier par prix</label>
                <select name="tri" class="form-control" style="padding:0.55rem 0.8rem">
                    <option value="">Plus récentes</option>
                    <option value="asc"  <?php echo $tri_prix==='asc' ?'selected':''; ?>>Prix croissant</option>
                    <option value="desc" <?php echo $tri_prix==='desc'?'selected':''; ?>>Prix décroissant</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="height:40px;align-self:flex-end">Filtrer</button>
            <?php if ($filtre_fruit || $filtre_gouv || $tri_prix): ?>
                <a href="offres.php" class="btn btn-secondary" style="height:40px;align-self:flex-end">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($offres)): ?>
        <div class="card" style="text-align:center;padding:3rem">
            <p style="color:var(--gris)">Aucune offre disponible avec ces critères.</p>
        </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:1.2rem">
        <?php foreach ($offres as $o): ?>
        <?php $places = (int)$o['nb_ouvriers_demandes'] - (int)$o['nb_acc']; ?>
        <div class="offre-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem">
                <span class="fruit-tag"><?php echo htmlspecialchars($o['type_fruit']); ?></span>
                <?php if ($o['deja']): ?><span style="font-size:0.75rem;color:var(--olive)">&#x2713; Déjà postulé</span><?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($o['gouvernorat']); ?></h3>
            <p style="font-size:0.82rem;color:var(--gris);margin-bottom:0.3rem">&#x1F4CD; <?php echo htmlspecialchars($o['adresse_recolte']); ?></p>
            <div class="meta">
                <span>&#x1F4C5; <?php echo date('d/m/Y',strtotime($o['date_debut'])); ?> &rarr; <?php echo date('d/m/Y',strtotime($o['date_fin'])); ?></span>
                <span>&#x1F477; <?php echo $places; ?> place(s) restante(s)</span>
                <span>&#x23F0; Limite : <?php echo date('d/m/Y',strtotime($o['date_limite_postul'])); ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.8rem">
                <div class="prix"><?php echo number_format($o['prix_journee'],2); ?> <span>DT / jour</span></div>
                <div style="font-size:0.8rem;color:var(--gris)"><?php echo htmlspecialchars($o['ap'].' '.$o['an']); ?></div>
            </div>
            <div style="margin-top:1rem">
                <?php if ($o['deja']): ?>
                    <button class="btn btn-secondary btn-full" disabled style="opacity:0.5;cursor:not-allowed">&#x2713; Candidature envoyée</button>
                <?php else: ?>
                    <a href="?postuler=<?php echo $o['id_offre']; ?>&fruit=<?php echo urlencode($filtre_fruit); ?>&gouvernorat=<?php echo urlencode($filtre_gouv); ?>&tri=<?php echo urlencode($tri_prix); ?>"
                       class="btn btn-primary btn-full"
                       onclick="return confirm('Postuler à cette offre ?')">
                        Postuler en un clic
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once '../includes/footer.php'; ?>
