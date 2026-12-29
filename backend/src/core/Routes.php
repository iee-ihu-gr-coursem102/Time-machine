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

        // ---------------- Κατηγορίες ----------------
        $category = $services->categoryController();
        $router->add('GET', '/api/categories', [$category, 'list']);

        // ---------------- Εικόνες ----------------
        $image = $services->imageController();
        $router->add('GET', '/api/photos/{photo}/image', [$image, 'photo']);
        $router->add('GET', '/api/games/{code}/rounds/{number}/image', [$image, 'round']);

        // ---------------- Παιχνίδι ----------------
        $game = $services->gameController();
        $router->add('GET', '/api/games/{code}/check', [$game, 'checkCode']);
        $router->add('POST', '/api/games', [$game, 'create']);
        $router->add('POST', '/api/games/{code}/join', [$game, 'join']);
        $router->add('GET', '/api/games/{code}/state', [$game, 'state']);
        $router->add('POST', '/api/games/{code}/start', [$game, 'start']);
        $router->add('POST', '/api/games/{code}/next', [$game, 'next']);
        $router->add('POST', '/api/games/{code}/guesses', [$game, 'guess']);
        $router->add('POST', '/api/games/{code}/leave', [$game, 'leave']);

        // ---------------- Αγαπημένα, αναφορές, προφίλ ----------------
        $favorite = $services->favoriteController();
        $router->add('GET', '/api/me/favorites', [$favorite, 'list']);
        $router->add('PUT', '/api/photos/{photo}/favorite', [$favorite, 'add']);
        $router->add('DELETE', '/api/photos/{photo}/favorite', [$favorite, 'remove']);

        $report = $services->reportController();
        $router->add('POST', '/api/photos/{photo}/reports', [$report, 'create']);

        $profile = $services->profileController();
        $router->add('PUT', '/api/me/profile', [$profile, 'update']);
        $router->add('PUT', '/api/me/password', [$profile, 'changePassword']);

        // ---------------- Πακέτα ----------------
        // Το /api/packs/mine ΠΡΙΝ από το /api/packs/{pack}, αλλιώς το «mine» θα ήταν id πακέτου
        $pack = $services->packController();
        $router->add('GET', '/api/packs/mine', [$pack, 'mine']);
        $router->add('POST', '/api/packs', [$pack, 'create']);
        $router->add('GET', '/api/packs/{pack}', [$pack, 'show']);
        $router->add('PUT', '/api/packs/{pack}', [$pack, 'update']);
        $router->add('DELETE', '/api/packs/{pack}', [$pack, 'delete']);

        $packPhoto = $services->packPhotoController();
        $router->add('GET', '/api/packs/{pack}/photos', [$packPhoto, 'list']);
        $router->add('POST', '/api/packs/{pack}/photos', [$packPhoto, 'add']);
        $router->add('DELETE', '/api/packs/{pack}/photos/{photo}', [$packPhoto, 'remove']);
        $router->add('POST', '/api/packs/{pack}/photos/{photo}/move', [$packPhoto, 'move']);

        // ---------------- Αναζήτηση στην Europeana ----------------
        $europeana = $services->europeanaController();
        $router->add('GET', '/api/europeana/search', [$europeana, 'search']);
        $router->add('GET', '/api/europeana/thumbnail', [$europeana, 'thumbnail']);
        // ---------------- Στατιστικά και ιστορικό ----------------
        $stats = $services->statsController();
        $router->add('GET', '/api/me/stats', [$stats, 'stats']);
        $router->add('GET', '/api/me/games', [$stats, 'games']);
        // ---------------- Διαχείριση χρηστών ----------------
        $adminUser = $services->adminUserController();
        $router->add('GET', '/api/admin/users', [$adminUser, 'list']);
        $router->add('PUT', '/api/admin/users/{user}/role', [$adminUser, 'setRole']);
        $router->add('PUT', '/api/admin/users/{user}/ban', [$adminUser, 'setBanned']);
    }
}
