<?php

/*
 * Controller.php
 *
 * Η «μητέρα» κλάση όλων των controllers. Είναι abstract: δεν φτιάχνουμε ποτέ
 * new Controller(), μόνο κλάσεις που την κληρονομούν (extends Controller).
 * Εδώ μπαίνει ό,τι χρειάζονται ΟΛΟΙ οι controllers. Στο μάθημα 7 θα προστεθεί
 * η user(): «ποιος είναι συνδεδεμένος».
 */

abstract class Controller
{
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
