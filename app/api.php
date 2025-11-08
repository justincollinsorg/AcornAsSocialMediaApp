<?php
require __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? null;

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($action === null) {
    json_response(['error' => 'Missing action'], 400);
}

try {
    switch ($action) {
        case 'register':
            if ($method !== 'POST') {
                throw new RuntimeException('Invalid method.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Auth::register($payload['username'] ?? '', $payload['password'] ?? '', $payload['name'] ?? '');
            json_response(['user' => Auth::user()]);
            break;
        case 'login':
            if ($method !== 'POST') {
                throw new RuntimeException('Invalid method.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $user = Auth::login($payload['username'] ?? '', $payload['password'] ?? '');
            json_response(['user' => $user]);
            break;
        case 'logout':
            Auth::logout();
            json_response(['status' => 'ok']);
            break;
        case 'session':
            json_response(['user' => Auth::user()]);
            break;
        case 'list-users':
            json_response(['users' => Auth::list()]);
            break;
        case 'create-post':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $post = Post::create($user['id'], $payload['content'] ?? '');
            json_response(['post' => $post]);
            break;
        case 'list-posts':
            $posts = Post::all();
            $users = Auth::list();
            $usersById = [];
            foreach ($users as $user) {
                $usersById[$user['id']] = $user;
            }
            json_response(['posts' => $posts, 'users' => $usersById]);
            break;
        case 'like-post':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Post::like($payload['postId'] ?? '', $user['id']);
            json_response(['status' => 'ok']);
            break;
        case 'comment-post':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Post::comment($payload['postId'] ?? '', $user['id'], $payload['body'] ?? '');
            json_response(['status' => 'ok']);
            break;
        case 'analytics':
            json_response([
                'posts' => Post::analytics(),
                'users' => Auth::summary(),
            ]);
            break;
        case 'list-tasks':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $tasks = Collections::list('tasks.json');
            $filtered = array_values(array_filter($tasks, fn ($task) => ($task['user_id'] ?? null) === $user['id']));
            json_response(['tasks' => $filtered]);
            break;
        case 'create-task':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $title = trim($payload['title'] ?? '');
            if ($title === '') {
                throw new RuntimeException('Task title required.');
            }
            $task = [
                'user_id' => $user['id'],
                'title' => $title,
                'status' => 'pending',
                'created_at' => time(),
            ];
            Collections::append('tasks.json', $task);
            json_response(['task' => $task]);
            break;
        case 'toggle-task':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $taskId = $payload['taskId'] ?? '';
            Collections::update('tasks.json', function ($tasks) use ($taskId, $user) {
                foreach ($tasks as &$task) {
                    if ($task['id'] === $taskId && $task['user_id'] === $user['id']) {
                        $task['status'] = $task['status'] === 'completed' ? 'pending' : 'completed';
                        break;
                    }
                }
                return $tasks;
            });
            json_response(['status' => 'ok']);
            break;
        case 'list-events':
            json_response(['events' => Collections::list('events.json')]);
            break;
        case 'create-event':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $title = trim($payload['title'] ?? '');
            $date = trim($payload['date'] ?? '');
            if ($title === '' || $date === '') {
                throw new RuntimeException('Title and date required.');
            }
            $event = [
                'title' => $title,
                'date' => $date,
                'location' => trim($payload['location'] ?? 'Online'),
                'host_id' => $user['id'],
                'attendees' => [$user['id']],
            ];
            Collections::append('events.json', $event);
            json_response(['event' => $event]);
            break;
        case 'rsvp-event':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $eventId = $payload['eventId'] ?? '';
            Collections::update('events.json', function ($events) use ($eventId, $user) {
                foreach ($events as &$event) {
                    if ($event['id'] === $eventId && !in_array($user['id'], $event['attendees'] ?? [], true)) {
                        $event['attendees'][] = $user['id'];
                        break;
                    }
                }
                return $events;
            });
            json_response(['status' => 'ok']);
            break;
        case 'list-marketplace':
            json_response(['items' => Collections::list('marketplace.json')]);
            break;
        case 'create-listing':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $title = trim($payload['title'] ?? '');
            if ($title === '') {
                throw new RuntimeException('Listing title required.');
            }
            $item = [
                'title' => $title,
                'price' => (float) ($payload['price'] ?? 0),
                'description' => trim($payload['description'] ?? ''),
                'seller_id' => $user['id'],
                'status' => 'available',
                'created_at' => time(),
            ];
            Collections::append('marketplace.json', $item);
            json_response(['item' => $item]);
            break;
        case 'purchase-listing':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $itemId = $payload['itemId'] ?? '';
            Collections::update('marketplace.json', function ($items) use ($itemId, $user) {
                foreach ($items as &$item) {
                    if ($item['id'] === $itemId && $item['status'] === 'available') {
                        $item['status'] = 'sold';
                        $item['buyer_id'] = $user['id'];
                        break;
                    }
                }
                return $items;
            });
            json_response(['status' => 'ok']);
            break;
        case 'update-profile':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Auth::updateProfile($payload);
            json_response(['status' => 'ok']);
            break;
        case 'signal-offer':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Signal::saveOffer($payload['room'] ?? '', $user['id'], $payload['offer'] ?? [], $payload['mode'] ?? 'chat');
            json_response(['status' => 'ok']);
            break;
        case 'signal-read-offer':
            $offer = Signal::readOffer($_GET['room'] ?? '');
            json_response(['offer' => $offer]);
            break;
        case 'signal-answer':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Signal::saveAnswer($payload['room'] ?? '', $user['id'], $payload['answer'] ?? []);
            json_response(['status' => 'ok']);
            break;
        case 'signal-read-answer':
            $answer = Signal::readAnswer($_GET['room'] ?? '');
            json_response(['answer' => $answer]);
            break;
        case 'signal-add-candidate':
            $user = Auth::user();
            if (!$user) {
                throw new RuntimeException('Authentication required.');
            }
            $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            Signal::addCandidate($payload['room'] ?? '', $payload['role'] ?? 'offerer', $payload['candidate'] ?? []);
            json_response(['status' => 'ok']);
            break;
        case 'signal-get-candidates':
            $candidates = Signal::getCandidates($_GET['room'] ?? '', $_GET['role'] ?? 'offerer');
            json_response(['candidates' => $candidates]);
            break;
        case 'signal-clear':
            Signal::clearRoom($_POST['room'] ?? '');
            json_response(['status' => 'ok']);
            break;
        default:
            json_response(['error' => 'Unknown action'], 404);
    }
} catch (Throwable $exception) {
    json_response(['error' => $exception->getMessage()], 400);
}
