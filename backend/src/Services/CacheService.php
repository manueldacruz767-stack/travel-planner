<?php
namespace App\Services;

class CacheService {
    private string $dir;
    private string $driver;

    public function __construct() {
        $this->driver = config('app.cache_driver', 'file');
        $this->dir = __DIR__ . '/../../' . config('app.cache_dir', 'storage/cache');
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0777, true);
        }
    }

    private function filePath(string $key): string {
        return $this->dir . '/' . md5($key) . '.cache';
    }

    public function get(string $key, $default = null) {
        if ($this->driver === 'file') {
            $path = $this->filePath($key);
            if (!file_exists($path)) return $default;
            $data = json_decode(file_get_contents($path), true);
            if (!$data || $data['expires'] < time()) {
                @unlink($path);
                return $default;
            }
            return $data['value'];
        }
        return $default;
    }

    public function put(string $key, $value, int $minutes = 60): void {
        if ($this->driver === 'file') {
            $data = [
                'value' => $value,
                'expires' => time() + ($minutes * 60),
                'created' => time(),
            ];
            file_put_contents($this->filePath($key), json_encode($data), LOCK_EX);
        }
    }

    public function has(string $key): bool {
        return $this->get($key, '__NULL__') !== '__NULL__';
    }

    public function forget(string $key): void {
        $path = $this->filePath($key);
        if (file_exists($path)) @unlink($path);
    }

    public function flush(): void {
        $files = glob($this->dir . '/*.cache');
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    public function remember(string $key, callable $callback, int $minutes = 60) {
        $value = $this->get($key, '__NULL__');
        if ($value !== '__NULL__') return $value;
        $value = $callback();
        $this->put($key, $value, $minutes);
        return $value;
    }
}
