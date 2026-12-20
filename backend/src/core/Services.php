<?php

/*
 * Services.php
 *
 * Το ΜΟΝΟ σημείο που φτιάχνει τα αντικείμενα της εφαρμογής και τα «δένει» μεταξύ τους.
 * Κάθε κλάση παίρνει έτοιμα όσα χρειάζεται στον constructor της (dependency injection),
 * και δεν φτιάχνει ποτέ μόνη της με new τα αντικείμενα από τα οποία εξαρτάται.
 */

class Services
{
    private Config $config;
    private Database $db;
    private UserRepository $users;

    public function __construct(string $envFile)
    {
        $this->config = new Config($envFile);
        $this->db = new Database($this->config);
        $this->users = new UserRepository($this->db);
    }

    /**
     * Η εφαρμογή, έτοιμη να δεχτεί αιτήματα.
     */
    public function app(): App
    {
        $router = new Router();
        Routes::register($router, $this);
        return new App($router);
    }

    // ---------------- Controllers ----------------

    public function healthController(): HealthController
    {
        return new HealthController();
    }

    public function userController(): UserController
    {
        return new UserController($this->users);
    }

    public function gameController(): GameController
    {
        return new GameController();
    }
}
