<?php

/*
 * Tests για τις αναφορές λάθους:
 *   - μία αναφορά ανά χρήστη και φωτογραφία
 *   - στις 3 αναφορές από διαφορετικούς χρήστες η φωτογραφία γίνεται excluded
 *   - δεν αναφέρεις φωτογραφία που δεν σου έχει αποκαλυφθεί
 */

class ReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1890, 1921, 1948, 1963, 1977, 1990] as $year) {
            $this->makePhoto($year);
        }
    }

    /**
     * Ένας νέος παίκτης παίζει solo τον πρώτο γύρο, και βλέπει σίγουρα τη φωτογραφία $photoId:
     * για να το εξασφαλίσουμε, αφήνουμε προσωρινά ενεργή μόνο αυτή.
     */
    private function playerWhoSaw(int $photoId, string $name = 'Παίκτης'): User
    {
        $this->db->run("UPDATE photos SET status = 'broken' WHERE id <> ?", [$photoId]);
        $player = $this->makeUser($name);
        $code = $this->startGame($player);
        $this->actingAs($player)->post("/api/games/$code/guesses", ['year' => 1950])->assertOk();
        $this->db->run("UPDATE photos SET status = 'active' WHERE status = 'broken'");
        return $player;
    }

    private function firstPhotoId(): int
    {
        return (int) $this->db->value('SELECT MIN(id) FROM photos');
    }

    public function test_player_can_report_a_revealed_photo_only_once(): void
    {
        $photoId = $this->firstPhotoId();
        $player = $this->playerWhoSaw($photoId);
        $this->actingAs($player)->post("/api/photos/$photoId/reports", ['reason' => 'wrong_year'])->assertStatus(201);
        $this->actingAs($player)->post("/api/photos/$photoId/reports", ['reason' => 'broken_image'])->assertStatus(409);
        $this->assertSame(1, (int) $this->db->value('SELECT report_count FROM photos WHERE id = ?', [$photoId]));
    }

    public function test_third_report_excludes_the_photo(): void
    {
        $photoId = $this->firstPhotoId();
        foreach (['Α', 'Β', 'Γ'] as $i => $name) {
            $player = $this->playerWhoSaw($photoId, $name);
            $result = $this->actingAs($player)->post("/api/photos/$photoId/reports", ['reason' => 'wrong_year']);
            // μόνο η τρίτη αναφορά (i = 2) αποκλείει τη φωτογραφία
            $result->assertStatus(201)->assertJsonPath('excluded', $i === 2);
        }
        $this->assertSame('excluded', $this->db->value('SELECT status FROM photos WHERE id = ?', [$photoId]));
    }

    public function test_cannot_report_a_photo_not_seen_yet(): void
    {
        $photoId = $this->firstPhotoId();
        $player = $this->makeUser();
        $this->actingAs($player)->post("/api/photos/$photoId/reports", ['reason' => 'wrong_year'])->assertStatus(403);
    }

    public function test_reason_must_be_one_of_the_known_reasons(): void
    {
        $photoId = $this->firstPhotoId();
        $player = $this->playerWhoSaw($photoId);
        $this->actingAs($player)->post("/api/photos/$photoId/reports", ['reason' => 'boring'])->assertStatus(422);
    }

    public function test_guest_gets_401(): void
    {
        $this->post('/api/photos/1/reports', ['reason' => 'wrong_year'])->assertStatus(401);
    }
}
