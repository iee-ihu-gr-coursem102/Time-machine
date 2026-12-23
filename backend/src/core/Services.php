<?php
/*
* Services.php
*
* Το ΜΟΝΟ σημείο που φτιάχνει τα αντικείμενα της εφαρμογής και τα «δένει» μεταξύ τους.
* Κάθε κλάση παίρνει έτοιμα όσα χρειάζεται στον constructor της (dependency injection).
*
* Οι ιδιότητες είναι public readonly: απ' έξω μπορούμε να τις ΔΙΑΒΑΣΟΥΜΕ
* (π.χ. $services->users στα tests), αλλά κανείς δεν μπορεί να τις αλλάξει.
*/
class Services
{
    public readonly Config $config;
    public readonly Clock $clock;
    public readonly Database $db;
    public readonly Session $session;
    public readonly Auth $auth;
    // ---------------- repositories (ένα για κάθε πίνακα ή ομάδα πινάκων)
    public readonly UserRepository $users;
    public readonly CategoryRepository $categories;
    public readonly PhotoRepository $photos;
    public readonly ProviderRepository $providers;
    public readonly Seeder $seeder;
    public function __construct(string $envFile)
    {
        // ο φάκελος backend/ (δύο φακέλους πάνω από το src/core)
        $backend = dirname(__DIR__, 2);
        $this->config = new Config($envFile);
        $this->clock = new Clock();
        $this->db = new Database($this->config);
        $this->session = new Session();
        $this->buildRepositories();
        $this->seeder = new Seeder(
            $this->db,
            $this->config,
            $this->users,
            $this->categories,
            $this->providers,
            $backend . '/database'
        );
    }
    /**
     * Η εφαρμογή, έτοιμη να δεχτεί αιτήματα.
     */
    public function app(): App
    {
        $router = new Router();
        Routes::register($router, $this);
        return new App($router, $this->session, new Csrf($this->session));
    }
    private function buildRepositories(): void
    {
        $this->users = new UserRepository($this->db);
        $this->categories = new CategoryRepository($this->db);
        $this->photos = new PhotoRepository($this->db, $this->clock);
        $this->providers = new ProviderRepository($this->db, $this->clock);
        $this->auth = new Auth($this->session, $this->users);
    }
    /**
     *  Ένα νέο όριο προσπαθειών (για τους controllers που το χρειάζονται).
     */
    private function rateLimiter(): RateLimiter
    {
        return new RateLimiter($this->db, $this->clock);
    }
    // ---------------- Controllers ----------------
    public function healthController(): HealthController
    {
        return new HealthController($this->auth);
    }
    public function authController(): AuthController
    {
        return new AuthController($this->auth, $this->db, $this->users, $this->rateLimiter());
    }
    public function categoryController(): CategoryController
    {
        return new CategoryController($this->auth, $this->categories, $this->photos);
    }
    public function gameController(): GameController
    {
        return new GameController($this->auth);
    }
}
