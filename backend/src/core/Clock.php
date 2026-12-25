<?php
/*
* Clock.php
*
* Το «ρολόι» της εφαρμογής. Όλες οι κλάσεις παίρνουν την ώρα από εδώ (και όχι κατευθείαν με time()).
* Ο λόγος είναι τα tests: εκεί θέλουμε να «πάμε το ρολόι μπροστά» (π.χ. 46 δευτερόλεπτα)
* για να δούμε τι γίνεται όταν λήξει ο χρόνος, χωρίς να περιμένουμε στ' αλήθεια.
*/
class Clock
{
    // πόσα δευτερόλεπτα έχουμε «πάει μπροστά» το ρολόι (μόνο στα tests είναι πάνω από 0)
    private int $offset = 0;
    /**
     * Η ώρα τώρα, σε δευτερόλεπτα (timestamp).
     */
    public function now(): int
    {
        return time() + $this->offset;
    }
    /**
     * Η ώρα τώρα σε χιλιοστά του δευτερολέπτου (έτσι τη θέλει η JavaScript).
     */
    public function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000) + $this->offset * 1000;
    }
    /**
     * Ένα timestamp σαν κείμενο για τη βάση, π.χ. "2026-12-04 18:30:00" (σε UTC).
     * Χωρίς παράμετρο δίνει την ώρα τώρα.
     */
    public function dateTime(?int $seconds = null): string
    {
        if ($seconds === null) {
            $seconds = $this->now();
        }
        return gmdate('Y-m-d H:i:s', $seconds);
    }
    /**
     * Το αντίθετο: από ώρα της βάσης σε χιλιοστά (για το frontend). Το null μένει null.
     */
    public function toMs(?string $dateTime): ?int
    {
        if ($dateTime === null) {
            return null;
        }
        return strtotime($dateTime . ' UTC') * 1000;
    }
    /**
     * Έχει περάσει ήδη αυτή η ώρα της βάσης; (το null σημαίνει «δεν λήγει ποτέ»)
     */
    public function hasPassed(?string $dateTime): bool
    {
        if ($dateTime === null) {
            return false;
        }
        return $this->now() >= strtotime($dateTime . ' UTC');
    }
    /**
     * (μόνο για τα tests) πάει το ρολόι μπροστά κατά $seconds δευτερόλεπτα.
     */
    public function travel(int $seconds): void
    {
        $this->offset = $this->offset + $seconds;
    }
}
