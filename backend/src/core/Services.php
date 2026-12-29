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
    public readonly Logger $logger;
    public readonly HttpClient $http;
    public readonly Session $session;
    public readonly Auth $auth;
    // ---------------- repositories (ένα για κάθε πίνακα ή ομάδα πινάκων)
    public readonly UserRepository $users;
    public readonly CategoryRepository $categories;
    public readonly PhotoRepository $photos;
    public readonly ProviderRepository $providers;
    public readonly GameRepository $games;
    public readonly PlayerRepository $players;
    public readonly RoundRepository $rounds;
    public readonly GuessRepository $guesses;
    public readonly HighScoreRepository $highScores;
    public readonly DecadeStatsRepository $decadeStats;
    public readonly FavoriteRepository $favorites;
    public readonly ReportRepository $reports;
    public readonly PackRepository $packs;
    public readonly HistoryRepository $history;
    // ---------------- Europeana και εικόνες
    public readonly EuropeanaClient $europeana;
    public readonly ImageStore $images;
    public readonly PhotoHarvester $harvester;
    public readonly ConceptSync $conceptSync;
    public readonly EuropeanaSearch $europeanaSearch;
    // ---------------- το παιχνίδι
    public readonly RoundMaker $roundMaker;
    public readonly GameEngine $engine;
    public readonly Lobby $lobby;
    public readonly GuessService $guessService;
    public readonly GameView $gameView;
    // ---------------- κατάλογος
    public readonly ReportService $reportService;
    public readonly PackPhotoService $packPhotos;
    public readonly Seeder $seeder;
    /**
     * @param string $envFile το αρχείο .env
     * @param HttpClient|null $http με τι κατεβάζουμε από το internet. Στα tests δίνουμε
     * ένα FakeHttpClient· κανονικά (null) το CurlHttpClient.
     */
    public function __construct(string $envFile, ?HttpClient $http = null)
    {
        // ο φάκελος backend/ (δύο φακέλους πάνω από το src/core)
        $backend = dirname(__DIR__, 2);
        $this->config = new Config($envFile);
        $this->clock = new Clock();
        $this->db = new Database($this->config);
        $this->logger = new Logger($backend . '/storage/logs');
        $this->http = $http ?? new CurlHttpClient();
        $this->session = new Session();
        $this->buildRepositories();
        $this->buildEuropeana($this->config->get('STORAGE_PATH', $backend . '/storage'));
        $this->buildGame();
        $this->reportService = new ReportService($this->db, $this->reports, $this->photos);
        $this->europeanaSearch = new EuropeanaSearch($this->europeana, $this->categories, $this->providers);
        $this->packPhotos = new PackPhotoService(
            $this->db,
            $this->europeana,
            $this->photos,
            $this->providers,
            $this->packs
        );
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
        return new App(
            $router,
            $this->session,
            new Csrf($this->session),
            $this->db,
            $this->logger,
            $this->config
        );
    }
    private function buildRepositories(): void
    {
        $this->users = new UserRepository($this->db);
        $this->categories = new CategoryRepository($this->db);
        $this->photos = new PhotoRepository($this->db, $this->clock);
        $this->providers = new ProviderRepository($this->db, $this->clock);
        $this->games = new GameRepository($this->db, $this->clock);
        $this->players = new PlayerRepository($this->db, $this->clock);
        $this->rounds = new RoundRepository($this->db, $this->clock);
        $this->guesses = new GuessRepository($this->db, $this->clock);
        $this->highScores = new HighScoreRepository($this->db, $this->clock);
        $this->decadeStats = new DecadeStatsRepository($this->db, $this->clock, $this->guesses);
        $this->favorites = new FavoriteRepository($this->db, $this->clock);
        $this->reports = new ReportRepository($this->db, $this->clock);
        $this->packs = new PackRepository($this->db, $this->clock);
        $this->history = new HistoryRepository($this->db);
        $this->auth = new Auth($this->session, $this->users);
    }
    private function buildEuropeana(string $storage): void
    {
        $this->europeana = new EuropeanaClient($this->http, $this->config);
        $this->images = new ImageStore($this->http, $this->photos, $storage);
        $this->harvester = new PhotoHarvester($this->europeana, $this->photos, $this->providers, new
            RelevanceScorer());
        $this->conceptSync = new ConceptSync($this->europeana, $this->categories);
    }
    private function buildGame(): void
    {
        // οι πηγές φωτογραφιών, με το όνομα που στέλνει η φόρμα «Νέο παιχνίδι» (Strategy)
        $sources = [
            RandomPhotoSource::NAME => new RandomPhotoSource($this->db),
            CategoryPhotoSource::NAME => new CategoryPhotoSource($this->db),
            PackPhotoSource::NAME => new PackPhotoSource($this->db, $this->photos),
        ];
        $this->roundMaker = new RoundMaker($this->rounds, $this->photos, $this->images, $sources);
        $this->engine = new GameEngine(
            $this->db,
            $this->clock,
            $this->games,
            $this->players,
            $this->rounds,
            $this->guesses,
            $this->photos,
            $this->roundMaker,
            $this->decadeStats,
            $this->highScores
        );
        $this->lobby = new Lobby($this->db, $this->games, $this->players, $this->engine);
        $this->guessService = new GuessService(
            $this->db,
            $this->games,
            $this->rounds,
            $this->guesses,
            $this->photos,
            $this->engine,
            new ExponentialScoring()
        );
        $this->gameView = new GameView(
            $this->clock,
            $this->players,
            $this->rounds,
            $this->guesses,
            $this->photos,
            $this->favorites,
            $this->highScores
        );
    }
    /**
     * Ένα νέο όριο προσπαθειών (για τους controllers που το χρειάζονται).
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
    public function imageController(): ImageController
    {
        return new ImageController($this->auth, $this->games, $this->players, $this->photos, $this->images);
    }
    public function gameController(): GameController
    {
        return new GameController(
            $this->auth,
            $this->db,
            $this->games,
            $this->players,
            $this->lobby,
            $this->engine,
            $this->guessService,
            $this->gameView
        );
    }

    public function favoriteController(): FavoriteController
    {
        return new FavoriteController($this->auth, $this->photos, $this->favorites);
    }

    public function reportController(): ReportController
    {
        return new ReportController(
            $this->auth,
            $this->db,
            $this->photos,
            $this->reportService,
            $this->rateLimiter()
        );
    }

    public function profileController(): ProfileController
    {
        return new ProfileController($this->auth, $this->db, $this->users);
    }

    public function packController(): PackController
    {
        return new PackController($this->auth, $this->db, $this->packs);
    }

    public function packPhotoController(): PackPhotoController
    {
        return new PackPhotoController(
            $this->auth,
            $this->db,
            $this->packs,
            $this->packPhotos,
            $this->rateLimiter()
        );
    }

    public function europeanaController(): EuropeanaController
    {
        return new EuropeanaController(
            $this->auth,
            $this->db,
            $this->europeanaSearch,
            $this->images,
            $this->rateLimiter()
        );
    }

    public function adminUserController(): AdminUserController
    {
        return new AdminUserController($this->auth, $this->db, $this->users);
    }

    public function statsController(): StatsController
    {
        return new StatsController($this->auth, $this->decadeStats, $this->highScores, $this->history);
    }
}
