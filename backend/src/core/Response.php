<?php

/*
 * Response.php
 *
 * Η απάντηση προς τον browser: ο κωδικός HTTP (200, 404...) και τα δεδομένα σε JSON.
 * Τίποτα δεν στέλνεται μέχρι να κληθεί η send().
 */

class Response
{
    private int $status;
    private array $data;

    public function __construct(int $status, array $data)
    {
        $this->status = $status;
        $this->data = $data;
    }

    /**
     * Μια απάντηση JSON. Αν δεν δώσουμε κωδικό, είναι 200.
     *   Response::json(['ok' => true])
     *   Response::json(['message' => 'Δεν βρέθηκε.'], 404)
     */
    public static function json(array $data, int $status = 200): Response
    {
        return new Response($status, $data);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function data(): array
    {
        return $this->data;
    }

    /**
     * Το κείμενο JSON που θα σταλεί. Το χρησιμοποιούν η send() και τα tests.
     */
    public function body(): string
    {
        return json_encode($this->data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Στέλνει την απάντηση στον browser.
     */
    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        echo $this->body();
    }
}