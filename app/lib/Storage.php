<?php

class Storage
{
    private static string $dataPath;

    public static function configure(?string $path = null): void
    {
        $base = $path ?: (__DIR__ . '/../data');
        if (!is_dir($base)) {
            mkdir($base, 0775, true);
        }
        self::$dataPath = realpath($base) ?: $base;
    }

    private static function resolve(string $filename): string
    {
        if (!isset(self::$dataPath)) {
            self::configure(__DIR__ . '/../data');
        }
        $normalized = ltrim($filename, '/');
        return rtrim(self::$dataPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $normalized;
    }

    public static function read(string $filename, $default = [])
    {
        $path = self::resolve($filename);
        if (!file_exists($path)) {
            return $default;
        }
        $contents = file_get_contents($path);
        if ($contents === false || $contents === '') {
            return $default;
        }
        $decoded = json_decode($contents, true);
        return $decoded === null ? $default : $decoded;
    }

    public static function write(string $filename, $data): void
    {
        self::update($filename, fn () => $data);
    }

    public static function update(string $filename, callable $callback, $default = [])
    {
        $path = self::resolve($filename);
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $handle = fopen($path, 'c+');
        if ($handle === false) {
            throw new RuntimeException("Unable to open storage file: {$path}");
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException("Unable to lock storage file: {$path}");
            }
            $contents = stream_get_contents($handle);
            if ($contents === false) {
                $contents = '';
            }
            $data = $contents !== '' ? json_decode($contents, true) : $default;
            if ($data === null) {
                $data = $default;
            }
            $result = $callback($data ?? $default);
            if ($result === null) {
                $result = $default;
            }
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($result, JSON_PRETTY_PRINT));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
        return $result;
    }
}

Storage::configure(getenv('APP_DATA_PATH') ?: (__DIR__ . '/../data'));
