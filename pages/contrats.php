<?php
// Liste de base des locataires pour créer un contrat
$locataires = $pdo->query('SELECT l.id, l.nom, b.nom AS bien_nom, l.bien_id 
                           FROM locataires l 
                           JOIN biens b ON b.id = l.bien_id
                           ORDER BY l.nom')->fetchAll();

// Création d'un contrat simple (sans PDF pour l'instant)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_contrat') {
    $locataireId = (int)($_POST['locataire_id'] ?? 0);
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';

    if ($locataireId > 0 && $dateDebut && $dateFin) {
        $stmtLoc = $pdo->prepare('SELECT bien_id FROM locataires WHERE id = ?');
        $stmtLoc->execute([$locataireId]);
        $loc = $stmtLoc->fetch();
        if ($loc) {
            $bienId = (int)$loc['bien_id'];
            $stmt = $pdo->prepare('INSERT INTO contrats (locataire_id, bien_id, date_debut, date_fin) VALUES (?, ?, ?, ?)');
            $stmt->execute([$locataireId, $bienId, $dateDebut, $dateFin]);
            $_SESSION['flash'] = 'Contrat enregistré (génération PDF à faire plus tard).';
            header('Location: index.php?page=contrats');
            exit;
        } else {
            $_SESSION['flash'] = 'Locataire introuvable.';
        }
    } else {
        $_SESSION['flash'] = 'Sélectionnez un locataire et les dates de début/fin.';
    }
}

// Liste des contrats
$sql = 'SELECT c.*, l.nom AS locataire_nom, b.nom AS bien_nom 
        FROM contrats c
        JOIN locataires l ON l.id = c.locataire_id
        JOIN biens b ON b.id = c.bien_id
        ORDER BY c.created_at DESC';
$contrats = $pdo->query($sql)->fetchAll();
?>

<div>
    <div class="page-header">
        <h1 class="page-title">Contrats & reçus</h1>
    </div>

    <form method="post" style="margin-bottom:16px; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:8px; align-items:flex-end; background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 16px rgba(15,23,42,0.05);">
        <input type="hidden" name="action" value="add_contrat">
        <div>
            <label style="font-size:12px; color:#4b5563;">Locataire</label>
            <select name="locataire_id" class="filter-input" required>
                <option value="">Sélectionner</option>
                <?php foreach ($locataires as $loc): ?>
                    <option value="<?= (int)$loc['id'] ?>">
                        <?= htmlspecialchars($loc['nom']) ?> – <?= htmlspecialchars($loc['bien_nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Date début</label>
            <input type="date" name="date_debut" class="filter-input" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Date fin</label>
            <input type="date" name="date_fin" class="filter-input" required>
        </div>
        <div>
            <button type="submit" class="btn-primary">+ Créer un contrat</button>
        </div>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Locataire</th>
                <th>Bien</th>
                <th>Date début</th>
                <th>Date fin</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($contrats)): ?>
                <tr><td colspan="5">Aucun contrat enregistré pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($contrats as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['locataire_nom']) ?></td>
                        <td><?= htmlspecialchars($c['bien_nom']) ?></td>
                        <td><?= htmlspecialchars($c['date_debut']) ?></td>
                        <td><?= htmlspecialchars($c['date_fin']) ?></td>
                        <td>
                            <?php
                            $class = 'status-pill status-actif';
                            $label = 'Actif';
                            if ($c['statut'] === 'expire') {
                                $class = 'status-pill status-retard';
                                $label = 'Expiré';
                            } elseif ($c['statut'] === 'resilie') {
                                $class = 'status-pill';
                                $label = 'Résilié';
                            }
                            ?>
                            <span class="<?= $class ?>"><?= $label ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

