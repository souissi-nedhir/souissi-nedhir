<?php
require_once 'config.php';
$base = '.';

if (!empty($_SESSION['agriculteur_id'])) { header('Location: agriculteur/dashboard.php'); exit; }

$erreurs = array();
$succes  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim(isset($_POST['nom'])     ? $_POST['nom']     : '');
    $prenom  = trim(isset($_POST['prenom'])  ? $_POST['prenom']  : '');
    $cin     = trim(isset($_POST['cin'])     ? $_POST['cin']     : '');
    $email   = trim(isset($_POST['email'])   ? $_POST['email']   : '');
    $adresse = trim(isset($_POST['adresse']) ? $_POST['adresse'] : '');
    $pseudo  = trim(isset($_POST['pseudo'])  ? $_POST['pseudo']  : '');
    $mdp     = isset($_POST['mot_de_passe'])  ? $_POST['mot_de_passe']  : '';
    $mdp2    = isset($_POST['mot_de_passe2']) ? $_POST['mot_de_passe2'] : '';

    if (empty($nom))    $erreurs['nom']    = "Le nom est obligatoire.";
    if (empty($prenom)) $erreurs['prenom'] = "Le prénom est obligatoire.";
    if (!preg_match('/^\d{8}$/', $cin))
        $erreurs['cin'] = "Le CIN doit contenir exactement 8 chiffres.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $erreurs['email'] = "L'adresse email n'est pas valide.";
    if (empty($adresse)) $erreurs['adresse'] = "L'adresse est obligatoire.";
    if (!preg_match('/^[a-zA-Z]+$/', $pseudo))
        $erreurs['pseudo'] = "Le pseudo doit contenir uniquement des lettres.";
    if (!preg_match('/^[a-zA-Z0-9]{7,}[\$#]$/', $mdp))
        $erreurs['mot_de_passe'] = "Min. 8 caractères (lettres/chiffres) finissant par \$ ou #.";
    if ($mdp !== $mdp2)
        $erreurs['mot_de_passe2'] = "Les mots de passe ne correspondent pas.";

    if (empty($erreurs)) {
        $conn = getConnexion();
        $stmt = $conn->prepare("SELECT id_agriculteur FROM agriculteur WHERE cin=? OR email=? OR pseudo=?");
        $stmt->bind_param("sss", $cin, $email, $pseudo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->fetch_assoc()) {
            $erreurs['general'] = "CIN, email ou pseudo déjà utilisé.";
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("INSERT INTO agriculteur (nom,prenom,cin,email,adresse,pseudo,mot_de_passe) VALUES (?,?,?,?,?,?,?)");
            $stmt2->bind_param("sssssss", $nom, $prenom, $cin, $email, $adresse, $pseudo, $hash);
            if ($stmt2->execute()) {
                $succes = true;
            } else {
                $erreurs['general'] = "Erreur lors de l'inscription : " . $stmt2->error;
            }
            $stmt2->close();
        }
        $stmt->close();
        $conn->close();
    }
}

function val($key) {
    return htmlspecialchars(isset($_POST[$key]) ? $_POST[$key] : '');
}
function hasErr($key, $erreurs) {
    return isset($erreurs[$key]) ? 'is-invalid' : '';
}
function showErr($key, $erreurs) {
    return isset($erreurs[$key]) ? htmlspecialchars($erreurs[$key]) : '';
}

$page_titre = "Inscription agriculteur";
require_once 'includes/header.php';
?>

<div class="container page-wrapper">
<div style="max-width:600px;margin:0 auto">

    <div style="text-align:center;margin-bottom:2rem">
        <h1 style="font-size:1.9rem;color:var(--creme)">Compte agriculteur</h1>
        <p style="color:var(--gris);margin-top:0.4rem">Publiez vos offres et trouvez vos ouvriers</p>
    </div>

    <div class="card">
        <?php if ($succes): ?>
            <div class="alert alert-success">
                Inscription réussie ! <a href="connexion.php">Se connecter</a>
            </div>
        <?php else: ?>

        <?php if (!empty($erreurs['general'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($erreurs['general']); ?></div>
        <?php endif; ?>

        <form method="POST" id="formAgri" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" id="nom" class="form-control <?php echo hasErr('nom',$erreurs); ?>"
                           value="<?php echo val('nom'); ?>" placeholder="Ex: Ben Ali">
                    <span class="error-msg" id="err-nom"><?php echo showErr('nom',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" id="prenom" class="form-control <?php echo hasErr('prenom',$erreurs); ?>"
                           value="<?php echo val('prenom'); ?>" placeholder="Ex: Sami">
                    <span class="error-msg" id="err-prenom"><?php echo showErr('prenom',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>CIN * <small style="text-transform:none;letter-spacing:0">(8 chiffres)</small></label>
                    <input type="text" name="cin" id="cin" class="form-control <?php echo hasErr('cin',$erreurs); ?>"
                           value="<?php echo val('cin'); ?>" placeholder="12345678" maxlength="8">
                    <span class="error-msg" id="err-cin"><?php echo showErr('cin',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="email" class="form-control <?php echo hasErr('email',$erreurs); ?>"
                           value="<?php echo val('email'); ?>" placeholder="exemple@gmail.com">
                    <span class="error-msg" id="err-email"><?php echo showErr('email',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-group">
                <label>Adresse personnelle *</label>
                <input type="text" name="adresse" id="adresse" class="form-control <?php echo hasErr('adresse',$erreurs); ?>"
                       value="<?php echo val('adresse'); ?>" placeholder="Ex: 5 Rue Ibn Khaldoun, Tunis">
                <span class="error-msg" id="err-adresse"><?php echo showErr('adresse',$erreurs); ?></span>
            </div>

            <div class="form-group">
                <label>Pseudo * <small style="text-transform:none;letter-spacing:0">(lettres uniquement)</small></label>
                <input type="text" name="pseudo" id="pseudo" class="form-control <?php echo hasErr('pseudo',$erreurs); ?>"
                       value="<?php echo val('pseudo'); ?>" placeholder="Ex: SamiAgri">
                <span class="error-msg" id="err-pseudo"><?php echo showErr('pseudo',$erreurs); ?></span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Mot de passe *</label>
                    <div style="position:relative">
                        <input type="password" name="mot_de_passe" id="mot_de_passe"
                               class="form-control <?php echo hasErr('mot_de_passe',$erreurs); ?>"
                               placeholder="Min. 8 car., finit par $ ou #" style="padding-right:2.8rem">
                        <button type="button" onclick="toggleMdp('mot_de_passe')"
                                style="position:absolute;right:0.8rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gris)">&#x1F441;</button>
                    </div>
                    <span class="error-msg" id="err-mdp"><?php echo showErr('mot_de_passe',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Confirmer *</label>
                    <input type="password" name="mot_de_passe2" id="mot_de_passe2"
                           class="form-control <?php echo hasErr('mot_de_passe2',$erreurs); ?>"
                           placeholder="Répétez le mot de passe">
                    <span class="error-msg" id="err-mdp2"><?php echo showErr('mot_de_passe2',$erreurs); ?></span>
                </div>
            </div>

            <div class="alert alert-info" style="font-size:0.82rem">
                Mot de passe : au moins 8 lettres/chiffres, finissant par <strong>$</strong> ou <strong>#</strong>
                &mdash; ex: <em>Azerty123$</em>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Créer mon compte</button>
        </form>

        <hr style="margin:1.5rem 0;border:none;border-top:1px solid var(--noir-bord)">
        <p style="text-align:center;font-size:0.85rem;color:var(--gris)">
            Déjà inscrit ? <a href="connexion.php">Se connecter</a>
        </p>
        <?php endif; ?>
    </div>
</div>
</div>

<script>
document.getElementById('formAgri').addEventListener('submit', function(e) {
    var ok = true;
    function v(id, errId, cond, msg) {
        var el = document.getElementById(id);
        var sp = document.getElementById(errId);
        if (!cond(el.value)) {
            el.classList.add('is-invalid'); sp.textContent = msg; ok = false;
        } else {
            el.classList.remove('is-invalid'); sp.textContent = '';
        }
    }
    v('nom',    'err-nom',    function(x){return x.trim()!=='';},          "Le nom est obligatoire.");
    v('prenom', 'err-prenom', function(x){return x.trim()!=='';},          "Le prénom est obligatoire.");
    v('cin',    'err-cin',    function(x){return /^\d{8}$/.test(x.trim());}, "8 chiffres exactement.");
    v('email',  'err-email',  function(x){return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(x.trim());}, "Email invalide.");
    v('adresse','err-adresse',function(x){return x.trim()!=='';},          "L'adresse est obligatoire.");
    v('pseudo', 'err-pseudo', function(x){return /^[a-zA-Z]+$/.test(x.trim());}, "Lettres uniquement.");
    v('mot_de_passe','err-mdp',function(x){return /^[a-zA-Z0-9]{7,}[\$#]$/.test(x);}, "Min. 8 car. finissant par $ ou #.");
    var mdp = document.getElementById('mot_de_passe').value;
    var mdp2 = document.getElementById('mot_de_passe2');
    if (mdp2.value !== mdp) {
        mdp2.classList.add('is-invalid');
        document.getElementById('err-mdp2').textContent = "Les mots de passe ne correspondent pas.";
        ok = false;
    } else { mdp2.classList.remove('is-invalid'); document.getElementById('err-mdp2').textContent = ''; }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once 'includes/footer.php'; ?>
