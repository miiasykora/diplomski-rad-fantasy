<?php
class Router {
    private array $routes = [];

    public function get(string $path, string $handler, bool $auth = false, string $role = ''): void {
        $this->routes[] = ['GET', $path, $handler, $auth, $role];
    }
    public function post(string $path, string $handler, bool $auth = false, string $role = ''): void {
        $this->routes[] = ['POST', $path, $handler, $auth, $role];
    }
    public function put(string $path, string $handler, bool $auth = false, string $role = ''): void {
        $this->routes[] = ['PUT', $path, $handler, $auth, $role];
    }
    public function delete(string $path, string $handler, bool $auth = false, string $role = ''): void {
        $this->routes[] = ['DELETE', $path, $handler, $auth, $role];
    }

    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        if ($base !== '' && $base !== '/' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        if ($uri === '' || $uri === false) { $uri = '/'; }

        foreach ($this->routes as [$rMethod, $rPath, $handler, $auth, $role]) {
            $params = [];
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $rPath);
            if ($method !== $rMethod) continue;
            if (!preg_match('#^' . $pattern . '$#', $uri, $matches)) continue;

            foreach ($matches as $k => $v) {
                if (is_string($k)) $params[$k] = $v;
            }

            $user = null;
            if ($auth) {
                $user = AuthMiddleware::check();
                if (!$user) { $this->json(['greska' => 'Neovlašteni pristup'], 401); return; }
                if ($role && $user['uloga'] !== $role) { $this->json(['greska' => 'Zabranjen pristup'], 403); return; }
            }

            [$controllerName, $actionName] = explode('@', $handler);
            $controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';
            if (!file_exists($controllerFile)) { $this->json(['greska' => 'Kontroler ne postoji'], 500); return; }
            require_once $controllerFile;

            $controller = new $controllerName();
            $body = json_decode(file_get_contents('php://input'), true) ?? [];

            $controller->$actionName($params, $body, $user);
            return;
        }

        $this->json(['greska' => 'Ruta nije pronađena'], 404);
    }

    private function json(array $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
