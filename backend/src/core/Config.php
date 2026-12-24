<?php
/*
* Config.php
*
* Οι ρυθμίσεις του μηχανήματος (βάση, κωδικοί...), από το αρχείο .env
* (ή από μεταβλητές περιβάλλοντος, που «νικάνε» το .env: τις χρησιμοποιούν τα tests).
* Το .env ΔΕΝ ανεβαίνει στο GitHub: κάθε μηχάνημα έχει το δικό του.
*
* $config = new Config('/διαδρομή/.env');
* $config->get('DB_DATABASE'); // 'timemachine'
* $config->get('DB_PORT', '3306'); // με προεπιλογή, αν λείπει
*/
class Config
{
    // π.χ. ['APP_ENV' => 'local', 'DB_HOST' => '127.0.0.1', ...]
    private array $values = [];
    public function __construct(string $envFile)
    {
        // Αν δεν υπάρχει .env, σταματάμε αμέσως με καθαρό μήνυμα,
        // αντί να «σκάσει» αργότερα κάπου αλλού χωρίς να καταλαβαίνουμε γιατί.
        if (!file_exists($envFile)) {
            throw new RuntimeException('Λείπει το αρχείο ' . $envFile . ' (αντέγραψε το .env.example)');
        }
        $this->load($envFile);
    }
    /**
     * Μια ρύθμιση. Αν δεν υπάρχει, επιστρέφει την προεπιλογή.
     *
     * Πρώτα κοιτάμε τις μεταβλητές περιβάλλοντος (getenv) και μετά το .env.
     * Έτσι τα tests μπορούν να πουν «χρησιμοποίησε άλλη βάση» (βλ. phpunit.xml)
     * χωρίς να αλλάξουμε το .env.
     */
    public function get(string $key, string $default = ''): string
    {
        $fromEnvironment = getenv($key);
        if ($fromEnvironment !== false) {
            return $fromEnvironment;
        }
        return $this->values[$key] ?? $default;
    }
    /**
     * Τρέχουμε στον κανονικό server; (APP_ENV=production)
     */
    public function isProduction(): bool
    {
        return $this->get('APP_ENV', 'local') === 'production';
    }
    /**
     * Δείχνουμε λεπτομέρειες των σφαλμάτων; Μόνο στον υπολογιστή μας (APP_DEBUG=true),
     * ποτέ στον κανονικό server.
     */
    public function isDebug(): bool
    {
        return $this->get('APP_DEBUG') === 'true' && !$this->isProduction();
    }
    /**
     * Διαβάζει το .env: μία ρύθμιση ανά γραμμή, στη μορφή ΚΛΕΙΔΙ=τιμή.
     */
    private function load(string $envFile): void
    {
        // file() διαβάζει το αρχείο ως πίνακα γραμμών, χωρίς τις αλλαγές γραμμής
        $lines = file($envFile, FILE_IGNORE_NEW_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            // Κενές γραμμές και σχόλια (#) τις προσπερνάμε
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            // Χωρίζουμε στο ΠΡΩΤΟ "=": "DB_HOST=127.0.0.1" → ['DB_HOST', '127.0.0.1']
            // (το 2 σημαίνει «το πολύ 2 κομμάτια», για τιμές που έχουν κι αυτές "=")
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $this->values[trim($parts[0])] = trim($parts[1]);
            }
        }
    }
}
