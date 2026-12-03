-- Darbo paieskos / pasiulos per interneta sistema
-- Duomenu bazes struktura ir kontroliniai duomenys
-- Suderinama su MySQL 5.7+ / MariaDB 10+
--
-- Testiniai vartotojai (prisijungimo vardas / slaptazodis):
--   admin         / admin123     (administratorius)
--   kontrolierius / kontrol123   (kontrolierius)
--   jonas         / jonas123     (vartotojas, gali skelbti)
--   ona           / ona123       (vartotojas, gali skelbti)
--   petras        / petras123    (vartotojas, gali skelbti)
--   rasa          / rasa123      (vartotojas, NEGALI skelbti - laukia leidimo)

CREATE DATABASE IF NOT EXISTS darbo_paieska
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE darbo_paieska;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS perziuros;
DROP TABLE IF EXISTS zinutes;
DROP TABLE IF EXISTS skelbimai;
DROP TABLE IF EXISTS vartotojai;

CREATE TABLE vartotojai (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  prisijungimo_vardas VARCHAR(50)  NOT NULL UNIQUE,
  slaptazodis         VARCHAR(255) NOT NULL,
  vardas              VARCHAR(50)  NOT NULL,
  pavarde             VARCHAR(50)  NOT NULL,
  el_pastas           VARCHAR(100) NOT NULL UNIQUE,
  role                ENUM('vartotojas','kontrolierius','administratorius') NOT NULL DEFAULT 'vartotojas',
  gali_skelbti        TINYINT(1)   NOT NULL DEFAULT 0,
  aktyvus             TINYINT(1)   NOT NULL DEFAULT 1,
  sukurta             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skelbimai (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  vartotojo_id  INT           NOT NULL,
  rubrika       ENUM('ieskau','siulau') NOT NULL,
  pavadinimas   VARCHAR(150)  NOT NULL,
  aprasymas     TEXT          NOT NULL,
  miestas       VARCHAR(50)   NOT NULL,
  atlyginimas   DECIMAL(10,2) NULL,
  galioja_iki   DATE          NOT NULL,
  sukurta       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_skelbimai_vartotojai FOREIGN KEY (vartotojo_id)
    REFERENCES vartotojai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE zinutes (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  skelbimo_id  INT        NOT NULL,
  siuntejo_id  INT        NOT NULL,
  tekstas      TEXT       NOT NULL,
  issiusta     DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  perskaityta  TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_zinutes_skelbimai FOREIGN KEY (skelbimo_id)
    REFERENCES skelbimai(id) ON DELETE CASCADE,
  CONSTRAINT fk_zinutes_vartotojai FOREIGN KEY (siuntejo_id)
    REFERENCES vartotojai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vienas vartotojas tam paciam skelbimui skaiciuojamas tik viena karta
CREATE TABLE perziuros (
  skelbimo_id   INT      NOT NULL,
  vartotojo_id  INT      NOT NULL,
  data          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (skelbimo_id, vartotojo_id),
  CONSTRAINT fk_perziuros_skelbimai FOREIGN KEY (skelbimo_id)
    REFERENCES skelbimai(id) ON DELETE CASCADE,
  CONSTRAINT fk_perziuros_vartotojai FOREIGN KEY (vartotojo_id)
    REFERENCES vartotojai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Kontroliniai duomenys
-- ---------------------------------------------------------------

INSERT INTO vartotojai (id, prisijungimo_vardas, slaptazodis, vardas, pavarde, el_pastas, role, gali_skelbti) VALUES
(1, 'admin',         '$2y$10$lfaO8IKRnHlfjCt3TsYD2e1lUjhuBaxUyawXrGLjTGiuhm5QdRYny', 'Antanas', 'Administratorius', 'admin@pavyzdys.lt',   'administratorius', 1),
(2, 'kontrolierius', '$2y$10$XP861FU0k2Jc8bRZ0QIGjOv5cM2BDtl0fvZtnrdS6i6T.O2FbyFeW', 'Kęstutis', 'Kontrolierius',   'kontrol@pavyzdys.lt', 'kontrolierius',    0),
(3, 'jonas',         '$2y$10$3Og/6Cd9rZKUYvRiC5UPv.xOxL8zD2JsexP1XPMtAVJqutN4ZzpBm', 'Jonas',   'Jonaitis',         'jonas@pavyzdys.lt',   'vartotojas',       1),
(4, 'ona',           '$2y$10$vR/jCIdZ.zXVQL0KsPiY/.FcihZjpDjDE4N0rMUEJt.bHm6Xx9jiq', 'Ona',     'Onaitė',           'ona@pavyzdys.lt',     'vartotojas',       1),
(5, 'petras',        '$2y$10$FLVNh76pe916lB6iI0O.Ne5X.saCd3jV.4f5U8BL25BiwCBy4FBme', 'Petras',  'Petraitis',        'petras@pavyzdys.lt',  'vartotojas',       1),
(6, 'rasa',          '$2y$10$tjHYruvHD.BwsxyJg/BDHef.Tj1dPXZFewq15yizjRUn9BvPxY3oW', 'Rasa',    'Rasaitė',          'rasa@pavyzdys.lt',    'vartotojas',       0);

-- Datos skaiciuojamos nuo importavimo dienos, kad skelbimai nepasibaigtu
INSERT INTO skelbimai (id, vartotojo_id, rubrika, pavadinimas, aprasymas, miestas, atlyginimas, galioja_iki) VALUES
(1, 3, 'siulau', 'Ieškome PHP programuotojo',          'Ieškome jaunesniojo PHP programuotojo. Reikalavimai: PHP, MySQL, HTML/CSS pagrindai. Darbas biure arba nuotoliu.', 'Kaunas',   1800.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(2, 3, 'siulau', 'Sandėlio darbuotojas',               'Reikalingas sandėlio darbuotojas pamaininiam darbui. Patirtis nebūtina, apmokome.',                            'Vilnius',  1200.00, DATE_ADD(CURDATE(), INTERVAL 20 DAY)),
(3, 4, 'ieskau', 'Ieškau buhalterės darbo',            'Turiu 5 metų buhalterinės apskaitos patirtį, dirbu su Rivile ir Excel. Ieškau darbo visu etatu.',               'Kaunas',   NULL,    DATE_ADD(CURDATE(), INTERVAL 45 DAY)),
(4, 4, 'siulau', 'Administratorė (-ius) į odontologijos kliniką', 'Klientų registravimas, skambučiai, dokumentų tvarkymas. Būtina lietuvių ir anglų kalba.',          'Klaipėda', 1300.00, DATE_ADD(CURDATE(), INTERVAL 15 DAY)),
(5, 5, 'ieskau', 'Studentas ieško darbo vasarai',      'KTU informatikos studentas ieško praktikos ar vasaros darbo IT srityje.',                                       'Kaunas',   NULL,    DATE_ADD(CURDATE(), INTERVAL 60 DAY)),
(6, 5, 'ieskau', 'Ieškau vairuotojo darbo (C kat.)',   'Turiu C kategorijos vairuotojo pažymėjimą ir 3 metų patirtį. Domina darbas Lietuvoje.',                         'Šiauliai', 1500.00, DATE_ADD(CURDATE(), INTERVAL 25 DAY)),
(7, 3, 'siulau', 'Padavėja (-as) kavinėje',            'Kavinė senamiestyje ieško padavėjų savaitgaliams. Lankstus grafikas.',                                          'Vilnius',  1000.00, DATE_ADD(CURDATE(), INTERVAL 10 DAY)),
(8, 4, 'ieskau', 'Ieškau anglų kalbos mokytojos darbo','Anglų kalbos mokytoja, galiu dirbti mokykloje arba privačiai.',                                                  'Panevėžys', NULL,   DATE_ADD(CURDATE(), INTERVAL 40 DAY)),
-- pasibaige skelbimai (sveciams nerodomi)
(9, 5, 'siulau', 'Sezoninis darbas uogų ūkyje',        'Uogų skynimas vasaros sezonu. Mokama pagal surinktą kiekį.',                                                    'Utena',    900.00,  DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
(10,3, 'ieskau', 'Ieškau valytojos darbo',             'Ieškau valytojos darbo biure vakarais.',                                                                         'Kaunas',   NULL,    DATE_SUB(CURDATE(), INTERVAL 1 DAY));

INSERT INTO zinutes (skelbimo_id, siuntejo_id, tekstas, perskaityta) VALUES
(1, 5, 'Sveiki, esu informatikos studentas. Ar galima dirbti ne visu etatu?', 0),
(1, 4, 'Ar pozicija dar laisva? Norėčiau sužinoti daugiau apie darbo sąlygas.', 1),
(3, 3, 'Sveiki, mūsų įmonei reikia buhalterės. Gal galėtumėte atsiųsti CV?', 0),
(5, 3, 'Laba diena, galime pasiūlyti praktiką PHP srityje. Susisiekite.', 0);

INSERT INTO perziuros (skelbimo_id, vartotojo_id) VALUES
(1, 4), (1, 5), (1, 6),
(2, 4),
(3, 3), (3, 5),
(5, 3), (5, 4),
(6, 3);
