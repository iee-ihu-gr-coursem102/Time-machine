<?php

/*
 * ApiResult.php
 *
 * «Τυλίγει» την απάντηση της εφαρμογής (ένα Response) για να γράφουμε εύκολα ελέγχους:
 *
 *   $this->get('/api/auth/me')->assertOk()->assertJsonPath('user.name', 'Μαρία');
 *
 * Το 'user.name' σημαίνει: μέσα στο JSON, το πεδίο user και μέσα σε αυτό το πεδίο name.
 * Κάθε assert επιστρέφει $this, οπότε μπορούμε να τα γράφουμε το ένα μετά το άλλο.
 */

use PHPUnit\Framework\Assert;

class ApiResult
{
    private Response $response;

    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    /**
     * Ο κωδικός HTTP πρέπει να είναι $status. Αν δεν είναι, το μήνυμα δείχνει και την απάντηση.
     */
    public function assertStatus(int $status): self
    {
        Assert::assertSame($status, $this->response->status(), 'Η απάντηση ήταν: ' . $this->response->body());
        return $this;
    }

    public function assertOk(): self
    {
        return $this->assertStatus(200);
    }

    /**
     * Το πεδίο $path του JSON πρέπει να έχει την τιμή $expected.
     */
    public function assertJsonPath(string $path, mixed $expected): self
    {
        Assert::assertSame($expected, $this->json($path), "Το πεδίο $path δεν έχει την τιμή που περιμέναμε.");
        return $this;
    }

    /**
     * Η λίστα στο πεδίο $path πρέπει να έχει $count στοιχεία.
     */
    public function assertJsonCount(int $count, string $path): self
    {
        Assert::assertCount($count, $this->json($path));
        return $this;
    }

    /**
     * Μια τιμή του JSON (ή όλο το JSON αν δεν δοθεί $path).
     * Περνάμε από json_decode, ώστε να είναι ακριβώς ό,τι θα έβλεπε ο browser.
     */
    public function json(?string $path = null): mixed
    {
        $data = json_decode($this->response->body(), true);
        if ($path === null) {
            return $data;
        }
        foreach (explode('.', $path) as $key) {
            $data = $data[$key] ?? null;
        }
        return $data;
    }
}