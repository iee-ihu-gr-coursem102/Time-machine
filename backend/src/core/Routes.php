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
        // ΔΟΚΙΜΑΣΤΙΚΟ (μάθημα 6): θα φύγει στο μάθημα 7
        $users = $services->userController();
        $router->add('GET', '/api/test/users/{id}', [$users, 'show']);

        // ---------------- Παιχνίδι ----------------
        $games = $services->gameController();
        $router->add('GET', '/api/games/{code}/check', [$games, 'checkCode']);
    }
}
