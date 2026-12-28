<?php
/*
* GameSettings.php (Υποσύστημα Γ)
*
* Οι ρυθμίσεις ενός νέου παιχνιδιού, όπως τις διάλεξε ο χρήστης στη φόρμα «Νέο παιχνίδι»
* (με προεπιλογές για όσα δεν συμπλήρωσε). Η φόρμα έχει ήδη ελεγχθεί στον GameController.
*/
class GameSettings
{
    private string $mode;
    private string $source;
    private ?int $categoryId;
    private ?int $packId;
    private int $totalRounds;
    private int $roundSeconds;
    public function __construct(Request $request)
    {
        $this->mode = $request->input('mode') === Game::SOLO ? Game::SOLO : Game::MULTI;
        $this->source = $request->input('source');
        // η κατηγορία μετράει μόνο αν ο χρήστης διάλεξε «κατηγορία» (το ίδιο και το πακέτο)
        $isCategory = $this->source === CategoryPhotoSource::NAME;
        $this->categoryId = $isCategory ? (int) $request->input('category_id') : null;
        $isPack = $this->source === PackPhotoSource::NAME;
        $this->packId = $isPack ? (int) $request->input('pack_id') : null;
        $this->totalRounds = (int) $request->input('total_rounds', 10);
        $this->roundSeconds = (int) $request->input('round_seconds', 45);
    }
    /**
     * Οι τιμές για το INSERT στον πίνακα games (με τη σειρά που τις θέλει το GameRepository).
     */
    public function values(): array
    {
        return [
            $this->mode,
            $this->totalRounds,
            $this->roundSeconds,
            $this->maxPlayers(),
            $this->source,
            $this->categoryId,
            $this->packId
        ];
    }
    /**
     * Στο solo χωράει μόνο ένας, στο «εναντίον άλλων» μέχρι 8.
     */
    private function maxPlayers(): int
    {
        return $this->mode === Game::SOLO ? 1 : 8;
    }
}
