<?php
// I vartotojo skelbimus gautos zinutes (galima filtruoti pagal skelbima: ?skelbimas=ID)
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles('vartotojas');

$v = dabartinis_vartotojas();
$skelbimo_id = isset($_GET['skelbimas']) ? (int)$_GET['skelbimas'] : 0;

// Vartotojo skelbimai filtrui
$stmt = $pdo->prepare('SELECT id, pavadinimas FROM skelbimai WHERE vartotojo_id = ? ORDER BY pavadinimas');
$stmt->execute(array($v['id']));
$mano_skelbimai = $stmt->fetchAll();

$sql = 'SELECT z.*, s.pavadinimas AS skelbimo_pavadinimas,
               siunt.vardas, siunt.pavarde, siunt.el_pastas
        FROM zinutes z
        JOIN skelbimai s     ON s.id = z.skelbimo_id
        JOIN vartotojai siunt ON siunt.id = z.siuntejo_id
        WHERE s.vartotojo_id = ?';
$parametrai = array($v['id']);
if ($skelbimo_id > 0) {
    $sql .= ' AND s.id = ?';
    $parametrai[] = $skelbimo_id;
}
$sql .= ' ORDER BY z.issiusta DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($parametrai);
$zinutes = $stmt->fetchAll();

// Parodytas zinutes pazymime kaip perskaitytas (zyma "Nauja" matoma si karta)
$neperskaitytos = array();
foreach ($zinutes as $z) {
    if (!$z['perskaityta']) {
        $neperskaitytos[] = (int)$z['id'];
    }
}
if ($neperskaitytos) {
    $vietos = implode(',', array_fill(0, count($neperskaitytos), '?'));
    $stmt = $pdo->prepare('UPDATE zinutes SET perskaityta = 1 WHERE id IN (' . $vietos . ')');
    $stmt->execute($neperskaitytos);
}

$puslapio_pavadinimas = 'Gautos žinutės';
require __DIR__ . '/header.php';
?>

<h2>Gautos žinutės</h2>

<?php if ($mano_skelbimai): ?>
    <form method="get" class="filtras">
        <select name="skelbimas">
            <option value="0">Visi mano skelbimai</option>
            <?php foreach ($mano_skelbimai as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= $skelbimo_id === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= h($s['pavadinimas']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Rodyti</button>
    </form>
<?php endif; ?>

<?php if (!$zinutes): ?>
    <p>Žinučių nėra.</p>
<?php endif; ?>

<?php foreach ($zinutes as $z): ?>
    <div class="kortele">
        <?php if (!$z['perskaityta']): ?>
            <span class="zyma nauja">Nauja</span>
        <?php endif; ?>
        <div class="info">
            Skelbimas: <a href="skelbimas.php?id=<?= (int)$z['skelbimo_id'] ?>"><?= h($z['skelbimo_pavadinimas']) ?></a>
            &middot; <?= h($z['issiusta']) ?>
        </div>
        <p><strong><?= h($z['vardas'] . ' ' . $z['pavarde']) ?></strong>
           (<a href="mailto:<?= h($z['el_pastas']) ?>"><?= h($z['el_pastas']) ?></a>):</p>
        <p><?= nl2br(h($z['tekstas'])) ?></p>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/footer.php'; ?>
