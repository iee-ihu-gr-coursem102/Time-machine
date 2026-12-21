<?php

/*
 * ApiError.php
 *
 * Το «δικό μας» σφάλμα. Από οπουδήποτε στον κώδικα γράφουμε:
 *   throw new ApiError(404, 'Δεν βρέθηκε.');
 * Αυτό σταματάει αμέσως ό,τι κάναμε, και η App το μετατρέπει σε απάντηση JSON.
 *
 * Κληρονομεί (extends) την Exception της PHP. Επιπλέον κρατάει τα λάθη ανά πεδίο
 * της φόρμας, για να τα δείξει το React κάτω από κάθε πεδίο:
 *   {"message": "...", "errors": {"email": ["Το email χρησιμοποιείται ήδη."]}}
 *
 * Οι κωδικοί που χρησιμοποιούμε:
 *   401 = δεν είσαι συνδεδεμένος     403 = δεν έχεις δικαίωμα
 *   404 = δεν βρέθηκε               409 = δεν γίνεται τώρα
 *   419 = έληξε η σελίδα (CSRF)     422 = λάθη στη φόρμα
 *   429 = πολλές προσπάθειες
 */

class ApiError extends Exception
{
    // το μήνυμα για «δεν βρέθηκε», που το χρησιμοποιούμε σε πολλά σημεία
    public const NOT_FOUND = 'Δεν βρέθηκε. Έλεγξε τον κωδικό ή τη διεύθυνση.';

    // τα λάθη ανά πεδίο, π.χ. ['email' => ['Το email χρησιμοποιείται ήδη.']]
    private array $fieldErrors;

    public function __construct(int $status, string $message, array $fieldErrors = [])
    {
        parent::__construct($message, $status);
        $this->fieldErrors = $fieldErrors;
    }

    /**
     * Ένα έτοιμο σφάλμα 404. Είναι static: το καλούμε από την κλάση, χωρίς αντικείμενο.
     *   throw ApiError::notFound();
     */
    public static function notFound(): ApiError
    {
        return new ApiError(404, self::NOT_FOUND);
    }

    /**
     * Το σφάλμα ως απάντηση JSON: το μήνυμα και, αν υπάρχουν, τα λάθη των πεδίων.
     */
    public function toResponse(): Response
    {
        $data = ['message' => $this->getMessage()];
        if (count($this->fieldErrors) > 0) {
            $data['errors'] = $this->fieldErrors;
        }
        return Response::json($data, $this->getCode());
    }
}
