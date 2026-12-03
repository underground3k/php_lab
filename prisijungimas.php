<?php
// Prisijungimas prie sistemos
require_once __DIR__ . '/funkcijos.php';

if (prisijunges()) {
    nukreipti('index.php');
}

$prisijungimo_vardas = '';
$klaidos = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prisijungimo_vardas = isset($_POST['prisijungimo_vardas']) ? trim($_POST['prisijungimo_vardas']) : '';
    $slaptazodis = isset($_POST['slaptazodis']) ? $_POST['slaptazodis'] : '';

    if ($prisijungimo_vardas === '') {
        $klaidos['prisijungimo_vardas'] = 'Įveskite prisijungimo vardą.';
    }
    if ($slaptazodis === '') {
        $klaidos['slaptazodis'] = 'Įveskite slaptažodį.';
    }

    if (!$klaidos) {
        $stmt = $pdo->prepare('SELECT * FROM vartotojai WHERE prisijungimo_vardas = ?');
        $stmt->execute(array($prisijungimo_vardas));
        $vartotojas = $stmt->fetch();

        if (!$vartotojas || !password_verify($slaptazodis, $vartotojas['slaptazodis'])) {
            $klaidos['bendra'] = 'Neteisingas prisijungimo vardas arba slaptažodis.';
        } elseif (!$vartotojas['aktyvus']) {
            $klaidos['bendra'] = 'Jūsų paskyra užblokuota. Kreipkitės į administratorių.';
        } else {
            session_regenerate_id(true);
            $_SESSION['vartotojo_id'] = $vartotojas['id'];
            nustatyti_pranesima('Sėkmingai prisijungėte. Sveiki, ' . $vartotojas['vardas'] . '!');
            nukreipti('index.php');
        }
    }
}

$puslapio_pavadinimas = 'Prisijungimas';
require __DIR__ . '/header.php';
?>

<h2>Prisijungimas</h2>

<?php if (isset($klaidos['bendra'])): ?>
    <div class="pranesimas klaida"><?= h($klaidos['bendra']) ?></div>
<?php endif; ?>

<form method="post" class="forma" novalidate>
    <div class="<?= lauko_klase($klaidos, 'prisijungimo_vardas') ?>">
        <label for="prisijungimo_vardas">Prisijungimo vardas</label>
        <input type="text" id="prisijungimo_vardas" name="prisijungimo_vardas" value="<?= h($prisijungimo_vardas) ?>">
        <?= lauko_klaida($klaidos, 'prisijungimo_vardas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'slaptazodis') ?>">
        <label for="slaptazodis">Slaptažodis</label>
        <input type="password" id="slaptazodis" name="slaptazodis">
        <?= lauko_klaida($klaidos, 'slaptazodis') ?>
    </div>
    <button type="submit">Prisijungti</button>
    <p>Neturite paskyros? <a href="registracija.php">Užsiregistruokite</a>.</p>
</form>

<?php require __DIR__ . '/footer.php'; ?>
