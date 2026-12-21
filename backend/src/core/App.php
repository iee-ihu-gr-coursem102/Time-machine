<?php

/*
 * App.php
 *
 * Η «καρδιά» του backend. Για κάθε αίτημα:
 *   1. ξεκινάει το session
 *   2. ετοιμάζει και ελέγχει το CSRF token (προστασία από άλλα sites)
 *   3. δίνει το αίτημα στον Router
 *   4. εγγυάται ότι η απάντηση είναι ΠΑΝΤΑ JSON, ακόμα κι αν κάτι πάει στραβά
 */

class App
{
    private Router $router;
    private Session $session;
    private Csrf $csrf;

    public function __construct(Router $router, Session $session, Csrf $csrf)
    {
        $this->router = $router;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function handle(Request $request): Response
    {
        try {
            $this->session->start($request->isHttps());
            $this->csrf->prepareToken($request);
            $this->csrf->check($request);
            return $this->router->dispatch($request);
        } catch (ApiError $error) {
            // Ένα «δικό μας» σφάλμα (401, 404, 422...): το στέλνουμε όπως είναι
            return $error->toResponse();
        } catch (Throwable $error) {
            // Οτιδήποτε άλλο είναι bug. Γράφουμε τις λεπτομέρειες στο log...
            error_log((string) $error);
            // ...και στον χρήστη στέλνουμε μόνο ένα γενικό μήνυμα
            return Response::json(['message' => 'Κάτι πήγε στραβά στον server.'], 500);
        }
    }
}