<?php
// Kontrolieriaus aplinka: visi skelbimai (ir pasibaige), perziuru skaicius, netinkamu trynimas
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles('kontrolierius');

$busena = isset($_GET['busena']) ? $_GET['busena'] : 'visi';
$paieska = isset($_GET['paieska']) ? trim($_GET['paieska']) : '';

$salygos = array('1 = 1');
$parametrai = array();

if ($busena === 'galiojantys') {
    $salygos[] = 's.galioja_iki >= CURDATE()';
} elseif ($busena === 'pasibaige') {
    $salygos[] = 's.galioja_iki < CURDATE()';
} else {
    $busena = 'visi';
}

if ($paieska !== '') {
    $salygos[] = '(s.pavadinimas LIKE ? OR s.aprasymas LIKE ? OR v.prisijungimo_vardas LIKE ?)';
    $zodis = '%' . $paieska . '%';
    $parametrai[] = $zodis;
    $parametrai[] = $zodis;
    $parametrai[] = $zodis;
}

$stmt = $pdo->prepare(
    'SELECT s.*, v.vardas, v.pavarde, v.prisijungimo_vardas,
            (s.galioja_iki < CURDATE()) AS pasibaiges,
            (SELECT COUNT(*) FROM perziuros p WHERE p.skelbimo_id = s.id) AS perziuru_sk,
            (SELECT COUNT(*) FROM zinutes z WHERE z.skelbimo_id = s.id) AS zinuciu_sk
     FROM skelbimai s
     JOIN vartotojai v ON v.id = s.vartotojo_id
     WHERE ' . implode(' AND ', $salygos) . '
     ORDER BY s.sukurta DESC'
);
$stmt->execute($parametrai);
$skelbimai = $stmt->fetchAll();

$puslapio_pavadinimas = 'Skelbimų kontrolė';
require __DIR__ . '/header.php';
?>

<h2>Skelbimų kontrolė</h2>
<p class="pastaba">Čia matomi visi sistemos skelbimai. Netinkamus skelbimus galite ištrinti.</p>

<form method="get" class="filtras">
    <select name="busena">
        <option value="visi" <?= $busena === 'visi' ? 'selected' : '' ?>>Visi skelbimai</option>
        <option value="galiojantys" <?= $busena === 'galiojantys' ? 'selected' : '' ?>>Galiojantys</option>
        <option value="pasibaige" <?= $busena === 'pasibaige' ? 'selected' : '' ?>>Pasibaigę</option>
    </select>
    <input type="text" name="paieska" placeholder="Pavadinimas, aprašymas ar autorius" value="<?= h($paieska) ?>">
    <button type="submit">Filtruoti</button>
</form>

<p>Rasta skelbimų: <strong><?= count($skelbimai) ?></strong></p>

<?php if ($skelbimai): ?>
    <table class="lentele">
        <tr>
            <th>Pavadinimas</th>
            <th>Rubrika</th>
            <th>Autorius</th>
            <th>Galioja iki</th>
            <th>Peržiūrėjo</th>
            <th>Žinučių</th>
            <th>Veiksmai</th>
        </tr>
        <?php foreach ($skelbimai as $s): ?>
            <tr>
                <td>
                    <a href="skelbimas.php?id=<?= (int)$s['id'] ?>"><?= h($s['pavadinimas']) ?></a>
                    <?php if ($s['pasibaiges']): ?>
                        <span class="zyma pasibaiges">Pasibaigęs</span>
                    <?php endif; ?>
                </td>
                <td><span class="zyma <?= h($s['rubrika']) ?>"><?= h(rubrikos_pavadinimas($s['rubrika'])) ?></span></td>
                <td><?= h($s['vardas'] . ' ' . $s['pavarde']) ?><br>
                    <span class="pastaba"><?= h($s['prisijungimo_vardas']) ?></span></td>
                <td><?= h($s['galioja_iki']) ?></td>
                <td><?= (int)$s['perziuru_sk'] ?></td>
                <td><?= (int)$s['zinuciu_sk'] ?></td>
                <td>
                    <form method="post" action="skelbimo_trynimas.php" class="eilutes-forma"
                          onsubmit="return confirm('Ar tikrai norite ištrinti šį skelbimą kaip netinkamą?');">
                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <button type="submit" class="pavojingas mazas">Ištrinti</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
