<?php
require_once 'config.php';
$base = '.';

if (!empty($_SESSION['ouvrier_id'])) { header('Location: ouvrier/dashboard.php'); exit; }

$erreurs = array();
$succes  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim(isset($_POST['nom'])         ? $_POST['nom']         : '');
    $prenom      = trim(isset($_POST['prenom'])      ? $_POST['prenom']      : '');
    $cin         = trim(isset($_POST['cin'])         ? $_POST['cin']         : '');
    $email       = trim(isset($_POST['email'])       ? $_POST['email']       : '');
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $pseudo      = trim(isset($_POST['pseudo'])      ? $_POST['pseudo']      : '');
    $mdp         = isset($_POST['mot_de_passe'])  ? $_POST['mot_de_passe']  : '';
    $mdp2        = isset($_POST['mot_de_passe2']) ? $_POST['mot_de_passe2'] : '';

    if (empty($nom))    $erreurs['nom']    = "Le nom est obligatoire.";
    if (empty($prenom)) $erreurs['prenom'] = "Le prénom est obligatoire.";
    if (!preg_match('/^\d{8}$/', $cin))
        $erreurs['cin'] = "Le CIN doit contenir exactement 8 chiffres.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $erreurs['email'] = "Email invalide.";
    if (!preg_match('/^[a-zA-Z]+$/', $pseudo))
        $erreurs['pseudo'] = "Le pseudo doit contenir uniquement des lettres.";
    if (!preg_match('/^[a-zA-Z0-9]{7,}[\$#]$/', $mdp))
        $erreurs['mot_de_passe'] = "Min. 8 caractères finissant par \$ ou #.";
    if ($mdp !== $mdp2)
        $erreurs['mot_de_passe2'] = "Les mots de passe ne correspondent pas.";

    // Photo
    $chemin_photo = '';
    if (empty($_FILES['photo']['name'])) {
        $erreurs['photo'] = "La photo est obligatoire.";
    } else {
        $exts = array('jpg','jpeg','png','gif','webp');
        $ext  = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $exts)) {
            $erreurs['photo'] = "Format accepté : JPG, PNG, WEBP.";
        } elseif ($_FILES['photo']['size'] > 3 * 1024 * 1024) {
            $erreurs['photo'] = "La photo ne doit pas dépasser 3 Mo.";
        } else {
            $nom_fichier  = uniqid('ouv_') . '.' . $ext;
            $dossier      = __DIR__ . '/uploads/photos/';
            if (!is_dir($dossier)) mkdir($dossier, 0755, true);
            $chemin_photo = 'uploads/photos/' . $nom_fichier;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dossier . $nom_fichier)) {
                $erreurs['photo'] = "Erreur lors du téléchargement.";
                $chemin_photo = '';
            }
        }
    }

    if (empty($erreurs)) {
        $conn = getConnexion();
        $stmt = $conn->prepare("SELECT id_ouvrier FROM ouvrier WHERE cin=? OR email=? OR pseudo=?");
        $stmt->bind_param("sss", $cin, $email, $pseudo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->fetch_assoc()) {
            $erreurs['general'] = "CIN, email ou pseudo déjà utilisé.";
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("INSERT INTO ouvrier (nom,prenom,cin,email,photo,description,pseudo,mot_de_passe) VALUES (?,?,?,?,?,?,?,?)");
            $stmt2->bind_param("ssssssss", $nom, $prenom, $cin, $email, $chemin_photo, $description, $pseudo, $hash);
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

function val2($key) { return htmlspecialchars(isset($_POST[$key]) ? $_POST[$key] : ''); }
function hasErr2($key, $err) { return isset($err[$key]) ? 'is-invalid' : ''; }
function showErr2($key, $err) { return isset($err[$key]) ? htmlspecialchars($err[$key]) : ''; }

$page_titre = "Inscription ouvrier";
require_once 'includes/header.php';
?>

<div class="container page-wrapper">
<div style="max-width:620px;margin:0 auto">

    <div style="text-align:center;margin-bottom:2rem">
        <h1 style="font-size:1.9rem;color:var(--creme)">Compte ouvrier</h1>
        <p style="color:var(--gris);margin-top:0.4rem">Trouvez des chantiers de récolte près de chez vous</p>
    </div>

    <div class="card">
        <?php if ($succes): ?>
            <div class="alert alert-success">Inscription réussie ! <a href="connexion.php">Se connecter</a></div>
        <?php else: ?>

        <?php if (!empty($erreurs['general'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($erreurs['general']); ?></div>
        <?php endif; ?>

        <form method="POST" id="formOuv" enctype="multipart/form-data" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="nom" id="nom" class="form-control <?php echo hasErr2('nom',$erreurs); ?>"
                           value="<?php echo val2('nom'); ?>" placeholder="Ex: Bouali">
                    <span class="error-msg" id="err-nom"><?php echo showErr2('nom',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="prenom" id="prenom" class="form-control <?php echo hasErr2('prenom',$erreurs); ?>"
                           value="<?php echo val2('prenom'); ?>" placeholder="Ex: Sarra">
                    <span class="error-msg" id="err-prenom"><?php echo showErr2('prenom',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>CIN * <small style="text-transform:none;letter-spacing:0">(8 chiffres)</small></label>
                    <input type="text" name="cin" id="cin" class="form-control <?php echo hasErr2('cin',$erreurs); ?>"
                           value="<?php echo val2('cin'); ?>" placeholder="12345678" maxlength="8">
                    <span class="error-msg" id="err-cin"><?php echo showErr2('cin',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="email" class="form-control <?php echo hasErr2('email',$erreurs); ?>"
                           value="<?php echo val2('email'); ?>" placeholder="exemple@gmail.com">
                    <span class="error-msg" id="err-email"><?php echo showErr2('email',$erreurs); ?></span>
                </div>
            </div>

            <!-- Photo -->
            <div class="form-group">
                <label>Photo d'identité * <small style="text-transform:none;letter-spacing:0">(JPG/PNG, max 3 Mo)</small></label>
                <div class="zone-upload" id="zone-photo" onclick="document.getElementById('photo').click()">
                    <img id="apercu" src="#" alt="" style="display:none;width:70px;height:70px;border-radius:50%;object-fit:cover;margin:0 auto 0.6rem;border:2px solid var(--olive)">
                    <div id="txt-photo" style="color:var(--gris);font-size:0.88rem">
                        &#x1F4F7; Cliquez pour choisir votre photo
                    </div>
                </div>
                <input type="file" id="photo" name="photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">
                <span class="error-msg" id="err-photo"><?php echo showErr2('photo',$erreurs); ?></span>
            </div>

            <div class="form-group">
                <label>Description <small style="text-transform:none;letter-spacing:0">(expérience, niveau...)</small></label>
                <textarea name="description" class="form-control" rows="3" style="resize:vertical"
                          placeholder="Ex: 3 ans d'expérience dans la récolte des olives à Sfax..."><?php echo val2('description'); ?></textarea>
            </div>

            <div class="form-group">
                <label>Pseudo * <small style="text-transform:none;letter-spacing:0">(lettres uniquement)</small></label>
                <input type="text" name="pseudo" id="pseudo" class="form-control <?php echo hasErr2('pseudo',$erreurs); ?>"
                       value="<?php echo val2('pseudo'); ?>" placeholder="Ex: SarraB">
                <span class="error-msg" id="err-pseudo"><?php echo showErr2('pseudo',$erreurs); ?></span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Mot de passe *</label>
                    <div style="position:relative">
                        <input type="password" name="mot_de_passe" id="mot_de_passe"
                               class="form-control <?php echo hasErr2('mot_de_passe',$erreurs); ?>"
                               placeholder="Min. 8 car., finit par $ ou #" style="padding-right:2.8rem">
                        <button type="button" onclick="toggleMdp('mot_de_passe')"
                                style="position:absolute;right:0.8rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gris)">&#x1F441;</button>
                    </div>
                    <span class="error-msg" id="err-mdp"><?php echo showErr2('mot_de_passe',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Confirmer *</label>
                    <input type="password" name="mot_de_passe2" id="mot_de_passe2"
                           class="form-control <?php echo hasErr2('mot_de_passe2',$erreurs); ?>"
                           placeholder="Répétez le mot de passe">
                    <span class="error-msg" id="err-mdp2"><?php echo showErr2('mot_de_passe2',$erreurs); ?></span>
                </div>
            </div>

            <div class="alert alert-info" style="font-size:0.82rem">
                Mot de passe : au moins 8 lettres/chiffres, finissant par <strong>$</strong> ou <strong>#</strong> &mdash; ex: <em>Azerty123$</em>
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

document.getElementById('formOuv').addEventListener('submit', function(e) {
    var ok = true;
    function v(id, errId, cond, msg) {
        var el = document.getElementById(id);
        var sp = document.getElementById(errId);
        if (!cond(el.value)) { el.classList.add('is-invalid'); sp.textContent = msg; ok = false; }
        else { el.classList.remove('is-invalid'); sp.textContent = ''; }
    }
    v('nom',    'err-nom',    function(x){return x.trim()!=='';}, "Le nom est obligatoire.");
    v('prenom', 'err-prenom', function(x){return x.trim()!=='';}, "Le prénom est obligatoire.");
    v('cin',    'err-cin',    function(x){return /^\d{8}$/.test(x.trim());}, "8 chiffres exactement.");
    v('email',  'err-email',  function(x){return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(x.trim());}, "Email invalide.");
    v('pseudo', 'err-pseudo', function(x){return /^[a-zA-Z]+$/.test(x.trim());}, "Lettres uniquement.");
    v('mot_de_passe','err-mdp', function(x){return /^[a-zA-Z0-9]{7,}[\$#]$/.test(x);}, "Min. 8 car. finissant par $ ou #.");
    if (!document.getElementById('photo').files.length) {
        document.getElementById('err-photo').textContent = "La photo est obligatoire.";
        ok = false;
    }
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
