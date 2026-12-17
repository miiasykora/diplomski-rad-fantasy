<?php
require_once __DIR__ . '/../config/Database.php';

class CsvImportService {

    private array $pozicijaMap = [
        'gk' => 'GK', 'gkp' => 'GK', 'vratar' => 'GK', 'goalkeeper' => 'GK',
        'def' => 'DEF', 'df' => 'DEF', 'branic' => 'DEF', 'branič' => 'DEF', 'defender' => 'DEF', 'stoper' => 'DEF', 'bek' => 'DEF',
        'mid' => 'MID', 'mf' => 'MID', 'vezni' => 'MID', 'midfielder' => 'MID',
        'fwd' => 'FWD', 'fw' => 'FWD', 'napadac' => 'FWD', 'napadač' => 'FWD', 'forward' => 'FWD', 'krilo' => 'FWD',
    ];

    private array $zaglavljeAliasi = [
        'player' => 'ime', 'name' => 'ime', 'igrač' => 'ime', 'igrac' => 'ime', 'ime i prezime' => 'ime',
        'pos' => 'pozicija', 'pos.' => 'pozicija', 'position' => 'pozicija',
        'club' => 'klub', 'reprezentacija' => 'klub', 'država' => 'klub', 'drzava' => 'klub',
        'country' => 'klub', 'team' => 'klub', 'national team' => 'klub', 'nation' => 'klub',
        'price' => 'cijena', 'value' => 'cijena', 'vrijednost' => 'cijena',
    ];

    public function import(string $csvPath): array {
        if (!is_file($csvPath)) {
            throw new RuntimeException('CSV datoteka nije pronađena: ' . $csvPath);
        }

        $redovi = $this->citajCsv($csvPath);
        if (empty($redovi)) {
            throw new RuntimeException('CSV je prazan ili nema valjanih redaka (provjeri zaglavlje i stupac "ime"/"Player").');
        }

        $db = Database::get();
        $db->beginTransaction();
        try {
            self::ocistiPodatke($db);

            $klubIds = [];
            $insKlub = $db->prepare('INSERT INTO klubovi (naziv, zemlja) VALUES (?, ?)');
            foreach ($redovi as $r) {
                $klub = $r['klub'];
                if ($klub === '' || isset($klubIds[$klub])) continue;
                $insKlub->execute([$klub, $klub]);
                $klubIds[$klub] = (int) $db->lastInsertId();
            }

            $insIgrac = $db->prepare(
                'INSERT INTO igraci (ime, klub_id, pozicija, cijena, ukupni_bodovi, forma, golovi, asistencije, odigrane_minute, ciste_mreze, dostupan)
                 VALUES (?,?,?,?,?,?,?,?,?,?,1)'
            );
            $dodano = 0;
            foreach ($redovi as $r) {
                $klubId = $klubIds[$r['klub']] ?? null;
                if (!$klubId) continue;
                $insIgrac->execute([
                    $r['ime'], $klubId, $r['pozicija'], $r['cijena'],
                    $r['ukupni_bodovi'], $r['forma'], $r['golovi'],
                    $r['asistencije'], $r['odigrane_minute'], $r['ciste_mreze'],
                ]);
                $dodano++;
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }

        return [
            'izvor'   => 'CSV',
            'klubova' => count($klubIds),
            'igraca'  => $dodano,
        ];
    }

    public static function ocistiPodatke(PDO $db): void {
        $db->exec('UPDATE momcadi SET kapetan_id = NULL, zam_kapetan_id = NULL');
        $db->exec('DELETE FROM momcad_igraci');
        $db->exec('DELETE FROM transferi');
        $db->exec('DELETE FROM nastupi');
        $db->exec('DELETE FROM utakmice');
        $db->exec('DELETE FROM igraci');
        $db->exec('DELETE FROM klubovi');
    }

    private function citajCsv(string $path): array {
        $fh = fopen($path, 'r');
        if (!$fh) throw new RuntimeException('Ne mogu otvoriti CSV datoteku.');

        $delim = $this->detektirajDelimiter($path);

        $zaglavlje = fgetcsv($fh, 0, $delim);
        if ($zaglavlje === false) { fclose($fh); return []; }
        $zaglavlje[0] = preg_replace('/^\xEF\xBB\xBF/', '', $zaglavlje[0]);
        $zaglavlje = array_map(fn($h) => strtolower(trim($h)), $zaglavlje);
        $zaglavlje = array_map(fn($h) => $this->zaglavljeAliasi[$h] ?? $h, $zaglavlje);
        $idx = array_flip($zaglavlje);

        $out = [];
        while (($d = fgetcsv($fh, 0, $delim)) !== false) {
            if (count($d) === 1 && trim((string) $d[0]) === '') continue;
            $get = function (string $k) use ($idx, $d) {
                return isset($idx[$k], $d[$idx[$k]]) ? trim((string) $d[$idx[$k]]) : '';
            };

            $ime = trim(preg_replace('/\s*\(.*\)\s*$/u', '', $get('ime')));
            if ($ime === '') continue;

            $out[] = [
                'ime'             => $ime,
                'klub'            => $get('klub') !== '' ? $get('klub') : 'Nepoznato',
                'pozicija'        => $this->normPozicija($get('pozicija')),
                'cijena'          => $get('cijena') !== '' ? (float) str_replace(',', '.', $get('cijena')) : 5.0,
                'ukupni_bodovi'   => (int) ($get('ukupni_bodovi') ?: 0),
                'golovi'          => (int) ($get('golovi') ?: 0),
                'asistencije'     => (int) ($get('asistencije') ?: 0),
                'ciste_mreze'     => (int) ($get('ciste_mreze') ?: 0),
                'odigrane_minute' => (int) ($get('odigrane_minute') ?: 0),
                'forma'           => $get('forma') !== '' ? (float) str_replace(',', '.', $get('forma')) : 5.0,
            ];
        }
        fclose($fh);
        return $out;
    }

    private function detektirajDelimiter(string $path): string {
        $prvi = (string) fgets(fopen($path, 'r'));
        return substr_count($prvi, ';') > substr_count($prvi, ',') ? ';' : ',';
    }

    private function normPozicija(string $p): string {
        $cist = preg_replace('/[^a-zA-ZčćđšžČĆĐŠŽ]/u', '', $p);
        $key = mb_strtolower(trim($cist));
        if (isset($this->pozicijaMap[$key])) return $this->pozicijaMap[$key];
        $up = mb_strtoupper($key);
        return in_array($up, ['GK', 'DEF', 'MID', 'FWD'], true) ? $up : 'MID';
    }
}
