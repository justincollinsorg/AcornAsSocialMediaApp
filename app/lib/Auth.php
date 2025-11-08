<?php

class Auth
{
    private const USERS_FILE = 'users.json';

    public static function register(string $username, string $password, string $name): array
    {
        self::ensureSession();
        $username = trim(strtolower($username));
        if ($username === '' || $password === '' || trim($name) === '') {
            throw new InvalidArgumentException('Username, password, and display name are required.');
        }
        return Storage::update(self::USERS_FILE, function ($users) use ($username, $password, $name) {
            $users = is_array($users) ? $users : [];
            foreach ($users as $user) {
                if ($user['username'] === $username) {
                    throw new RuntimeException('Username already exists.');
                }
            }
            $id = bin2hex(random_bytes(8));
            $record = [
                'id' => $id,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'name' => trim($name),
                'bio' => 'Tell the community who you are!',
                'avatarColor' => self::generateAvatarColor($username),
                'friends' => [],
                'created_at' => time(),
            ];
            $users[] = $record;
            $_SESSION['user_id'] = $id;
            return $users;
        });
    }

    public static function login(string $username, string $password): array
    {
        self::ensureSession();
        $username = trim(strtolower($username));
        $users = Storage::read(self::USERS_FILE, []);
        foreach ($users as $user) {
            if ($user['username'] === $username && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                return $user;
            }
        }
        throw new RuntimeException('Invalid credentials.');
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $users = Storage::read(self::USERS_FILE, []);
        foreach ($users as $user) {
            if ($user['id'] === $_SESSION['user_id']) {
                return $user;
            }
        }
        return null;
    }

    public static function updateProfile(array $changes): array
    {
        $user = self::user();
        if (!$user) {
            throw new RuntimeException('Not authenticated.');
        }
        $allowed = ['name', 'bio', 'avatarColor'];
        return Storage::update(self::USERS_FILE, function ($users) use ($user, $changes, $allowed) {
            foreach ($users as &$record) {
                if ($record['id'] === $user['id']) {
                    foreach ($allowed as $field) {
                        if (isset($changes[$field])) {
                            $record[$field] = trim($changes[$field]);
                        }
                    }
                    return $users;
                }
            }
            throw new RuntimeException('User record missing.');
        });
    }

    public static function summary(): array
    {
        $users = Storage::read(self::USERS_FILE, []);
        $total = count($users);
        $weekAgo = time() - 604800;
        $recent = array_values(array_filter($users, fn ($u) => ($u['created_at'] ?? 0) >= $weekAgo));
        return [
            'total' => $total,
            'recent' => count($recent),
        ];
    }

    public static function list(): array
    {
        $users = Storage::read(self::USERS_FILE, []);
        return array_map(function ($user) {
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'name' => $user['name'],
                'bio' => $user['bio'],
                'avatarColor' => $user['avatarColor'] ?? '#555',
            ];
        }, $users);
    }

    private static function generateAvatarColor(string $seed): string
    {
        $hash = substr(md5($seed), 0, 6);
        return '#' . $hash;
    }

    private static function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
