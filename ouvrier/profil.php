<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['ouvrier_id'])) { header('Location: ../connexion.php'); exit; }
$id_ouv  = $_SESSION['ouvrier_id'];
$conn    = getConnexion();
$erreurs = array();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim(isset($_POST['nom'])         ? $_POST['nom']         : '');
    $prenom      = trim(isset($_POST['prenom'])      ? $_POST['prenom']      : '');
    $email       = trim(isset($_POST['email'])       ? $_POST['email']       : '');
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');

    if (empty($nom))    $erreurs['nom']    = "Obligatoire.";
    if (empty($prenom)) $erreurs['prenom'] = "Obligatoire.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Email invalide.";

    $nouvelle_photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $exts = array('jpg','jpeg','png','gif','webp');
        $ext  = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $exts)) {
            $erreurs['photo'] = "Format accepté : JPG, PNG, WEBP.";
        } elseif ($_FILES['photo']['size'] > 3 * 1024 * 1024) {
            $erreurs['photo'] = "La photo ne doit pas dépasser 3 Mo.";
        } else {
            $nom_fichier    = uniqid('ouv_') . '.' . $ext;
            $dossier        = __DIR__ . '/../uploads/photos/';
            if (!is_dir($dossier)) mkdir($dossier, 0755, true);
            $nouvelle_photo = 'uploads/photos/' . $nom_fichier;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dossier . $nom_fichier)) {
                $erreurs['photo'] = "Erreur lors du téléchargement.";
                $nouvelle_photo   = null;
            }
        }
    }

    if (empty($erreurs)) {
        $stmt = $conn->prepare("SELECT id_ouvrier FROM ouvrier WHERE email=? AND id_ouvrier!=?");
        $stmt->bind_param("si", $email, $id_ouv);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $erreurs['email'] = "Email déjà utilisé.";
        } else {
            if ($nouvelle_photo) {
                $stmt2 = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=?,photo=? WHERE id_ouvrier=?");
                $stmt2->bind_param("sssssi", $nom, $prenom, $email, $description, $nouvelle_photo, $id_ouv);
                $stmt2->execute();
                $stmt2->close();
            } else {
                $stmt2 = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=? WHERE id_ouvrier=?");
                $stmt2->bind_param("ssssi", $nom, $prenom, $email, $description, $id_ouv);
                $stmt2->execute();
                $stmt2->close();
            }
            $_SESSION['ouvrier_prenom'] = $prenom;
            $message = "Profil mis à jour avec succès.";
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier=?");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$ouv = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT ROUND(AVG(note),1) as moy, COUNT(*) as nb FROM evaluation WHERE id_ouvrier=?");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

function ov($k, $ouv) { return htmlspecialchars(isset($_POST[$k]) ? $_POST[$k] : $ouv[$k]); }
function oe($k, $e)   { return isset($e[$k]) ? 'is-invalid' : ''; }
function oerr($k, $e) { return isset($e[$k]) ? htmlspecialchars($e[$k]) : ''; }

$page_titre = "Mon profil";
require_once '../includes/header.php';
?>

<div class="container page-wrapper">
<div style="max-width:600px;margin:0 auto">

    <div style="margin-bottom:1.5rem">
        <a href="dashboard.php" style="font-size:0.85rem;color:var(--gris)">&larr; Dashboard</a>
        <h1 style="font-size:1.7rem;color:var(--creme);margin-top:0.3rem">Mon profil</h1>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- Carte récap -->
    <div class="card" style="margin-bottom:1.5rem;padding:1.4rem">
        <div style="display:flex;align-items:center;gap:1.1rem">
            <?php if (!empty($ouv['photo']) && file_exists('../' . $ouv['photo'])): ?>
                <img src="../<?php echo htmlspecialchars($ouv['photo']); ?>" class="photo-profil" alt="Photo">
            <?php else: ?>
                <div style="width:72px;height:72px;border-radius:50%;background:var(--noir-bord);display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0">&#x1F477;</div>
            <?php endif; ?>
            <div>
                <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.2rem;color:var(--creme)">
                    <?php echo htmlspecialchars($ouv['prenom'] . ' ' . $ouv['nom']); ?>
                </div>
                <div style="color:var(--gris);font-size:0.85rem">@<?php echo htmlspecialchars($ouv['pseudo']); ?></div>
                <?php if ((int)$stats['nb'] > 0): ?>
                <div style="margin-top:0.3rem;font-size:0.85rem;color:var(--gris)">
                    <?php
                    $etoiles = round((float)$stats['moy'] / 2);
                    echo '<span class="stars">' . str_repeat('&#9733;', $etoiles) . str_repeat('&#9734;', 5 - $etoiles) . '</span>';
                    ?>
                    <span style="margin-left:0.4rem"><?php echo $stats['moy']; ?>/10
                        (<?php echo $stats['nb']; ?> évaluation<?php echo $stats['nb'] > 1 ? 's' : ''; ?>)
                    </span>
                </div>
                <?php else: ?>
                    <div style="font-size:0.78rem;color:var(--gris);margin-top:0.2rem">Pas encore évalué</div>
                <?php endif; ?>
                <div style="font-size:0.75rem;color:var(--gris);margin-top:0.2rem">
                    Inscrit le <?php echo date('d/m/Y', strtotime($ouv['date_inscription'])); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire -->
    <div class="card">
        <div class="card-header">
            <h2>Modifier mon profil</h2>
        </div>
        <form method="POST" enctype="multipart/form-data" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control <?php echo oe('nom',$erreurs); ?>"
                           value="<?php echo ov('nom',$ouv); ?>">
                    <span class="error-msg"><?php echo oerr('nom',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" class="form-control <?php echo oe('prenom',$erreurs); ?>"
                           value="<?php echo ov('prenom',$ouv); ?>">
                    <span class="error-msg"><?php echo oerr('prenom',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-group">
                <label>CIN <small style="text-transform:none;letter-spacing:0">(non modifiable)</small></label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($ouv['cin']); ?>"
                       disabled style="opacity:0.5">
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control <?php echo oe('email',$erreurs); ?>"
                       value="<?php echo ov('email',$ouv); ?>">
                <span class="error-msg"><?php echo oerr('email',$erreurs); ?></span>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3" style="resize:vertical"
                          placeholder="Expérience, niveau éducatif..."><?php echo htmlspecialchars(isset($_POST['description']) ? $_POST['description'] : ($ouv['description'] !== null ? $ouv['description'] : '')); ?></textarea>
            </div>

            <!-- Changer photo -->
            <div class="form-group">
                <label>Changer la photo <small style="text-transform:none;letter-spacing:0">(optionnel)</small></label>
                <div class="zone-upload" id="zone-photo" onclick="document.getElementById('photo').click()">
                    <img id="apercu" src="#" alt="" style="display:none;width:60px;height:60px;border-radius:50%;object-fit:cover;margin:0 auto 0.5rem;border:2px solid var(--olive)">
                    <div id="txt-photo" style="color:var(--gris);font-size:0.85rem">&#x1F4F7; Cliquez pour changer la photo</div>
                </div>
                <input type="file" id="photo" name="photo" accept="image/*" style="display:none"
                       onchange="previewPhoto(this)">
                <span class="error-msg"><?php echo oerr('photo',$erreurs); ?></span>
            </div>

            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </form>
    </div>
</div>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('apercu');
            img.src = e.target.result;
            img.style.display = 'block';
            document.getElementById('txt-photo').textContent = input.files[0].name;
            document.getElementById('zone-photo').style.borderColor = 'var(--olive)';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
