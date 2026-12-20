<?php
require __DIR__ . '/../src/start.php';

$config = new Config(__DIR__ . '/../.env');
$db = new Database($config);
$router = new Router();
$users = new UserRepository($db);

// ΠΡΟΣΩΡΙΝΟ: θα φύγει στο 6-4
$router->add('GET', '/api/test/users/{id}', function (Request $request) use ($users) {
    $user = $users->findById((int) $request->param('id'));
    if ($user === null) {
        throw new ApiError(404, 'Ο χρήστης δεν βρέθηκε.');
    }
    return Response::json($user->publicData());
});

$router->add('GET', '/api/ping', function (Request $request) {
    return Response::json(['ok' => true]);
});

$router->add('GET', '/api/time', function (Request $request) {
    return Response::json(['time' => date('H:i:s')]);
});

$router->add('GET', '/api/games/{code}', function (Request $request) {
    return Response::json(['code' => $request->param('code')]);
});

$router->add('GET', '/api/games/{code}/check', function (Request $request) {
    $code = $request->param('code');

    if (strlen($code) !== 6) {
        throw new ApiError(422, 'Ο κωδικός πρέπει να έχει 6 χαρακτήρες.');
    }
    return Response::json(['code' => $code, 'valid' => true]);
});

$app = new App($router);
$response = $app->handle(Request::fromBrowser());
$response->send();
