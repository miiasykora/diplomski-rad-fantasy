<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/MomcadController.php';

class TransferController {

    public function transfer(array $params, array $body, ?array $user): void {
        $prodajId = (int)($body['prodaj_id'] ?? 0);
        $kupiId   = (int)($body['kupi_id']   ?? 0);
        if (!$prodajId || !$kupiId)
            { $this->json(['greska' => 'prodaj_id i kupi_id su obavezni'], 422); return; }
        if ($prodajId === $kupiId)
            { $this->json(['greska' => 'Igrač ne može biti zamijenjen samim sobom'], 422); return; }

        $db = Database::get();

        $stmt = $db->prepare('SELECT id FROM kola WHERE aktivno=1 LIMIT 1');
        $stmt->execute();
        $kolo = $stmt->fetch();
        if (!$kolo) { $this->json(['greska' => 'Nema aktivnog kola'], 400); return; }

        $stmt = $db->prepare('SELECT * FROM momcadi WHERE korisnik_id=?');
        $stmt->execute([$user['id']]);
        $momcad = $stmt->fetch();
        if (!$momcad) { $this->json(['greska' => 'Korisnik nema momčad'], 404); return; }

        $stmt = $db->prepare(
            'SELECT i.id, i.pozicija, i.cijena, k.naziv AS klub
             FROM momcad_igraci mi
             JOIN igraci i  ON i.id = mi.igrac_id
             JOIN klubovi k ON k.id = i.klub_id
             WHERE mi.momcad_id = ?'
        );
        $stmt->execute([$momcad['id']]);
        $igraci = $stmt->fetchAll();

        $prodani = null;
        foreach ($igraci as $i) { if ((int)$i['id'] === $prodajId) { $prodani = $i; break; } }
        if (!$prodani) { $this->json(['greska' => 'Igrač nije u tvojoj momčadi'], 422); return; }

        $stmt = $db->prepare('SELECT i.*, k.naziv AS klub FROM igraci i JOIN klubovi k ON k.id=i.klub_id WHERE i.id=? AND i.dostupan=1');
        $stmt->execute([$kupiId]);
        $noviIgrac = $stmt->fetch();
        if (!$noviIgrac) { $this->json(['greska' => 'Novi igrač ne postoji'], 404); return; }

        if (in_array($kupiId, array_map('intval', array_column($igraci, 'id'))))
            { $this->json(['greska' => 'Igrač je već u momčadi'], 422); return; }

        $ostali = array_values(array_filter($igraci, fn($i) => (int)$i['id'] !== $prodajId));

        $budzet = round(100 - array_sum(array_column($ostali, 'cijena')), 1);
        if ($budzet < (float)$noviIgrac['cijena'])
            { $this->json(['greska' => "Nedovoljan budžet (trebate {$noviIgrac['cijena']}M, imate {$budzet}M)"], 422); return; }

        $kvote = (new MomcadController())->kvoteFormacije($momcad['formacija']);
        $brPoPoziciji = count(array_filter($ostali, fn($i) => $i['pozicija'] === $noviIgrac['pozicija']));
        if ($kvote === null || $brPoPoziciji >= $kvote[$noviIgrac['pozicija']])
            { $this->json(['greska' => "Maksimalan broj igrača na poziciji {$noviIgrac['pozicija']}"], 422); return; }

        $brPoKlubu = count(array_filter($ostali, fn($i) => $i['klub'] === $noviIgrac['klub']));
        if ($brPoKlubu >= 3)
            { $this->json(['greska' => 'Maksimalno 3 igrača iz istog kluba'], 422); return; }

        $stmt = $db->prepare('SELECT COUNT(*) AS br FROM transferi WHERE korisnik_id=? AND kolo_id=?');
        $stmt->execute([$user['id'], $kolo['id']]);
        $brTransfera = (int)$stmt->fetch()['br'];
        $oduzetiBodovi = $brTransfera >= 1 ? 4 : 0;

        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM momcad_igraci WHERE momcad_id=? AND igrac_id=?')->execute([$momcad['id'], $prodajId]);
            $db->prepare('INSERT INTO momcad_igraci (momcad_id, igrac_id) VALUES (?,?)')->execute([$momcad['id'], $kupiId]);

            if ((int)$momcad['kapetan_id'] === $prodajId)
                $db->prepare('UPDATE momcadi SET kapetan_id=NULL WHERE id=?')->execute([$momcad['id']]);
            if ((int)$momcad['zam_kapetan_id'] === $prodajId)
                $db->prepare('UPDATE momcadi SET zam_kapetan_id=NULL WHERE id=?')->execute([$momcad['id']]);

            $db->prepare('INSERT INTO transferi (korisnik_id, kolo_id, prodani_igrac, kupljeni_igrac, oduzeti_bodovi) VALUES (?,?,?,?,?)')
               ->execute([$user['id'], $kolo['id'], $prodajId, $kupiId, $oduzetiBodovi]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->json(['greska' => 'Transfer nije uspio'], 500);
            return;
        }

        $this->json([
            'poruka'         => 'Transfer uspješan',
            'oduzeti_bodovi' => $oduzetiBodovi,
        ]);
    }

    private function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
