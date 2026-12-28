<?php

/*
 * GameView.php (Υποσυστήματα Γ και Δ)
 *
 * Φτιάχνει την «εικόνα» του παιχνιδιού που στέλνουμε στο frontend σε κάθε poll.
 *
 * ΠΡΟΣΟΧΗ (anti-cheat): εδώ και ΜΟΝΟ εδώ αποφασίζουμε τι βλέπει ο παίκτης.
 * Όσο ο γύρος είναι ανοιχτός ΔΕΝ στέλνουμε τη χρονιά, τον τίτλο ή το id της φωτογραφίας,
 * γιατί κάποιος θα μπορούσε να τα δει στα DevTools του browser. Η εικόνα δίνεται από μια
 * διεύθυνση του γύρου (/api/games/ΚΩΔΙΚΟΣ/rounds/1/image) που δεν λέει τίποτα για τη φωτογραφία.
 */

class GameView
{
    private Clock $clock;
    private PlayerRepository $players;
    private RoundRepository $rounds;
    private GuessRepository $guesses;
    private PhotoRepository $photos;
    private FavoriteRepository $favorites;
    private HighScoreRepository $highScores;

    public function __construct(
        Clock $clock,
        PlayerRepository $players,
        RoundRepository $rounds,
        GuessRepository $guesses,
        PhotoRepository $photos,
        FavoriteRepository $favorites,
        HighScoreRepository $highScores
    ) {
        $this->clock = $clock;
        $this->players = $players;
        $this->rounds = $rounds;
        $this->guesses = $guesses;
        $this->photos = $photos;
        $this->favorites = $favorites;
        $this->highScores = $highScores;
    }

    /**
     * Όλη η κατάσταση του παιχνιδιού, όπως τη βλέπει ο χρήστης $user.
     */
    public function build(Game $game, User $user): array
    {
        // πριν από την έναρξη δεν υπάρχει γύρος
        $round = $game->hasStarted() ? $this->rounds->current($game) : null;
        $view = $this->basics($game, $user);
        $view['players'] = $this->playerList($game, $user, $round);
        $view['round'] = $round === null ? null : $this->roundData($game, $round, $user);
        $view['reveal'] = null;
        $view['final'] = null;
        // η απάντηση φαίνεται μόνο στην αποκάλυψη και στο τέλος
        if ($game->isAnswerVisible() && $round !== null) {
            $view['reveal'] = $this->reveal($round, $user);
        }
        if ($game->isFinished()) {
            $view['final'] = $this->finalData($game, $user);
        }
        return $view;
    }

    /**
     * Τα βασικά στοιχεία του παιχνιδιού.
     */
    private function basics(Game $game, User $user): array
    {
        return [
            'code' => $game->code(),
            'status' => $game->status(),
            'version' => $game->version(),
            'isHost' => $game->isHostedBy($user),
            'currentRound' => $game->currentRound(),
            'totalRounds' => $game->totalRounds(),
            'roundSeconds' => $game->roundSeconds(),
            // η ώρα του server: με αυτήν το frontend διορθώνει το δικό του ρολόι (αν πάει λάθος)
            'serverTime' => $this->clock->nowMs(),
            'phaseEndsAt' => $this->clock->toMs($game->phaseEndsAt()),
            'source' => $game->source(),
            'mode' => $game->mode(),
        ];
    }

    /**
     * Η λίστα των παικτών με το σκορ τους και αν έχουν απαντήσει στον τωρινό γύρο.
     */
    private function playerList(Game $game, User $user, ?Round $round): array
    {
        $answered = $round === null ? [] : $this->guesses->userIdsOf($round);
        $list = [];
        foreach ($this->players->allWithNames($game) as $row) {
            $list[] = $this->playerData($game, $row, $user, in_array($row['user_id'], $answered));
        }
        return $list;
    }

    /**
     * Ένας παίκτης της λίστας ($row = γραμμή του game_players μαζί με όνομα και χρώμα).
     */
    private function playerData(Game $game, array $row, User $user, bool $hasAnswered): array
    {
        return [
            'id' => (int) $row['user_id'],
            'name' => $row['name'],
            'color' => $row['color'],
            'score' => (int) $row['score'],
            'rank' => $row['final_rank'] === null ? null : (int) $row['final_rank'],
            'hasAnswered' => $hasAnswered,
            'isHost' => $game->isHostId((int) $row['user_id']),
            'isMe' => (int) $row['user_id'] === $user->id(),
            'hasLeft' => $row['left_at'] !== null,
        ];
    }

    /**
     * Ο τωρινός γύρος: ΜΟΝΟ ο αριθμός, η διεύθυνση της εικόνας και η δική μου απάντηση.
     */
    private function roundData(Game $game, Round $round, User $user): array
    {
        return [
            'number' => $round->number(),
            'imageUrl' => '/api/games/' . $game->code() . '/rounds/' . $round->number() . '/image',
            'myGuess' => $this->myGuess($round->id(), $user)['year'],
        ];
    }

    /**
     * Η αποκάλυψη: η σωστή χρονιά, τα στοιχεία της φωτογραφίας και οι απαντήσεις όλων.
     */
    private function reveal(Round $round, User $user): array
    {
        $photo = $this->photos->find($round->photoId());
        $data = $photo->revealData();
        // την έχω ήδη στα αγαπημένα μου;
        $data['isFavorite'] = $this->favorites->has($user, $photo->id());
        $data['results'] = [];
        foreach ($this->guesses->resultsWithNames($round) as $row) {
            $data['results'][] = $this->resultData($row);
        }
        return $data;
    }

    /**
     * Μία απάντηση: ποιος, τι απάντησε, πόσο έξω έπεσε και πόσους πόντους πήρε.
     * (στις «κενές» απαντήσεις η χρονιά και η διαφορά είναι null)
     */
    private function resultData(array $row): array
    {
        return [
            'userId' => (int) $row['user_id'],
            'name' => $row['name'],
            'color' => $row['color'],
            'guessedYear' => $row['guessed_year'] === null ? null : (int) $row['guessed_year'],
            'diff' => $row['diff'] === null ? null : (int) $row['diff'],
            'points' => (int) $row['points'],
        ];
    }

    /**
     * Στο τέλος: όλοι οι γύροι και, στο solo, αν ο παίκτης ξεπέρασε το ρεκόρ του.
     * (στο solo δεν δείχνουμε «νικητή», αφού παίζει μόνος του)
     */
    private function finalData(Game $game, User $user): array
    {
        $solo = $game->isSolo() ? $this->highScores->soloResult($game) : null;
        return ['rounds' => $this->allRounds($game, $user), 'solo' => $solo];
    }

    /**
     * Όλοι οι γύροι του παιχνιδιού με τη σωστή χρονιά και τη δική μου απάντηση.
     */
    private function allRounds(Game $game, User $user): array
    {
        // τα αγαπημένα μου τα διαβάζουμε μία φορά, όχι ξεχωριστά για κάθε γύρο
        $favoriteIds = $this->favorites->photoIdsOf($user);
        $list = [];
        foreach ($this->rounds->allWithPhotos($game) as $row) {
            $list[] = $this->roundSummary($row, $user, in_array($row['photo_id'], $favoriteIds));
        }
        return $list;
    }

    /**
     * Ένας γύρος της τελικής οθόνης ($row = γραμμή του rounds μαζί με χρονιά και τίτλο).
     */
    private function roundSummary(array $row, User $user, bool $isFavorite): array
    {
        $mine = $this->myGuess((int) $row['id'], $user);
        return [
            'number' => (int) $row['number'],
            'year' => (int) $row['year'],
            'title' => $row['title'],
            'photoId' => (int) $row['photo_id'],
            'isFavorite' => $isFavorite,
            'myGuess' => $mine['year'],
            'myPoints' => $mine['points'],
        ];
    }

    /**
     * Η δική μου απάντηση σε έναν γύρο: η χρονιά (null αν δεν απάντησα) και οι πόντοι.
     */
    private function myGuess(int $roundId, User $user): array
    {
        $guess = $this->guesses->of($roundId, $user);
        if ($guess === null || $guess['guessed_year'] === null) {
            return ['year' => null, 'points' => $guess === null ? 0 : (int) $guess['points']];
        }
        return ['year' => (int) $guess['guessed_year'], 'points' => (int) $guess['points']];
    }
}
