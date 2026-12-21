<?php

/*
 * Clock.php
 *
 * Το «ρολόι» της εφαρμογής. Οι κλάσεις παίρνουν την ώρα από εδώ και όχι κατευθείαν με time().
 * Ο λόγος είναι τα tests: εκεί θα θέλουμε να «πάμε το ρολόι μπροστά» χωρίς να περιμένουμε
 * στ' αλήθεια (θα το προσθέσουμε στο μάθημα του παιχνιδιού).
 */

class Clock
{
    /**
     * Η ώρα τώρα, σε δευτερόλεπτα (timestamp).
     */
    public function now(): int
    {
        return time();
    }

    /**
     * Μια ώρα σαν κείμενο για τη βάση, π.χ. "2026-12-15 18:30:00" (σε UTC).
     * Χωρίς παράμετρο δίνει την ώρα τώρα.
     */
    public function dateTime(?int $seconds = null): string
    {
        if ($seconds === null) {
            $seconds = $this->now();
        }
        return gmdate('Y-m-d H:i:s', $seconds);
    }
}