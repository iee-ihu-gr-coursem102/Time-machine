<?php

/*
 * Lobby.php (Υποσύστημα Γ: lobby)
 *
 * Δημιουργία παιχνιδιού, είσοδος παικτών με τον κωδικό, αποχώρηση.
 * Όποιος φτιάχνει το παιχνίδι γίνεται ο «host» του.
 */

class Lobby
{
    // τα γράμματα του κωδικού: χωρίς I, L, O, 0 και 1, που μπερδεύονται μεταξύ τους
    private const CODE_LETTERS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const CODE_LENGTH = 6;

    private Database $db;
    private GameRepository $games;
    private PlayerRepository $players;
    private GameEngine $engine;

    public function __construct(Database $db, GameRepository $games, PlayerRepository $players, GameEngine $engine)
    {
        $this->db = $db;
        $this->games = $games;
        $this->players = $players;
        $this->engine = $engine;
    }

    /**
     * Φτιάχνει νέο παιχνίδι (σε φάση waiting) και βάζει μέσα τον host. Επιστρέφει τον κωδικό.
     */
    public function create(User $host, GameSettings $settings): string
    {
        $code = $this->newCode();
        $gameId = $this->games->create($code, $host, $settings);
        $this->addPlayer($gameId, $host->id());
        return $code;
    }

    /**
     * Ο χρήστης μπαίνει στο lobby με τον κωδικό.
     */
    public function join(Game $game, User $user): void
    {
        // ήταν ήδη μέσα (ή είχε φύγει και ξαναμπαίνει): δεν χρειάζεται κάτι άλλο
        if ($this->players->rejoin($game, $user)) {
            return;
        }
        $game->checkCanJoin($this->players->countActive($game));
        $this->addPlayer($game->id(), $user->id());
    }

    /**
     * Ο παίκτης φεύγει από το παιχνίδι.
     */
    public function leave(Game $game, User $user): void
    {
        $this->db->begin();
        $locked = $this->games->lock($game->id());
        $this->players->markLeft($locked, $user);
        $this->games->bumpVersion($locked->id());
        $this->handOverHost($locked, $user);
        // ίσως όσοι έμειναν έχουν ήδη απαντήσει όλοι: τότε κάνουμε αποκάλυψη
        $this->engine->revealIfEveryoneAnswered($this->games->find($locked->id()));
        $this->db->commit();
    }

    /**
     * Αν έφυγε ο host, host γίνεται ο παίκτης που μπήκε πιο νωρίς.
     * Αν δεν έμεινε κανείς, το παιχνίδι εγκαταλείπεται (abandoned).
     */
    private function handOverHost(Game $game, User $leaving): void
    {
        if (!$game->isHostedBy($leaving)) {
            return;
        }
        $remaining = $this->players->activeUserIds($game);
        if (count($remaining) === 0) {
            $this->games->setStatus($game, Game::ABANDONED, null);
            return;
        }
        $this->games->setHost($game, (int) $remaining[0]);
    }

    private function addPlayer(int $gameId, int $userId): void
    {
        $this->players->add($gameId, $userId);
        $this->games->bumpVersion($gameId);
    }

    /**
     * Ένας νέος κωδικός 6 χαρακτήρων που δεν τον έχει άλλο παιχνίδι.
     * Αν (σπάνια) βγει κωδικός που υπάρχει ήδη, δοκιμάζουμε ξανά.
     */
    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                // το random_int δίνει «ασφαλείς» τυχαίους αριθμούς, δεν μπορεί να τους μαντέψει κανείς
                $code = $code . self::CODE_LETTERS[random_int(0, strlen(self::CODE_LETTERS) - 1)];
            }
        } while ($this->games->codeExists($code));
        return $code;
    }
}
