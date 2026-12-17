<?php
require_once __DIR__ . '/../config/Database.php';

class DashboardController {
//treba prikazivat priv lige
    public function index(array $params, array $body, ?array $user): void {
        $db = Database::get();

        $stmt = $db->prepare('SELECT id, ime, naziv_momcadi, ukupni_bodovi, tjedni_bodovi FROM korisnici WHERE id=?');
        $stmt->execute([$user['id']]);
        $korisnik = $stmt->fetch();

        $stmt = $db->prepare('SELECT COUNT(mi.igrac_id) AS br_igraca, COALESCE(SUM(i.cijena),0) AS vrijednost
            FROM momcadi m
            LEFT JOIN momcad_igraci mi ON mi.momcad_id = m.id
            LEFT JOIN igraci i ON i.id = mi.igrac_id
            WHERE m.korisnik_id = ?');
        $stmt->execute([$user['id']]);
        $momcadInfo = $stmt->fetch();

        $stmt = $db->prepare('SELECT * FROM kola WHERE aktivno=1 LIMIT 1');
        $stmt->execute();
        $kolo = $stmt->fetch();

        $utakmice = [];
        if ($kolo) {
            $stmt = $db->prepare(
                'SELECT u.*, d.naziv AS domacin, g.naziv AS gost
                 FROM utakmice u
                 JOIN klubovi d ON d.id = u.domacin_id
                 JOIN klubovi g ON g.id = u.gost_id
                 WHERE u.kolo_id = ?
                 ORDER BY u.datum'
            );
            $stmt->execute([$kolo['id']]);
            $utakmice = $stmt->fetchAll();
        }

        $stmt = $db->prepare('SELECT i.ime, i.pozicija, k.naziv AS klub, i.ukupni_bodovi
            FROM igraci i JOIN klubovi k ON k.id=i.klub_id ORDER BY i.ukupni_bodovi DESC LIMIT 5');
        $stmt->execute();
        $topIgraci = $stmt->fetchAll();

        $stmt = $db->prepare(
            'SELECT k.id, k.ime, k.naziv_momcadi, k.ukupni_bodovi, k.tjedni_bodovi
             FROM korisnici k ORDER BY k.ukupni_bodovi DESC LIMIT 8'
        );
        $stmt->execute();
        $ljestvica = $stmt->fetchAll();

        foreach ($ljestvica as &$red) {
            $red['ja'] = ($red['id'] == $user['id']);
        }
        unset($red);

        $this->json([
            'korisnik'    => $korisnik,
            'momcad_info' => $momcadInfo,
            'kolo'        => $kolo,
            'utakmice'    => $utakmice,
            'top_igraci'  => $topIgraci,
            'ljestvica'   => $ljestvica,
        ]);
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
