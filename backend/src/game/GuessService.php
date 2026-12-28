<?php

/*
 * GuessService.php (Υποσύστημα Δ: gameplay)
 *
 * Η απάντηση ενός παίκτη σε έναν γύρο. Κανόνες:
 * - μόνο όσο ο γύρος είναι ανοιχτός (όχι μετά τη λήξη του χρόνου)
 * - μία απάντηση ανά γύρο (τη δεύτερη την απορρίπτουμε)
 * Οι πόντοι υπολογίζονται ΕΔΩ, στον server. Ο browser δεν ξέρει τη σωστή χρονιά.
 */

class GuessService
{
    private Database $db;
    private GameRepository $games;
    private RoundRepository $rounds;
    private GuessRepository $guesses;
    private PhotoRepository $photos;
    private GameEngine $engine;
    private ScoringStrategy $scoring;

    public function __construct(
        Database $db,
        GameRepository $games,
        RoundRepository $rounds,
        GuessRepository $guesses,
        PhotoRepository $photos,
        GameEngine $engine,
        ScoringStrategy $scoring
    ) {
        $this->db = $db;
        $this->games = $games;
        $this->rounds = $rounds;
        $this->guesses = $guesses;
        $this->photos = $photos;
        $this->engine = $engine;
        $this->scoring = $scoring;
    }

    public function submit(Game $game, User $user, int $year): void
    {
        $this->db->begin();
        // πρώτα κοιτάμε την ώρα: αν ο χρόνος έληξε, ο γύρος κλείνει εδώ
        $locked = $this->engine->applyTimeRules($this->games->lock($game->id()));
        if (!$locked->isRoundActive()) {
            throw new ApiError(409, 'Ο γύρος έχει κλείσει.');
        }
        $this->save($locked, $user, $year);
        $this->engine->revealIfEveryoneAnswered($locked);
        $this->db->commit();
    }

    /**
     * Γράφει την απάντηση με τη διαφορά από τη σωστή χρονιά και τους πόντους της.
     */
    private function save(Game $game, User $user, int $year): void
    {
        $round = $this->rounds->current($game);
        if ($this->guesses->of($round->id(), $user) !== null) {
            throw new ApiError(409, 'Έχεις ήδη απαντήσει σε αυτόν τον γύρο.');
        }
        $correctYear = $this->photos->find($round->photoId())->year();
        $diff = abs($year - $correctYear);
        $this->guesses->add($round, $user->id(), $year, $diff, $this->scoring->points($diff));
    }
}
