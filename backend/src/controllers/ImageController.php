<?php

/*
 * ImageController.php (Υποσυστήματα Β και Δ)
 *
 * Οι εικόνες περνάνε ΠΑΝΤΑ από τον server μας, ποτέ κατευθείαν από το μουσείο.
 * Έτσι ο browser δεν βλέπει από πού είναι η φωτογραφία (anti-cheat) και δεν μιλάει με την Europeana.
 */

class ImageController extends Controller
{
    private GameRepository $games;
    private PlayerRepository $players;
    private PhotoRepository $photos;
    private ImageStore $images;

    public function __construct(Auth $auth, GameRepository $games, PlayerRepository $players, PhotoRepository $photos, ImageStore $images)
    {
        parent::__construct($auth);
        $this->games = $games;
        $this->players = $players;
        $this->photos = $photos;
        $this->images = $images;
    }

    /**
     * GET /api/games/{code}/rounds/{number}/image
     * Η εικόνα ενός γύρου. Μόνο για παίκτες του παιχνιδιού, και μόνο για γύρους που έχουν ήδη
     * ανοίξει (όχι για τους επόμενους, αλλιώς κάποιος θα έβλεπε τις φωτογραφίες από πριν).
     */
    public function round(Request $request): Response
    {
        $user = $this->user();
        $game = $this->games->findByCode($request->param('code'));
        $this->players->checkIsPlayer($game, $user);
        $number = $request->param('number');
        if (!ctype_digit($number) || (int) $number < 1 || (int) $number > $game->currentRound()) {
            throw ApiError::notFound();
        }
        return $this->images->response($this->photos->ofRound($game, (int) $number));
    }

    /**
     * GET /api/photos/{photo}/image
     * Η εικόνα μιας φωτογραφίας για τη σελίδα των αγαπημένων.
     */
    public function photo(Request $request): Response
    {
        $user = $this->user();
        $photo = $this->photos->findOrFail($request->param('photo'));
        if (!$this->photos->wasRevealedTo($user, $photo)) {
            throw new ApiError(403, 'Δεν έχεις δει ακόμα αυτή τη φωτογραφία σε παιχνίδι.');
        }
        return $this->images->response($photo);
    }
}
