<?php

/*
 * TestCase.php
 *
 * Η «βάση» όλων των tests μας. Πριν από ΚΑΘΕ test:
 *   - φτιάχνει από την αρχή όλα τα αντικείμενα της εφαρμογής (new Services), με ένα
 *     FakeHttpClient ώστε οι εικόνες να μην κατεβαίνουν από το internet
 *   - αδειάζει όλους τους πίνακες της βάσης των tests (κάθε test ξεκινάει από το μηδέν)
 *   - «ξεχνάει» τον συνδεδεμένο χρήστη
 *
 * Και έχει βοηθητικές μεθόδους: makeUser(), makePhoto(), actingAs(), get(), post() κλπ.
 * Τα αιτήματα δεν περνάνε από πραγματικό server: φτιάχνουμε ένα new Request(...) και το
 * δίνουμε κατευθείαν στην App, ακριβώς όπως κάνει το public/index.php.
 */

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    // όλοι οι πίνακες που αδειάζουμε πριν από κάθε test
    public const TABLES = [
        'reports',
        'favorites',
        'user_decade_stats',
        'high_scores',
        'guesses',
        'rounds',
        'game_players',
        'games',
        'pack_photo',
        'packs',
        'photo_category',
        'photos',
        'providers',
        'category_concepts',
        'categories',
        'rate_limits',
        'users',
    ];

    // όλα τα αντικείμενα της εφαρμογής (καινούργια σε κάθε test)
    protected Services $services;
    // συντόμευση για το $this->services->db
    protected Database $db;
    // το «ψεύτικο» internet των tests (βλ. FakeHttpClient.php)
    protected FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new FakeHttpClient();
        $this->services = new Services(TEST_ENV_FILE, $this->http);
        $this->db = $this->services->db;
        $_SESSION = [];
        // με το FOREIGN_KEY_CHECKS = 0 μπορούμε να αδειάσουμε τους πίνακες με όποια σειρά θέλουμε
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
        // cost 4: πιο γρήγορη (και πιο αδύναμη) κρυπτογράφηση, φτάνει για τα tests
        $hash = password_hash('password123', PASSWORD_DEFAULT, ['cost' => 4]);
        $id = $this->db->insert(
            'INSERT INTO users (name, email, password) VALUES (?, ?, ?)',
            [$name, uniqid() . '@example.org', $hash]
        );
        return $this->services->users->findById($id);
    }


    /**
     * Μια φωτογραφία της χρονιάς $year.
     */
    protected function makePhoto(int $year): Photo
    {
        $id = $this->db->insert(
            'INSERT INTO photos (europeana_id, title, year, decade, europeana_url, image_source_url)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                '/test/' . uniqid(),
                "Δοκιμαστική φωτογραφία $year",
                $year,
                intdiv($year, 10) * 10,
                'https://www.europeana.eu/item/test',
                'https://images.example.org/photo.jpg'
            ]
        );
        return $this->services->photos->find($id);
    }

    /**
     * Ένας νέος χρήστης με ρόλο διαχειριστή.
     */
    protected function makeAdmin(string $name = 'Διαχειριστής'): User
    {
        $admin = $this->makeUser($name);
        $this->db->run('UPDATE users SET role = ? WHERE id = ?', [User::ADMIN, $admin->id()]);
        return $this->services->users->findById($admin->id());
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

    protected function put(string $path, array $body = []): ApiResult
    {
        return $this->send('PUT', $path, $body);
    }

    protected function delete(string $path): ApiResult
    {
        return $this->send('DELETE', $path, []);
    }

    /**
     * Στέλνει ένα «ψεύτικο» αίτημα στην εφαρμογή. Βάζουμε και το σωστό token CSRF,
     * όπως θα έκανε το React (το test για το CSRF το στέλνει χωρίς token).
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

    /**
     * Ο παίκτης φτιάχνει ένα παιχνίδι solo με 10 γύρους και το ξεκινάει. Επιστρέφει τον κωδικό.
     */
    protected function startGame(User $host): string
    {
        $code = $this->createGame($host, 'solo');
        $this->actingAs($host)->post("/api/games/$code/start")->assertOk();
        return $code;
    }

    /**
     * Φτιάχνει παιχνίδι (χωρίς να το ξεκινήσει) με τυχαίες φωτογραφίες. Επιστρέφει τον κωδικό.
     */
    protected function createGame(User $host, string $mode, int $rounds = 10): string
    {
        $settings = ['mode' => $mode, 'source' => 'random', 'total_rounds' => $rounds];
        return $this->actingAs($host)->post('/api/games', $settings)->assertStatus(201)->json('code');
    }

    /**
     * Ο παίκτης παίζει όλους τους γύρους απαντώντας πάντα $year, μέχρι να τελειώσει το παιχνίδι.
     */
    protected function playAllRounds(User $player, string $code, int $year): ApiResult
    {
        $totalRounds = $this->actingAs($player)->get("/api/games/$code/state")->json('totalRounds');
        for ($round = 1; $round <= $totalRounds; $round++) {
            $this->actingAs($player)->post("/api/games/$code/guesses", ['year' => $year])->assertOk();
            $this->actingAs($player)->post("/api/games/$code/next")->assertOk();
        }
        return $this->actingAs($player)->get("/api/games/$code/state");
    }
}
