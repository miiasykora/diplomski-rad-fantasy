<?php
require_once __DIR__ . '/../config/Database.php';
class WikipediaService {

    private string $api = 'https://hr.wikipedia.org/w/api.php';
    private string $userAgent = 'FantasyHNL/1.0 (diplomski rad)';
    private int $poKlubu = 8;

    private array $kategorije = [
        'Dinamo Zagreb' => 'Kategorija:Nogometaši Dinama',
        'Hajduk Split'  => 'Kategorija:Nogometaši Hajduka',
        'Rijeka'        => 'Kategorija:Nogometaši Rijeke',
        'Osijek'        => 'Kategorija:Nogometaši Osijeka',
        'Gorica'        => 'Kategorija:Nogometaši Gorice',
        'Lokomotiva'    => 'Kategorija:Nogometaši Lokomotive',
    ];

    private array $pozicijaMap = [
        'vratar' => 'GK', 'goalkeeper' => 'GK',
        'branič' => 'DEF', 'defender' => 'DEF', 'stoper' => 'DEF', 'bek' => 'DEF',
        'vezni' => 'MID', 'midfielder' => 'MID', 'vez' => 'MID',
        'napadač' => 'FWD', 'forward' => 'FWD', 'krilo' => 'FWD',
    ];

    public function sync(): array {
        $db = Database::get();

        require_once __DIR__ . '/CsvImportService.php';
        CsvImportService::ocistiPodatke($db);

        $klubIds = [];
        $insKlub = $db->prepare('INSERT INTO klubovi (naziv, zemlja) VALUES (?, ?)');
        foreach (array_keys($this->kategorije) as $klubNaziv) {
            $insKlub->execute([$klubNaziv, 'Hrvatska']);
            $klubIds[$klubNaziv] = (int) $db->lastInsertId();
        }

        $izvjestaj = ['ukupno' => 0, 'dodano' => 0, 'preskoceno' => 0, 'po_klubu' => []];

        foreach ($this->kategorije as $klubNaziv => $kategorija) {
            $klubId = $klubIds[$klubNaziv] ?? null;
            if (!$klubId) { $izvjestaj['po_klubu'][$klubNaziv] = 'klub nije u bazi'; continue; }

            $clanovi = array_slice($this->clanoviKategorije($kategorija), 0, $this->poKlubu);
            $dodanoKlub = 0;

            foreach ($clanovi as $title) {
                $izvjestaj['ukupno']++;
                $ime = $this->ocistiIme($title);

                $check = $db->prepare('SELECT id FROM igraci WHERE ime = ? AND klub_id = ?');
                $check->execute([$ime, $klubId]);
                if ($check->fetch()) { $izvjestaj['preskoceno']++; continue; }

                $pozicija = $this->detektirajPoziciju($this->sadrzajStranice($title));
                $s = $this->nasumicneStat();

                $db->prepare(
                    'INSERT INTO igraci (ime, klub_id, pozicija, cijena, ukupni_bodovi, golovi, asistencije, ciste_mreze, odigrane_minute, forma)
                     VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([$ime, $klubId, $pozicija, $s['cijena'], $s['bodovi'], $s['golovi'], $s['asistencije'], $s['ciste'], $s['minute'], $s['forma']]);

                $izvjestaj['dodano']++;
                $dodanoKlub++;
                usleep(150000);
            }
            $izvjestaj['po_klubu'][$klubNaziv] = $dodanoKlub;
        }

        return $izvjestaj;
    }

    private function zahtjev(array $params): ?array {
        $params['format'] = 'json';
        $params['utf8'] = 1;
        $url = $this->api . '?' . http_build_query($params);
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'header' => "User-Agent: {$this->userAgent}\r\n", 'timeout' => 15]]);
        $resp = @file_get_contents($url, false, $ctx);
        return $resp === false ? null : json_decode($resp, true);
    }

    private function clanoviKategorije(string $kategorija): array {
        $data = $this->zahtjev([
            'action' => 'query', 'list' => 'categorymembers',
            'cmtitle' => $kategorija, 'cmtype' => 'page', 'cmlimit' => $this->poKlubu,
        ]);
        $clanovi = [];
        foreach ($data['query']['categorymembers'] ?? [] as $m) $clanovi[] = $m['title'];
        return $clanovi;
    }

    private function sadrzajStranice(string $title): string {
        $data = $this->zahtjev([
            'action' => 'query', 'titles' => $title,
            'prop' => 'revisions', 'rvprop' => 'content', 'rvslots' => 'main', 'rvsection' => 0,
        ]);
        $pages = $data['query']['pages'] ?? [];
        $page = reset($pages);
        return $page['revisions'][0]['slots']['main']['*'] ?? '';
    }

    private function detektirajPoziciju(string $wikitext): string {
        $lower = mb_strtolower($wikitext);
        foreach ($this->pozicijaMap as $kljuc => $poz) {
            if (str_contains($lower, $kljuc)) return $poz;
        }
        return 'MID';
    }

    private function ocistiIme(string $title): string {
        return trim(preg_replace('/\s*\(.*\)$/', '', $title));
    }

    private function nasumicneStat(): array {
        $golovi = random_int(0, 15);
        $asistencije = random_int(0, 10);
        return [
            'golovi' => $golovi,
            'asistencije' => $asistencije,
            'cijena' => round(random_int(45, 120) / 10, 1),
            'forma' => round(random_int(50, 95) / 10, 1),
            'minute' => random_int(200, 3000),
            'ciste' => random_int(0, 12),
            'bodovi' => $golovi * 6 + $asistencije * 3,
        ];
    }
}
