<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController {

    public function register(array $params, array $body, ?array $user): void {
        $ime   = trim($body['ime'] ?? '');
        $email = trim($body['email'] ?? '');
        $lozinka = $body['lozinka'] ?? '';
        $naziv = trim($body['naziv_momcadi'] ?? '');

        if (!$ime || !$email || !$lozinka || !$naziv) {
            $this->json(['greska' => 'Sva polja su obavezna'], 422); return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['greska' => 'Nevažeći email'], 422); return;
        }

        $db = Database::get();

        $stmt = $db->prepare('SELECT id FROM korisnici WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $this->json(['greska' => 'Email je već registriran'], 409); return;
        }

        $hash = password_hash($lozinka, PASSWORD_BCRYPT);
        $stmt = $db->prepare('INSERT INTO korisnici (ime, email, lozinka, naziv_momcadi) VALUES (?, ?, ?, ?)');
        $stmt->execute([$ime, $email, $hash, $naziv]);
        $id = $db->lastInsertId();

        $db->prepare('INSERT INTO momcadi (korisnik_id) VALUES (?)')->execute([$id]);

        $token = AuthMiddleware::generateToken(['id' => $id, 'email' => $email, 'uloga' => 'korisnik']);
        $this->json(['token' => $token, 'korisnik' => ['id' => $id, 'ime' => $ime, 'email' => $email, 'uloga' => 'korisnik', 'naziv_momcadi' => $naziv]]);
    }

    public function login(array $params, array $body, ?array $user): void {
        $email   = trim($body['email'] ?? '');
        $lozinka = $body['lozinka'] ?? '';

        if (!$email || !$lozinka) {
            $this->json(['greska' => 'Email i lozinka su obavezni'], 422); return;
        }

        $db   = Database::get();
        $stmt = $db->prepare('SELECT * FROM korisnici WHERE email = ?');
        $stmt->execute([$email]);
        $k = $stmt->fetch();

        if (!$k || !password_verify($lozinka, $k['lozinka'])) {
            $this->json(['greska' => 'Pogrešan email ili lozinka'], 401); return;
        }

        $token = AuthMiddleware::generateToken(['id' => $k['id'], 'email' => $k['email'], 'uloga' => $k['uloga']]);
        $this->json([
            'token'    => $token,
            'korisnik' => ['id' => $k['id'], 'ime' => $k['ime'], 'email' => $k['email'], 'uloga' => $k['uloga'], 'naziv_momcadi' => $k['naziv_momcadi']]
        ]);
    }

    public function logout(array $params, array $body, ?array $user): void {

        $this->json(['poruka' => 'Odjava uspješna']);
    }

    private function json(array $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
