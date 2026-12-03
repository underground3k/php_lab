<?php
// Bendra puslapio virsutine dalis su meniu.
// Pries itraukiant galima nustatyti $puslapio_pavadinimas.
require_once __DIR__ . '/funkcijos.php';

$v = dabartinis_vartotojas();
$pranesimas = paimti_pranesima();
if (!isset($puslapio_pavadinimas)) {
    $puslapio_pavadinimas = SVETAINES_PAVADINIMAS;
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($puslapio_pavadinimas) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="virsus">
    <div class="konteineris">
        <a href="index.php" class="logotipas">Darbo skelbimai</a>
        <nav>
            <a href="index.php">Skelbimai</a>
            <?php if ($v): ?>
                <?php if ($v['role'] === 'vartotojas'): ?>
                    <a href="mano_skelbimai.php">Mano skelbimai</a>
                    <?php
                    // Neperskaitytu zinuciu skaicius meniu
                    $stmt = $pdo->prepare(
                        'SELECT COUNT(*) FROM zinutes z JOIN skelbimai s ON s.id = z.skelbimo_id
                         WHERE s.vartotojo_id = ? AND z.perskaityta = 0'
                    );
                    $stmt->execute(array($v['id']));
                    $nauju_zinuciu = (int)$stmt->fetchColumn();
                    ?>
                    <a href="zinutes.php">Gautos žinutės<?php if ($nauju_zinuciu): ?> <span class="skaicius"><?= $nauju_zinuciu ?></span><?php endif; ?></a>
                <?php endif; ?>
                <?php if ($v['role'] === 'kontrolierius'): ?>
                    <a href="kontrolierius_skelbimai.php">Skelbimų kontrolė</a>
                <?php endif; ?>
                <?php if ($v['role'] === 'administratorius'): ?>
                    <a href="admin_vartotojai.php">Vartotojų valdymas</a>
                <?php endif; ?>
                <span class="vartotojas">
                    <?= h($v['vardas'] . ' ' . $v['pavarde']) ?>
                    (<?= h(roles_pavadinimas($v['role'])) ?>)
                </span>
                <a href="atsijungimas.php">Atsijungti</a>
            <?php else: ?>
                <a href="prisijungimas.php">Prisijungti</a>
                <a href="registracija.php">Registruotis</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="konteineris">
<?php if ($pranesimas): ?>
    <div class="pranesimas <?= h($pranesimas['tipas']) ?>"><?= h($pranesimas['tekstas']) ?></div>
<?php endif; ?>
