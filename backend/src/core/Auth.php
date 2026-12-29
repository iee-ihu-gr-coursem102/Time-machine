<?php

/*
 * Auth.php
 *
 * Ποιος είναι συνδεδεμένος. Όταν κάποιος συνδεθεί, γράφουμε το id του στο session ('user_id')
 * και σε κάθε αίτημα το διαβάζουμε από εκεί.
 */

class Auth
{
    private Session $session;
    private UserRepository $users;

    public function __construct(Session $session, UserRepository $users)
    {
        $this->session = $session;
        $this->users = $users;
    }

    /**
     * Ο συνδεδεμένος χρήστης, ή null αν δεν είναι κανείς.
     */
    public function user(): ?User
    {
        $userId = $this->session->get('user_id');
        if (empty($userId)) {
            return null;
        }

        $user = $this->users->findById((int) $userId);
        // αν ο διαχειριστής απενεργοποίησε τον λογαριασμό, τον θεωρούμε αμέσως αποσυνδεδεμένο
        if ($user === null || $user->isBanned()) {
            return null;
        }
        return $user;
    }

    /**
     * Όπως το user(), αλλά αν δεν είναι κανείς συνδεδεμένος σταματάει με 401.
     */
    public function requireUser(): User
    {
        $user = $this->user();
        if ($user === null) {
            throw new ApiError(401, 'Πρέπει να συνδεθείς πρώτα.');
        }
        return $user;
    }

    /**
     * Συνδέει τον χρήστη (μετά από σωστό κωδικό ή εγγραφή).
     */
    public function logIn(User $user): void
    {
        $this->session->changeId();
        $this->session->set('user_id', $user->id());
    }

    public function logOut(): void
    {
        $this->session->destroy();
    }
}
