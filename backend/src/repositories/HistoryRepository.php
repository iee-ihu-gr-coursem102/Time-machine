<?php

/*
 * HistoryRepository.php (Υποσύστημα Δ: ιστορικό, FR-20)
 *
 * Τα προηγούμενα παιχνίδια ενός παίκτη, για τον πίνακα «Ιστορικό παιχνιδιών» στο προφίλ.
 * Μετράνε μόνο τα παιχνίδια που τελείωσαν (status = finished).
 */

class HistoryRepository
{
    // πόσα παιχνίδια δείχνουμε το πολύ (τα πιο πρόσφατα)
    public const MAX_GAMES = 30;

    /*
     * Τα τελειωμένα παιχνίδια ενός χρήστη, τα πιο πρόσφατα πρώτα.
     * Τα LEFT JOIN φέρνουν το όνομα της κατηγορίας ή τον τίτλο του πακέτου, αν υπάρχουν.
     * Η υπο-ερώτηση (SELECT COUNT(*) ...) μετράει πόσοι παίκτες έπαιξαν σε κάθε παιχνίδι.
     */
    private const GAMES_SQL = "SELECT g.code, g.mode, g.total_rounds, g.source, g.updated_at, c.name AS category_name,
            pk.title AS pack_title, gp.score, gp.final_rank,
            (SELECT COUNT(*) FROM game_players other WHERE other.game_id = g.id) AS player_count
        FROM game_players gp
        JOIN games g ON g.id = gp.game_id
        LEFT JOIN categories c ON c.id = g.category_id
        LEFT JOIN packs pk ON pk.id = g.pack_id
        WHERE gp.user_id = ? AND g.status = 'finished'
        ORDER BY g.updated_at DESC, g.id DESC";

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Τα τελειωμένα παιχνίδια του χρήστη (το πολύ MAX_GAMES), έτοιμα για το frontend.
     */
    public function gamesOf(User $user): array
    {
        $rows = $this->db->all(self::GAMES_SQL . ' LIMIT ' . self::MAX_GAMES, [$user->id()]);
        $games = [];
        foreach ($rows as $row) {
            $games[] = $this->gameData($row);
        }
        return $games;
    }

    /**
     * Πόσα παιχνίδια έχει τελειώσει ο χρήστης (όλα, όχι μόνο τα 30 της λίστας).
     */
    public function countFinished(User $user): int
    {
        return (int) $this->db->value(
            "SELECT COUNT(*) FROM game_players gp JOIN games g ON g.id = gp.game_id
             WHERE gp.user_id = ? AND g.status = 'finished'",
            [$user->id()]
        );
    }

    /**
     * Μία γραμμή του ιστορικού, έτοιμη για το frontend.
     */
    private function gameData(array $row): array
    {
        return [
            'code' => $row['code'],
            'mode' => $row['mode'],
            'totalRounds' => (int) $row['total_rounds'],
            'source' => $row['source'],
            'categoryName' => $row['category_name'],
            'packTitle' => $row['pack_title'],
            'players' => (int) $row['player_count'],
            'score' => (int) $row['score'],
            // στο solo δεν υπάρχει θέση (είναι πάντα 1ος), οπότε στέλνουμε null
            'rank' => $row['mode'] === 'solo' || $row['final_rank'] === null ? null : (int) $row['final_rank'],
            'date' => gmdate('c', strtotime($row['updated_at'] . ' UTC')),
        ];
    }
}
