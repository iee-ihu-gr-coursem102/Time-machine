<?php

/*
 * ProfileController.php
 *
 * Τα endpoints της σελίδας του προφίλ: αλλαγή ονόματος και χρώματος, και αλλαγή κωδικού.
 * Ο χρήστης αλλάζει ΜΟΝΟ τον δικό του λογαριασμό (τον βρίσκουμε από το session, όχι από τη διεύθυνση).
 */

class ProfileController extends Controller
{
    private Database $db;
    private UserRepository $users;

    public function __construct(Auth $auth, Database $db, UserRepository $users)
    {
        parent::__construct($auth);
        $this->db = $db;
        $this->users = $users;
    }

    /**
     * PUT /api/me/profile
     * Νέο όνομα και χρώμα. Επιστρέφει τον χρήστη με τα νέα στοιχεία.
     */
    public function update(Request $request): Response
    {
        $user = $this->user();
        $form = new Validator($request->body(), $this->db);
        $form->required('name', 'όνομα');
        $form->length('name', 'όνομα', 2, 40);
        $form->required('color', 'χρώμα');
        $form->pattern('color', 'χρώμα', '/^#[0-9a-fA-F]{6}$/');
        $form->stopIfErrors();
        $updated = $this->users->updateProfile($user, trim($request->input('name')), $request->input('color'));
        return Response::json(['user' => $updated->publicData()]);
    }

    /**
     * PUT /api/me/password
     * Αλλαγή κωδικού. Ζητάμε και τον τωρινό κωδικό, ώστε να μην μπορεί να τον αλλάξει
     * κάποιος που βρήκε τον υπολογιστή ανοιχτό.
     */
    public function changePassword(Request $request): Response
    {
        $user = $this->user();
        $form = new Validator($request->body(), $this->db);
        $form->required('current_password', 'τωρινός κωδικός');
        $form->required('password', 'νέος κωδικός');
        $form->length('password', 'νέος κωδικός', 8, 255);
        $form->same('password', 'password_confirmation', 'νέου κωδικού');
        $form->stopIfErrors();
        $this->checkCurrentPassword($user, (string) $request->input('current_password'));
        $this->users->updatePassword($user, (string) $request->input('password'));
        return Response::json(['ok' => true]);
    }

    /**
     * Αν ο τωρινός κωδικός είναι λάθος, σταματάμε με 422 και λάθος στο πεδίο current_password.
     */
    private function checkCurrentPassword(User $user, string $password): void
    {
        if (!$user->checkPassword($password)) {
            $message = 'Ο τωρινός κωδικός δεν είναι σωστός.';
            throw new ApiError(422, $message, ['current_password' => [$message]]);
        }
    }
}
