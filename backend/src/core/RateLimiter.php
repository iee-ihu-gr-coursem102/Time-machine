<?php

/*
 * RateLimiter.php
 *
 * Όριο προσπαθειών: π.χ. το πολύ 10 συνδέσεις το λεπτό από την ίδια IP.
 * Προστασία από προγράμματα που δοκιμάζουν χιλιάδες κωδικούς (brute force).
 *
 * Κάθε προσπάθεια γράφεται ως μία γραμμή στον πίνακα rate_limits.
 */

class RateLimiter
{
    private Database $db;
    private Clock $clock;

    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }

    /**
     * Μετράει μία προσπάθεια. Αν έγιναν ήδη $max μέσα σε $seconds δευτερόλεπτα: σφάλμα 429.
     *
     * @param string $action π.χ. 'login' ή 'register'
     * @param string $ip     η IP του χρήστη
     */
    public function hit(string $action, string $ip, int $max, int $seconds): void
    {
        $key = $action . ':' . $ip;
        $oldest = $this->clock->dateTime($this->clock->now() - $seconds);
        $this->db->run('DELETE FROM rate_limits WHERE created_at < ?', [$oldest]);
        $count = $this->db->value('SELECT COUNT(*) FROM rate_limits WHERE limit_key = ?', [$key]);
        if ($count >= $max) {
            throw new ApiError(429, 'Πολλές προσπάθειες. Περίμενε ένα λεπτό και δοκίμασε ξανά.');
        }
        $this->db->run(
            'INSERT INTO rate_limits (limit_key, created_at) VALUES (?, ?)',
            [$key, $this->clock->dateTime()]
        );
    }
}
