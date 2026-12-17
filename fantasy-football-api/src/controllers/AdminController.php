<?php
require_once __DIR__ . '/../config/Database.php';

class AdminController {

    public function korisnici(array $params, array $body, ?array $user): void {
        $stmt = Database::get()->prepare('SELECT id, ime, email, uloga, ukupni_bodovi, tjedni_bodovi, kreiran FROM korisnici ORDER BY kreiran DESC');
        $stmt->execute();
        $this->json($stmt->fetchAll());
    }

    public function klubovi(array $params, array $body, ?array $user): void {
        $stmt = Database::get()->prepare('SELECT id, naziv FROM klubovi ORDER BY naziv');
        $stmt->execute();
        $this->json($stmt->fetchAll());
    }

    public function igraci(array $params, array $body, ?array $user): void {
        $stmt = Database::get()->prepare(
            'SELECT i.*, k.naziv AS klub FROM igraci i JOIN klubovi k ON k.id=i.klub_id ORDER BY i.pozicija, i.ime'
        );
        $stmt->execute();
        $this->json($stmt->fetchAll());
    }

    public function dodajIgraca(array $params, array $body, ?array $user): void {
        $db       = Database::get();
        $ime      = trim($body['ime'] ?? '');
        $pozicija = $body['pozicija'] ?? '';
        $klubId   = (int)($body['klub_id'] ?? 0);
        $cijena   = (float)($body['cijena'] ?? 5.0);

        if (!$ime || !in_array($pozicija, ['GK','DEF','MID','FWD']) || !$klubId)
            { $this->json(['greska' => 'Ime, pozicija i klub su obavezni'], 422); return; }

        $db->prepare('INSERT INTO igraci (ime, pozicija, klub_id, cijena) VALUES (?,?,?,?)')->execute([$ime, $pozicija, $klubId, $cijena]);
        $this->json(['poruka' => 'Igrač dodan', 'id' => $db->lastInsertId()]);
    }

    public function urediIgraca(array $params, array $body, ?array $user): void {
        $id = (int)$params['id'];
        $db = Database::get();
        $dozvoljenaPolja = ['ime','pozicija','klub_id','cijena','golovi','asistencije','odigrane_minute','ciste_mreze','ukupni_bodovi','forma','dostupan'];
        $set = []; $vals = [];
        foreach ($dozvoljenaPolja as $p) {
            if (isset($body[$p])) { $set[] = "$p=?"; $vals[] = $body[$p]; }
        }
        if (!$set) { $this->json(['greska' => 'Nema podataka za ažuriranje'], 422); return; }
        $vals[] = $id;
        $db->prepare('UPDATE igraci SET ' . implode(',', $set) . ' WHERE id=?')->execute($vals);
        $this->json(['poruka' => 'Igrač ažuriran']);
    }

    public function obrisiIgraca(array $params, array $body, ?array $user): void {
        $id = (int)$params['id'];
        Database::get()->prepare('UPDATE igraci SET dostupan=0 WHERE id=?')->execute([$id]);
        $this->json(['poruka' => 'Igrač deaktiviran']);
    }

    public function kola(array $params, array $body, ?array $user): void {
        $stmt = Database::get()->prepare('SELECT * FROM kola ORDER BY id DESC');
        $stmt->execute();
        $this->json($stmt->fetchAll());
    }

    public function kreirajKolo(array $params, array $body, ?array $user): void {
        $naziv   = trim($body['naziv'] ?? '');
        $datumOd = $body['datum_od'] ?? null;
        $datumDo = $body['datum_do'] ?? null;
        if (!$naziv) { $this->json(['greska' => 'Naziv je obavezan'], 422); return; }

        $db = Database::get();
        $db->prepare('INSERT INTO kola (naziv, datum_od, datum_do) VALUES (?,?,?)')->execute([$naziv, $datumOd, $datumDo]);
        $this->json(['poruka' => 'Kolo kreirano', 'id' => $db->lastInsertId()]);
    }

    public function aktivirajKolo(array $params, array $body, ?array $user): void {
        $id = (int)$params['id'];
        $db = Database::get();

        $stmt = $db->prepare('SELECT id FROM kola WHERE id=?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) { $this->json(['greska' => 'Kolo ne postoji'], 404); return; }

        $db->beginTransaction();
        try {
            $db->prepare('UPDATE kola SET aktivno=0 WHERE aktivno=1')->execute();
            $db->prepare('UPDATE kola SET aktivno=1 WHERE id=?')->execute([$id]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['greska' => 'Aktivacija kola nije uspjela'], 500);
            return;
        }

        $this->json(['poruka' => 'Kolo aktivirano']);
    }

    public function utakmice(array $params, array $body, ?array $user): void {
        $db = Database::get();
        $koloId = $params['kolo_id'] ?? null;

        if ($koloId) {
            $stmt = $db->prepare(
                'SELECT u.*, k.naziv AS kolo_naziv,
                        kd.naziv AS domacin, kg.naziv AS gost
                 FROM utakmice u
                 JOIN kola k ON k.id = u.kolo_id
                 JOIN klubovi kd ON kd.id = u.domacin_id
                 JOIN klubovi kg ON kg.id = u.gost_id
                 WHERE u.kolo_id = ?
                 ORDER BY u.datum'
            );
            $stmt->execute([$koloId]);
        } else {
            $stmt = $db->prepare(
                'SELECT u.*, k.naziv AS kolo_naziv,
                        kd.naziv AS domacin, kg.naziv AS gost
                 FROM utakmice u
                 JOIN kola k ON k.id = u.kolo_id
                 JOIN klubovi kd ON kd.id = u.domacin_id
                 JOIN klubovi kg ON kg.id = u.gost_id
                 ORDER BY u.kolo_id DESC, u.datum'
            );
            $stmt->execute();
        }
        $this->json($stmt->fetchAll());
    }

    public function kreirajUtakmicu(array $params, array $body, ?array $user): void {
        $koloId    = (int)($body['kolo_id'] ?? 0);
        $domacinId = (int)($body['domacin_id'] ?? 0);
        $gostId    = (int)($body['gost_id'] ?? 0);
        $datum     = $body['datum'] ?? null;

        if (!$koloId || !$domacinId || !$gostId)
            { $this->json(['greska' => 'Kolo, domaćin i gost su obavezni'], 422); return; }
        if ($domacinId === $gostId)
            { $this->json(['greska' => 'Domaćin i gost ne mogu biti isti klub'], 422); return; }

        $db = Database::get();
        $db->prepare('INSERT INTO utakmice (kolo_id, domacin_id, gost_id, datum) VALUES (?,?,?,?)')
           ->execute([$koloId, $domacinId, $gostId, $datum]);
        $this->json(['poruka' => 'Utakmica kreirana', 'id' => $db->lastInsertId()]);
    }

    public function unesRezultat(array $params, array $body, ?array $user): void {
        $id = (int)$params['id'];
        $gd = (int)($body['golovi_domacin'] ?? 0);
        $gg = (int)($body['golovi_gost']    ?? 0);
        $db = Database::get();

        $db->prepare('UPDATE utakmice SET golovi_domacin=?, golovi_gost=?, status="odigrana" WHERE id=?')
           ->execute([$gd, $gg, $id]);
        $this->json(['poruka' => 'Rezultat unesen']);
    }

    public function nastupiUtakmice(array $params, array $body, ?array $user): void {
        $utakmica_id = (int)$params['id'];
        $db = Database::get();

        $stmt = $db->prepare(
            'SELECT u.domacin_id, u.gost_id, kd.naziv AS domacin, kg.naziv AS gost
             FROM utakmice u
             JOIN klubovi kd ON kd.id = u.domacin_id
             JOIN klubovi kg ON kg.id = u.gost_id
             WHERE u.id = ?'
        );
        $stmt->execute([$utakmica_id]);
        $utakmica = $stmt->fetch();
        if (!$utakmica) { $this->json(['greska' => 'Utakmica nije pronađena'], 404); return; }

        $stmt2 = $db->prepare(
            'SELECT i.id, i.ime, i.pozicija, k.naziv AS klub,
                    n.id AS nastup_id, n.odigrao_minute, n.golovi, n.asistencije,
                    n.cista_mreza, n.zuti_karton, n.crveni_karton, n.bodovi
             FROM igraci i
             JOIN klubovi k ON k.id = i.klub_id
             LEFT JOIN nastupi n ON n.igrac_id = i.id AND n.utakmica_id = ?
             WHERE i.klub_id IN (?, ?) AND i.dostupan = 1
             ORDER BY k.naziv, i.pozicija, i.ime'
        );
        $stmt2->execute([$utakmica_id, $utakmica['domacin_id'], $utakmica['gost_id']]);
        $igraci = $stmt2->fetchAll();

        $this->json([
            'utakmica' => $utakmica,
            'igraci'   => $igraci,
        ]);
    }

    public function spremiNastup(array $params, array $body, ?array $user): void {
        $db          = Database::get();
        $igracId     = (int)($body['igrac_id']      ?? 0);
        $utakmicaId  = (int)($body['utakmica_id']   ?? 0);
        $minute      = (int)($body['odigrao_minute'] ?? 0);
        $golovi      = (int)($body['golovi']         ?? 0);
        $asistencije = (int)($body['asistencije']    ?? 0);
        $cistaMreza  = (int)($body['cista_mreza']    ?? 0);
        $zutiKarton  = (int)($body['zuti_karton']    ?? 0);
        $crveniKarton= (int)($body['crveni_karton']  ?? 0);

        if (!$igracId || !$utakmicaId)
            { $this->json(['greska' => 'Igrač i utakmica su obavezni'], 422); return; }

        $db->prepare(
            'INSERT INTO nastupi (igrac_id, utakmica_id, odigrao_minute, golovi, asistencije, cista_mreza, zuti_karton, crveni_karton)
             VALUES (?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               odigrao_minute=VALUES(odigrao_minute), golovi=VALUES(golovi),
               asistencije=VALUES(asistencije), cista_mreza=VALUES(cista_mreza),
               zuti_karton=VALUES(zuti_karton), crveni_karton=VALUES(crveni_karton)'
        )->execute([$igracId, $utakmicaId, $minute, $golovi, $asistencije, $cistaMreza, $zutiKarton, $crveniKarton]);

        $this->json(['poruka' => 'Nastup spremljen']);
    }

    public function pokreniBodovanje(array $params, array $body, ?array $user): void {
        $db = Database::get();

        $stmt = $db->prepare('SELECT id FROM kola WHERE aktivno=1 LIMIT 1');
        $stmt->execute();
        $kolo = $stmt->fetch();
        if (!$kolo) { $this->json(['greska' => 'Nema aktivnog kola'], 400); return; }

        $stmt = $db->prepare(
            'SELECT n.igrac_id, n.odigrao_minute, n.golovi, n.asistencije, n.cista_mreza,
                    n.zuti_karton, n.crveni_karton, i.pozicija, n.utakmica_id
             FROM nastupi n
             JOIN utakmice u ON u.id = n.utakmica_id
             JOIN igraci i   ON i.id = n.igrac_id
             WHERE u.kolo_id = ?'
        );
        $stmt->execute([$kolo['id']]);
        $nastupi = $stmt->fetchAll();

        $bodoviIgraca = [];
        $minuteIgraca = [];
        foreach ($nastupi as $n) {
            $b = 0;
            if ($n['odigrao_minute'] >= 60) $b += 2;
            elseif ($n['odigrao_minute'] > 0) $b += 1;
            $b += $n['golovi'] * match($n['pozicija']) { 'GK' => 10, 'DEF' => 6, default => 4 };
            $b += $n['asistencije'] * 3;
            if ($n['cista_mreza'] && in_array($n['pozicija'], ['GK','DEF'])) $b += 4;
            if ($n['zuti_karton'])  $b -= 1;
            if ($n['crveni_karton']) $b -= 3;

            $bodoviIgraca[$n['igrac_id']] = ($bodoviIgraca[$n['igrac_id']] ?? 0) + $b;
            $minuteIgraca[$n['igrac_id']] = ($minuteIgraca[$n['igrac_id']] ?? 0) + $n['odigrao_minute'];

            $db->prepare(
                'UPDATE nastupi SET bodovi=? WHERE igrac_id=? AND utakmica_id=?'
            )->execute([$b, $n['igrac_id'], $n['utakmica_id']]);

            $db->prepare('UPDATE igraci SET ukupni_bodovi = ukupni_bodovi + ? WHERE id=?')
               ->execute([$b, $n['igrac_id']]);
        }

        $stmt = $db->prepare(
            'SELECT k.id AS korisnik_id, m.id AS momcad_id, m.kapetan_id, m.zam_kapetan_id
             FROM korisnici k JOIN momcadi m ON m.korisnik_id=k.id'
        );
        $stmt->execute();
        $korisnici = $stmt->fetchAll();

        foreach ($korisnici as $k) {
            $stmt2 = $db->prepare('SELECT igrac_id FROM momcad_igraci WHERE momcad_id=?');
            $stmt2->execute([$k['momcad_id']]);
            $igracIds = array_column($stmt2->fetchAll(), 'igrac_id');

            $xDvaId = $k['kapetan_id'];
            if ($xDvaId && ($minuteIgraca[$xDvaId] ?? 0) == 0 && $k['zam_kapetan_id']) {
                $xDvaId = $k['zam_kapetan_id'];
            }

            $ukupno = 0;
            foreach ($igracIds as $igracId) {
                $b = $bodoviIgraca[$igracId] ?? 0;
                if ($igracId == $xDvaId) $b *= 2;
                $ukupno += $b;
            }

            $stmt3 = $db->prepare('SELECT SUM(oduzeti_bodovi) AS odbitak FROM transferi WHERE korisnik_id=? AND kolo_id=?');
            $stmt3->execute([$k['korisnik_id'], $kolo['id']]);
            $odbitak = (int)($stmt3->fetch()['odbitak'] ?? 0);
            $neto = $ukupno - $odbitak;

            $db->prepare(
                'INSERT INTO kolo_bodovi (korisnik_id, kolo_id, bodovi, odbitak, neto_bodovi) VALUES (?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE bodovi=VALUES(bodovi), odbitak=VALUES(odbitak), neto_bodovi=VALUES(neto_bodovi)'
            )->execute([$k['korisnik_id'], $kolo['id'], $ukupno, $odbitak, $neto]);

            $db->prepare('UPDATE korisnici SET ukupni_bodovi = ukupni_bodovi + ?, tjedni_bodovi = ? WHERE id=?')
               ->execute([$neto, $neto, $k['korisnik_id']]);
        }

        $db->prepare('UPDATE kola SET aktivno=0 WHERE id=?')->execute([$kolo['id']]);

        $this->json(['poruka' => 'Bodovanje završeno', 'igraci_bodovani' => count($bodoviIgraca)]);
    }

    public function wikipediaSync(array $params, array $body, ?array $user): void {
        require_once __DIR__ . '/../services/WikipediaService.php';
        $servis = new WikipediaService();
        $izvjestaj = $servis->sync();
        $this->json(['poruka' => 'Sinkronizacija završena', 'izvjestaj' => $izvjestaj]);
    }

    public function uvozCsv(array $params, array $body, ?array $user): void {
        require_once __DIR__ . '/../services/CsvImportService.php';
        if (!empty($_FILES['csv']) && (($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK)) {
            $putanja = $_FILES['csv']['tmp_name'];
        } else {
            $putanja = $body['putanja'] ?? (__DIR__ . '/../../database/igraci_import.csv');
        }
        try {
            $servis = new CsvImportService();
            $izvjestaj = $servis->import($putanja);
            $this->json(['poruka' => 'Uvoz iz CSV-a završen (izvor zamijenjen)', 'izvjestaj' => $izvjestaj]);
        } catch (\Throwable $e) {
            $this->json(['greska' => $e->getMessage()], 422);
        }
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
