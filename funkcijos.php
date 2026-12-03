<?php
// Bendros funkcijos: sesija, prisijungimas, teises, pranesimai
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Saugus teksto isvedimas i HTML (apsauga nuo XSS)
function h($tekstas)
{
    return htmlspecialchars((string)$tekstas, ENT_QUOTES, 'UTF-8');
}

// Nukreipimas i kita puslapi
function nukreipti($puslapis)
{
    header('Location: ' . $puslapis);
    exit;
}

// Vienkartinis pranesimas (rodomas po nukreipimo)
// $tipas: 'sekme' arba 'klaida'
function nustatyti_pranesima($tekstas, $tipas = 'sekme')
{
    $_SESSION['pranesimas'] = array('tekstas' => $tekstas, 'tipas' => $tipas);
}

function paimti_pranesima()
{
    if (!isset($_SESSION['pranesimas'])) {
        return null;
    }
    $p = $_SESSION['pranesimas'];
    unset($_SESSION['pranesimas']);
    return $p;
}

// Grazina prisijungusi vartotoja (is DB, kad butu aktualios teises) arba null
function dabartinis_vartotojas()
{
    global $pdo;
    static $vartotojas = false;

    if ($vartotojas !== false) {
        return $vartotojas;
    }
    $vartotojas = null;

    if (!empty($_SESSION['vartotojo_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM vartotojai WHERE id = ?');
        $stmt->execute(array($_SESSION['vartotojo_id']));
        $eilute = $stmt->fetch();

        if ($eilute && $eilute['aktyvus']) {
            $vartotojas = $eilute;
        } else {
            // vartotojas istrintas arba uzblokuotas - atjungiame
            unset($_SESSION['vartotojo_id']);
        }
    }
    return $vartotojas;
}

function prisijunges()
{
    return dabartinis_vartotojas() !== null;
}

function turi_role($role)
{
    $v = dabartinis_vartotojas();
    return $v !== null && $v['role'] === $role;
}

// Puslapio apsauga: tik prisijungusiems
function reikalauti_prisijungimo()
{
    if (!prisijunges()) {
        nustatyti_pranesima('Šiam veiksmui reikia prisijungti.', 'klaida');
        nukreipti('prisijungimas.php');
    }
}

// Puslapio apsauga: tik nurodytai rolei (arba rolems)
function reikalauti_roles($roles)
{
    reikalauti_prisijungimo();
    if (!is_array($roles)) {
        $roles = array($roles);
    }
    $v = dabartinis_vartotojas();
    if (!in_array($v['role'], $roles, true)) {
        nustatyti_pranesima('Neturite teisės pasiekti šio puslapio.', 'klaida');
        nukreipti('index.php');
    }
}

// Formos lauko klaidos pranesimas (jei laukas turi klaida)
function lauko_klaida($klaidos, $laukas)
{
    return isset($klaidos[$laukas]) ? '<div class="klaida">' . h($klaidos[$laukas]) . '</div>' : '';
}

// Formos lauko CSS klase (raudonas remelis, jei yra klaida)
function lauko_klase($klaidos, $laukas)
{
    return isset($klaidos[$laukas]) ? 'laukas su-klaida' : 'laukas';
}

// Rubriku pavadinimai lietuviskai
function rubrikos_pavadinimas($rubrika)
{
    $pavadinimai = array(
        'ieskau' => 'Ieškau darbo',
        'siulau' => 'Siūlau darbą',
    );
    return isset($pavadinimai[$rubrika]) ? $pavadinimai[$rubrika] : $rubrika;
}

// Roliu pavadinimai lietuviskai
function roles_pavadinimas($role)
{
    $pavadinimai = array(
        'vartotojas'       => 'Vartotojas',
        'kontrolierius'    => 'Kontrolierius',
        'administratorius' => 'Administratorius',
    );
    return isset($pavadinimai[$role]) ? $pavadinimai[$role] : $role;
}
