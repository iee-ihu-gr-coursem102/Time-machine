<?php

/*
 * Session.php
 *
 * Το session της PHP: εκεί θυμόμαστε ποιος είναι συνδεδεμένος (το κλειδί 'user_id').
 * Ο browser κρατάει μόνο ένα cookie (timemachine_session) με ένα τυχαίο id.
 * Τα δεδομένα μένουν στον server.
 *
 * Η PHP «κλειδώνει» το session όσο τρέχει ένα αίτημα. Το React όμως κάνει πολλά αιτήματα
 * μαζί (π.χ. κάθε δευτερόλεπτο στο παιχνίδι), και θα περίμεναν όλα στη σειρά.
 * Γι' αυτό το διαβάζουμε και το κλείνουμε αμέσως (read_and_close), και το ξανανοίγουμε
 * μόνο τις λίγες φορές που γράφουμε κάτι.
 *
 * Στη γραμμή εντολών (tests) δεν υπάρχουν cookies: εκεί το $_SESSION είναι ένας απλός πίνακας.
 */

class Session
{
    // πόσο ζει ένα session που δεν χρησιμοποιείται: 2 ώρες
    public const LIFETIME_SECONDS = 7200;
    // κάθε πόσο το «φρεσκάρουμε» για να μην το σβήσει η PHP: 5 λεπτά
    public const REFRESH_SECONDS = 300;

    private bool $isCli;

    // ο φάκελος όπου η PHP γράφει τα sessions (null = ο φάκελος του server)
    private ?string $savePath;

    /**
     * @param string|null $savePath δικός μας φάκελος για τα sessions. Σε server που τον μοιραζόμαστε
     *                              (users.iee.ihu.gr), οι άλλες εφαρμογές σβήνουν τα sessions του
     *                              κοινού φακέλου νωρίτερα από ό,τι θέλουμε: με δικό μας φάκελο,
     *                              τα σβήνει μόνο η δική μας εφαρμογή, μετά από 2 ώρες.
     */
    public function __construct(?string $savePath = null)
    {
        $this->isCli = PHP_SAPI === 'cli';
        $this->savePath = $savePath;
    }

    /**
     * Ξεκινάει το session στην αρχή κάθε αιτήματος.
     */
    public function start(bool $https): void
    {
        if ($this->isCli) {
            $_SESSION = $_SESSION ?? [];
            return;
        }
        if ($this->savePath !== null) {
            if (!is_dir($this->savePath)) {
                mkdir($this->savePath, 0777, true);
            }
            session_save_path($this->savePath);
        }
        session_name('timemachine_session');
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME_SECONDS);
        // httponly: η JavaScript δεν μπορεί να διαβάσει το cookie (προστασία από XSS)
        // samesite Lax: άλλα sites δεν μπορούν να στείλουν το cookie μας σε POST
        // secure: με HTTPS το cookie δεν στέλνεται ποτέ από απλό http
        $cookie = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https];
        session_set_cookie_params($cookie);
        session_start(['read_and_close' => true]);
        $this->keepAlive();
    }

    /**
     * Μια τιμή από το session (ή null αν δεν υπάρχει).
     */
    public function get(string $key): mixed
    {
        return $_SESSION[$key] ?? null;
    }

    /**
     * Γράφει μια τιμή στο session.
     */
    public function set(string $key, mixed $value): void
    {
        $this->reopen();
        $_SESSION[$key] = $value;
        $this->close();
    }

    /**
     * Νέο id για το session. Το κάνουμε στη σύνδεση (προστασία από «session fixation»).
     */
    public function changeId(): void
    {
        if ($this->isCli) {
            return;
        }
        $this->reopen();
        session_regenerate_id(true);
        $this->close();
    }

    /**
     * Σβήνει όλο το session (αποσύνδεση) και ξεκινάει ένα καινούργιο.
     * Κρατάμε μόνο το CSRF token: ο browser έχει ακόμα το ίδιο cookie XSRF-TOKEN,
     * και χωρίς αυτό η επόμενη σύνδεση θα έπαιρνε 419.
     */
    public function destroy(): void
    {
        $csrfToken = $this->get('csrf_token');
        $_SESSION = [];
        if (!$this->isCli) {
            $this->reopen();
            session_destroy();
            session_id(session_create_id());
            session_start(['read_and_close' => true]);
        }
        if ($csrfToken !== null) {
            $this->set('csrf_token', $csrfToken);
        }
    }

    /**
     * Αν ο χρήστης είναι συνδεδεμένος και πέρασαν 5 λεπτά, ξαναγράφουμε το session
     * για να μην το θεωρήσει η PHP παλιό και το σβήσει.
     */
    private function keepAlive(): void
    {
        if ($this->get('user_id') === null) {
            return;
        }
        if (time() - (int) $this->get('refreshed_at') > self::REFRESH_SECONDS) {
            $this->set('refreshed_at', time());
        }
    }

    /**
     * Ξανανοίγει το session για γράψιμο, κρατώντας ό,τι έχουμε ήδη στο $_SESSION.
     */
    private function reopen(): void
    {
        if (!$this->isCli) {
            $current = $_SESSION;
            session_start();
            $_SESSION = $current;
        }
    }

    private function close(): void
    {
        if (!$this->isCli) {
            session_write_close();
        }
    }
}
