<?php

/*
 * UserRepository.php
 *
 * Η ΜΟΝΗ κλάση που γράφει SQL για τον πίνακα users.
 * Ο υπόλοιπος κώδικας ζητάει «δώσε μου τον χρήστη με αυτό το email»
 * και δεν ξέρει ούτε ποιο SQL τρέχει, ούτε πώς λέγονται οι στήλες.
 */

class UserRepository
{
    // το χρώμα που παίρνει ο παίκτης αν δεν διαλέξει δικό του
    public const DEFAULT_COLOR = '#e8a33d';

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Ο χρήστης με αυτό το id, ή null αν δεν υπάρχει.
     */
    public function findById(int $id): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);
        return $row === null ? null : new User($row);
    }

    /**
     * Ο χρήστης με αυτό το email, ή null αν δεν υπάρχει.
     */
    public function findByEmail(string $email): ?User
    {
        $row = $this->db->one('SELECT * FROM users WHERE email = ?', [$email]);
        return $row === null ? null : new User($row);
    }

    /**
     * Νέος χρήστης. Ο κωδικός αποθηκεύεται ΜΟΝΟ ως hash.
     * Αν δεν δοθεί χρώμα (null ή κενό), παίρνει το DEFAULT_COLOR.
     */
    public function create(string $name, string $email, string $password, ?string $color = null): User
    {
        if (empty($color)) {
            $color = self::DEFAULT_COLOR;
        }
        $id = $this->db->insert(
            'INSERT INTO users (name, email, password, color) VALUES (?, ?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $color]
        );
        return $this->findById($id);
    }

    /**
     * Φτιάχνει ή ενημερώνει έναν λογαριασμό με αυτό το email
     * (για τον διαχειριστή και τους δοκιμαστικούς λογαριασμούς, βλ. Seeder.php).
     */
    public function saveAccount(
        string $email,
        string $name,
        string $color,
        string $password,
        string $role
    ): void {
        // ON DUPLICATE KEY UPDATE: αν υπάρχει ήδη αυτό το email, αλλάζουμε την παλιά γραμμή
        $this->db->run(
            'INSERT INTO users (name, email, password, color, role) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password),
                color = VALUES(color), role = VALUES(role)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $color, $role]
        );
    }

    /**
     * Αλλάζει το όνομα και το χρώμα του χρήστη (από τη σελίδα του προφίλ).
     * Επιστρέφει τον χρήστη με τα νέα στοιχεία.
     */
    public function updateProfile(User $user, string $name, string $color): User
    {
        $this->db->run(
            'UPDATE users SET name = ?, color = ? WHERE id = ?',
            [$name, $color, $user->id()]
        );
        return $this->findById($user->id());
    }

    /**
     * Νέος κωδικός. Όπως και στην εγγραφή, αποθηκεύουμε μόνο το hash του.
     */
    public function updatePassword(User $user, string $password): void
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->run(
            'UPDATE users SET password = ? WHERE id = ?',
            [$hash, $user->id()]
        );
    }

    /**
     * Όλοι οι χρήστες για τη σελίδα του διαχειριστή, ταξινομημένοι κατά όνομα.
     * Αν δοθεί $search, μόνο όσοι έχουν αυτό το κείμενο στο όνομα ή στο email.
     * Το LIKE ψάχνει «περιέχει»: τα % σημαίνουν «οτιδήποτε πριν και μετά».
     */
    public function search(string $search): array
    {
        $like = '%' . $search . '%';
        $rows = $this->db->all(
            'SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY name, id LIMIT 200',
            [$like, $like]
        );
        $users = [];
        foreach ($rows as $row) {
            $users[] = new User($row);
        }
        return $users;
    }

    /**
     * Ο χρήστης με αυτό το id (το id έρχεται από τη διεύθυνση σαν κείμενο). Αν δεν υπάρχει: 404.
     */
    public function findOrFail(string $id): User
    {
        $user = ctype_digit($id) ? $this->findById((int) $id) : null;
        if ($user === null) {
            throw ApiError::notFound();
        }
        return $user;
    }

    /**
     * Ο διαχειριστής αλλάζει τον ρόλο ενός χρήστη (player ή admin).
     */
    public function setRole(User $user, string $role): void
    {
        $this->db->run('UPDATE users SET role = ? WHERE id = ?', [$role, $user->id()]);
    }

    /**
     * Ο διαχειριστής απενεργοποιεί (true) ή ενεργοποιεί ξανά (false) έναν λογαριασμό.
     */
    public function setBanned(User $user, bool $banned): void
    {
        $this->db->run(
            'UPDATE users SET is_banned = ? WHERE id = ?',
            [$banned ? 1 : 0, $user->id()]
        );
    }
}
