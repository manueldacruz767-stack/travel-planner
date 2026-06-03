<?php
namespace App\Core;

class Request {
    private $queryParams;
    private $body;
    private $headers;
    private $method;
    private $path;
    private $files;

    public function __construct() {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD']);
        $this->path = $this->normalizePath(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        $this->queryParams = $_GET;
        $this->headers = $this->parseHeaders();
        $this->files = $_FILES;
        $this->body = $this->parseBody();
    }

    private function normalizePath($path) {
        $base = dirname($_SERVER['SCRIPT_NAME']);
        if ($base !== '/' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        $path = str_replace('/index.php', '', $path);
        return $path ?: '/';
    }

    private function parseHeaders() {
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (strpos($k, 'HTTP_') === 0) {
                $header = str_replace('_', '-', strtolower(substr($k, 5)));
                $headers[$header] = $v;
            }
        }
        return $headers;
    }

    private function parseBody() {
        $contentType = $this->header('content-type', '');
        if (strpos($contentType, 'application/json') !== false) {
            $body = json_decode(file_get_contents('php://input'), true);
            return is_array($body) ? $body : [];
        }
        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH') {
            return $_POST;
        }
        return [];
    }

    public function method() {
        return $this->method;
    }

    public function path() {
        return $this->path;
    }

    public function header($key, $default = '') {
        return isset($this->headers[strtolower($key)]) ? $this->headers[strtolower($key)] : $default;
    }

    public function bearerToken() {
        $auth = $this->header('authorization', '');
        if (strpos($auth, 'Bearer ') === 0) {
            return substr($auth, 7);
        }
        return null;
    }

    public function get($key, $default = null) {
        return isset($this->queryParams[$key]) ? $this->queryParams[$key] : $default;
    }

    public function input($key, $default = null) {
        return isset($this->body[$key]) ? $this->body[$key] : $default;
    }

    public function all() {
        return array_merge($this->queryParams, $this->body);
    }

    public function only(array $keys) {
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $this->input($key, $this->get($key));
        }
        return $data;
    }

    public function validate(array $rules) {
        $data = $this->all();
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $ruleList = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = isset($data[$field]) ? $data[$field] : null;

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && ($value === null || $value === '')) {
                    $errors[$field][] = "O campo {$field} e obrigatorio";
                }
                if (strpos($rule, 'min:') === 0 && $value !== null) {
                    $min = (int) substr($rule, 4);
                    if (is_string($value) && strlen($value) < $min) {
                        $errors[$field][] = "O campo {$field} deve ter pelo menos {$min} caracteres";
                    }
                }
                if (strpos($rule, 'max:') === 0 && $value !== null) {
                    $max = (int) substr($rule, 4);
                    if (is_string($value) && strlen($value) > $max) {
                        $errors[$field][] = "O campo {$field} deve ter no maximo {$max} caracteres";
                    }
                }
                if ($rule === 'email' && $value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "O campo {$field} deve ser um email valido";
                }
                if ($rule === 'numeric' && $value !== null && !is_numeric($value)) {
                    $errors[$field][] = "O campo {$field} deve ser numerico";
                }
                if (strpos($rule, 'after_or_equal:') === 0 && $value !== null) {
                    $date = substr($rule, 14);
                    if ($value < $date) {
                        $errors[$field][] = "O campo {$field} deve ser uma data posterior ou igual a {$date}";
                    }
                }
                if (strpos($rule, 'size:') === 0 && $value !== null) {
                    $size = (int) substr($rule, 5);
                    if (strlen($value) !== $size) {
                        $errors[$field][] = "O campo {$field} deve ter exatamente {$size} caracteres";
                    }
                }
            }
        }

        if (!empty($errors)) {
            jsonResponse(['success' => false, 'errors' => $errors], 422);
        }

        return $data;
    }

    public function file($key) {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK
            ? $this->files[$key] : null;
    }

    public function ip() {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }

    public function userAgent() {
        return isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    }
}
