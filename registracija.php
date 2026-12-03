<?php
// Naujo vartotojo registracija
require_once __DIR__ . '/funkcijos.php';

if (prisijunges()) {
    nukreipti('index.php');
}

$duomenys = array(
    'prisijungimo_vardas' => '',
    'vardas'              => '',
    'pavarde'             => '',
    'el_pastas'           => '',
);
$klaidos = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($duomenys as $laukas => $reiksme) {
        $duomenys[$laukas] = isset($_POST[$laukas]) ? trim($_POST[$laukas]) : '';
    }
    $slaptazodis  = isset($_POST['slaptazodis']) ? $_POST['slaptazodis'] : '';
    $slaptazodis2 = isset($_POST['slaptazodis2']) ? $_POST['slaptazodis2'] : '';

    // Ivedamu duomenu kontrole
    if ($duomenys['prisijungimo_vardas'] === '') {
        $klaidos['prisijungimo_vardas'] = 'Įveskite prisijungimo vardą.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $duomenys['prisijungimo_vardas'])) {
        $klaidos['prisijungimo_vardas'] = 'Prisijungimo vardas turi būti 3–50 simbolių: lotyniškos raidės, skaičiai arba _.';
    }

    if ($duomenys['vardas'] === '') {
        $klaidos['vardas'] = 'Įveskite vardą.';
    } elseif (mb_strlen($duomenys['vardas'], 'UTF-8') > 50) {
        $klaidos['vardas'] = 'Vardas per ilgas (daugiausia 50 simbolių).';
    }

    if ($duomenys['pavarde'] === '') {
        $klaidos['pavarde'] = 'Įveskite pavardę.';
    } elseif (mb_strlen($duomenys['pavarde'], 'UTF-8') > 50) {
        $klaidos['pavarde'] = 'Pavardė per ilga (daugiausia 50 simbolių).';
    }

    if ($duomenys['el_pastas'] === '') {
        $klaidos['el_pastas'] = 'Įveskite el. pašto adresą.';
    } elseif (!filter_var($duomenys['el_pastas'], FILTER_VALIDATE_EMAIL)) {
        $klaidos['el_pastas'] = 'Neteisingas el. pašto formatas.';
    }

    if (strlen($slaptazodis) < 6) {
        $klaidos['slaptazodis'] = 'Slaptažodis turi būti bent 6 simbolių.';
    } elseif ($slaptazodis !== $slaptazodis2) {
        $klaidos['slaptazodis2'] = 'Slaptažodžiai nesutampa.';
    }

    // Ar vardas / el. pastas dar neuzimti
    if (!isset($klaidos['prisijungimo_vardas'])) {
        $stmt = $pdo->prepare('SELECT id FROM vartotojai WHERE prisijungimo_vardas = ?');
        $stmt->execute(array($duomenys['prisijungimo_vardas']));
        if ($stmt->fetch()) {
            $klaidos['prisijungimo_vardas'] = 'Toks prisijungimo vardas jau užimtas.';
        }
    }
    if (!isset($klaidos['el_pastas'])) {
        $stmt = $pdo->prepare('SELECT id FROM vartotojai WHERE el_pastas = ?');
        $stmt->execute(array($duomenys['el_pastas']));
        if ($stmt->fetch()) {
            $klaidos['el_pastas'] = 'Vartotojas su tokiu el. paštu jau užregistruotas.';
        }
    }

    if (!$klaidos) {
        // Naujas vartotojas negali deti skelbimu, kol administratorius nesuteiks teises
        $stmt = $pdo->prepare(
            'INSERT INTO vartotojai (prisijungimo_vardas, slaptazodis, vardas, pavarde, el_pastas, role, gali_skelbti)
             VALUES (?, ?, ?, ?, ?, \'vartotojas\', 0)'
        );
        $stmt->execute(array(
            $duomenys['prisijungimo_vardas'],
            password_hash($slaptazodis, PASSWORD_DEFAULT),
            $duomenys['vardas'],
            $duomenys['pavarde'],
            $duomenys['el_pastas'],
        ));
        nustatyti_pranesima('Registracija sėkminga. Dabar galite prisijungti. Skelbimus dėti galėsite, kai administratorius suteiks teisę.');
        nukreipti('prisijungimas.php');
    }
}

$puslapio_pavadinimas = 'Registracija';
require __DIR__ . '/header.php';
?>

<h2>Registracija</h2>

<?php if ($klaidos): ?>
    <div class="pranesimas klaida">Formoje yra klaidų. Pataisykite pažymėtus laukus.</div>
<?php endif; ?>

<form method="post" class="forma" novalidate>
    <div class="<?= lauko_klase($klaidos, 'prisijungimo_vardas') ?>">
        <label for="prisijungimo_vardas">Prisijungimo vardas *</label>
        <input type="text" id="prisijungimo_vardas" name="prisijungimo_vardas" value="<?= h($duomenys['prisijungimo_vardas']) ?>">
        <?= lauko_klaida($klaidos, 'prisijungimo_vardas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'vardas') ?>">
        <label for="vardas">Vardas *</label>
        <input type="text" id="vardas" name="vardas" value="<?= h($duomenys['vardas']) ?>">
        <?= lauko_klaida($klaidos, 'vardas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'pavarde') ?>">
        <label for="pavarde">Pavardė *</label>
        <input type="text" id="pavarde" name="pavarde" value="<?= h($duomenys['pavarde']) ?>">
        <?= lauko_klaida($klaidos, 'pavarde') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'el_pastas') ?>">
        <label for="el_pastas">El. paštas *</label>
        <input type="email" id="el_pastas" name="el_pastas" value="<?= h($duomenys['el_pastas']) ?>">
        <?= lauko_klaida($klaidos, 'el_pastas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'slaptazodis') ?>">
        <label for="slaptazodis">Slaptažodis * (bent 6 simboliai)</label>
        <input type="password" id="slaptazodis" name="slaptazodis">
        <?= lauko_klaida($klaidos, 'slaptazodis') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'slaptazodis2') ?>">
        <label for="slaptazodis2">Pakartokite slaptažodį *</label>
        <input type="password" id="slaptazodis2" name="slaptazodis2">
        <?= lauko_klaida($klaidos, 'slaptazodis2') ?>
    </div>
    <button type="submit">Registruotis</button>
    <p>Jau turite paskyrą? <a href="prisijungimas.php">Prisijunkite</a>.</p>
</form>

<?php require __DIR__ . '/footer.php'; ?>
