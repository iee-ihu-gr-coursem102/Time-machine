<?php

/*
 * FavoriteController.php
 *
 * Τα endpoints για τα αγαπημένα (βλ. και FavoriteRepository.php).
 */

class FavoriteController extends Controller
{
    private PhotoRepository $photos;
    private FavoriteRepository $favorites;

    public function __construct(Auth $auth, PhotoRepository $photos, FavoriteRepository $favorites)
    {
        parent::__construct($auth);
        $this->photos = $photos;
        $this->favorites = $favorites;
    }

    /**
     * GET /api/me/favorites
     */
    public function list(Request $request): Response
    {
        return Response::json(['favorites' => $this->favorites->listFor($this->user())]);
    }

    /**
     * PUT /api/photos/{photo}/favorite
     * Μόνο για φωτογραφίες που ο χρήστης έχει ήδη δει (και αποκαλυφθεί) σε παιχνίδι.
     */
    public function add(Request $request): Response
    {
        $user = $this->user();
        $photo = $this->photos->findOrFail($request->param('photo'));
        if (!$this->photos->wasRevealedTo($user, $photo)) {
            $message = 'Δεν έχεις δει ακόμα αυτή τη φωτογραφία σε παιχνίδι.';
            throw new ApiError(422, $message, ['email' => [$message]]);
        }
        $this->favorites->add($user, $photo);
        return Response::json(['isFavorite' => true]);
    }

    /**
     * DELETE /api/photos/{photo}/favorite
     */
    public function remove(Request $request): Response
    {
        $user = $this->user();
        $photo = $this->photos->findOrFail($request->param('photo'));
        $this->favorites->remove($user, $photo);
        return Response::json(['isFavorite' => false]);
    }
}
