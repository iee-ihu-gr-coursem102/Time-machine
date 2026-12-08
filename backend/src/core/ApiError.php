<?php

/*
 * ApiError.php
 *
 * Το «δικό μας» σφάλμα. Από οπουδήποτε στον κώδικα γράφουμε:
 *   throw new ApiError(404, 'Δεν βρέθηκε.');
 * Αυτό σταματάει αμέσως ό,τι κάναμε, και η App το μετατρέπει σε απάντηση JSON.
 *
 * Κληρονομεί (extends) την Exception της PHP: είναι κι αυτή Exception,
 * απλώς ξέρει να γίνεται Response.
 *
 * Οι κωδικοί που θα χρησιμοποιούμε:
 *   401 = δεν είσαι συνδεδεμένος     403 = δεν έχεις δικαίωμα
 *   404 = δεν βρέθηκε               409 = δεν γίνεται τώρα
 *   422 = λάθη στη φόρμα            429 = πολλές προσπάθειες
 */

class ApiError extends Exception
{
    public function __construct(int $status, string $message)
    {
        // Καλούμε τον constructor της «μητέρας» κλάσης (Exception).
        // Η Exception έχει ήδη θέσεις για μήνυμα και κωδικό: εκεί βάζουμε τον κωδικό HTTP.
        parent::__construct($message, $status);
    }

    /**
     * Το σφάλμα ως απάντηση JSON: {"message": "..."} με τον σωστό κωδικό.
     */
    public function toResponse(): Response
    {
        // getMessage() και getCode(): τις έχει έτοιμες η Exception
        return Response::json(['message' => $this->getMessage()], $this->getCode());
    }
}
