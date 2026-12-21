<?php

/*
 * Controller.php
 *
 * Η «μητέρα» κλάση όλων των controllers. Είναι abstract: δεν φτιάχνουμε ποτέ
 * new Controller(), μόνο κλάσεις που την κληρονομούν (extends Controller).
 * Εδώ μπαίνει ό,τι χρειάζονται ΟΛΟΙ οι controllers.
 */

abstract class Controller
{
    // protected: το βλέπουν και οι κλάσεις που κληρονομούν αυτήν
    protected Auth $auth;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Ο συνδεδεμένος χρήστης. Αν δεν είναι κανείς: σφάλμα 401.
     */
    protected function user(): User
    {
        return $this->auth->requireUser();
    }

    /**
     * Απάντηση JSON (συντομογραφία, για να μη γράφουμε παντού Response::json).
     */
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    /**
     * Αν δεν βρέθηκε αυτό που ζητήθηκε (null), σταματάμε με 404.
     */
    protected function notFoundIfNull(mixed $thing, string $message): void
    {
        if ($thing === null) {
            throw new ApiError(404, $message);
        }
    }
}
