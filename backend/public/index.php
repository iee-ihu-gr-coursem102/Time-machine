<?php
require __DIR__ . '/../src/core/Request.php';
require __DIR__ . '/../src/core/Response.php';
require __DIR__ . '/../src/core/Router.php';


$router = new Router();
$router->add('GET', '/api/ping', function (Request $request) {
    return Response::json(['ok' => true]);
});

$router->add('GET', '/api/time', function (Request $request) {
    return Response::json(['time' => date('H:i:s')]);
});

$router->add('GET', '/api/games/{code}', function (Request $request) {
    return Response::json(['code' => $request->param('code')]);
});

$request = Request::fromBrowser();
$response = $router->dispatch($request);
$response->send();
