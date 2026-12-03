<?php
// Naujo skelbimo kurimas arba esamo redagavimas (?id=...)
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles('vartotojas');

$v = dabartinis_vartotojas();

// Deti / redaguoti skelbimus galima tik turint administratoriaus suteikta teise
if (!$v['gali_skelbti']) {
    nustatyti_pranesima('Neturite teisės dėti skelbimų. Kreipkitės į administratorių.', 'klaida');
    nukreipti('mano_skelbimai.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$redagavimas = $id > 0;

$duomenys = array(
    'rubrika'     => '',
    'pavadinimas' => '',
    'aprasymas'   => '',
    'miestas'     => '',
    'atlyginimas' => '',
    'galioja_iki' => date('Y-m-d', strtotime('+30 days')),
);

if ($redagavimas) {
    $stmt = $pdo->prepare('SELECT * FROM skelbimai WHERE id = ? AND vartotojo_id = ?');
    $stmt->execute(array($id, $v['id']));
    $esamas = $stmt->fetch();
    if (!$esamas) {
        nustatyti_pranesima('Skelbimas nerastas arba jis ne jūsų.', 'klaida');
        nukreipti('mano_skelbimai.php');
    }
    foreach ($duomenys as $laukas => $reiksme) {
        $duomenys[$laukas] = (string)$esamas[$laukas];
    }
}

$klaidos = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($duomenys as $laukas => $reiksme) {
        $duomenys[$laukas] = isset($_POST[$laukas]) ? trim($_POST[$laukas]) : '';
    }

    // Ivedamu duomenu kontrole
    if ($duomenys['rubrika'] !== 'ieskau' && $duomenys['rubrika'] !== 'siulau') {
        $klaidos['rubrika'] = 'Pasirinkite rubriką.';
    }

    $ilgis = mb_strlen($duomenys['pavadinimas'], 'UTF-8');
    if ($ilgis === 0) {
        $klaidos['pavadinimas'] = 'Įveskite pavadinimą.';
    } elseif ($ilgis < 5 || $ilgis > 150) {
        $klaidos['pavadinimas'] = 'Pavadinimas turi būti 5–150 simbolių.';
    }

    if ($duomenys['aprasymas'] === '') {
        $klaidos['aprasymas'] = 'Įveskite aprašymą.';
    } elseif (mb_strlen($duomenys['aprasymas'], 'UTF-8') < 10) {
        $klaidos['aprasymas'] = 'Aprašymas per trumpas (bent 10 simbolių).';
    }

    if ($duomenys['miestas'] === '') {
        $klaidos['miestas'] = 'Įveskite miestą.';
    } elseif (mb_strlen($duomenys['miestas'], 'UTF-8') > 50) {
        $klaidos['miestas'] = 'Miesto pavadinimas per ilgas.';
    }

    // Atlyginimas neprivalomas; leidziamas ir kablelis (1200,50)
    $atlyginimas = null;
    if ($duomenys['atlyginimas'] !== '') {
        $skaicius = str_replace(',', '.', $duomenys['atlyginimas']);
        if (!is_numeric($skaicius) || (float)$skaicius < 0) {
            $klaidos['atlyginimas'] = 'Atlyginimas turi būti teigiamas skaičius (pvz. 1200 arba 1200,50).';
        } elseif ((float)$skaicius > 99999999) {
            $klaidos['atlyginimas'] = 'Atlyginimas per didelis.';
        } else {
            $atlyginimas = round((float)$skaicius, 2);
        }
    }

    // Galiojimo data: formatas MMMM-MM-DD, ne praeityje, ne daugiau kaip metai i prieki
    $data = DateTime::createFromFormat('Y-m-d', $duomenys['galioja_iki']);
    if ($duomenys['galioja_iki'] === '') {
        $klaidos['galioja_iki'] = 'Nurodykite, iki kada galioja skelbimas.';
    } elseif (!$data || $data->format('Y-m-d') !== $duomenys['galioja_iki']) {
        $klaidos['galioja_iki'] = 'Neteisingas datos formatas (MMMM-MM-DD).';
    } elseif ($duomenys['galioja_iki'] < date('Y-m-d')) {
        $klaidos['galioja_iki'] = 'Galiojimo data negali būti praeityje.';
    } elseif ($duomenys['galioja_iki'] > date('Y-m-d', strtotime('+1 year'))) {
        $klaidos['galioja_iki'] = 'Skelbimas gali galioti daugiausia vienus metus.';
    }

    if (!$klaidos) {
        if ($redagavimas) {
            $stmt = $pdo->prepare(
                'UPDATE skelbimai
                 SET rubrika = ?, pavadinimas = ?, aprasymas = ?, miestas = ?, atlyginimas = ?, galioja_iki = ?
                 WHERE id = ? AND vartotojo_id = ?'
            );
            $stmt->execute(array(
                $duomenys['rubrika'], $duomenys['pavadinimas'], $duomenys['aprasymas'],
                $duomenys['miestas'], $atlyginimas, $duomenys['galioja_iki'],
                $id, $v['id'],
            ));
            nustatyti_pranesima('Skelbimas sėkmingai atnaujintas.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO skelbimai (vartotojo_id, rubrika, pavadinimas, aprasymas, miestas, atlyginimas, galioja_iki)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array(
                $v['id'], $duomenys['rubrika'], $duomenys['pavadinimas'], $duomenys['aprasymas'],
                $duomenys['miestas'], $atlyginimas, $duomenys['galioja_iki'],
            ));
            nustatyti_pranesima('Skelbimas sėkmingai įdėtas.');
        }
        nukreipti('mano_skelbimai.php');
    }
}

$puslapio_pavadinimas = $redagavimas ? 'Skelbimo redagavimas' : 'Naujas skelbimas';
require __DIR__ . '/header.php';
?>

<h2><?= h($puslapio_pavadinimas) ?></h2>

<?php if ($klaidos): ?>
    <div class="pranesimas klaida">Formoje yra klaidų. Pataisykite pažymėtus laukus.</div>
<?php endif; ?>

<form method="post" class="forma" novalidate>
    <div class="<?= lauko_klase($klaidos, 'rubrika') ?>">
        <label for="rubrika">Rubrika *</label>
        <select id="rubrika" name="rubrika">
            <option value="">-- pasirinkite --</option>
            <option value="ieskau" <?= $duomenys['rubrika'] === 'ieskau' ? 'selected' : '' ?>>Ieškau darbo</option>
            <option value="siulau" <?= $duomenys['rubrika'] === 'siulau' ? 'selected' : '' ?>>Siūlau darbą</option>
        </select>
        <?= lauko_klaida($klaidos, 'rubrika') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'pavadinimas') ?>">
        <label for="pavadinimas">Pavadinimas *</label>
        <input type="text" id="pavadinimas" name="pavadinimas" value="<?= h($duomenys['pavadinimas']) ?>">
        <?= lauko_klaida($klaidos, 'pavadinimas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'aprasymas') ?>">
        <label for="aprasymas">Aprašymas *</label>
        <textarea id="aprasymas" name="aprasymas"><?= h($duomenys['aprasymas']) ?></textarea>
        <?= lauko_klaida($klaidos, 'aprasymas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'miestas') ?>">
        <label for="miestas">Miestas *</label>
        <input type="text" id="miestas" name="miestas" value="<?= h($duomenys['miestas']) ?>">
        <?= lauko_klaida($klaidos, 'miestas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'atlyginimas') ?>">
        <label for="atlyginimas">Atlyginimas, € (neprivaloma)</label>
        <input type="text" id="atlyginimas" name="atlyginimas" value="<?= h($duomenys['atlyginimas']) ?>">
        <?= lauko_klaida($klaidos, 'atlyginimas') ?>
    </div>
    <div class="<?= lauko_klase($klaidos, 'galioja_iki') ?>">
        <label for="galioja_iki">Galioja iki *</label>
        <input type="date" id="galioja_iki" name="galioja_iki" value="<?= h($duomenys['galioja_iki']) ?>">
        <?= lauko_klaida($klaidos, 'galioja_iki') ?>
    </div>
    <button type="submit"><?= $redagavimas ? 'Išsaugoti pakeitimus' : 'Įdėti skelbimą' ?></button>
    <a href="mano_skelbimai.php" class="mygtukas antrinis">Atšaukti</a>
</form>

<?php require __DIR__ . '/footer.php'; ?>
