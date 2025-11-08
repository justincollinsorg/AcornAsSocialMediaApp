<?php

class Post
{
    private const POSTS_FILE = 'posts.json';

    public static function all(): array
    {
        $posts = Storage::read(self::POSTS_FILE, []);
        usort($posts, fn ($a, $b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
        return $posts;
    }

    public static function create(string $userId, string $content): array
    {
        $content = trim($content);
        if ($content === '') {
            throw new InvalidArgumentException('Post content cannot be empty.');
        }
        $post = [
            'id' => bin2hex(random_bytes(8)),
            'user_id' => $userId,
            'content' => $content,
            'created_at' => time(),
            'likes' => [],
            'comments' => [],
        ];
        Storage::update(self::POSTS_FILE, function ($posts) use ($post) {
            $posts = is_array($posts) ? $posts : [];
            $posts[] = $post;
            return $posts;
        });
        return $post;
    }

    public static function like(string $postId, string $userId): array
    {
        return Storage::update(self::POSTS_FILE, function ($posts) use ($postId, $userId) {
            foreach ($posts as &$post) {
                if ($post['id'] === $postId) {
                    $likes = $post['likes'] ?? [];
                    if (in_array($userId, $likes, true)) {
                        $post['likes'] = array_values(array_filter($likes, fn ($id) => $id !== $userId));
                    } else {
                        $likes[] = $userId;
                        $post['likes'] = $likes;
                    }
                    return $posts;
                }
            }
            throw new RuntimeException('Post not found.');
        });
    }

    public static function comment(string $postId, string $userId, string $body): array
    {
        $body = trim($body);
        if ($body === '') {
            throw new InvalidArgumentException('Comment cannot be empty.');
        }
        return Storage::update(self::POSTS_FILE, function ($posts) use ($postId, $userId, $body) {
            foreach ($posts as &$post) {
                if ($post['id'] === $postId) {
                    $comments = $post['comments'] ?? [];
                    $comments[] = [
                        'id' => bin2hex(random_bytes(8)),
                        'user_id' => $userId,
                        'body' => $body,
                        'created_at' => time(),
                    ];
                    $post['comments'] = $comments;
                    return $posts;
                }
            }
            throw new RuntimeException('Post not found.');
        });
    }

    public static function analytics(): array
    {
        $posts = self::all();
        $totalPosts = count($posts);
        $totalLikes = array_reduce($posts, fn ($carry, $post) => $carry + count($post['likes'] ?? []), 0);
        $totalComments = array_reduce($posts, fn ($carry, $post) => $carry + count($post['comments'] ?? []), 0);
        $weekAgo = time() - 604800;
        $recentPosts = array_values(array_filter($posts, fn ($post) => ($post['created_at'] ?? 0) >= $weekAgo));
        return [
            'totalPosts' => $totalPosts,
            'totalLikes' => $totalLikes,
            'totalComments' => $totalComments,
            'recentPosts' => count($recentPosts),
        ];
    }
}
