<?php
/*
* RoundRepository.php (Υποσύστημα Δ: gameplay)
*
* Οι γύροι κάθε παιχνιδιού (ο πίνακας rounds). Επιστρέφει αντικείμενα Round.
*/
class RoundRepository
{
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    public function create(Game $game, int $number, Photo $photo): void
    {
        $this->db->run('INSERT INTO rounds (game_id, number, photo_id) VALUES (?, ?, ?)', [
            $game->id(),
            $number,
            $photo->id()
        ]);
    }
    /**
     * Ο γύρος με αυτόν τον αριθμό (ή null αν δεν υπάρχει).
     */
    public function findByNumber(Game $game, int $number): ?Round
    {
        $row = $this->db->one('SELECT * FROM rounds WHERE game_id = ? AND number = ?', [$game->id(), $number]);
        return $row === null ? null : new Round($row);
    }
    /**
     * Ο γύρος που παίζεται τώρα (ή null πριν από την έναρξη).
     */
    public function current(Game $game): ?Round
    {
        return $this->findByNumber($game, $game->currentRound());
    }
    public function markStarted(Game $game, int $number): void
    {
        $this->db->run(
            'UPDATE rounds SET started_at = ? WHERE game_id = ? AND number = ?',
            [$this->clock->dateTime(), $game->id(), $number]
        );
    }
    public function markRevealed(Round $round): void
    {
        $this->db->run('UPDATE rounds SET revealed_at = ? WHERE id = ?', [$this->clock->dateTime(), $round->id()]);
    }
    /**
     * Όλοι οι γύροι του παιχνιδιού μαζί με τη χρονιά και τον τίτλο της φωτογραφίας τους
     * (μόνο για την τελική οθόνη, όταν όλα έχουν αποκαλυφθεί).
     */
    public function allWithPhotos(Game $game): array
    {
        return $this->db->all(
            'SELECT r.*, p.year, p.title FROM rounds r
JOIN photos p ON p.id = r.photo_id
WHERE r.game_id = ? ORDER BY r.number',
            [$game->id()]
        );
    }
}
