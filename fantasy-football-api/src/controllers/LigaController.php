<?php
require_once __DIR__ . '/../config/Database.php';

class LigaController {

    public function index(array $params, array $body, ?array $user): void {
        $db = Database::get();

        $stmt = $db->prepare(
            'SELECT l.id, l.naziv, l.kod, k.ime AS vlasnik
             FROM liga_clanovi lc
             JOIN lige l ON l.id = lc.liga_id
             JOIN korisnici k ON k.id = l.vlasnik_id
             WHERE lc.korisnik_id = ?
             ORDER BY l.id'
        );
        $stmt->execute([$user['id']]);
        $lige = $stmt->fetchAll();

        $ljStmt = $db->prepare(
            'SELECT k.id, k.ime, k.naziv_momcadi, k.ukupni_bodovi, k.tjedni_bodovi,
                    COALESCE(m.vrijednost, 0) AS vrijednost
             FROM liga_clanovi lc
             JOIN korisnici k ON k.id = lc.korisnik_id
             LEFT JOIN momcadi m ON m.korisnik_id = k.id
             WHERE lc.liga_id = ?
             ORDER BY k.ukupni_bodovi DESC'
        );

        foreach ($lige as &$liga) {
            $ljStmt->execute([$liga['id']]);
            $ljestvica = $ljStmt->fetchAll();
            foreach ($ljestvica as $i => &$red) {
                $red['rang'] = $i + 1;
                $red['ja']   = $red['id'] == $user['id'];
            }
            unset($red);
            $liga['ljestvica'] = $ljestvica;
        }
        unset($liga);

        $this->json(['lige' => $lige]);
    }

    public function kreiraj(array $params, array $body, ?array $user): void {
        $naziv = trim($body['naziv'] ?? '');
        if (!$naziv) { $this->json(['greska' => 'Naziv je obavezan'], 422); return; }

        $kod = strtoupper(substr(md5(uniqid()), 0, 8));
        $db  = Database::get();

        $db->prepare('INSERT INTO lige (naziv, kod, vlasnik_id) VALUES (?,?,?)')->execute([$naziv, $kod, $user['id']]);
        $ligaId = $db->lastInsertId();
        $db->prepare('INSERT INTO liga_clanovi (liga_id, korisnik_id) VALUES (?,?)')->execute([$ligaId, $user['id']]);

        $this->json(['poruka' => 'Liga kreirana', 'kod' => $kod]);
    }

    public function pridruzise(array $params, array $body, ?array $user): void {
        $kod = strtoupper(trim($body['kod'] ?? ''));
        if (!$kod) { $this->json(['greska' => 'Kod je obavezan'], 422); return; }

        $db   = Database::get();
        $stmt = $db->prepare('SELECT id FROM lige WHERE kod=?');
        $stmt->execute([$kod]);
        $liga = $stmt->fetch();

        if (!$liga) { $this->json(['greska' => 'Liga s tim kodom ne postoji'], 404); return; }

        $stmt = $db->prepare('SELECT 1 FROM liga_clanovi WHERE liga_id=? AND korisnik_id=?');
        $stmt->execute([$liga['id'], $user['id']]);
        if ($stmt->fetch()) { $this->json(['greska' => 'Već si član ove lige'], 409); return; }

        $db->prepare('INSERT INTO liga_clanovi (liga_id, korisnik_id) VALUES (?,?)')->execute([$liga['id'], $user['id']]);
        $this->json(['poruka' => 'Pridružio si se ligi']);
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
