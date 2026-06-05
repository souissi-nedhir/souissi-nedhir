<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }
$id_agri = $_SESSION['agriculteur_id'];
$conn    = getConnexion();
$erreurs = array();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim(isset($_POST['nom'])     ? $_POST['nom']     : '');
    $prenom  = trim(isset($_POST['prenom'])  ? $_POST['prenom']  : '');
    $email   = trim(isset($_POST['email'])   ? $_POST['email']   : '');
    $adresse = trim(isset($_POST['adresse']) ? $_POST['adresse'] : '');
    if (empty($nom))    $erreurs['nom']    = "Obligatoire.";
    if (empty($prenom)) $erreurs['prenom'] = "Obligatoire.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Email invalide.";
    if (empty($adresse)) $erreurs['adresse'] = "Obligatoire.";
    if (empty($erreurs)) {
        $stmt = $conn->prepare("SELECT id_agriculteur FROM agriculteur WHERE email=? AND id_agriculteur!=?");
        $stmt->bind_param("si", $email, $id_agri);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $erreurs['email'] = "Email déjà utilisé.";
        } else {
            $stmt2 = $conn->prepare("UPDATE agriculteur SET nom=?,prenom=?,email=?,adresse=? WHERE id_agriculteur=?");
            $stmt2->bind_param("ssssi", $nom, $prenom, $email, $adresse, $id_agri);
            $stmt2->execute();
            $stmt2->close();
            $_SESSION['agriculteur_prenom'] = $prenom;
            $message = "Profil mis à jour.";
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT * FROM agriculteur WHERE id_agriculteur=?");
$stmt->bind_param("i", $id_agri);
$stmt->execute();
$agri = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

function gv($k,$agri) { return htmlspecialchars(isset($_POST[$k]) ? $_POST[$k] : $agri[$k]); }
function ge($k,$e)    { return isset($e[$k]) ? 'is-invalid' : ''; }
function gr($k,$e)    { return isset($e[$k]) ? htmlspecialchars($e[$k]) : ''; }

$page_titre = "Mon profil";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
<div style="max-width:560px;margin:0 auto">
    <div style="margin-bottom:1.5rem">
        <a href="dashboard.php" style="font-size:0.85rem;color:var(--gris)">&larr; Dashboard</a>
        <h1 style="font-size:1.7rem;color:var(--creme);margin-top:0.3rem">Mon profil</h1>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="card" style="text-align:center;margin-bottom:1.5rem;padding:1.4rem">
        <div style="width:72px;height:72px;border-radius:50%;background:var(--noir-bord);display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 0.7rem">&#x1F9D1;&#x200D;&#x1F33E;</div>
        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.2rem;color:var(--creme)"><?php echo htmlspecialchars($agri['prenom'].' '.$agri['nom']); ?></div>
        <div style="color:var(--gris);font-size:0.85rem">@<?php echo htmlspecialchars($agri['pseudo']); ?></div>
        <div style="font-size:0.78rem;color:var(--gris);margin-top:0.2rem">Inscrit le <?php echo date('d/m/Y',strtotime($agri['date_inscription'])); ?></div>
    </div>
    <div class="card">
        <form method="POST" novalidate>
            <div class="form-row">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control <?php echo ge('nom',$erreurs); ?>" value="<?php echo gv('nom',$agri); ?>">
                    <span class="error-msg"><?php echo gr('nom',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" class="form-control <?php echo ge('prenom',$erreurs); ?>" value="<?php echo gv('prenom',$agri); ?>">
                    <span class="error-msg"><?php echo gr('prenom',$erreurs); ?></span>
                </div>
            </div>
            <div class="form-group">
                <label>CIN <small style="text-transform:none;letter-spacing:0">(non modifiable)</small></label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($agri['cin']); ?>" disabled style="opacity:0.5">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control <?php echo ge('email',$erreurs); ?>" value="<?php echo gv('email',$agri); ?>">
                <span class="error-msg"><?php echo gr('email',$erreurs); ?></span>
            </div>
            <div class="form-group">
                <label>Adresse *</label>
                <input type="text" name="adresse" class="form-control <?php echo ge('adresse',$erreurs); ?>" value="<?php echo gv('adresse',$agri); ?>">
                <span class="error-msg"><?php echo gr('adresse',$erreurs); ?></span>
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </div>
</div>
</div>
<?php require_once '../includes/footer.php'; ?>
