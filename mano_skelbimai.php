<?php
// Prisijungusio vartotojo skelbimai: perziuru ir zinuciu skaicius, redagavimas, trynimas
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles('vartotojas');

$v = dabartinis_vartotojas();

$stmt = $pdo->prepare(
    'SELECT s.*,
            (s.galioja_iki < CURDATE()) AS pasibaiges,
            (SELECT COUNT(*) FROM perziuros p WHERE p.skelbimo_id = s.id) AS perziuru_sk,
            (SELECT COUNT(*) FROM zinutes z WHERE z.skelbimo_id = s.id) AS zinuciu_sk,
            (SELECT COUNT(*) FROM zinutes z WHERE z.skelbimo_id = s.id AND z.perskaityta = 0) AS nauju_sk
     FROM skelbimai s
     WHERE s.vartotojo_id = ?
     ORDER BY s.sukurta DESC'
);
$stmt->execute(array($v['id']));
$skelbimai = $stmt->fetchAll();

$puslapio_pavadinimas = 'Mano skelbimai';
require __DIR__ . '/header.php';
?>

<h2>Mano skelbimai</h2>

<?php if ($v['gali_skelbti']): ?>
    <p><a href="skelbimo_forma.php" class="mygtukas">+ Naujas skelbimas</a></p>
<?php else: ?>
    <div class="pranesimas klaida">
        Administratorius dar nesuteikė jums teisės dėti skelbimų.
        Kai teisė bus suteikta, čia galėsite kurti naujus skelbimus.
    </div>
<?php endif; ?>

<?php if (!$skelbimai): ?>
    <p>Jūs dar neturite skelbimų.</p>
<?php else: ?>
    <table class="lentele">
        <tr>
            <th>Pavadinimas</th>
            <th>Rubrika</th>
            <th>Galioja iki</th>
            <th>Peržiūrėjo</th>
            <th>Žinutės</th>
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
                <td><?= h($s['galioja_iki']) ?></td>
                <td><?= (int)$s['perziuru_sk'] ?></td>
                <td>
                    <a href="zinutes.php?skelbimas=<?= (int)$s['id'] ?>"><?= (int)$s['zinuciu_sk'] ?></a>
                    <?php if ($s['nauju_sk'] > 0): ?>
                        <span class="skaicius" title="Neperskaitytos"><?= (int)$s['nauju_sk'] ?></span>
                    <?php endif; ?>
                </td>
                <td class="veiksmai">
                    <?php if ($v['gali_skelbti']): ?>
                        <a href="skelbimo_forma.php?id=<?= (int)$s['id'] ?>" class="mygtukas mazas">Redaguoti</a>
                    <?php endif; ?>
                    <form method="post" action="skelbimo_trynimas.php" class="eilutes-forma"
                          onsubmit="return confirm('Ar tikrai norite ištrinti šį skelbimą?');">
                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <button type="submit" class="pavojingas mazas">Ištrinti</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
