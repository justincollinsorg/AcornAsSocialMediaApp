<?php

class Collections
{
    public static function list(string $file): array
    {
        $items = Storage::read($file, []);
        return is_array($items) ? $items : [];
    }

    public static function append(string $file, array $item): array
    {
        $item['id'] = $item['id'] ?? bin2hex(random_bytes(8));
        Storage::update($file, function ($items) use ($item) {
            $items = is_array($items) ? $items : [];
            $items[] = $item;
            return $items;
        });
        return $item;
    }

    public static function update(string $file, callable $callback): array
    {
        return Storage::update($file, function ($items) use ($callback) {
            $items = is_array($items) ? $items : [];
            $items = $callback($items);
            return $items;
        }, []);
    }
}
