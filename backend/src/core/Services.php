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
    public readonly UserRepository $users;
    public readonly Auth $auth;
    public readonly CategoryRepository $categories;
    public readonly Seeder $seeder;

    public function __construct(string $envFile)
    {
        $this->config = new Config($envFile);
        $this->clock = new Clock();
        $this->db = new Database($this->config);
        $this->session = new Session();
        $this->users = new UserRepository($this->db);
        $this->categories = new CategoryRepository($this->db);
        $this->auth = new Auth($this->session, $this->users);
        // ο φάκελος backend/database: δύο φακέλους πάνω από το src/core
        $databaseFolder = dirname(__DIR__, 2) . '/database';
        $this->seeder = new Seeder(
            $this->db,
            $this->config,
            $this->users,
            $this->categories,
            $databaseFolder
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

    // ---------------- Controllers ----------------

    public function healthController(): HealthController
    {
        return new HealthController($this->auth);
    }

    public function authController(): AuthController
    {
        $rateLimiter = new RateLimiter($this->db, $this->clock);
        return new AuthController($this->auth, $this->db, $this->users, $rateLimiter);
    }

    public function categoryController(): CategoryController
    {
        return new CategoryController($this->auth, $this->categories);
    }

    public function gameController(): GameController
    {
        return new GameController($this->auth);
    }
}