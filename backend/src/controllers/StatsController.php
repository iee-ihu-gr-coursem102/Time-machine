<?php

/*
 * StatsController.php (Υποσυστήματα Δ και ΣΤ: ιστορικό και στατιστικά, FR-20 και FR-29)
 *
 * GET /api/me/stats   τα στατιστικά ανά δεκαετία, τα συνολικά και τα ρεκόρ
 * GET /api/me/games   τα προηγούμενα παιχνίδια (ιστορικό)
 *
 * Κάθε χρήστης βλέπει μόνο τα δικά του (τον βρίσκουμε από το session).
 */

class StatsController extends Controller
{
    private DecadeStatsRepository $decadeStats;
    private HighScoreRepository $highScores;
    private HistoryRepository $history;

    public function __construct(Auth $auth, DecadeStatsRepository $decadeStats, HighScoreRepository $highScores, HistoryRepository $history)
    {
        parent::__construct($auth);
        $this->decadeStats = $decadeStats;
        $this->highScores = $highScores;
        $this->history = $history;
    }

    /**
     * GET /api/me/stats
     */
    public function stats(Request $request): Response
    {
        $user = $this->user();
        $report = new DecadeReport($this->decadeStats->rowsOf($user), $this->decadeStats->averageDiffOfAll());
        $totals = $report->totals();
        $totals['games'] = $this->history->countFinished($user);
        $data = $report->toArray();
        $data['totals'] = $totals;
        $data['records'] = $this->highScores->recordsOf($user);
        return Response::json($data);
    }

    /**
     * GET /api/me/games
     */
    public function games(Request $request): Response
    {
        return Response::json(['games' => $this->history->gamesOf($this->user())]);
    }
}
