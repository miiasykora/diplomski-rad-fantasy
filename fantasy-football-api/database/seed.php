<?php

require_once __DIR__ . '/../src/config/Database.php';

$db = Database::get();
echo "Seedanje baze...\n";

$klubovi = [
    'Dinamo Zagreb', 'Hajduk Split', 'Rijeka', 'Osijek', 'Lokomotiva', 'Gorica'
];

$db->exec('DELETE FROM momcad_igraci');
$db->exec('DELETE FROM momcadi');
$db->exec('DELETE FROM transferi');
$db->exec('DELETE FROM nastupi');
$db->exec('DELETE FROM utakmice');
$db->exec('DELETE FROM kolo_bodovi');
$db->exec('DELETE FROM liga_clanovi');
$db->exec('DELETE FROM lige');
$db->exec('DELETE FROM igraci');
$db->exec('DELETE FROM klubovi');
$db->exec('DELETE FROM kola');
$db->exec('DELETE FROM korisnici');

$klubIds = [];
foreach ($klubovi as $naziv) {
    $db->prepare('INSERT INTO klubovi (naziv) VALUES (?)')->execute([$naziv]);
    $klubIds[$naziv] = $db->lastInsertId();
}
echo count($klubIds) . " klubova dodano.\n";

$igraci = [

    ['Dominik Livaković', 'GK', 'Dinamo Zagreb', 5.5, 142, 8.2, 0,  0,  2340, 12],
    ['Nediljko Labrović', 'GK', 'Hajduk Split',  4.5,  98, 7.1, 0,  0,  1980,  8],
    ['Ivan Nevistić',     'GK', 'Rijeka',         4.0,  87, 6.5, 0,  0,  1800,  7],

    ['Josip Šutalo',    'DEF', 'Dinamo Zagreb', 7.0, 165, 8.8, 3, 4, 2250, 11],
    ['Dario Melnjak',   'DEF', 'Dinamo Zagreb', 6.0, 134, 7.5, 1, 6, 2100,  9],
    ['Stipe Radić',     'DEF', 'Hajduk Split',  5.5, 119, 7.2, 2, 3, 1980,  7],
    ['Tomislav Bručić', 'DEF', 'Rijeka',         5.0, 102, 6.8, 1, 2, 1800,  6],
    ['Ivan Filipović',  'DEF', 'Osijek',         4.5,  88, 6.1, 0, 1, 1620,  5],
    ['Marin Oršić',     'DEF', 'Gorica',         4.0,  76, 5.8, 1, 1, 1440,  4],

    ['Luka Ivanušec',   'MID', 'Dinamo Zagreb', 9.0, 198, 9.2, 12,  9, 2340, 0],
    ['Arijan Ademi',    'MID', 'Dinamo Zagreb', 7.5, 167, 8.3,  8, 12, 2160, 0],
    ['Nikola Moro',     'MID', 'Dinamo Zagreb', 7.0, 154, 7.9,  6, 10, 2070, 0],
    ['Marko Livaja',    'MID', 'Hajduk Split',  8.5, 182, 8.9, 14,  7, 2250, 0],
    ['Jere Vrcić',      'MID', 'Hajduk Split',  6.5, 141, 7.6,  7, 11, 2070, 0],
    ['Ivan Lepinjica',  'MID', 'Rijeka',         6.0, 128, 7.2,  5,  8, 1980, 0],
    ['Petar Filipović', 'MID', 'Osijek',         5.5, 112, 6.8,  4,  6, 1800, 0],

    ['Bruno Petković',    'FWD', 'Dinamo Zagreb', 11.0, 221, 9.5, 19, 8, 2250, 0],
    ['Ante Palaversa',    'FWD', 'Hajduk Split',   9.5, 196, 9.0, 16, 6, 2160, 0],
    ['Antonio Čolak',     'FWD', 'Rijeka',          8.5, 174, 8.4, 13, 5, 2070, 0],
    ['Muzafer Ejupi',     'FWD', 'Osijek',          7.5, 152, 8.0, 11, 4, 1980, 0],
    ['Andrej Kramarić Jr','FWD', 'Lokomotiva',      6.5, 131, 7.4,  9, 3, 1800, 0],
    ['Robert Murić',      'FWD', 'Gorica',          6.0, 118, 7.0,  8, 2, 1620, 0],
];

$stmt = $db->prepare('INSERT INTO igraci (ime, pozicija, klub_id, cijena, ukupni_bodovi, forma, golovi, asistencije, odigrane_minute, ciste_mreze) VALUES (?,?,?,?,?,?,?,?,?,?)');
foreach ($igraci as $i) {
    [$ime, $poz, $klub, $cijena, $bodovi, $forma, $gol, $ast, $min, $cs] = $i;
    $stmt->execute([$ime, $poz, $klubIds[$klub], $cijena, $bodovi, $forma, $gol, $ast, $min, $cs]);
}
echo count($igraci) . " igrača dodano.\n";

$db->prepare('INSERT INTO kola (naziv, datum_od, datum_do, aktivno) VALUES (?,?,?,1)')
   ->execute(['Kolo 1', '2026-06-01', '2026-06-07']);
echo "Kolo 1 kreirano (aktivno).\n";

$adminHash = password_hash('admin123', PASSWORD_BCRYPT);
$db->prepare('INSERT INTO korisnici (ime, email, lozinka, naziv_momcadi, uloga) VALUES (?,?,?,?,?)')
   ->execute(['Administrator', 'admin@ff.hr', $adminHash, 'Admin Team', 'admin']);
$adminId = $db->lastInsertId();
$db->prepare('INSERT INTO momcadi (korisnik_id) VALUES (?)')->execute([$adminId]);
echo "Admin kreiran: admin@ff.hr / admin123\n";

echo "\nSeedanje završeno\n";
