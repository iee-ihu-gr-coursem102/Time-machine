<?php

/*
 * Router.php
 *
 * Ο «κατάλογος» του API: για κάθε μέθοδο και διαδρομή, ποια συνάρτηση απαντάει.
 *   $router->add('GET', '/api/ping', function (Request $request) { ... });
 * Για κάθε αίτημα, η dispatch() βρίσκει ποια ταιριάζει και την καλεί.
 */

class Router
{
    // κάθε στοιχείο: ['method' => 'GET', 'path' => '/api/ping', 'handler' => συνάρτηση]
    private array $routes = [];

    /**
     * Προσθέτει μια διεύθυνση στον κατάλογο.
     */
    public function add(string $method, string $path, callable $handler): void
    {
        $this->routes[] = ['method' => $method, 'path' => $path, 'handler' => $handler];
    }

    /**
     * Βρίσκει ποια διεύθυνση ταιριάζει στο αίτημα και καλεί τη συνάρτησή της.
     * Αν δεν ταιριάζει καμία: 404.
     */
    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            // Η μέθοδος πρέπει να είναι ίδια (GET με GET, POST με POST).
            // Αν δεν είναι, το continue πηγαίνει κατευθείαν στην επόμενη διεύθυνση.
            if ($route['method'] !== $request->method()) {
                continue;
            }

            // Μετατρέπουμε τη διεύθυνση σε «πρότυπο» (regular expression):
            //   '/api/games/{code}'  γίνεται  '#^/api/games/(?P<code>[^/]+)$#'
            // Δηλαδή: στη θέση του {code} δέξου οτιδήποτε μέχρι την επόμενη '/'
            // και κράτα το με το όνομα 'code'.
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $route['path']) . '$#';

            // Ταιριάζει η διαδρομή του αιτήματος στο πρότυπο;
            // Αν ναι, το preg_match επιστρέφει 1 και γεμίζει το $matches.
            if (preg_match($pattern, $request->path(), $matches) === 1) {
                // Το $matches έχει και αριθμημένα κλειδιά (0, 1...) και ονόματα ('code').
                // Κρατάμε μόνο τα ονόματα: ['code' => 'ABC123']
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                $request->setParams($params);
                return $route['handler']($request);
            }
        }

        // Αν φτάσαμε εδώ, καμία διεύθυνση δεν ταίριαξε
        return Response::json(['message' => 'Δεν βρέθηκε.'], 404);
    }
}
