<?php

/*
 * Routes.php
 *
 * ΟΛΕΣ οι διευθύνσεις του API, σε ένα μέρος, χωρισμένες ανά περιοχή.
 * Κάθε μέλος της ομάδας προσθέτει γραμμές ΜΟΝΟ στη δική του ενότητα.
 * Κάθε νέα διεύθυνση γράφεται πρώτα και στο docs/api.md.
 */

class Routes
{
    public static function register(Router $router, Services $services): void
    {
        // ---------------- Γενικά ----------------
        $health = $services->healthController();
        $router->add('GET', '/api/ping', [$health, 'ping']);

        // ---------------- Λογαριασμοί ----------------
        $auth = $services->authController();
        $router->add('GET', '/api/csrf-cookie', [$auth, 'csrfCookie']);
        $router->add('POST', '/api/auth/register', [$auth, 'register']);
        $router->add('POST', '/api/auth/login', [$auth, 'login']);
        $router->add('GET', '/api/auth/me', [$auth, 'me']);
        $router->add('POST', '/api/auth/logout', [$auth, 'logout']);

        // ---------------- Παιχνίδι ----------------
        $games = $services->gameController();
        $router->add('GET', '/api/games/{code}/check', [$games, 'checkCode']);

        // ---------------- Κατηγορίες ----------------
        $categories = $services->categoryController();
        $router->add('GET', '/api/categories', [$categories, 'list']);
    }
}