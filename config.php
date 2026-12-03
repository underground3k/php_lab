<?php
// Konfiguracija. Perkeliant i virtualia masina keisti tik si faila.

// Duomenu baze
define('DB_HOST', 'localhost');
define('DB_NAME', 'darbo_paieska');
define('DB_USER', 'root');   // XAMPP: root; VM: pakeisti i VM MySQL vartotoja
define('DB_PASS', '');       // XAMPP: tuscias; VM: VM MySQL slaptazodis

// Tinklapio informacija (rodoma tituliniame puslapyje)
define('SVETAINES_PAVADINIMAS', 'Darbo paieškos / pasiūlos per internetą sistema');
define('AUTORIUS', 'Ignas Vasiliauskas');   // IRASYKITE SAVO VARDA IR PAVARDE
define('DARBO_VADOVAS', 'Gytis Vilutis');

// Laiko juosta
date_default_timezone_set('Europe/Vilnius');
