<?php

/*
 * Csrf.php
 *
 * Προστασία από CSRF: ένα άλλο site δεν πρέπει να μπορεί να στείλει αιτήματα στο όνομα
 * του χρήστη μας (ο browser στέλνει μόνος του το cookie του session).
 *
 * Πώς δουλεύει:
 *   1. φτιάχνουμε ένα τυχαίο «token» και το κρατάμε στο session
 *   2. το στέλνουμε και σαν cookie XSRF-TOKEN, που το διαβάζει το React
 *   3. σε κάθε POST/PUT/DELETE το React το ξαναστέλνει στο header X-XSRF-TOKEN
 *   4. εμείς ελέγχουμε ότι είναι ίδιο με αυτό του session
 * Ένα άλλο site δεν μπορεί να διαβάσει τα cookies μας, άρα δεν ξέρει το token.
 */

class Csrf
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    /**
     * Φτιάχνει το token (αν δεν υπάρχει ήδη) και το στέλνει σαν cookie.
     */
    public function prepareToken(Request $request): void
    {
        if (empty($this->session->get('csrf_token'))) {
            // random_bytes: τυχαία bytes, αρκετά ασφαλή για κωδικούς
            $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        }
        if (PHP_SAPI !== 'cli') {
            $options = ['path' => '/', 'samesite' => 'Lax', 'secure' => $request->isHttps()];
            setcookie('XSRF-TOKEN', $this->session->get('csrf_token'), $options);
        }
    }

    /**
     * Ελέγχει το token σε κάθε αίτημα που αλλάζει κάτι. Αν λείπει ή είναι λάθος: σφάλμα 419.
     */
    public function check(Request $request): void
    {
        if (!$request->changesData()) {
            return;      // GET: δεν αλλάζει τίποτα, δεν χρειάζεται έλεγχος
        }
        $sent = $request->header('X-XSRF-TOKEN');
        if ($sent === '' || !hash_equals($this->session->get('csrf_token'), $sent)) {
            throw new ApiError(419, 'Η σελίδα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
        }
    }
}
