<?php

/*
 * AuthController.php
 *
 * Εγγραφή, σύνδεση, αποσύνδεση και «ποιος είμαι».
 */

class AuthController extends Controller
{
    private Database $db;
    private UserRepository $users;
    private RateLimiter $rateLimiter;

    public function __construct(Auth $auth, Database $db, UserRepository $users, RateLimiter $rateLimiter)
    {
        // ο constructor της «μητέρας» (Controller) κρατάει το $auth
        parent::__construct($auth);
        $this->db = $db;
        $this->users = $users;
        $this->rateLimiter = $rateLimiter;
    }

    /**
     * GET /api/csrf-cookie
     * Δεν κάνει τίποτα άλλο: η App έχει ήδη στείλει το cookie XSRF-TOKEN.
     * Το καλεί το React μία φορά στην αρχή.
     */
    public function csrfCookie(Request $request): Response
    {
        return $this->json(['ok' => true]);
    }

    /**
     * POST /api/auth/register
     * Νέος λογαριασμός. Μετά την εγγραφή ο χρήστης είναι αμέσως συνδεδεμένος.
     */
    public function register(Request $request): Response
    {
        $this->rateLimiter->hit('register', $request->ip(), 10, 60);
        $this->checkRegisterForm($request);

        $user = $this->users->create(
            trim($request->input('name')),
            trim($request->input('email')),
            $request->input('password'),
            $request->input('color')
        );
        $this->auth->logIn($user);
        return $this->json(['user' => $user->publicData()], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): Response
    {
        $this->rateLimiter->hit('login', $request->ip(), 10, 60);
        $form = new Validator($request->body(), $this->db);
        $form->required('email', 'email');
        $form->email('email', 'email');
        $form->required('password', 'κωδικός');
        $form->stopIfErrors();

        $email = trim($request->input('email'));
        $user = $this->findByEmailAndPassword($email, (string) $request->input('password'));
        if ($user->isBanned()) {
            $message = 'Ο λογαριασμός έχει απενεργοποιηθεί.';
            throw new ApiError(422, $message, ['email' => [$message]]);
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

    /**
     * Οι έλεγχοι της φόρμας εγγραφής. Αν βρεθεί λάθος, σταματάει με 422.
     */
    private function checkRegisterForm(Request $request): void
    {
        $form = new Validator($request->body(), $this->db);
        $form->required('name', 'όνομα');
        $form->length('name', 'όνομα', 2, 40);
        $form->required('email', 'email');
        $form->email('email', 'email');
        $form->length('email', 'email', 3, 255);
        $form->unique('email', 'email', 'users', 'email');
        $form->required('password', 'κωδικός');
        $form->length('password', 'κωδικός', 8, 255);
        $form->same('password', 'password_confirmation', 'κωδικός');
        $form->pattern('color', 'χρώμα', '/^#[0-9a-fA-F]{6}$/');
        $form->stopIfErrors();
    }

    /**
     * Ο χρήστης με αυτό το email και αυτόν τον κωδικό. Αν δεν ταιριάζουν: 422.
     * Δεν λέμε ΠΟΙΟ από τα δύο είναι λάθος, για να μη μαθαίνει κάποιος ποια email υπάρχουν.
     */
    private function findByEmailAndPassword(string $email, string $password): User
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || !$user->checkPassword($password)) {
            $message = 'Λάθος email ή κωδικός.';
            throw new ApiError(422, $message, ['email' => [$message]]);
        }
        return $user;
    }
}
