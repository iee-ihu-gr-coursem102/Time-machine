<?php

/*
 * User.php
 *
 * Ένας χρήστης (μία γραμμή του πίνακα users) σαν αντικείμενο.
 * Τα αντικείμενα User τα φτιάχνει το UserRepository όταν διαβάζει από τη βάση.
 * Οι ιδιότητες είναι private: απ' έξω τις διαβάζουμε μόνο με μεθόδους (π.χ. $user->name()),
 * και τον κωδικό δεν τον δίνουμε ΠΟΤΕ προς τα έξω, μόνο τον ελέγχουμε με το checkPassword().
 */

class User
{
    // Οι δύο ρόλοι. Σταθερές αντί για σκέτο 'admin', για να μη γράψει κανείς 'admim' κατά λάθος.
    public const PLAYER = 'player';
    public const ADMIN = 'admin';

    private int $id;
    private string $name;
    private string $email;
    private string $passwordHash;
    private string $role;
    private string $color;
    private bool $banned;

    /**
     * @param array $row μια γραμμή του πίνακα users, όπως τη δίνει η Database
     */
    public function __construct(array $row)
    {
        // Η MySQL δίνει τους αριθμούς ως κείμενο ("1"): τους μετατρέπουμε με (int) και (bool)
        $this->id = (int) $row['id'];
        $this->name = $row['name'];
        $this->email = $row['email'];
        $this->passwordHash = $row['password'];
        $this->role = $row['role'];
        $this->color = $row['color'];
        $this->banned = (bool) $row['is_banned'];
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function isBanned(): bool
    {
        return $this->banned;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    /**
     * Σταματάει με 403 αν ο χρήστης δεν είναι διαχειριστής.
     * Το καλούν όλα τα endpoints /api/admin/... στην πρώτη τους γραμμή.
     */
    public function checkIsAdmin(): void
    {
        if (!$this->isAdmin()) {
            throw new ApiError(403, 'Μόνο ο διαχειριστής μπορεί να το κάνει αυτό.');
        }
    }

    /**
     * Είναι σωστός ο κωδικός; Το password_verify τον συγκρίνει με το hash.
     */
    public function checkPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    /**
     * Τα στοιχεία που επιτρέπεται να δει το frontend. ΠΟΤΕ δεν στέλνουμε τον κωδικό.
     */
    public function publicData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'color' => $this->color,
            'role' => $this->role,
        ];
    }

    /**
     * Τα στοιχεία που βλέπει ο διαχειριστής στη λίστα χρηστών (και αν είναι απενεργοποιημένος).
     */
    public function adminData(): array
    {
        $data = $this->publicData();
        $data['isBanned'] = $this->banned;
        return $data;
    }
}
