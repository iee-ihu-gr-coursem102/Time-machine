<?php

/*
 * Validator.php
 *
 * Έλεγχος των δεδομένων που στέλνει ο χρήστης από μια φόρμα.
 * Δεν εμπιστευόμαστε ποτέ ό,τι έρχεται από τον browser: ελέγχουμε τα πάντα στον server.
 *
 * Τρόπος χρήσης:
 *   $form = new Validator($request->body(), $db);
 *   $form->required('email', 'email');
 *   $form->email('email', 'email');
 *   $form->stopIfErrors();   // αν βρέθηκε λάθος, σταματάει με σφάλμα 422
 *
 * Το αντικείμενο θυμάται τα λάθη ανά πεδίο (στο $errors), για να τα δείξει το React
 * κάτω από κάθε πεδίο της φόρμας. Αν ένα πεδίο είναι κενό, οι υπόλοιποι έλεγχοι το
 * προσπερνάνε (το πιάνει το required).
 */

class Validator
{
    // τα δεδομένα της φόρμας
    private array $data;
    // τα λάθη που βρήκαμε, π.χ. ['email' => ['Το email δεν είναι έγκυρο email.']]
    private array $errors = [];
    // η βάση, για τους ελέγχους unique και exists
    private Database $db;

    public function __construct(array $data, Database $db)
    {
        $this->data = $data;
        $this->db = $db;
    }

    /**
     * Το πεδίο πρέπει να έχει τιμή.
     */
    public function required(string $field, string $label): void
    {
        if ($this->isEmpty($field)) {
            $this->addError($field, "Το πεδίο $label είναι υποχρεωτικό.");
        }
    }

    /**
     * Το πεδίο πρέπει να είναι σωστό email.
     */
    public function email(string $field, string $label): void
    {
        if (!$this->isEmpty($field) && filter_var($this->data[$field], FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "Το $label δεν είναι έγκυρο email.");
        }
    }

    /**
     * Το κείμενο πρέπει να έχει από $min έως $max χαρακτήρες.
     * Με mb_strlen μετράμε σωστά και τους ελληνικούς χαρακτήρες (το strlen μετράει bytes).
     */
    public function length(string $field, string $label, int $min, int $max): void
    {
        if ($this->isEmpty($field)) {
            return;
        }
        $length = mb_strlen((string) $this->data[$field]);
        if ($length < $min) {
            $this->addError($field, "Το πεδίο $label πρέπει να έχει τουλάχιστον $min χαρακτήρες.");
        } elseif ($length > $max) {
            $this->addError($field, "Το πεδίο $label μπορεί να έχει το πολύ $max χαρακτήρες.");
        }
    }

    /**
     * Το πεδίο πρέπει να είναι ακέραιος από $min έως $max.
     * Δεχόμαστε και αριθμό (15) και κείμενο με ψηφία ("15").
     */
    public function integer(string $field, string $label, int $min, int $max): void
    {
        if ($this->isEmpty($field)) {
            return;
        }
        $value = $this->data[$field];
        $isInteger = is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value) === 1);
        if (!$isInteger || (int) $value < $min || (int) $value > $max) {
            $this->addError($field, "Το πεδίο $label πρέπει να είναι ακέραιος από $min έως $max.");
        }
    }

    /**
     * Το πεδίο πρέπει να είναι μία από τις τιμές της λίστας (π.χ. 'solo' ή 'multi').
     */
    public function inList(string $field, string $label, array $allowed): void
    {
        if (!$this->isEmpty($field) && !in_array($this->data[$field], $allowed, true)) {
            $this->addError($field, "Η επιλογή στο πεδίο $label δεν είναι έγκυρη.");
        }
    }

    /**
     * Το πεδίο πρέπει να είναι ένας από τους αριθμούς της λίστας (π.χ. γύροι: 10 ή 20).
     * Δεχόμαστε και αριθμό (10) και κείμενο ("10"), γι' αυτό τα συγκρίνουμε σαν κείμενα.
     */
    public function numberInList(string $field, string $label, array $allowed): void
    {
        if ($this->isEmpty($field)) {
            return;
        }
        $value = $this->data[$field];
        $texts = array_map('strval', $allowed);
        if (!is_scalar($value) || !in_array((string) $value, $texts, true)) {
            $this->addError($field, "Το πεδίο $label μπορεί να είναι μόνο " . implode(' ή ', $allowed) . '.');
        }
    }

    /**
     * Το πεδίο πρέπει να ταιριάζει με μια κανονική έκφραση (regex), π.χ. ένα χρώμα #a1b2c3.
     */
    public function pattern(string $field, string $label, string $regex): void
    {
        if (!$this->isEmpty($field) && preg_match($regex, (string) $this->data[$field]) !== 1) {
            $this->addError($field, "Η μορφή του πεδίου $label δεν είναι σωστή.");
        }
    }

    /**
     * Δύο πεδία πρέπει να είναι ίδια (π.χ. κωδικός και «επανάληψη κωδικού»).
     */
    public function same(string $field, string $otherField, string $label): void
    {
        $other = $this->data[$otherField] ?? null;
        if (!$this->isEmpty($field) && $other !== $this->data[$field]) {
            $this->addError($field, "Η επανάληψη του πεδίου $label δεν ταιριάζει.");
        }
    }

    /**
     * Η τιμή δεν πρέπει να υπάρχει ήδη στη βάση (π.χ. δύο λογαριασμοί με το ίδιο email).
     * Το $table και το $column τα γράφουμε εμείς στον κώδικα, δεν έρχονται ποτέ από τον χρήστη.
     */
    public function unique(string $field, string $label, string $table, string $column): void
    {
        if ($this->isEmpty($field)) {
            return;
        }
        $found = $this->db->value("SELECT COUNT(*) FROM $table WHERE $column = ?", [$this->data[$field]]);
        if ($found > 0) {
            $this->addError($field, "Αυτό το $label χρησιμοποιείται ήδη.");
        }
    }

    /**
     * Πρέπει να υπάρχει γραμμή με αυτό το id στον πίνακα (π.χ. κατηγορία που υπάρχει).
     */
    public function exists(string $field, string $label, string $table): void
    {
        if ($this->isEmpty($field)) {
            return;
        }
        $found = $this->db->value("SELECT COUNT(*) FROM $table WHERE id = ?", [$this->data[$field]]);
        if ($found == 0) {
            $this->addError($field, "Η επιλογή στο πεδίο $label δεν υπάρχει.");
        }
    }

    /**
     * Αν βρέθηκε έστω και ένα λάθος, σταματάμε με σφάλμα 422.
     * Σαν γενικό μήνυμα βάζουμε το πρώτο λάθος που βρήκαμε.
     */
    public function stopIfErrors(): void
    {
        if (count($this->errors) === 0) {
            return;
        }
        $firstField = array_keys($this->errors)[0];
        throw new ApiError(422, $this->errors[$firstField][0], $this->errors);
    }

    /**
     * Είναι κενό το πεδίο; (δεν στάλθηκε, είναι null ή είναι κείμενο μόνο με κενά)
     */
    private function isEmpty(string $field): bool
    {
        if (!isset($this->data[$field])) {
            return true;
        }
        return is_string($this->data[$field]) && trim($this->data[$field]) === '';
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
