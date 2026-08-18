<?php
/**
 * Islamic Online Learning Platform — Phase 4 Automated Test Suite
 */
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));

require_once PROJECT_ROOT . '/server/src/Core/Autoloader.php';
\App\Core\Autoloader::register(PROJECT_ROOT . '/server');

use App\Config\Database;
use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Validator;
use App\Exceptions\AppException;
use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Helpers\Env;

Env::load(PROJECT_ROOT . '/server/.env');

echo "============================================================\n";
echo "ISLAMIC ONLINE LEARNING PLATFORM - PHASE 4 TEST SUITE\n";
echo "============================================================\n\n";

$passed = 0;
$failed = 0;

function runTest(string $title, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        echo "✅ PASS: {$title}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "❌ FAIL: {$title}\n";
        echo "   Error: {$e->getMessage()}\n";
        echo "   File:  {$e->getFile()}:{$e->getLine()}\n";
        $failed++;
    }
}

// --------------------------------------------------------------------
// 1. ROUTER TESTS
// --------------------------------------------------------------------
echo "\n--- 1. Router & Route Matching Tests ---\n";

runTest("Router matches basic GET route and extracts parameters", function () {
    $router = new Router();
    $matched = false;
    $capturedId = null;

    $router->get('/api/v1/courses/{id}', function (Request $req, array $params) use (&$matched, &$capturedId) {
        $matched = true;
        $capturedId = $params['id'];
    });

    $request = new Request('GET', '/api/v1/courses/42');
    $router->dispatch($request);

    if (!$matched || $capturedId !== '42') {
        throw new \Exception("Route matching or param extraction failed. Matched: {$matched}, ID: {$capturedId}");
    }
});

runTest("Router handles route groups and prefixes correctly", function () {
    $router = new Router();
    $called = false;

    $router->group('/api/v1', function (Router $group) use (&$called) {
        $group->post('/users', function () use (&$called) {
            $called = true;
        });
    });

    $request = new Request('POST', '/api/v1/users');
    $router->dispatch($request);

    if (!$called) {
        throw new \Exception("Grouped route was not dispatched");
    }
});

runTest("Router throws NotFoundException (404) for non-existent route", function () {
    $router = new Router();
    $router->get('/valid', fn() => null);

    try {
        $router->dispatch(new Request('GET', '/non-existent'));
        throw new \Exception("Expected NotFoundException was not thrown");
    } catch (NotFoundException) {
        // Expected
    }
});

runTest("Router throws MethodNotAllowedException (405) with allowed methods for wrong HTTP verb", function () {
    $router = new Router();
    $router->get('/resource', fn() => null);
    $router->post('/resource', fn() => null);

    try {
        $router->dispatch(new Request('DELETE', '/resource'));
        throw new \Exception("Expected MethodNotAllowedException was not thrown");
    } catch (MethodNotAllowedException $e) {
        $allowed = $e->getAllowedMethods();
        if (!in_array('GET', $allowed, true) || !in_array('POST', $allowed, true)) {
            throw new \Exception("Allowed methods missing GET or POST");
        }
    }
});

// --------------------------------------------------------------------
// 2. REQUEST & PARSING TESTS
// --------------------------------------------------------------------
echo "\n--- 2. Request Parsing Tests ---\n";

runTest("Request parses query parameters and headers correctly", function () {
    $req = new Request(
        'GET',
        '/api/v1/search?q=islamic&page=2',
        ['q' => 'islamic', 'page' => '2'],
        [],
        ['Authorization' => 'Bearer sample-token-123', 'Content-Type' => 'application/json']
    );

    if ($req->query('q') !== 'islamic') {
        throw new \Exception("Query parameter 'q' not extracted");
    }
    if ($req->getBearerToken() !== 'sample-token-123') {
        throw new \Exception("Bearer token extraction failed");
    }
    if ($req->getHeader('content-type') !== 'application/json') {
        throw new \Exception("Header normalization failed");
    }
});

runTest("Request parses and accesses JSON body", function () {
    $body = ['title' => 'Aqeedah Basics', 'level' => 'BEGINNER'];
    $req = new Request('POST', '/api/v1/courses', [], $body, ['Content-Type' => 'application/json']);

    if ($req->input('title') !== 'Aqeedah Basics' || $req->input('level') !== 'BEGINNER') {
        throw new \Exception("Request body input access failed");
    }
});

// --------------------------------------------------------------------
// 3. VALIDATOR TESTS
// --------------------------------------------------------------------
echo "\n--- 3. Validation System Tests ---\n";

runTest("Validator passes on valid payload", function () {
    $data = [
        'name' => 'Ahmad Bilal',
        'email' => 'ahmad@example.com',
        'role' => 'TEACHER',
        'age' => 30
    ];

    $validated = Validator::validate($data, [
        'name' => 'required|string|min:3|max:50',
        'email' => 'required|email',
        'role' => 'required|in:SUPER_ADMIN,ADMIN,TEACHER,STUDENT',
        'age' => 'required|integer|min:18'
    ]);

    if ($validated['name'] !== 'Ahmad Bilal') {
        throw new \Exception("Validated data does not match input");
    }
});

runTest("Validator fails and returns structured error bag for invalid data", function () {
    $data = [
        'email' => 'not-an-email',
        'role' => 'INVALID_ROLE',
        'age' => 12
    ];

    try {
        Validator::validate($data, [
            'name' => 'required|string',
            'email' => 'required|email',
            'role' => 'required|in:SUPER_ADMIN,ADMIN,TEACHER,STUDENT',
            'age' => 'required|integer|min:18'
        ]);
        throw new \Exception("Expected ValidationException was not thrown");
    } catch (ValidationException $e) {
        $errors = $e->getErrors();
        if (!isset($errors['name']) || !isset($errors['email']) || !isset($errors['role']) || !isset($errors['age'])) {
            throw new \Exception("Missing expected error keys: " . json_encode($errors));
        }
    }
});

// --------------------------------------------------------------------
// 4. DATABASE & REPOSITORY TESTS
// --------------------------------------------------------------------
echo "\n--- 4. Database & Repository Layer Tests ---\n";

runTest("Database connects and runs queries via PDO prepared statements", function () {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, name FROM roles WHERE name = :name");
    $stmt->execute([':name' => 'SUPER_ADMIN']);
    $role = $stmt->fetch();

    if (!$role || $role['name'] !== 'SUPER_ADMIN') {
        throw new \Exception("Database prepared statement query failed");
    }
});

runTest("Repository pattern performs queries, counts, and pagination metadata", function () {
    $repo = new class extends \App\Core\Repository {
        protected string $table = 'subjects';
    };

    $all = $repo->findAll();
    if (count($all) < 8) {
        throw new \Exception("Expected at least 8 subjects, found " . count($all));
    }

    $quran = $repo->findOneWhere(['slug' => 'quran']);
    if (!$quran || $quran['name'] !== "Qur'an") {
        throw new \Exception("findOneWhere failed on subjects");
    }

    $paginated = $repo->paginate(1, 4);
    if (count($paginated['data']) !== 4 || $paginated['meta']['total'] < 8 || $paginated['meta']['totalPages'] < 2) {
        throw new \Exception("Pagination metadata calculation failed");
    }
});

// --------------------------------------------------------------------
// 5. LIVE HTTP ENDPOINT TESTS
// --------------------------------------------------------------------
echo "\n--- 5. Live HTTP API Endpoint Tests ---\n";

runTest("GET http://localhost:8000/api/v1/health returns 200 OK with healthy database", function () {
    $response = @file_get_contents('http://localhost:8000/api/v1/health');
    if ($response === false) {
        throw new \Exception("Failed to connect to API server at http://localhost:8000/api/v1/health");
    }
    $json = json_decode($response, true);
    if (!isset($json['success']) || $json['success'] !== true) {
        throw new \Exception("Health endpoint returned failure: " . $response);
    }
    if ($json['data']['database']['connected'] !== true) {
        throw new \Exception("Health endpoint reports database disconnected");
    }
});

runTest("GET http://localhost:8000/api/v1/test returns 200 OK", function () {
    $response = @file_get_contents('http://localhost:8000/api/v1/test');
    if ($response === false) {
        throw new \Exception("Failed to connect to test endpoint");
    }
    $json = json_decode($response, true);
    if (!isset($json['success']) || $json['success'] !== true) {
        throw new \Exception("Test endpoint returned failure");
    }
});

runTest("POST http://localhost:8000/api/v1/test validates payload and returns 201 Created", function () {
    $payload = json_encode([
        'name' => 'Zayd Harith',
        'email' => 'zayd@example.com',
        'role' => 'STUDENT'
    ]);

    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $payload,
            'ignore_errors' => true
        ]
    ];

    $context = stream_context_create($opts);
    $response = file_get_contents('http://localhost:8000/api/v1/test', false, $context);
    $json = json_decode($response, true);

    if (!isset($json['success']) || $json['success'] !== true || $json['statusCode'] !== 201) {
        throw new \Exception("POST test endpoint failed: " . $response);
    }
});

runTest("GET http://localhost:8000/api/v1/nonexistent returns 404 Not Found JSON envelope", function () {
    $opts = ['http' => ['ignore_errors' => true]];
    $context = stream_context_create($opts);
    $response = file_get_contents('http://localhost:8000/api/v1/nonexistent', false, $context);
    $json = json_decode($response, true);

    if (!isset($json['statusCode']) || $json['statusCode'] !== 404 || $json['success'] !== false) {
        throw new \Exception("404 handling failed: " . $response);
    }
});

runTest("PUT http://localhost:8000/api/v1/health returns 405 Method Not Allowed JSON envelope", function () {
    $opts = [
        'http' => [
            'method' => 'PUT',
            'ignore_errors' => true
        ]
    ];
    $context = stream_context_create($opts);
    $response = file_get_contents('http://localhost:8000/api/v1/health', false, $context);
    $json = json_decode($response, true);

    if (!isset($json['statusCode']) || $json['statusCode'] !== 405 || $json['success'] !== false) {
        throw new \Exception("405 Method Not Allowed handling failed: " . $response);
    }
});

echo "\n============================================================\n";
echo "TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
