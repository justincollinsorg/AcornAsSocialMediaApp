<?php
putenv('APP_DATA_PATH=' . __DIR__ . '/tmp_data');
require __DIR__ . '/../app/bootstrap.php';
Storage::configure(getenv('APP_DATA_PATH'));

function rrmdir($path)
{
    if (!is_dir($path)) {
        return;
    }
    $items = scandir($path);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $target = $path . DIRECTORY_SEPARATOR . $item;
        if (is_dir($target)) {
            rrmdir($target);
        } else {
            unlink($target);
        }
    }
    rmdir($path);
}

$testDataPath = __DIR__ . '/tmp_data';
if (is_dir($testDataPath)) {
    rrmdir($testDataPath);
}
mkdir($testDataPath, 0775, true);
Storage::configure($testDataPath);

function assertTrue($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertEquals($expected, $actual, string $message): void
{
    if ($expected != $actual) {
        throw new RuntimeException($message . " (expected: " . var_export($expected, true) . ", actual: " . var_export($actual, true) . ")");
    }
}

// Register Alice
$_SESSION = [];
$users = Auth::register('alice', 'secret', 'Alice Wonder');
$alice = Auth::user();
assertTrue($alice['username'] === 'alice', 'Alice should be registered and logged in.');

// Register Bob
Auth::logout();
Auth::register('bob', 'secret', 'Bob Builder');
$bob = Auth::user();
assertTrue($bob['username'] === 'bob', 'Bob should be registered and logged in.');

// Alice creates a post
Auth::logout();
Auth::login('alice', 'secret');
$post = Post::create($alice['id'], 'Hello Acorn Social!');
assertTrue(isset($post['id']), 'Post ID should exist.');

// Bob reacts to the post
Auth::logout();
Auth::login('bob', 'secret');
Post::like($post['id'], $bob['id']);
Post::comment($post['id'], $bob['id'], 'Excited to join!');

$analytics = Post::analytics();
assertEquals(1, $analytics['totalPosts'], 'There should be one post.');
assertEquals(1, $analytics['totalLikes'], 'There should be one like.');
assertEquals(1, $analytics['totalComments'], 'There should be one comment.');

// Task management
Collections::append('tasks.json', [
    'user_id' => $bob['id'],
    'title' => 'Schedule onboarding call',
    'status' => 'pending',
    'created_at' => time(),
]);
$tasks = Collections::list('tasks.json');
assertEquals(1, count($tasks), 'One task should exist.');

// Event management
$event = Collections::append('events.json', [
    'title' => 'Launch Webinar',
    'date' => date('Y-m-d'),
    'location' => 'Online',
    'host_id' => $bob['id'],
    'attendees' => [$bob['id']],
]);
Collections::update('events.json', function ($events) use ($event, $alice) {
    foreach ($events as &$item) {
        if ($item['id'] === $event['id']) {
            $item['attendees'][] = $alice['id'];
        }
    }
    return $events;
});
$events = Collections::list('events.json');
assertEquals(2, count($events[0]['attendees']), 'Event should have two attendees.');

// Marketplace listing
Collections::append('marketplace.json', [
    'title' => 'Consulting Session',
    'price' => 120,
    'description' => 'One-hour strategy consultation.',
    'seller_id' => $bob['id'],
    'status' => 'available',
    'created_at' => time(),
]);
$marketplace = Collections::list('marketplace.json');
assertEquals(1, count($marketplace), 'Marketplace should have one listing.');

// WebRTC signaling
Signal::saveOffer('room-test', $alice['id'], ['type' => 'offer'], 'chat');
$offer = Signal::readOffer('room-test');
assertEquals($alice['id'], $offer['clientId'], 'Offer should belong to Alice.');

Signal::saveAnswer('room-test', $bob['id'], ['type' => 'answer']);
$answer = Signal::readAnswer('room-test');
assertEquals($bob['id'], $answer['clientId'], 'Answer should belong to Bob.');

Signal::addCandidate('room-test', 'offerer', ['candidate' => 'candidate-data']);
$candidates = Signal::getCandidates('room-test', 'offerer');
assertEquals(1, count($candidates), 'One candidate should be stored.');

Signal::clearRoom('room-test');
assertTrue(Signal::readOffer('room-test') === null, 'Signal room should be cleared.');

echo "All tests passed." . PHP_EOL;
