<?php
require_once __DIR__ . '/../config/Database.php';

class MomcadController {

    private array $formacije = [
        '4-3-3' => ['GK' => 1, 'DEF' => 4, 'MID' => 3, 'FWD' => 3],
        '4-4-2' => ['GK' => 1, 'DEF' => 4, 'MID' => 4, 'FWD' => 2],
        '3-5-2' => ['GK' => 1, 'DEF' => 3, 'MID' => 5, 'FWD' => 2],
        '4-5-1' => ['GK' => 1, 'DEF' => 4, 'MID' => 5, 'FWD' => 1],
        '3-4-3' => ['GK' => 1, 'DEF' => 3, 'MID' => 4, 'FWD' => 3],
    ];

    public function kvoteFormacije(string $formacija): ?array {
        return $this->formacije[$formacija] ?? null;
    }

    public function get(array $params, array $body, ?array $user): void {
        $db = Database::get();
        $momcad = $this->getMomcad($db, $user['id']);
        $igraci = $this->getIgraciMomcadi($db, $momcad['id']);

        $transferiOvajTjedan = 0;
        $stmtKolo = $db->prepare('SELECT id FROM kola WHERE aktivno=1 LIMIT 1');
        $stmtKolo->execute();
        $kolo = $stmtKolo->fetch();
        if ($kolo) {
            $stmtT = $db->prepare('SELECT COUNT(*) AS br FROM transferi WHERE korisnik_id=? AND kolo_id=?');
            $stmtT->execute([$user['id'], $kolo['id']]);
            $transferiOvajTjedan = (int)$stmtT->fetch()['br'];
        }

        $this->json([
            'momcad'                 => $momcad,
            'igraci'                 => $igraci,
            'budzet'                 => 100 - array_sum(array_column($igraci, 'cijena')),
            'transferi_ovaj_tjedan'  => $transferiOvajTjedan,
            'besplatni_transfer'     => $transferiOvajTjedan === 0,
        ]);
    }

    public function dodajIgraca(array $params, array $body, ?array $user): void {
        $igracId = (int)($body['igrac_id'] ?? 0);
        if (!$igracId) { $this->json(['greska' => 'igrac_id je obavezan'], 422); return; }

        $db     = Database::get();
        $momcad = $this->getMomcad($db, $user['id']);
        $igraci = $this->getIgraciMomcadi($db, $momcad['id']);
        $config = $this->formacije[$momcad['formacija']];

        $stmt = $db->prepare('SELECT i.*, k.naziv AS klub FROM igraci i JOIN klubovi k ON k.id=i.klub_id WHERE i.id=? AND i.dostupan=1');
        $stmt->execute([$igracId]);
        $igrac = $stmt->fetch();
        if (!$igrac) { $this->json(['greska' => 'Igrač ne postoji'], 404); return; }

        if (count($igraci) >= 11)
            { $this->json(['greska' => 'Momčad je kompletna (11 igrača)'], 422); return; }
        if (in_array($igracId, array_column($igraci, 'id')))
            { $this->json(['greska' => 'Igrač je već u momčadi'], 422); return; }

        $budzet = 100 - array_sum(array_column($igraci, 'cijena'));
        if ($budzet < $igrac['cijena'])
            { $this->json(['greska' => "Nedovoljan budžet (trebate {$igrac['cijena']}M, imate {$budzet}M)"], 422); return; }

        $brPoPoziciji = count(array_filter($igraci, fn($i) => $i['pozicija'] === $igrac['pozicija']));
        if ($brPoPoziciji >= $config[$igrac['pozicija']])
            { $this->json(['greska' => "Maksimalan broj igrača na poziciji {$igrac['pozicija']}"], 422); return; }

        $brPoKlubu = count(array_filter($igraci, fn($i) => $i['klub'] === $igrac['klub']));
        if ($brPoKlubu >= 3)
            { $this->json(['greska' => 'Maksimalno 3 igrača iz istog kluba'], 422); return; }

        $db->prepare('INSERT INTO momcad_igraci (momcad_id, igrac_id) VALUES (?, ?)')->execute([$momcad['id'], $igracId]);
        $this->json(['poruka' => 'Igrač dodan', 'igraci' => $this->getIgraciMomcadi($db, $momcad['id'])]);
    }

    public function ukloniIgraca(array $params, array $body, ?array $user): void {
        $igracId = (int)($body['igrac_id'] ?? 0);
        $db      = Database::get();
        $momcad  = $this->getMomcad($db, $user['id']);

        $db->prepare('DELETE FROM momcad_igraci WHERE momcad_id=? AND igrac_id=?')->execute([$momcad['id'], $igracId]);

        if ($momcad['kapetan_id'] == $igracId)
            $db->prepare('UPDATE momcadi SET kapetan_id=NULL WHERE id=?')->execute([$momcad['id']]);
        if ($momcad['zam_kapetan_id'] == $igracId)
            $db->prepare('UPDATE momcadi SET zam_kapetan_id=NULL WHERE id=?')->execute([$momcad['id']]);

        $this->json(['poruka' => 'Igrač uklonjen']);
    }

    public function postaviKapetana(array $params, array $body, ?array $user): void {
        $kapId  = (int)($body['kapetan_id'] ?? 0);
        $zamId  = (int)($body['zam_kapetan_id'] ?? 0);
        $db     = Database::get();
        $momcad = $this->getMomcad($db, $user['id']);

        if ($kapId && $zamId && $kapId === $zamId)
            { $this->json(['greska' => 'Kapetan i zamjenski kapetan moraju biti različiti igrači'], 422); return; }

        $db->prepare('UPDATE momcadi SET kapetan_id=?, zam_kapetan_id=? WHERE id=?')
           ->execute([$kapId ?: null, $zamId ?: null, $momcad['id']]);

        $this->json(['poruka' => 'Kapetan ažuriran']);
    }

    public function promijeniFormaciju(array $params, array $body, ?array $user): void {
        $formacija = $body['formacija'] ?? '';
        if (!isset($this->formacije[$formacija]))
            { $this->json(['greska' => 'Nepoznata formacija'], 422); return; }

        $db     = Database::get();
        $momcad = $this->getMomcad($db, $user['id']);

        $db->prepare('DELETE FROM momcad_igraci WHERE momcad_id=?')->execute([$momcad['id']]);
        $db->prepare('UPDATE momcadi SET formacija=?, kapetan_id=NULL, zam_kapetan_id=NULL WHERE id=?')
           ->execute([$formacija, $momcad['id']]);

        $this->json(['poruka' => 'Formacija promijenjena', 'formacija' => $formacija]);
    }

    public function autoPopuni(array $params, array $body, ?array $user): void {
        $db     = Database::get();
        $momcad = $this->getMomcad($db, $user['id']);
        $config = $this->formacije[$momcad['formacija']];

        $db->prepare('DELETE FROM momcad_igraci WHERE momcad_id=?')->execute([$momcad['id']]);

        $odabrani = [];
        $potroseno = 0.0;
        $budzet = 100.0;

        foreach (['GK','DEF','MID','FWD'] as $pos) {
            $trebamo = $config[$pos];
            $stmt = $db->prepare(
                'SELECT i.*, k.naziv AS klub FROM igraci i JOIN klubovi k ON k.id=i.klub_id
                 WHERE i.pozicija=? AND i.dostupan=1 ORDER BY RAND()'
            );
            $stmt->execute([$pos]);
            $svi = $stmt->fetchAll();

            $odabranoZaPoz = 0;
            foreach ($svi as $igrac) {
                if ($odabranoZaPoz >= $trebamo) break;
                if (($budzet - $potroseno) < $igrac['cijena']) continue;
                $klubBroj = count(array_filter($odabrani, fn($o) => $o['klub'] === $igrac['klub']));
                if ($klubBroj >= 3) continue;

                $odabrani[] = $igrac;
                $potroseno += $igrac['cijena'];
                $odabranoZaPoz++;
            }
        }

        foreach ($odabrani as $igrac) {
            $db->prepare('INSERT INTO momcad_igraci (momcad_id, igrac_id) VALUES (?,?)')->execute([$momcad['id'], $igrac['id']]);
        }

        if (count($odabrani) > 0) {
            $kapId = $odabrani[0]['id'];
            $zamId = count($odabrani) > 1 ? $odabrani[1]['id'] : null;
            $db->prepare('UPDATE momcadi SET kapetan_id=?, zam_kapetan_id=? WHERE id=?')->execute([$kapId, $zamId, $momcad['id']]);
        }

        $this->json(['poruka' => 'Momčad automatski popunjena', 'igraci' => $this->getIgraciMomcadi($db, $momcad['id'])]);
    }

    private function getMomcad(PDO $db, int $korisnikId): array {
        $stmt = $db->prepare('SELECT * FROM momcadi WHERE korisnik_id=?');
        $stmt->execute([$korisnikId]);
        $m = $stmt->fetch();
        if (!$m) {
            $db->prepare('INSERT INTO momcadi (korisnik_id) VALUES (?)')->execute([$korisnikId]);
            return $this->getMomcad($db, $korisnikId);
        }
        return $m;
    }

    private function getIgraciMomcadi(PDO $db, int $momcadId): array {
        $stmt = $db->prepare(
            'SELECT i.*, k.naziv AS klub
             FROM momcad_igraci mi
             JOIN igraci i ON i.id = mi.igrac_id
             JOIN klubovi k ON k.id = i.klub_id
             WHERE mi.momcad_id = ?'
        );
        $stmt->execute([$momcadId]);
        return $stmt->fetchAll();
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
