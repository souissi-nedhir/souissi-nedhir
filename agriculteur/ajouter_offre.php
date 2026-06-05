<?php

require_once '../config.php';
$base = '..';

if (empty($_SESSION['agriculteur_id'])) { header('Location: ../connexion.php'); exit; }

$id_agri = $_SESSION['agriculteur_id'];
$erreurs = array();
$succes  = false;

$fruits       = getFruits();
$gouvernorats = getGouvernorats();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type_fruit         = trim(isset($_POST['type_fruit'])         ? $_POST['type_fruit']         : '');
    $gouvernorat        = trim(isset($_POST['gouvernorat'])        ? $_POST['gouvernorat']        : '');
    $adresse_recolte    = trim(isset($_POST['adresse_recolte'])    ? $_POST['adresse_recolte']    : '');
    $date_debut         = trim(isset($_POST['date_debut'])         ? $_POST['date_debut']         : '');
    $date_fin           = trim(isset($_POST['date_fin'])           ? $_POST['date_fin']           : '');
    $nb_ouvriers        = (int)(isset($_POST['nb_ouvriers_demandes']) ? $_POST['nb_ouvriers_demandes'] : 0);
    $prix_journee       = (float)(isset($_POST['prix_journee'])    ? $_POST['prix_journee']       : 0);
    $date_limite_postul = trim(isset($_POST['date_limite_postul']) ? $_POST['date_limite_postul'] : '');

    if (!in_array($type_fruit, $fruits))       $erreurs['type_fruit']      = "Choisissez un type de fruit.";
    if (!in_array($gouvernorat, $gouvernorats)) $erreurs['gouvernorat']     = "Choisissez un gouvernorat.";
    if (empty($adresse_recolte))               $erreurs['adresse_recolte'] = "L'adresse est obligatoire.";
    if (empty($date_debut))                    $erreurs['date_debut']      = "La date de début est obligatoire.";
    if (empty($date_fin))                      $erreurs['date_fin']        = "La date de fin est obligatoire.";
    if (!empty($date_debut) && !empty($date_fin) && $date_fin <= $date_debut)
        $erreurs['date_fin'] = "La date de fin doit être après la date de début.";
    if ($nb_ouvriers <= 0)  $erreurs['nb_ouvriers_demandes'] = "Au moins 1 ouvrier.";
    if ($prix_journee <= 0) $erreurs['prix_journee']         = "Le prix doit être supérieur à 0.";
    if (empty($date_limite_postul)) $erreurs['date_limite_postul'] = "La date limite est obligatoire.";
    if (!empty($date_limite_postul) && !empty($date_debut) && $date_limite_postul >= $date_debut)
        $erreurs['date_limite_postul'] = "La date limite doit être avant la date de début.";

    if (empty($erreurs)) {
        $conn = getConnexion();
        $stmt = $conn->prepare("INSERT INTO offre (id_agriculteur,type_fruit,gouvernorat,adresse_recolte,date_debut,date_fin,nb_ouvriers_demandes,prix_journee,date_limite_postul) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssssids", $id_agri, $type_fruit, $gouvernorat, $adresse_recolte, $date_debut, $date_fin, $nb_ouvriers, $prix_journee, $date_limite_postul);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        $succes = true;
    }
}

function pv($k)        { return htmlspecialchars(isset($_POST[$k]) ? $_POST[$k] : ''); }
function pe($k,$e)     { return isset($e[$k]) ? 'is-invalid' : ''; }
function perr($k,$e)   { return isset($e[$k]) ? htmlspecialchars($e[$k]) : ''; }

$page_titre = "Ajouter une offre";
require_once '../includes/header.php';
?>

<div class="container page-wrapper">
<div style="max-width:680px;margin:0 auto">

    <div style="margin-bottom:1.5rem">
        <a href="dashboard.php" style="font-size:0.85rem;color:var(--gris)">&larr; Dashboard</a>
        <h1 style="font-size:1.7rem;color:var(--creme);margin-top:0.4rem">Publier une offre de récolte</h1>
    </div>

    <?php if ($succes): ?>
        <div class="alert alert-success">
            Offre publiée avec succès !
            <a href="mes_offres.php">Voir mes offres</a> &middot;
            <a href="ajouter_offre.php">Nouvelle offre</a>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" id="formOffre" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label>Type de fruit *</label>
                    <select name="type_fruit" id="type_fruit" class="form-control <?php echo pe('type_fruit',$erreurs); ?>">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($fruits as $f): ?>
                            <option value="<?php echo $f; ?>" <?php echo (pv('type_fruit')===$f)?'selected':''; ?>><?php echo $f; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="error-msg" id="err-fruit"><?php echo perr('type_fruit',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Gouvernorat *</label>
                    <select name="gouvernorat" id="gouvernorat" class="form-control <?php echo pe('gouvernorat',$erreurs); ?>">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($gouvernorats as $g): ?>
                            <option value="<?php echo $g; ?>" <?php echo (pv('gouvernorat')===$g)?'selected':''; ?>><?php echo $g; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="error-msg" id="err-gouv"><?php echo perr('gouvernorat',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-group">
                <label>Adresse du site de récolte *</label>
                <input type="text" name="adresse_recolte" id="adresse_recolte"
                       class="form-control <?php echo pe('adresse_recolte',$erreurs); ?>"
                       value="<?php echo pv('adresse_recolte'); ?>" placeholder="Ex: Route de Graiba Km 12, Sfax">
                <span class="error-msg" id="err-adresse"><?php echo perr('adresse_recolte',$erreurs); ?></span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Date de début *</label>
                    <input type="date" name="date_debut" id="date_debut"
                           class="form-control <?php echo pe('date_debut',$erreurs); ?>"
                           value="<?php echo pv('date_debut'); ?>">
                    <span class="error-msg" id="err-debut"><?php echo perr('date_debut',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Date de fin *</label>
                    <input type="date" name="date_fin" id="date_fin"
                           class="form-control <?php echo pe('date_fin',$erreurs); ?>"
                           value="<?php echo pv('date_fin'); ?>">
                    <span class="error-msg" id="err-fin"><?php echo perr('date_fin',$erreurs); ?></span>
                </div>
            </div>

            <div class="form-group">
                <label>Date limite pour postuler *</label>
                <input type="date" name="date_limite_postul" id="date_limite_postul"
                       class="form-control <?php echo pe('date_limite_postul',$erreurs); ?>"
                       value="<?php echo pv('date_limite_postul'); ?>">
                <span class="error-msg" id="err-limite"><?php echo perr('date_limite_postul',$erreurs); ?></span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Nombre d'ouvriers *</label>
                    <input type="number" name="nb_ouvriers_demandes" id="nb_ouvriers_demandes"
                           class="form-control <?php echo pe('nb_ouvriers_demandes',$erreurs); ?>"
                           value="<?php echo pv('nb_ouvriers_demandes'); ?>" min="1" placeholder="Ex: 5">
                    <span class="error-msg" id="err-nb"><?php echo perr('nb_ouvriers_demandes',$erreurs); ?></span>
                </div>
                <div class="form-group">
                    <label>Prix à la journée (DT) *</label>
                    <input type="number" name="prix_journee" id="prix_journee" step="0.5"
                           class="form-control <?php echo pe('prix_journee',$erreurs); ?>"
                           value="<?php echo pv('prix_journee'); ?>" min="1" placeholder="Ex: 30">
                    <span class="error-msg" id="err-prix"><?php echo perr('prix_journee',$erreurs); ?></span>
                </div>
            </div>

            <div style="display:flex;gap:0.8rem;margin-top:0.5rem">
                <button type="submit" class="btn btn-primary">Publier l'offre</button>
                <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
</div>

<script>
document.getElementById('formOffre').addEventListener('submit', function(e) {
    var ok = true;
    function v(id, errId, cond, msg) {
        var el = document.getElementById(id);
        var sp = document.getElementById(errId);
        if (!cond(el.value)) { el.classList.add('is-invalid'); sp.textContent = msg; ok = false; }
        else { el.classList.remove('is-invalid'); sp.textContent = ''; }
    }
    v('type_fruit','err-fruit',function(x){return x!=='';}, "Choisissez un fruit.");
    v('gouvernorat','err-gouv',function(x){return x!=='';}, "Choisissez un gouvernorat.");
    v('adresse_recolte','err-adresse',function(x){return x.trim()!=='';}, "L'adresse est obligatoire.");
    v('date_debut','err-debut',function(x){return x!=='';}, "Obligatoire.");
    v('date_fin','err-fin',function(x){return x!=='';}, "Obligatoire.");
    v('date_limite_postul','err-limite',function(x){return x!=='';}, "Obligatoire.");
    v('nb_ouvriers_demandes','err-nb',function(x){return parseInt(x)>=1;}, "Au moins 1 ouvrier.");
    v('prix_journee','err-prix',function(x){return parseFloat(x)>0;}, "Prix > 0.");
    var debut  = document.getElementById('date_debut').value;
    var fin    = document.getElementById('date_fin').value;
    var limite = document.getElementById('date_limite_postul').value;
    if (debut && fin && fin <= debut) {
        document.getElementById('date_fin').classList.add('is-invalid');
        document.getElementById('err-fin').textContent = "La date de fin doit être après le début.";
        ok = false;
    }
    if (limite && debut && limite >= debut) {
        document.getElementById('date_limite_postul').classList.add('is-invalid');
        document.getElementById('err-limite').textContent = "La date limite doit être avant le début.";
        ok = false;
    }
    if (!ok) e.preventDefault();
});
</script>

<?php require_once '../includes/footer.php'; ?>
