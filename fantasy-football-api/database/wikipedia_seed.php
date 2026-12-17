<?php

require_once __DIR__ . '/../src/config/Database.php';

$WIKI_API   = 'https://hr.wikipedia.org/w/api.php';
$USER_AGENT = 'Fantasy (diplomski rad; kontakt: msykora@tvz.hr)';

$KLUBOVI_KATEGORIJE = [
    'Dinamo Zagreb'  => 'Category:Nogometaši GNK Dinamo Zagreb',
    'Hajduk Split'   => 'Category:Nogometaši HNK Hajduk Split',
    'Rijeka'         => 'Category:Nogometaši HNK Rijeka',
    'Osijek'         => 'Category:Nogometaši NK Osijek',
    'Gorica'         => 'Category:Nogometaši HNK Gorica',
    'Lokomotiva'     => 'Category:Nogometaši NK Lokomotiva Zagreb',
];

$POZICIJA_MAP = [
    'vratar'        => 'GK',
    'goalkeeper'    => 'GK',
    'branič'        => 'DEF',
    'defender'      => 'DEF',
    'stoper'        => 'DEF',
    'bek'           => 'DEF',
    'vezni'         => 'MID',
    'midfielder'    => 'MID',
    'vez'           => 'MID',
    'napadač'       => 'FWD',
    'forward'       => 'FWD',
    'krilo'         => 'FWD',
];

$db = Database::get();
echo "✓ Spojen na bazu podataka\n";

$stmt   = $db->query("SELECT id, naziv FROM klubovi");
$klubIds = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $klubIds[$row['naziv']] = (int) $row['id'];
}
echo "✓ Učitano " . count($klubIds) . " klubova iz baze\n\n";

function wikiRequest(string $url, array $params, string $ua): ?array
{
    $params['format'] = 'json';
    $params['utf8']   = 1;
    $fullUrl = $url . '?' . http_build_query($params);

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'header'  => "User-Agent: $ua\r\n",
            'timeout' => 15,
        ]
    ]);

    $resp = @file_get_contents($fullUrl, false, $ctx);
    if ($resp === false) return null;
    return json_decode($resp, true);
}

function getCategoryMembers(string $category, string $api, string $ua): array
{
    $members = [];
    $cmcontinue = null;

    do {
        $params = [
            'action'  => 'query',
            'list'    => 'categorymembers',
            'cmtitle' => $category,
            'cmtype'  => 'page',
            'cmlimit' => 50,
        ];
        if ($cmcontinue) $params['cmcontinue'] = $cmcontinue;

        $data = wikiRequest($api, $params, $ua);
        if (!$data) break;

        foreach ($data['query']['categorymembers'] ?? [] as $m) {
            $members[] = $m['title'];
        }

        $cmcontinue = $data['continue']['cmcontinue'] ?? null;
    } while ($cmcontinue);

    return $members;
}

function getPageContent(string $title, string $api, string $ua): string
{
    $data = wikiRequest($api, [
        'action'      => 'query',
        'titles'      => $title,
        'prop'        => 'revisions',
        'rvprop'      => 'content',
        'rvslots'     => 'main',
        'rvsection'   => 0,
    ], $ua);

    $pages = $data['query']['pages'] ?? [];
    $page  = reset($pages);
    return $page['revisions'][0]['slots']['main']['*'] ?? '';
}

function detectPosition(string $wikitext, array $map): string
{
    $lower = mb_strtolower($wikitext);
    foreach ($map as $keyword => $pos) {
        if (str_contains($lower, $keyword)) return $pos;
    }
    return 'MID';
}

function cleanName(string $title): string
{

    $name = preg_replace('/\s*\(.*\)$/', '', $title);
    return trim($name);
}

function randStats(): array
{
    $golovi      = random_int(0, 15);
    $asistencije = random_int(0, 10);
    $cijena      = round(random_int(45, 120) / 10, 1);
    $forma       = round(random_int(50, 95) / 10, 1);
    $minute      = random_int(200, 3000);
    $ciste       = random_int(0, 12);
    $bodovi      = $golovi * 6 + $asistencije * 3 + intval($minute / 90) * 2 + $ciste * 4;

    return compact('golovi', 'asistencije', 'cijena', 'forma', 'minute', 'ciste', 'bodovi');
}

$ukupno  = 0;
$dodano  = 0;
$preskoceno = 0;

foreach ($KLUBOVI_KATEGORIJE as $klubNaziv => $kategorija) {

    $klubId = $klubIds[$klubNaziv] ?? null;
    if (!$klubId) {
        echo "⚠ Klub '$klubNaziv' nije pronađen u bazi — preskačem\n";
        continue;
    }

    echo "━━━ $klubNaziv (klub_id=$klubId) ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $clanovi = getCategoryMembers($kategorija, $WIKI_API, $USER_AGENT);
    echo "  → Pronađeno " . count($clanovi) . " stranica u kategoriji\n";

    foreach ($clanovi as $title) {
        $ukupno++;
        $ime = cleanName($title);

        $check = $db->prepare("SELECT id FROM igraci WHERE ime = ? AND klub_id = ?");
        $check->execute([$ime, $klubId]);
        if ($check->fetch()) {
            echo "  · Preskačem (već postoji): $ime\n";
            $preskoceno++;
            continue;
        }

        $content  = getPageContent($title, $WIKI_API, $USER_AGENT);
        $pozicija = detectPosition($content, $POZICIJA_MAP);

        $s = randStats();

        $insert = $db->prepare("
            INSERT INTO igraci
                (ime, klub_id, pozicija, cijena, ukupni_bodovi, golovi, asistencije,
                 ciste_mreze, odigrane_minute, forma)
            VALUES
                (:ime, :klub_id, :pozicija, :cijena, :bodovi, :golovi, :asistencije,
                 :ciste, :minute, :forma)
        ");

        $insert->execute([
            ':ime'         => $ime,
            ':klub_id'     => $klubId,
            ':pozicija'    => $pozicija,
            ':cijena'      => $s['cijena'],
            ':bodovi'      => $s['bodovi'],
            ':golovi'      => $s['golovi'],
            ':asistencije' => $s['asistencije'],
            ':ciste'       => $s['ciste'],
            ':minute'      => $s['minute'],
            ':forma'       => $s['forma'],
        ]);

        echo "  + Dodan: $ime [$pozicija] {$s['cijena']}M\n";
        $dodano++;

        usleep(200_000);
    }

    echo "\n";
}

echo "═══════════════════════════════════════════════════════════\n";
echo "Ukupno obrađeno : $ukupno\n";
echo "Novo dodano     : $dodano\n";
echo "Preskočeno      : $preskoceno\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "✓ Wikipedia seed završen!\n";
