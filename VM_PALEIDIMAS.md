# Paleidimas VM (kompiuterių klasėje)

Visos komandos vykdomos VM terminale. VM prisijungimas: `stud` / `stud`.

## Pirmą kartą (nauja VM)

```bash
cd /var/www/html
sudo git clone https://github.com/underground3k/php_lab.git
sudo chown -R $USER php_lab
cd php_lab

sudo mysql --default-character-set=utf8mb4 < sql/duomenu_baze.sql
sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'Stud_1234';"
sed -i "s/define('DB_PASS', '')/define('DB_PASS', 'Stud_1234')/" config.php

sudo a2dissite cassl
sudo systemctl restart apache2
```

Naršyklėje: **http://localhost/php_lab/** (būtinai su `http://`)

Galimos klaidos, kurių nereikia bijoti:
- `Site cassl does not exist` – tos VM nėra SSL nustatymo, viskas gerai.
- `git: command not found` – pirmiausia `sudo apt install git`.
- `git clone` prašo slaptažodžio – GitHub'e padaryti repo **Public** (Settings → Danger Zone → Change visibility).

## Kitą kartą (VM jau paruošta)

```bash
sudo systemctl start apache2 mysql
```

Naršyklėje: **http://localhost/php_lab/**

## Atnaujinti kodą po pakeitimų Windows'e

```bash
cd /var/www/html/php_lab
git checkout config.php
git pull
sed -i "s/define('DB_PASS', '')/define('DB_PASS', 'Stud_1234')/" config.php
```

## Atkurti DB į pradinę būseną (prieš gynimą)

```bash
cd /var/www/html/php_lab
sudo mysql --default-character-set=utf8mb4 < sql/duomenu_baze.sql
```

## Jei neveikia

| Ką matai | Ką daryti |
|---|---|
| Unable to connect | `sudo systemctl start apache2` |
| Apache nepasileidžia | `sudo apachectl configtest` – parodys priežastį |
| 404, apačioje „Port 443“ | Rašyti adresą su `http://`, ne `https://` |
| Baltas puslapis | `sudo tail -5 /var/log/apache2/error.log` |
| „Nepavyko prisijungti prie duomenų bazės“ | `grep DB_PASS config.php` – turi būti `Stud_1234` |
