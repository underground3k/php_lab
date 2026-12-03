<?php
// Skelbimo trynimas. Gali trinti savininkas (savo skelbima) arba kontrolierius (bet kuri).
require_once __DIR__ . '/funkcijos.php';
reikalauti_roles(array('vartotojas', 'kontrolierius'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    nukreipti('index.php');
}

$v = dabartinis_vartotojas();
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$grizti = $v['role'] === 'kontrolierius' ? 'kontrolierius_skelbimai.php' : 'mano_skelbimai.php';

$stmt = $pdo->prepare('SELECT id, vartotojo_id, pavadinimas FROM skelbimai WHERE id = ?');
$stmt->execute(array($id));
$skelbimas = $stmt->fetch();

if (!$skelbimas) {
    nustatyti_pranesima('Skelbimas nerastas.', 'klaida');
    nukreipti($grizti);
}

if ($v['role'] !== 'kontrolierius' && (int)$skelbimas['vartotojo_id'] !== (int)$v['id']) {
    nustatyti_pranesima('Negalite ištrinti svetimo skelbimo.', 'klaida');
    nukreipti($grizti);
}

// Zinutes ir perziuros istrinamos automatiskai (ON DELETE CASCADE)
$stmt = $pdo->prepare('DELETE FROM skelbimai WHERE id = ?');
$stmt->execute(array($id));

nustatyti_pranesima('Skelbimas „' . $skelbimas['pavadinimas'] . '“ ištrintas.');
nukreipti($grizti);
