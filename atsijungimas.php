<?php
// Atsijungimas
require_once __DIR__ . '/funkcijos.php';

unset($_SESSION['vartotojo_id']);
session_regenerate_id(true);
nustatyti_pranesima('Sėkmingai atsijungėte.');
nukreipti('index.php');
