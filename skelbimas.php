<?php
// Vieno skelbimo perziura, perziuros fiksavimas ir zinutes siuntimas
require_once __DIR__ . '/funkcijos.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT s.*, v.vardas, v.pavarde,
            (s.galioja_iki < CURDATE()) AS pasibaiges,
            (SELECT COUNT(*) FROM perziuros p WHERE p.skelbimo_id = s.id) AS perziuru_sk
     FROM skelbimai s
     JOIN vartotojai v ON v.id = s.vartotojo_id
     WHERE s.id = ?'
);
$stmt->execute(array($id));
$skelbimas = $stmt->fetch();

$v = dabartinis_vartotojas();
$ar_savininkas    = $v && $skelbimas && (int)$v['id'] === (int)$skelbimas['vartotojo_id'];
$ar_kontrolierius = $v && $v['role'] === 'kontrolierius';

// Pasibaigusi skelbima mato tik savininkas ir kontrolierius
if (!$skelbimas || ($skelbimas['pasibaiges'] && !$ar_savininkas && !$ar_kontrolierius)) {
    nustatyti_pranesima('Skelbimas nerastas arba jo galiojimas pasibaigęs.', 'klaida');
    nukreipti('index.php');
}

// Ar sis vartotojas gali rasyti zinute: prisijunges, ne savininkas, skelbimas galioja
$gali_rasyti = $v && !$ar_savininkas && !$skelbimas['pasibaiges'];

$zinute = '';
$klaidos = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$gali_rasyti) {
        nustatyti_pranesima('Negalite siųsti žinutės į šį skelbimą.', 'klaida');
        nukreipti('skelbimas.php?id=' . $id);
    }

    $zinute = isset($_POST['tekstas']) ? trim($_POST['tekstas']) : '';

    if ($zinute === '') {
        $klaidos['tekstas'] = 'Įveskite žinutės tekstą.';
    } elseif (mb_strlen($zinute, 'UTF-8') > 2000) {
        $klaidos['tekstas'] = 'Žinutė per ilga (daugiausia 2000 simbolių).';
    }

    if (!$klaidos) {
        $stmt = $pdo->prepare('INSERT INTO zinutes (skelbimo_id, siuntejo_id, tekstas) VALUES (?, ?, ?)');
        $stmt->execute(array($id, $v['id'], $zinute));
        nustatyti_pranesima('Žinutė sėkmingai išsiųsta skelbimo autoriui.');
        nukreipti('skelbimas.php?id=' . $id);
    }
}

// Perziuros fiksavimas: skaiciuojami prisijunge paprasti vartotojai (ne savininkas,
// ne kontrolierius / admin), kiekvienas tik viena karta (INSERT IGNORE + pirminis raktas)
if ($v && $v['role'] === 'vartotojas' && !$ar_savininkas && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('INSERT IGNORE INTO perziuros (skelbimo_id, vartotojo_id) VALUES (?, ?)');
    $stmt->execute(array($id, $v['id']));
}

$puslapio_pavadinimas = $skelbimas['pavadinimas'];
require __DIR__ . '/header.php';
?>

<p><a href="index.php">&larr; Grįžti į skelbimų sąrašą</a></p>

<div class="kortele">
    <span class="zyma <?= h($skelbimas['rubrika']) ?>"><?= h(rubrikos_pavadinimas($skelbimas['rubrika'])) ?></span>
    <?php if ($skelbimas['pasibaiges']): ?>
        <span class="zyma pasibaiges">Pasibaigęs</span>
    <?php endif; ?>
    <h2><?= h($skelbimas['pavadinimas']) ?></h2>

    <table class="detales">
        <tr><th>Miestas</th><td><?= h($skelbimas['miestas']) ?></td></tr>
        <tr><th>Atlyginimas</th><td>
            <?= $skelbimas['atlyginimas'] !== null
                ? h(number_format((float)$skelbimas['atlyginimas'], 2, ',', ' ')) . ' €'
                : 'Nenurodytas' ?>
        </td></tr>
        <tr><th>Galioja iki</th><td><?= h($skelbimas['galioja_iki']) ?></td></tr>
        <tr><th>Paskelbė</th><td><?= h($skelbimas['vardas'] . ' ' . $skelbimas['pavarde']) ?></td></tr>
        <tr><th>Įdėtas</th><td><?= h($skelbimas['sukurta']) ?></td></tr>
        <?php if ($ar_savininkas || $ar_kontrolierius): ?>
            <tr><th>Peržiūrėjo vartotojų</th><td><strong><?= (int)$skelbimas['perziuru_sk'] ?></strong></td></tr>
        <?php endif; ?>
    </table>

    <p class="aprasymas"><?= nl2br(h($skelbimas['aprasymas'])) ?></p>

    <?php if ($ar_savininkas): ?>
        <a href="skelbimo_forma.php?id=<?= (int)$skelbimas['id'] ?>" class="mygtukas">Redaguoti</a>
        <a href="zinutes.php?skelbimas=<?= (int)$skelbimas['id'] ?>" class="mygtukas antrinis">Gautos žinutės</a>
    <?php endif; ?>
    <?php if ($ar_savininkas || $ar_kontrolierius): ?>
        <form method="post" action="skelbimo_trynimas.php" class="eilutes-forma"
              onsubmit="return confirm('Ar tikrai norite ištrinti šį skelbimą?');">
            <input type="hidden" name="id" value="<?= (int)$skelbimas['id'] ?>">
            <button type="submit" class="pavojingas">Ištrinti skelbimą</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($gali_rasyti): ?>
    <h3>Parašyti žinutę skelbimo autoriui</h3>
    <form method="post" class="forma" novalidate>
        <div class="<?= lauko_klase($klaidos, 'tekstas') ?>">
            <label for="tekstas">Žinutė *</label>
            <textarea id="tekstas" name="tekstas"><?= h($zinute) ?></textarea>
            <?= lauko_klaida($klaidos, 'tekstas') ?>
        </div>
        <button type="submit">Siųsti žinutę</button>
    </form>
<?php elseif (!$v): ?>
    <p><a href="prisijungimas.php">Prisijunkite</a>, jei norite parašyti žinutę skelbimo autoriui.</p>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
