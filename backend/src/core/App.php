<?php

/*
 * App.php
 *
 * Η «καρδιά» του backend. Παίρνει ένα αίτημα, το δίνει στον Router
 * και εγγυάται ότι η απάντηση είναι ΠΑΝΤΑ JSON, ακόμα κι αν κάτι πάει στραβά.
 */

class App
{
    private Router $router;

    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    public function handle(Request $request): Response
    {
        try {
            // Η κανονική περίπτωση: ο Router βρίσκει τον handler και αυτός απαντάει
            return $this->router->dispatch($request);
        } catch (ApiError $error) {
            // Ένα «δικό μας» σφάλμα (404, 403...): το στέλνουμε όπως είναι
            return $error->toResponse();
        } catch (Throwable $error) {
            // Οτιδήποτε άλλο είναι bug. Γράφουμε τις λεπτομέρειες στο log (στο terminal)...
            error_log((string) $error);
            // ...και στον χρήστη στέλνουμε μόνο ένα γενικό μήνυμα
            return Response::json(['message' => 'Κάτι πήγε στραβά στον server.'], 500);
        }
    }
}
