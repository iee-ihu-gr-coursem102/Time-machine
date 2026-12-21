<?php

/*
 * AuthController.php
 *
 * Εγγραφή, σύνδεση, αποσύνδεση και «ποιος είμαι».
 */

class AuthController extends Controller
{
    private UserRepository $users;

    public function __construct(Auth $auth, UserRepository $users)
    {
        // ο constructor της «μητέρας» (Controller) κρατάει το $auth
        parent::__construct($auth);
        $this->users = $users;
    }

    /**
     * POST /api/auth/register
     * Νέος λογαριασμός. Μετά την εγγραφή ο χρήστης είναι αμέσως συνδεδεμένος.
     */
    public function register(Request $request): Response
    {
        $name = trim((string) $request->input('name', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        // Απλοί έλεγχοι. Στο μάθημα 8 θα γίνουν «σωστά» με την κλάση Validator.
        if ($name === '' || $email === '' || $password === '') {
            throw new ApiError(422, 'Συμπλήρωσε όνομα, email και κωδικό.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ApiError(422, 'Το email δεν είναι έγκυρο.');
        }
        if (mb_strlen($password) < 8) {
            throw new ApiError(422, 'Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.');
        }
        if ($this->users->findByEmail($email) !== null) {
            throw new ApiError(422, 'Αυτό το email χρησιμοποιείται ήδη.');
        }

        $user = $this->users->create($name, $email, $password);
        $this->auth->logIn($user);
        return $this->json(['user' => $user->publicData()], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        $user = $this->users->findByEmail($email);
        // Δεν λέμε ΠΟΙΟ από τα δύο είναι λάθος, για να μη μαθαίνει κάποιος ποια email υπάρχουν
        if ($user === null || !$user->checkPassword($password)) {
            throw new ApiError(422, 'Λάθος email ή κωδικός.');
        }
        if ($user->isBanned()) {
            throw new ApiError(422, 'Ο λογαριασμός έχει απενεργοποιηθεί.');
        }

        $this->auth->logIn($user);
        return $this->json(['user' => $user->publicData()]);
    }

    /**
     * GET /api/auth/me
     * Ποιος είναι συνδεδεμένος (ή user: null). Το καλεί το React όταν ανοίγει η σελίδα.
     */
    public function me(Request $request): Response
    {
        $user = $this->auth->user();
        return $this->json(['user' => $user === null ? null : $user->publicData()]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): Response
    {
        $this->user();          // μόνο όποιος είναι συνδεδεμένος (αλλιώς 401)
        $this->auth->logOut();
        return $this->json(['ok' => true]);
    }
}
