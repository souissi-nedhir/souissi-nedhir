<?php
require_once '../config.php';
$base = '..';
if (empty($_SESSION['ouvrier_id'])) { header('Location: ../connexion.php'); exit; }
$id_ouv = $_SESSION['ouvrier_id'];
$conn   = getConnexion();

$stmt = $conn->prepare("SELECT c.*,o.type_fruit,o.gouvernorat,o.adresse_recolte,o.date_debut,o.date_fin,o.prix_journee,a.nom as an,a.prenom as ap FROM candidature c JOIN offre o ON o.id_offre=c.id_offre JOIN agriculteur a ON a.id_agriculteur=o.id_agriculteur WHERE c.id_ouvrier=? AND o.statut='ouverte' ORDER BY c.date_postulation DESC");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$actives = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT c.*,o.type_fruit,o.gouvernorat,o.adresse_recolte,o.date_debut,o.date_fin,o.prix_journee,a.nom as an,a.prenom as ap,e.note,e.commentaire,e.remuneration,e.date_eval FROM candidature c JOIN offre o ON o.id_offre=c.id_offre JOIN agriculteur a ON a.id_agriculteur=o.id_agriculteur LEFT JOIN evaluation e ON e.id_offre=c.id_offre AND e.id_ouvrier=c.id_ouvrier WHERE c.id_ouvrier=? AND (o.statut='cloturee' OR e.id_evaluation IS NOT NULL) ORDER BY o.date_fin DESC");
$stmt->bind_param("i", $id_ouv);
$stmt->execute();
$anciens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$gains_total = 0;
foreach ($anciens as $a) { $gains_total += (float)$a['remuneration']; }

$page_titre = "Mes candidatures";
require_once '../includes/header.php';
?>
<div class="container page-wrapper">
    <div style="margin-bottom:2rem">
        <a href="dashboard.php" style="font-size:0.85rem;color:var(--gris)">&larr; Dashboard</a>
        <h1 style="font-size:1.7rem;color:var(--creme);margin-top:0.3rem">Mes candidatures</h1>
    </div>

    <!-- Candidatures actives -->
    <div style="margin-bottom:2.5rem">
        <h2 style="font-size:1.05rem;color:var(--olive);margin-bottom:1rem;font-family:'Syne',sans-serif;letter-spacing:0.04em;text-transform:uppercase">
            En cours &mdash; <?php echo count($actives); ?> candidature(s)
        </h2>
        <?php if (empty($actives)): ?>
            <div class="alert alert-info">Aucune candidature active. <a href="offres.php">Voir les offres</a></div>
        <?php else: ?>
        <div class="table-wrapper card" style="padding:0">
            <table>
                <thead><tr><th>Fruit</th><th>Lieu</th><th>Agriculteur</th><th>Période</th><th>Prix/j</th><th>Postuléle</th><th>Décision</th></tr></thead>
                <tbody>
                <?php foreach ($actives as $c): ?>
                <tr>
                    <td><span style="background:var(--olive-glow);color:var(--olive);padding:0.15rem 0.55rem;border-radius:20px;font-size:0.75rem;font-weight:600"><?php echo htmlspecialchars($c['type_fruit']); ?></span></td>
                    <td>
                        <div style="font-weight:500;color:var(--creme)"><?php echo htmlspecialchars($c['gouvernorat']); ?></div>
                        <div style="font-size:0.78rem;color:var(--gris)"><?php echo htmlspecialchars($c['adresse_recolte']); ?></div>
                    </td>
                    <td style="font-size:0.88rem"><?php echo htmlspecialchars($c['ap'].' '.$c['an']); ?></td>
                    <td style="font-size:0.82rem"><?php echo date('d/m/Y',strtotime($c['date_debut'])); ?><br>&rarr; <?php echo date('d/m/Y',strtotime($c['date_fin'])); ?></td>
                    <td style="color:var(--terre);font-weight:600"><?php echo number_format($c['prix_journee'],2); ?> DT</td>
                    <td style="font-size:0.8rem;color:var(--gris)"><?php echo date('d/m/Y',strtotime($c['date_postulation'])); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $c['decision']; ?>">
                            <?php if ($c['decision']==='en_cours') echo 'En attente'; elseif ($c['decision']==='acceptee') echo '&#x2713; Accepté'; else echo '&#x2717; Refusé'; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Anciens chantiers -->
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem">
            <h2 style="font-size:1.05rem;color:var(--creme-dim);font-family:'Syne',sans-serif;letter-spacing:0.04em;text-transform:uppercase">
                Anciens chantiers &mdash; <?php echo count($anciens); ?>
            </h2>
            <?php if ($gains_total > 0): ?>
            <div style="background:var(--terre-glow);border:1px solid rgba(212,133,58,0.25);padding:0.45rem 1rem;border-radius:8px">
                <span style="font-size:0.75rem;color:var(--gris);text-transform:uppercase;letter-spacing:0.05em">Gains totaux</span>
                <span style="font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:800;color:var(--terre);margin-left:0.5rem"><?php echo number_format($gains_total,2); ?> DT</span>
            </div>
            <?php endif; ?>
        </div>

        <?php if (empty($anciens)): ?>
            <div class="alert alert-info">Aucun ancien chantier.</div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:1rem">
            <?php foreach ($anciens as $c):
                $nb_j = max(1, round((strtotime($c['date_fin'])-strtotime($c['date_debut']))/86400)+1);
            ?>
            <div class="card" style="padding:1.3rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:0.8rem">
                    <div style="flex:1;min-width:200px">
                        <div style="display:flex;gap:0.5rem;align-items:center;margin-bottom:0.4rem;flex-wrap:wrap">
                            <span style="background:var(--olive-glow);color:var(--olive);border:1px solid rgba(143,173,60,0.3);padding:0.15rem 0.6rem;border-radius:20px;font-size:0.75rem;font-weight:600"><?php echo htmlspecialchars($c['type_fruit']); ?></span>
                            <span class="badge badge-<?php echo $c['decision']; ?>">
                                <?php if ($c['decision']==='acceptee') echo '&#x2713; Participé'; elseif ($c['decision']==='refusee') echo 'Refusé'; else echo 'En attente'; ?>
                            </span>
                        </div>
                        <h3 style="font-size:1rem;margin-bottom:0.25rem;color:var(--creme)"><?php echo htmlspecialchars($c['gouvernorat']); ?> — <?php echo htmlspecialchars($c['adresse_recolte']); ?></h3>
                        <div style="font-size:0.8rem;color:var(--gris)">
                            <?php echo htmlspecialchars($c['ap'].' '.$c['an']); ?> &middot;
                            <?php echo date('d/m/Y',strtotime($c['date_debut'])); ?> &rarr; <?php echo date('d/m/Y',strtotime($c['date_fin'])); ?>
                            (<?php echo $nb_j; ?> jours)
                        </div>
                    </div>
                    <?php if ($c['remuneration'] !== null): ?>
                    <div style="text-align:right">
                        <div style="font-size:0.72rem;color:var(--gris);text-transform:uppercase;letter-spacing:0.05em">Rémunération</div>
                        <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--terre)"><?php echo number_format($c['remuneration'],2); ?> DT</div>
                        <div style="font-size:0.75rem;color:var(--gris)"><?php echo number_format($c['prix_journee'],2); ?> DT/jour</div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($c['note'] !== null): ?>
                <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--noir-bord);display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
                    <?php
                    $note_couleur = $c['note']>=7 ? 'var(--vert-ok)' : ($c['note']>=4 ? 'var(--terre)' : 'var(--rouge)');
                    $etoiles = round((int)$c['note'] / 2);
                    ?>
                    <div style="font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;color:<?php echo $note_couleur; ?>"><?php echo $c['note']; ?>/10</div>
                    <div class="stars"><?php echo str_repeat('&#9733;', $etoiles).str_repeat('&#9734;', 5-$etoiles); ?></div>
                    <?php if (!empty($c['commentaire'])): ?>
                    <div style="flex:1;min-width:180px;background:var(--noir);padding:0.6rem 0.9rem;border-radius:8px;font-size:0.84rem;color:var(--gris);font-style:italic;border-left:2px solid var(--gris-clair)">
                        "<?php echo htmlspecialchars($c['commentaire']); ?>"
                        <div style="font-size:0.75rem;margin-top:0.2rem;font-style:normal;color:var(--gris)">— <?php echo htmlspecialchars($c['ap'].' '.$c['an']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php elseif ($c['decision']==='acceptee'): ?>
                <div style="margin-top:0.8rem;padding-top:0.8rem;border-top:1px solid var(--noir-bord)">
                    <span style="font-size:0.82rem;color:var(--gris)">&#x23F3; Évaluation en attente</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
