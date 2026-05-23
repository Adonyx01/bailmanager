<?php
session_start();
require __DIR__ . '/config/db.php';

// Route très simple via paramètre ?page=
$page = $_GET['page'] ?? 'dashboard';

// Liste des pages autorisées
$allowedPages = ['dashboard', 'biens', 'locataires', 'paiements', 'contrats'];
if (!in_array($page, $allowedPages)) {
    $page = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BailManager Africa</title>
    <link rel="stylesheet" href="public/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="logo">BailManager Africa</div>
            <nav>
                <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Tableau de bord</a>
                <a href="?page=biens" class="<?= $page === 'biens' ? 'active' : '' ?>">Biens</a>
                <a href="?page=locataires" class="<?= $page === 'locataires' ? 'active' : '' ?>">Locataires</a>
                <a href="?page=paiements" class="<?= $page === 'paiements' ? 'active' : '' ?>">Paiements</a>
                <a href="?page=contrats" class="<?= $page === 'contrats' ? 'active' : '' ?>">Contrats & reçus</a>
            </nav>
        </aside>
        <main class="content">
            <?php
            if (isset($_SESSION['flash'])) {
                echo '<div class="flash-message">' . htmlspecialchars($_SESSION['flash']) . '</div>';
                unset($_SESSION['flash']);
            }
            include __DIR__ . '/pages/' . $page . '.php';
            ?>
        </main>
    </div>
    <script src="public/js/app.js"></script>
</body>
</html>

