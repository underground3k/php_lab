<?php
// Administratoriaus aplinka: vartotoju valdymas
// (teise deti skelbimus, roles keitimas, blokavimas, trynimas)
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles('administratorius');

$admin = dabartinis_vartotojas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $veiksmas = isset($_POST['veiksmas']) ? $_POST['veiksmas'] : '';

    $stmt = $pdo->prepare('SELECT * FROM vartotojai WHERE id = ?');
    $stmt->execute(array($id));
    $vartotojas = $stmt->fetch();

    if (!$vartotojas) {
        nustatyti_pranesima('Vartotojas nerastas.', 'klaida');
        nukreipti('admin_vartotojai.php');
    }
    // Administratorius negali keisti pats saves (kad netycia neprarastu prieigos)
    if ((int)$vartotojas['id'] === (int)$admin['id']) {
        nustatyti_pranesima('Negalite keisti savo paties paskyros.', 'klaida');
        nukreipti('admin_vartotojai.php');
    }

    $vardas = $vartotojas['prisijungimo_vardas'];

    if ($veiksmas === 'teise') {
        $nauja = $vartotojas['gali_skelbti'] ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE vartotojai SET gali_skelbti = ? WHERE id = ?');
        $stmt->execute(array($nauja, $id));
        nustatyti_pranesima($nauja
            ? 'Vartotojui „' . $vardas . '“ suteikta teisė dėti skelbimus.'
            : 'Vartotojui „' . $vardas . '“ atimta teisė dėti skelbimus.');

    } elseif ($veiksmas === 'role') {
        $role = isset($_POST['role']) ? $_POST['role'] : '';
        if (!in_array($role, array('vartotojas', 'kontrolierius', 'administratorius'), true)) {
            nustatyti_pranesima('Neteisinga rolė.', 'klaida');
        } else {
            $stmt = $pdo->prepare('UPDATE vartotojai SET role = ? WHERE id = ?');
            $stmt->execute(array($role, $id));
            nustatyti_pranesima('Vartotojo „' . $vardas . '“ rolė pakeista į „' . roles_pavadinimas($role) . '“.');
        }

    } elseif ($veiksmas === 'blokuoti') {
        $naujas = $vartotojas['aktyvus'] ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE vartotojai SET aktyvus = ? WHERE id = ?');
        $stmt->execute(array($naujas, $id));
        nustatyti_pranesima($naujas
            ? 'Vartotojas „' . $vardas . '“ atblokuotas.'
            : 'Vartotojas „' . $vardas . '“ užblokuotas. Jis nebegalės prisijungti.');

    } elseif ($veiksmas === 'trinti') {
        // Kartu istrinami jo skelbimai, zinutes ir perziuros (ON DELETE CASCADE)
        $stmt = $pdo->prepare('DELETE FROM vartotojai WHERE id = ?');
        $stmt->execute(array($id));
        nustatyti_pranesima('Vartotojas „' . $vardas . '“ ir visi jo skelbimai ištrinti.');

    } else {
        nustatyti_pranesima('Nežinomas veiksmas.', 'klaida');
    }

    nukreipti('admin_vartotojai.php');
}

$vartotojai = $pdo->query(
    'SELECT v.*, (SELECT COUNT(*) FROM skelbimai s WHERE s.vartotojo_id = v.id) AS skelbimu_sk
     FROM vartotojai v
     ORDER BY v.role, v.prisijungimo_vardas'
)->fetchAll();

$puslapio_pavadinimas = 'Vartotojų valdymas';
require __DIR__ . '/header.php';
?>

<h2>Vartotojų valdymas</h2>
<p class="pastaba">
    Teisė dėti skelbimus taikoma vartotojams su role „Vartotojas“.
    Užblokuotas vartotojas negali prisijungti.
</p>

<table class="lentele">
    <tr>
        <th>Prisijungimo vardas</th>
        <th>Vardas, pavardė</th>
        <th>El. paštas</th>
        <th>Skelbimų</th>
        <th>Rolė</th>
        <th>Gali skelbti</th>
        <th>Būsena</th>
        <th>Veiksmai</th>
    </tr>
    <?php foreach ($vartotojai as $u): ?>
        <?php $as = (int)$u['id'] === (int)$admin['id']; ?>
        <tr>
            <td><?= h($u['prisijungimo_vardas']) ?><?= $as ? ' <span class="pastaba">(jūs)</span>' : '' ?></td>
            <td><?= h($u['vardas'] . ' ' . $u['pavarde']) ?></td>
            <td><?= h($u['el_pastas']) ?></td>
            <td><?= (int)$u['skelbimu_sk'] ?></td>
            <td>
                <?php if ($as): ?>
                    <?= h(roles_pavadinimas($u['role'])) ?>
                <?php else: ?>
                    <form method="post" class="eilutes-forma">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="veiksmas" value="role">
                        <select name="role" onchange="this.form.submit()">
                            <?php foreach (array('vartotojas', 'kontrolierius', 'administratorius') as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= h(roles_pavadinimas($r)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="mazas">Keisti</button></noscript>
                    </form>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($u['role'] !== 'vartotojas'): ?>
                    <span class="pastaba">–</span>
                <?php elseif ($as): ?>
                    <?= $u['gali_skelbti'] ? 'Taip' : 'Ne' ?>
                <?php else: ?>
                    <form method="post" class="eilutes-forma">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="veiksmas" value="teise">
                        <?php if ($u['gali_skelbti']): ?>
                            <span class="zyma nauja">Taip</span>
                            <button type="submit" class="antrinis mazas">Atimti</button>
                        <?php else: ?>
                            <span class="zyma blokuotas">Ne</span>
                            <button type="submit" class="mazas">Suteikti</button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($u['aktyvus']): ?>
                    Aktyvus
                <?php else: ?>
                    <span class="zyma blokuotas">Užblokuotas</span>
                <?php endif; ?>
            </td>
            <td class="veiksmai">
                <?php if (!$as): ?>
                    <form method="post" class="eilutes-forma">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="veiksmas" value="blokuoti">
                        <button type="submit" class="antrinis mazas"><?= $u['aktyvus'] ? 'Blokuoti' : 'Atblokuoti' ?></button>
                    </form>
                    <form method="post" class="eilutes-forma"
                          onsubmit="return confirm('Ar tikrai ištrinti vartotoją ir visus jo skelbimus?');">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="veiksmas" value="trinti">
                        <button type="submit" class="pavojingas mazas">Ištrinti</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>
