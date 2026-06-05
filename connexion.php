<?php
require_once 'config.php';
$base = '.';

if (!empty($_SESSION['agriculteur_id'])) { header('Location: agriculteur/dashboard.php'); exit; }
if (!empty($_SESSION['ouvrier_id']))     { header('Location: ouvrier/dashboard.php'); exit; }

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim(isset($_POST['pseudo']) ? $_POST['pseudo'] : '');
    $mdp    = isset($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : '';
    $type   = isset($_POST['type_acteur']) ? $_POST['type_acteur'] : '';

    if (empty($pseudo) || empty($mdp) || empty($type)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $conn = getConnexion();

        if ($type === 'agriculteur') {
            $stmt = $conn->prepare("SELECT * FROM agriculteur WHERE pseudo = ?");
            $stmt->bind_param("s", $pseudo);
            $stmt->execute();
            $result = $stmt->get_result();
            $utilisateur = $result->fetch_assoc();
            $stmt->close();
            if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
                $_SESSION['agriculteur_id']     = $utilisateur['id_agriculteur'];
                $_SESSION['agriculteur_prenom'] = $utilisateur['prenom'];
                $_SESSION['agriculteur_pseudo'] = $utilisateur['pseudo'];
                $conn->close();
                header('Location: agriculteur/dashboard.php'); exit;
            } else {
                $erreur = "Pseudo ou mot de passe incorrect.";
            }
        } elseif ($type === 'ouvrier') {
            $stmt = $conn->prepare("SELECT * FROM ouvrier WHERE pseudo = ?");
            $stmt->bind_param("s", $pseudo);
            $stmt->execute();
            $result = $stmt->get_result();
            $utilisateur = $result->fetch_assoc();
            $stmt->close();
            if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
                $_SESSION['ouvrier_id']     = $utilisateur['id_ouvrier'];
                $_SESSION['ouvrier_prenom'] = $utilisateur['prenom'];
                $_SESSION['ouvrier_pseudo'] = $utilisateur['pseudo'];
                $conn->close();
                header('Location: ouvrier/dashboard.php'); exit;
            } else {
                $erreur = "Pseudo ou mot de passe incorrect.";
            }
        } else {
            $erreur = "Veuillez sélectionner votre type de compte.";
        }
        $conn->close();
    }
}

$pseudo_val = isset($_POST['pseudo']) ? htmlspecialchars($_POST['pseudo']) : '';
$type_val   = isset($_POST['type_acteur']) ? $_POST['type_acteur'] : '';

$page_titre = "Connexion";
require_once 'includes/header.php';
?>

<div class="container page-wrapper">
    <div style="max-width:420px;margin:0 auto">

        <div style="text-align:center;margin-bottom:2rem">
            <h1 style="font-size:2rem;color:var(--creme)">Bienvenue</h1>
            <p style="color:var(--gris);margin-top:0.4rem">Connectez-vous à votre espace</p>
        </div>

        <div class="card">

            <?php if ($erreur): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <form method="POST" id="formConnexion" novalidate>

                <div class="form-group">
                    <label>Vous êtes</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.7rem">
                        <label style="all:unset;cursor:pointer">
                            <input type="radio" name="type_acteur" value="agriculteur" id="rAgri"
                                   <?php echo ($type_val === 'agriculteur') ? 'checked' : ''; ?>
                                   style="display:none" onchange="majTypes()">
                            <div class="type-btn" id="lbl-agri">
                                <span style="font-size:1.5rem">&#x1F9D1;&#x200D;&#x1F33E;</span>
                                <span>Agriculteur</span>
                            </div>
                        </label>
                        <label style="all:unset;cursor:pointer">
                            <input type="radio" name="type_acteur" value="ouvrier" id="rOuv"
                                   <?php echo ($type_val === 'ouvrier') ? 'checked' : ''; ?>
                                   style="display:none" onchange="majTypes()">
                            <div class="type-btn" id="lbl-ouv">
                                <span style="font-size:1.5rem">&#x1F477;</span>
                                <span>Ouvrier</span>
                            </div>
                        </label>
                    </div>
                    <span class="error-msg" id="err-type"></span>
                </div>

                <div class="form-group">
                    <label for="pseudo">Pseudo</label>
                    <input type="text" id="pseudo" name="pseudo" class="form-control"
                           value="<?php echo $pseudo_val; ?>" placeholder="Votre pseudo">
                    <span class="error-msg" id="err-pseudo"></span>
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <div style="position:relative">
                        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                               placeholder="Votre mot de passe" style="padding-right:2.8rem">
                        <button type="button" onclick="toggleMdp('mot_de_passe')"
                                style="position:absolute;right:0.8rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gris);font-size:1rem">
                            &#x1F441;
                        </button>
                    </div>
                    <span class="error-msg" id="err-mdp"></span>
                </div>

                <button type="submit" class="btn btn-primary btn-full" style="margin-top:0.8rem">
                    Se connecter
                </button>
            </form>

            <hr style="margin:1.5rem 0;border:none;border-top:1px solid var(--noir-bord)">
            <p style="text-align:center;font-size:0.85rem;color:var(--gris)">
                Pas de compte ?
                <a href="inscription_agriculteur.php">Agriculteur</a> &middot;
                <a href="inscription_ouvrier.php">Ouvrier</a>
            </p>
        </div>
    </div>
</div>

<script>
function majTypes() {
    var agri = document.getElementById('rAgri');
    var ouv  = document.getElementById('rOuv');
    document.getElementById('lbl-agri').className = 'type-btn' + (agri.checked ? ' selected' : '');
    document.getElementById('lbl-ouv').className  = 'type-btn' + (ouv.checked  ? ' selected' : '');
}
majTypes();

document.getElementById('formConnexion').addEventListener('submit', function(e) {
    var ok = true;
    if (!document.querySelector('input[name="type_acteur"]:checked')) {
        document.getElementById('err-type').textContent = "Sélectionnez votre type de compte.";
        ok = false;
    } else {
        document.getElementById('err-type').textContent = '';
    }
    var pseudo = document.getElementById('pseudo');
    if (pseudo.value.trim() === '') {
        pseudo.classList.add('is-invalid');
        document.getElementById('err-pseudo').textContent = "Le pseudo est obligatoire.";
        ok = false;
    } else {
        pseudo.classList.remove('is-invalid');
        document.getElementById('err-pseudo').textContent = '';
    }
    var mdp = document.getElementById('mot_de_passe');
    if (mdp.value === '') {
        mdp.classList.add('is-invalid');
        document.getElementById('err-mdp').textContent = "Le mot de passe est obligatoire.";
        ok = false;
    } else {
        mdp.classList.remove('is-invalid');
        document.getElementById('err-mdp').textContent = '';
    }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once 'includes/footer.php'; ?>
