<?php
require_once __DIR__ . '/../config/Database.php';

class IgraciController {

    public function index(array $params, array $body, ?array $user): void {
        $db = Database::get();

        $where  = ['i.dostupan = 1'];
        $values = [];

        $q = $_GET['q'] ?? '';
        if ($q) {
            $where[]  = '(i.ime LIKE ? OR k.naziv LIKE ?)';
            $values[] = "%$q%";
            $values[] = "%$q%";
        }

        $pozicija = $_GET['pozicija'] ?? '';
        if (in_array($pozicija, ['GK','DEF','MID','FWD'])) {
            $where[]  = 'i.pozicija = ?';
            $values[] = $pozicija;
        }

        $sortMap = [

            'bodovi'      => 'i.ukupni_bodovi',
            'cijena'      => 'i.cijena',
            'forma'       => 'i.forma',
            'golovi'      => 'i.golovi',
            'asistencije' => 'i.asistencije',

            'points'      => 'i.ukupni_bodovi',
            'price'       => 'i.cijena',
            'form'        => 'i.forma',
            'goals'       => 'i.golovi',
            'assists'     => 'i.asistencije',
        ];
        $sort = $sortMap[$_GET['sort'] ?? ''] ?? 'i.ukupni_bodovi';

        $sql = "SELECT i.*, k.naziv AS klub
                FROM igraci i
                JOIN klubovi k ON k.id = i.klub_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY $sort DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($values);
        $this->json($stmt->fetchAll());
    }

    public function show(array $params, array $body, ?array $user): void {
        $db   = Database::get();
        $stmt = $db->prepare('SELECT i.*, k.naziv AS klub FROM igraci i JOIN klubovi k ON k.id = i.klub_id WHERE i.id = ?');
        $stmt->execute([$params['id']]);
        $igrac = $stmt->fetch();
        if (!$igrac) { $this->json(['greska' => 'Igrač nije pronađen'], 404); return; }
        $this->json($igrac);
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
