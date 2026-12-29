<?php

/*
 * Tests για τα αγαπημένα.
 * Το πιο σημαντικό: δεν μπορείς να αποθηκεύσεις ή να δεις φωτογραφία που δεν σου έχει αποκαλυφθεί.
 */

class FavoritesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1890, 1921, 1948, 1963, 1977, 1990] as $year) {
            $this->makePhoto($year);
        }
    }

    /**
     * Το id της φωτογραφίας του τωρινού γύρου (το διαβάζουμε κατευθείαν από τη βάση).
     */
    private function currentPhotoId(string $code): int
    {
        $game = $this->services->games->findByCode($code);
        return $this->services->rounds->current($game)->photoId();
    }

    /**
     * Ο παίκτης απαντάει στον πρώτο γύρο (είναι μόνος, οπότε γίνεται αμέσως αποκάλυψη).
     */
    private function playOneRound(User $player, string $code): int
    {
        $this->actingAs($player)->post("/api/games/$code/guesses", ['year' => 1950])->assertOk();
        return $this->currentPhotoId($code);
    }

    public function test_player_can_save_a_revealed_photo_and_see_it_in_the_gallery(): void
    {
        $player = $this->makeUser();
        $photoId = $this->playOneRound($player, $this->startGame($player));
        $this->actingAs($player)->put("/api/photos/$photoId/favorite")->assertOk()->assertJsonPath('isFavorite', true);
        $gallery = $this->actingAs($player)->get('/api/me/favorites')->assertOk();
        $gallery->assertJsonCount(1, 'favorites')->assertJsonPath('favorites.0.photoId', $photoId);
        $this->actingAs($player)->get("/api/photos/$photoId/image")->assertOk();
    }

    public function test_reveal_says_if_the_photo_is_already_a_favorite(): void
    {
        $player = $this->makeUser();
        $code = $this->startGame($player);
        $photoId = $this->playOneRound($player, $code);
        $this->actingAs($player)->get("/api/games/$code/state")->assertJsonPath('reveal.isFavorite', false);
        $this->actingAs($player)->put("/api/photos/$photoId/favorite")->assertOk();
        $this->actingAs($player)->get("/api/games/$code/state")->assertJsonPath('reveal.isFavorite', true);
    }

    public function test_photo_of_an_open_round_cannot_be_saved_or_viewed(): void
    {
        $player = $this->makeUser();
        $code = $this->startGame($player);
        $photoId = $this->currentPhotoId($code);
        // ο γύρος είναι ακόμα ανοιχτός: αν επιτρεπόταν, η γκαλερί θα πρόδιδε τη χρονιά
        $this->actingAs($player)->put("/api/photos/$photoId/favorite")->assertStatus(403);
        $this->actingAs($player)->get("/api/photos/$photoId/image")->assertStatus(403);
    }

    public function test_stranger_cannot_save_a_photo_they_never_played(): void
    {
        $player = $this->makeUser();
        $photoId = $this->playOneRound($player, $this->startGame($player));
        $stranger = $this->makeUser('Ξένος');
        $this->actingAs($stranger)->put("/api/photos/$photoId/favorite")->assertStatus(403);
        $this->actingAs($stranger)->get("/api/photos/$photoId/image")->assertStatus(403);
    }

    public function test_favorite_can_be_removed_and_is_never_saved_twice(): void
    {
        $player = $this->makeUser();
        $photoId = $this->playOneRound($player, $this->startGame($player));
        $this->actingAs($player)->put("/api/photos/$photoId/favorite")->assertOk();
        $this->actingAs($player)->put("/api/photos/$photoId/favorite")->assertOk();
        $this->assertSame(1, (int) $this->db->value('SELECT COUNT(*) FROM favorites'));
        $this->actingAs($player)->delete("/api/photos/$photoId/favorite")->assertOk()->assertJsonPath('isFavorite', false);
        $this->actingAs($player)->get('/api/me/favorites')->assertJsonCount(0, 'favorites');
    }

    public function test_unknown_photo_gives_404(): void
    {
        $this->actingAs($this->makeUser())->put('/api/photos/999999/favorite')->assertStatus(404);
        $this->actingAs($this->makeUser())->put('/api/photos/abc/favorite')->assertStatus(404);
    }
}
