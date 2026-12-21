<?php

/*
 * Validator.php
 *
 * Έλεγχος των δεδομένων που στέλνει ο χρήστης από μια φόρμα.
 * (Στα μαθήματα του παιχνιδιού θα προστεθούν κι άλλοι έλεγχοι: integer, inList, exists.)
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
    // η βάση, για τον έλεγχο unique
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