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
     */
    public function create(string $name, string $email, string $password): User
    {
        $id = $this->db->insert(
            'INSERT INTO users (name, email, password) VALUES (?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        return $this->findById($id);
    }
}
