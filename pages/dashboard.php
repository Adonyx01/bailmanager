<?php
$now = new DateTimeImmutable('now');
$currentMonth = $now->format('Y-m');
$datePlus30 = $now->modify('+30 days')->format('Y-m-d');
$today = $now->format('Y-m-d');

$dbReady = true;
$dbError = null;

// Valeurs par défaut si DB pas prête
$locatairesActifs = 0;
$loyersPayesMois = 0;
$loyersRetardMois = 0;
$contratsARenouveler = 0;
$months = [];
$paidByMonth = [];
$lateByMonth = [];
$locStatus = ['actif' => 0, 'en_retard' => 0, 'parti' => 0];

try {
    // KPI
    $locatairesActifs = (int)$pdo->query("SELECT COUNT(*) AS c FROM locataires WHERE statut='actif'")->fetch()['c'];

    $stmtPayes = $pdo->prepare("SELECT COALESCE(SUM(montant),0) AS s FROM paiements WHERE statut='paye' AND mois = ?");
    $stmtPayes->execute([$currentMonth]);
    $loyersPayesMois = (int)$stmtPayes->fetch()['s'];

    $stmtRetard = $pdo->prepare("SELECT COALESCE(SUM(montant),0) AS s FROM paiements WHERE statut='en_retard' AND mois = ?");
    $stmtRetard->execute([$currentMonth]);
    $loyersRetardMois = (int)$stmtRetard->fetch()['s'];

    $stmtRenouv = $pdo->prepare("SELECT COUNT(*) AS c FROM contrats WHERE statut='actif' AND date_fin BETWEEN ? AND ?");
    $stmtRenouv->execute([$today, $datePlus30]);
    $contratsARenouveler = (int)$stmtRenouv->fetch()['c'];

    // Données graphiques : 6 derniers mois
    for ($i = 5; $i >= 0; $i--) {
        $months[] = $now->modify("-$i months")->format('Y-m');
    }

    $paidByMonth = array_fill_keys($months, 0);
    $lateByMonth = array_fill_keys($months, 0);

    $inQuery = implode(',', array_fill(0, count($months), '?'));

    $stmtPaid = $pdo->prepare("SELECT mois, SUM(montant) AS total FROM paiements WHERE statut='paye' AND mois IN ($inQuery) GROUP BY mois");
    $stmtPaid->execute($months);
    foreach ($stmtPaid->fetchAll() as $row) {
        $paidByMonth[$row['mois']] = (int)$row['total'];
    }

    $stmtLate = $pdo->prepare("SELECT mois, SUM(montant) AS total FROM paiements WHERE statut='en_retard' AND mois IN ($inQuery) GROUP BY mois");
    $stmtLate->execute($months);
    foreach ($stmtLate->fetchAll() as $row) {
        $lateByMonth[$row['mois']] = (int)$row['total'];
    }

    // Répartition statuts locataires
    $rows = $pdo->query("SELECT statut, COUNT(*) AS c FROM locataires GROUP BY statut")->fetchAll();
    foreach ($rows as $r) {
        if (isset($locStatus[$r['statut']])) {
            $locStatus[$r['statut']] = (int)$r['c'];
        }
    }
} catch (Throwable $e) {
    $dbReady = false;
    $dbError = $e->getMessage();

    // Période “vide” quand même (pour afficher des graphiques même sans data)
    for ($i = 5; $i >= 0; $i--) {
        $months[] = $now->modify("-$i months")->format('Y-m');
    }
    $paidByMonth = array_fill(0, count($months), 0);
    $lateByMonth = array_fill(0, count($months), 0);
}

$dashboardData = [
    'months' => $months,
    'paid' => array_values(is_array($paidByMonth) ? $paidByMonth : []),
    'late' => array_values(is_array($lateByMonth) ? $lateByMonth : []),
    'locStatus' => $locStatus,
    'dbReady' => $dbReady,
];
?>

<div>
    <h1 class="page-title">Tableau de bord</h1>
    <div class="cards">
        <div class="card">
            <div class="card-label">Locataires actifs</div>
            <div class="card-value"><?= number_format($locatairesActifs, 0, ',', ' ') ?></div>
        </div>
        <div class="card">
            <div class="card-label">Loyers payés (<?= htmlspecialchars($currentMonth) ?>)</div>
            <div class="card-value"><?= number_format($loyersPayesMois, 0, ',', ' ') ?> FCFA</div>
        </div>
        <div class="card">
            <div class="card-label">Loyers en retard (<?= htmlspecialchars($currentMonth) ?>)</div>
            <div class="card-value"><?= number_format($loyersRetardMois, 0, ',', ' ') ?> FCFA</div>
        </div>
        <div class="card">
            <div class="card-label">Contrats à renouveler (30 jours)</div>
            <div class="card-value"><?= number_format($contratsARenouveler, 0, ',', ' ') ?></div>
        </div>
    </div>

    <div class="charts">
        <div class="chart-card">
            <div class="chart-title">Paiements encaissés — 6 derniers mois</div>
            <div class="chart-wrap">
                <canvas id="chart-paid"></canvas>
            </div>
            <div class="muted">Somme des paiements au statut “Payé”, regroupés par mois.</div>
        </div>
        <div class="chart-card">
            <div class="chart-title">Statut des locataires</div>
            <div class="chart-wrap">
                <canvas id="chart-loc-status"></canvas>
            </div>
            <div class="muted">Actif / En retard / Parti.</div>
        </div>
    </div>

    <div class="charts-2">
        <div class="chart-card">
            <div class="chart-title">Payé vs Retard — 6 derniers mois</div>
            <div class="chart-wrap">
                <canvas id="chart-paid-late"></canvas>
            </div>
            <div class="muted">Comparaison des montants “Payé” et “En retard”.</div>
        </div>
        <div class="chart-card">
            <div class="chart-title">Vue rapide</div>
            <div class="muted" style="margin-bottom:10px;">Conseil : ajoute quelques paiements sur plusieurs mois pour voir les courbes évoluer.</div>
            <div style="display:grid; gap:10px;">
                <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px;">
                    <div class="muted">Mois courant</div>
                    <div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars($currentMonth) ?></div>
                </div>
                <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px;">
                    <div class="muted">Période graphique</div>
                    <div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars($months[0]) ?> → <?= htmlspecialchars($months[count($months) - 1]) ?></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.DASHBOARD_DATA = <?= json_encode($dashboardData, JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <?php if (!$dbReady): ?>
        <div class="flash-message" style="background:#fffbeb; border-color:#fde68a; color:#92400e;">
            Base de données non prête ou erreur SQL. Exécute `sql/database.sql` dans phpMyAdmin puis recharge la page.
            <div class="muted" style="margin-top:6px;">Détail : <?= htmlspecialchars((string)$dbError) ?></div>
        </div>
    <?php endif; ?>
</div>

