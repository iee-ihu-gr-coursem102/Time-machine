<?php

/*
 * AdminUserController.php (Υποσύστημα Α: ρόλοι, FR-03)
 *
 * Η διαχείριση χρηστών: λίστα, αλλαγή ρόλου, απενεργοποίηση λογαριασμού.
 * ΟΛΑ τα endpoints εδώ τα καλεί μόνο διαχειριστής: κάθε μέθοδος ξεκινά με $this->admin(),
 * που σταματά με 403 όποιον άλλο (ο έλεγχος γίνεται στον server, όχι μόνο στο React).
 */

class AdminUserController extends Controller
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
     * GET /api/admin/users?search=...
     * Η λίστα χρηστών. Το search διαβάζεται από τη διεύθυνση (query string).
     */
    public function list(Request $request): Response
    {
        $this->admin();
        $search = trim((string) $request->query('search'));
        $list = [];
        foreach ($this->users->search($search) as $user) {
            $list[] = $user->adminData();
        }
        return Response::json(['users' => $list]);
    }

    /**
     * PUT /api/admin/users/{user}/role
     * Νέος ρόλος: player ή admin.
     */
    public function setRole(Request $request): Response
    {
        $admin = $this->admin();
        $target = $this->otherUser($request, $admin);
        $form = new Validator($request->body(), $this->db);
        $form->required('role', 'ρόλος');
        $form->inList('role', 'ρόλος', [User::PLAYER, User::ADMIN]);
        $form->stopIfErrors();
        $this->users->setRole($target, $request->input('role'));
        return Response::json(['user' => $this->users->findById($target->id())->adminData()]);
    }

    /**
     * PUT /api/admin/users/{user}/ban
     * Απενεργοποίηση (banned: true) ή επανενεργοποίηση (banned: false) λογαριασμού.
     */
    public function setBanned(Request $request): Response
    {
        $admin = $this->admin();
        $target = $this->otherUser($request, $admin);
        $banned = $request->input('banned');
        if (!is_bool($banned)) {
            throw new ApiError(422, 'Το πεδίο banned πρέπει να είναι true ή false.');
        }
        $this->users->setBanned($target, $banned);
        return Response::json(['user' => $this->users->findById($target->id())->adminData()]);
    }

    /**
     * Ο χρήστης της διεύθυνσης ({user}). Ο διαχειριστής δεν αλλάζει τον εαυτό του,
     * ώστε να μη χάσει κατά λάθος την πρόσβαση (π.χ. αν γίνει player ή απενεργοποιηθεί).
     */
    private function otherUser(Request $request, User $admin): User
    {
        $target = $this->users->findOrFail($request->param('user'));
        if ($target->id() === $admin->id()) {
            throw new ApiError(409, 'Δεν μπορείς να αλλάξεις τον δικό σου λογαριασμό από εδώ.');
        }
        return $target;
    }
}
