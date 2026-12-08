<?php
require __DIR__ . '/../src/core/Request.php';
require __DIR__ . '/../src/core/Response.php';

$request = Request::fromBrowser();

if ($request->method() === 'GET' && $request->path() === '/api/ping') {
    // όλα καλά: ο κωδικός μένει 200 (η προεπιλογή)
    $response = Response::json(['ok' => true]);
} else {
    // καμία διεύθυνση δεν ταιριάζει: 404 = δεν βρέθηκε
    $response = Response::json(['message' => 'Δεν βρέθηκε.'], 404);
}
$response->send();
