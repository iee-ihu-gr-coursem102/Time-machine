<?php

/*
 * GameEngine.php (Υποσύστημα Γ: lobby και συγχρονισμός)
 *
 * Η «μηχανή» που αλλάζει τη φάση του παιχνιδιού (βλ. τις φάσεις στο models/Game.php).
 *
 * ΜΟΝΟ ο server αποφασίζει πότε τελειώνει ένας γύρος. Δεν έχουμε κάποιο πρόγραμμα που τρέχει
 * συνέχεια στο παρασκήνιο: κάθε φορά που έρχεται ένα αίτημα (το poll κάθε 1 δευτερόλεπτο
 * ή μια απάντηση), κοιτάμε την ώρα και, αν έληξε ο χρόνος, προχωράμε το παιχνίδι.
 *
 * Όλες οι αλλαγές γίνονται μέσα σε transaction ($db->begin() ... $db->commit()) με το παιχνίδι
 * κλειδωμένο ($games->lock()), ώστε αν έρθουν δύο αιτήματα μαζί να μην προχωρήσει δύο φορές.
 */

class GameEngine
{
    private Database $db;
    private Clock $clock;
    private GameRepository $games;
    private PlayerRepository $players;
    private RoundRepository $rounds;
    private GuessRepository $guesses;
    private PhotoRepository $photos;
    private RoundMaker $roundMaker;
    private DecadeStatsRepository $stats;
    private HighScoreRepository $highScores;

    public function __construct(
        Database $db,
        Clock $clock,
        GameRepository $games,
        PlayerRepository $players,
        RoundRepository $rounds,
        GuessRepository $guesses,
        PhotoRepository $photos,
        RoundMaker $roundMaker,
        DecadeStatsRepository $stats,
        HighScoreRepository $highScores
    ) {
        $this->db = $db;
        $this->clock = $clock;
        $this->games = $games;
        $this->players = $players;
        $this->rounds = $rounds;
        $this->guesses = $guesses;
        $this->photos = $photos;
        $this->roundMaker = $roundMaker;
        $this->stats = $stats;
        $this->highScores = $highScores;
    }

    /**
     * Ο host πατάει «Έναρξη»: φτιάχνουμε τους γύρους και ανοίγουμε τον πρώτο.
     */
    public function start(Game $game): void
    {
        $this->db->begin();
        $locked = $this->games->lock($game->id());
        $locked->checkCanStart($this->players->countActive($locked));
        $created = $this->roundMaker->prepare($locked);
        if ($created === 0) {
            throw new ApiError(422, 'Δεν βρέθηκαν φωτογραφίες για αυτό το παιχνίδι.');
        }
        $this->games->setTotalRounds($locked, $created);
        $this->openRound($locked, 1);
        $this->db->commit();
    }

    /**
     * Το καλεί το poll: αν έληξε ο χρόνος της τωρινής φάσης, προχωράμε στην επόμενη.
     * Επιστρέφει το παιχνίδι όπως είναι μετά.
     */
    public function advance(Game $game): Game
    {
        $this->db->begin();
        $fresh = $this->applyTimeRules($this->games->lock($game->id()));
        $this->db->commit();
        return $fresh;
    }

    /**
     * Οι κανόνες του χρόνου (πρέπει να τρέχει με κλειδωμένο το παιχνίδι):
     * - έληξε ο χρόνος του γύρου      -> αποκάλυψη της απάντησης
     * - έληξε ο χρόνος της αποκάλυψης -> επόμενος γύρος ή τέλος
     * Επιστρέφει το παιχνίδι ξαναδιαβασμένο από τη βάση.
     */
    public function applyTimeRules(Game $game): Game
    {
        if (!$this->clock->hasPassed($game->phaseEndsAt())) {
            return $game;
        }
        if ($game->isRoundActive()) {
            $this->revealRound($game);
        } elseif ($game->isInReveal()) {
            $this->nextRoundOrFinish($game);
        }
        return $this->games->find($game->id());
    }

    /**
     * Αν απάντησαν ΟΛΟΙ οι παίκτες που είναι μέσα, δεν περιμένουμε να λήξει ο χρόνος.
     */
    public function revealIfEveryoneAnswered(Game $game): void
    {
        if (!$game->isRoundActive()) {
            return;
        }
        $answered = count($this->guesses->userIdsOf($this->rounds->current($game)));
        if ($answered >= $this->players->countActive($game)) {
            $this->revealRound($game);
        }
    }

    /**
     * Ο host πατάει «Επόμενος γύρος» χωρίς να περιμένει τα 15 δευτερόλεπτα της αποκάλυψης.
     */
    public function skipReveal(Game $game): void
    {
        $this->db->begin();
        $locked = $this->games->lock($game->id());
        if ($locked->isInReveal()) {
            $this->nextRoundOrFinish($locked);
        }
        $this->db->commit();
    }

    /**
     * Ανοίγει τον γύρο $number: ξεκινάει το χρονόμετρο.
     */
    private function openRound(Game $game, int $number): void
    {
        $this->games->openRound($game, $number);
        $this->rounds->markStarted($game, $number);
    }

    /**
     * Κλείνει τον γύρο: όσοι δεν απάντησαν παίρνουν 0, μοιράζονται οι πόντοι και φαίνεται η χρονιά.
     */
    private function revealRound(Game $game): void
    {
        $round = $this->rounds->current($game);
        $this->addMissingGuesses($game, $round);
        $this->players->addRoundPoints($game, $round);
        $this->rounds->markRevealed($round);
        $this->games->setStatus($game, Game::REVEAL, $game->revealSeconds());
        $this->stats->recordRound($round, $this->photos->find($round->photoId()));
    }

    /**
     * Όσοι παίκτες δεν απάντησαν παίρνουν μια «κενή» απάντηση με 0 πόντους.
     */
    private function addMissingGuesses(Game $game, Round $round): void
    {
        $answered = $this->guesses->userIdsOf($round);
        foreach ($this->players->activeUserIds($game) as $userId) {
            if (!in_array($userId, $answered)) {
                $this->guesses->add($round, (int) $userId, null, null, 0);
            }
        }
    }

    /**
     * Μετά την αποκάλυψη: αν υπάρχει κι άλλος γύρος τον ανοίγουμε, αλλιώς τέλος.
     */
    private function nextRoundOrFinish(Game $game): void
    {
        if ($game->hasMoreRounds()) {
            $this->openRound($game, $game->currentRound() + 1);
        } else {
            $this->finish($game);
        }
    }

    /**
     * Τέλος παιχνιδιού: η τελική κατάταξη (1ος, 2ος...) με βάση το σκορ.
     * Στο solo δεν υπάρχει «νικητής»: κοιτάμε αν ο παίκτης έκανε νέο ρεκόρ.
     */
    private function finish(Game $game): void
    {
        $this->players->rankByScore($game);
        $this->games->setStatus($game, Game::FINISHED, null);
        if ($game->isSolo()) {
            $this->highScores->recordSoloScore($game);
        }
    }
}
