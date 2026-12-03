<?php
// Titulinis puslapis: darbo pavadinimas, autorius ir galiojanciu skelbimu sarasas
require_once __DIR__ . '/funkcijos.php';

// Filtrai is adreso eilutes
$rubrika = isset($_GET['rubrika']) ? $_GET['rubrika'] : '';
$paieska = isset($_GET['paieska']) ? trim($_GET['paieska']) : '';

$salygos = array('s.galioja_iki >= CURDATE()');
$parametrai = array();

if ($rubrika === 'ieskau' || $rubrika === 'siulau') {
    $salygos[] = 's.rubrika = ?';
    $parametrai[] = $rubrika;
} else {
    $rubrika = '';
}

if ($paieska !== '') {
    $salygos[] = '(s.pavadinimas LIKE ? OR s.aprasymas LIKE ? OR s.miestas LIKE ?)';
    $zodis = '%' . $paieska . '%';
    $parametrai[] = $zodis;
    $parametrai[] = $zodis;
    $parametrai[] = $zodis;
}

$sql = 'SELECT s.*, v.vardas, v.pavarde
        FROM skelbimai s
        JOIN vartotojai v ON v.id = s.vartotojo_id
        WHERE ' . implode(' AND ', $salygos) . '
        ORDER BY s.sukurta DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($parametrai);
$skelbimai = $stmt->fetchAll();

$puslapio_pavadinimas = SVETAINES_PAVADINIMAS;
require __DIR__ . '/header.php';
?>

<section class="titulinis">
    <h1><?= h(SVETAINES_PAVADINIMAS) ?></h1>
    <p>Autorius: <strong><?= h(AUTORIUS) ?></strong></p>
</section>

<h2>Galiojantys skelbimai</h2>

<form method="get" class="filtras">
    <select name="rubrika">
        <option value="">Visos rubrikos</option>
        <option value="ieskau" <?= $rubrika === 'ieskau' ? 'selected' : '' ?>>Ieškau darbo</option>
        <option value="siulau" <?= $rubrika === 'siulau' ? 'selected' : '' ?>>Siūlau darbą</option>
    </select>
    <input type="text" name="paieska" placeholder="Paieška (pavadinimas, aprašymas, miestas)"
           value="<?= h($paieska) ?>">
    <button type="submit">Ieškoti</button>
    <?php if ($rubrika !== '' || $paieska !== ''): ?>
        <a href="index.php" class="mygtukas antrinis">Išvalyti</a>
    <?php endif; ?>
</form>

<?php if (!$skelbimai): ?>
    <p>Skelbimų nerasta.</p>
<?php endif; ?>

<?php foreach ($skelbimai as $s): ?>
    <div class="kortele">
        <span class="zyma <?= h($s['rubrika']) ?>"><?= h(rubrikos_pavadinimas($s['rubrika'])) ?></span>
        <h3><a href="skelbimas.php?id=<?= (int)$s['id'] ?>"><?= h($s['pavadinimas']) ?></a></h3>
        <div class="info">
            <?= h($s['miestas']) ?>
            <?php if ($s['atlyginimas'] !== null): ?>
                &middot; <?= h(number_format((float)$s['atlyginimas'], 2, ',', ' ')) ?> €
            <?php endif; ?>
            &middot; Galioja iki <?= h($s['galioja_iki']) ?>
            &middot; Paskelbė <?= h($s['vardas'] . ' ' . $s['pavarde']) ?>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/footer.php'; ?>
