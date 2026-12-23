<?php
/*
* Seeder.php
*
* Ετοιμάζει τη βάση: φτιάχνει τους πίνακες (schema.sql) και βάζει τα αρχικά δεδομένα
* (κατηγορίες, διαχειριστής, δοκιμαστικοί λογαριασμοί). Το καλεί το scripts/setup_database.php.
* Όλα μπορούν να τρέξουν όσες φορές θέλουμε: τίποτα δεν γράφεται διπλό.
*/
class Seeder
{
    // Οι δοκιμαστικοί λογαριασμοί: email => [όνομα, χρώμα]
    private const DEMO_PLAYERS = [
        'maria@example.org' => ['Μαρία', '#2f6f8c'],
        'nikos@example.org' => ['Νίκος', '#8c5a2f'],
        'eleni@example.org' => ['Ελένη', '#4f8c2f'],
    ];
    private Database $db;
    private Config $config;
    private UserRepository $users;
    private CategoryRepository $categories;
    private ProviderRepository $providers;
    // ο φάκελος backend/database (εκεί είναι το schema.sql και το data/categories.json)
    private string $folder;
    public function __construct(
        Database $db,
        Config $config,
        UserRepository $users,
        CategoryRepository $categories,
        ProviderRepository $providers,
        string $folder
    ) {
        $this->db = $db;
        $this->config = $config;
        $this->users = $users;
        $this->categories = $categories;
        $this->providers = $providers;
        $this->folder = $folder;
    }
    /**
     * Τρέχει όλες τις εντολές του database/schema.sql.
     */
    public function createTables(): void
    {
        $sql = file_get_contents($this->folder . '/schema.sql');
        // βγάζουμε τα σχόλια (από -- μέχρι το τέλος της γραμμής) και χωρίζουμε τις εντολές στο ;
        $sql = preg_replace('/--.*$/m', '', $sql);
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->db->run($statement);
            }
        }
    }
    /**
     * Οι κατηγορίες από το database/data/categories.json.
     * Πρώτα οι «γονείς» και μετά οι υποκατηγορίες, γιατί οι υποκατηγορίες χρειάζονται το id του γονέα.
     */
    public function seedCategories(): int
    {
        $items = $this->readCategoriesFile()['categories'];
        foreach ($items as $item) {
            if ($item['parent'] === null) {
                $this->categories->save($item);
            }
        }
        foreach ($items as $item) {
            if ($item['parent'] !== null) {
                $this->categories->save($item);
            }
        }
        return count($items);
    }
    /**
     * Οι φορείς (μουσεία, αρχεία) που δεν θέλουμε ποτέ, π.χ. φωτογραφίες μόδας χωρίς σωστές χρονιές.
     * Είναι στο categories.json, στη λίστα blocked_providers.
     */
    public function seedBlockedProviders(): int
    {
        $names = $this->readCategoriesFile()['blocked_providers'];
        foreach ($names as $name) {
            $this->providers->block($name);
        }
        return count($names);
    }
    /**
     * Ο διαχειριστής, αν έχουν οριστεί ADMIN_EMAIL και ADMIN_PASSWORD στο .env.
     * Επιστρέφει true αν τον έφτιαξε.
     */
    public function seedAdmin(): bool
    {
        $email = $this->config->get('ADMIN_EMAIL');
        $password = $this->config->get('ADMIN_PASSWORD');
        if ($email === '' || $password === '') {
            return false;
        }
        $this->users->saveAccount($email, 'Διαχειριστής', '#8c2f28', $password, User::ADMIN);
        return true;
    }
    /**
     * Οι δοκιμαστικοί λογαριασμοί, με τον κωδικό DEMO_PASSWORD του .env.
     * ΠΟΤΕ στον κανονικό server (production). Επιστρέφει πόσους έφτιαξε.
     */
    public function seedDemoUsers(): int
    {
        $password = $this->config->get('DEMO_PASSWORD');
        if ($this->config->isProduction() || $password === '') {
            return 0;
        }
        foreach (self::DEMO_PLAYERS as $email => $player) {
            $this->users->saveAccount($email, $player[0], $player[1], $password, User::PLAYER);
        }
        return count(self::DEMO_PLAYERS);
    }
    private function readCategoriesFile(): array
    {
        return json_decode(file_get_contents($this->folder . '/data/categories.json'), true);
    }
}
