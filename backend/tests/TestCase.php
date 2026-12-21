<?php

/*
 * TestCase.php
 *
 * Η «βάση» όλων των tests μας. Πριν από ΚΑΘΕ test (setUp):
 *   - φτιάχνει από την αρχή όλα τα αντικείμενα της εφαρμογής (new Services)
 *   - αδειάζει όλους τους πίνακες της βάσης των tests (κάθε test ξεκινάει από το μηδέν)
 *   - «ξεχνάει» το session (κανείς δεν είναι συνδεδεμένος)
 *
 * Τα αιτήματα ΔΕΝ περνάνε από πραγματικό server: φτιάχνουμε ένα new Request(...) και το
 * δίνουμε κατευθείαν στην App, ακριβώς όπως κάνει το public/index.php.
 */

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    // όλοι οι πίνακες που αδειάζουμε πριν από κάθε test
    public const TABLES = ['category_concepts', 'categories', 'rate_limits', 'users'];

    protected Services $services;
    protected Database $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->services = new Services(TEST_ENV_FILE);
        $this->db = $this->services->db;
        $_SESSION = [];
        // με FOREIGN_KEY_CHECKS = 0 αδειάζουμε τους πίνακες με όποια σειρά θέλουμε
        $this->db->run('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $table) {
            $this->db->run("TRUNCATE TABLE $table");
        }
        $this->db->run('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * Ένας νέος χρήστης με κωδικό "password123".
     */
    protected function makeUser(string $name = 'Παίκτης'): User
    {
        return $this->services->users->create($name, uniqid() . '@example.org', 'password123');
    }

    /**
     * Τα επόμενα αιτήματα γίνονται σαν να είναι συνδεδεμένος ο $user.
     */
    protected function actingAs(User $user): self
    {
        $_SESSION['user_id'] = $user->id();
        return $this;
    }

    protected function get(string $path): ApiResult
    {
        return $this->send('GET', $path, []);
    }

    protected function post(string $path, array $body = []): ApiResult
    {
        return $this->send('POST', $path, $body);
    }

    /**
     * Στέλνει ένα «ψεύτικο» αίτημα στην εφαρμογή, με το σωστό CSRF token
     * (όπως θα έκανε το React). Με $withCsrfToken = false το στέλνει χωρίς token.
     */
    protected function send(string $method, string $path, array $body, bool $withCsrfToken = true): ApiResult
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = 'test-token';
        }
        $headers = $withCsrfToken ? ['X-XSRF-TOKEN' => $_SESSION['csrf_token']] : [];
        $request = new Request($method, $path, $body, $headers);
        return new ApiResult($this->services->app()->handle($request));
    }
}