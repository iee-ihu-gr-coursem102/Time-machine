<?php

/*
 * Tests για τη ροή του παιχνιδιού και τις φάσεις του (Υποσυστήματα Γ και Δ).
 *
 * Με το $this->services->clock->travel() «πηγαίνουμε το ρολόι μπροστά», για να ελέγξουμε τι γίνεται
 * όταν λήγει ο χρόνος χωρίς να περιμένουμε πραγματικά 45 δευτερόλεπτα.
 */

class GameFlowTest extends TestCase
{
    /**
     * Πριν από κάθε test: 12 φωτογραφίες σε διάφορες δεκαετίες.
     */
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1890, 1905, 1921, 1934, 1948, 1952, 1963, 1971, 1977, 1985, 1990, 1999] as $year) {
            $this->makePhoto($year);
        }
    }

    /**
     * Ο host φτιάχνει lobby, μπαίνει και ο φίλος του, και ξεκινάνε.
     */
    private function startGameWithFriend(User $host, User $friend): string
    {
        $code = $this->createGame($host, 'multi');
        $this->actingAs($friend)->post("/api/games/$code/join")->assertOk();
        $this->actingAs($host)->post("/api/games/$code/start")->assertOk();
        return $code;
    }

    public function test_solo_game_goes_from_round_to_reveal_after_answer(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $response = $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1950])->assertOk();
        $response->assertJsonPath('status', Game::REVEAL);
        $this->assertIsInt($response->json('reveal.year'));
        $this->assertCount(1, $response->json('reveal.results'));
    }

    public function test_year_and_title_are_hidden_while_round_is_open(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $state = $this->actingAs($host)->get("/api/games/$code/state")->assertOk();
        $state->assertJsonPath('status', Game::ROUND_ACTIVE)->assertJsonPath('reveal', null);
        $this->assertStringNotContainsString('Δοκιμαστική', $state->content());
        $this->assertStringNotContainsString('photoId', $state->content());
    }

    public function test_round_closes_when_time_runs_out_and_missing_player_gets_zero(): void
    {
        $host = $this->makeUser('Α');
        $friend = $this->makeUser('Β');
        $code = $this->startGameWithFriend($host, $friend);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1950]);

        // ο Β δεν απαντάει. Περνάνε 46 δευτερόλεπτα...
        $this->services->clock->travel(46);
        $state = $this->actingAs($host)->get("/api/games/$code/state");
        $state->assertJsonPath('status', Game::REVEAL);
        $this->assertContains(0, array_column($state->json('reveal.results'), 'points'));
    }

    public function test_second_answer_in_same_round_is_rejected(): void
    {
        $host = $this->makeUser('Α');
        $friend = $this->makeUser('Β');
        $code = $this->startGameWithFriend($host, $friend);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1950])->assertOk();
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1960])->assertStatus(409);
    }

    public function test_late_answer_is_rejected(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $this->services->clock->travel(60);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1950])->assertStatus(409);
    }

    public function test_year_outside_the_game_years_is_rejected(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 2020])->assertStatus(422);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 'abc'])->assertStatus(422);
    }

    public function test_full_game_finishes_with_final_ranking(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $state = $this->playAllRounds($host, $code, 1950);
        $state->assertJsonPath('status', Game::FINISHED)->assertJsonCount(10, 'final.rounds');
        $state->assertJsonPath('players.0.rank', 1);
    }

    public function test_host_leaving_passes_host_to_the_next_player(): void
    {
        $host = $this->makeUser('Α');
        $friend = $this->makeUser('Β');
        $code = $this->createGame($host, 'multi');
        $this->actingAs($friend)->post("/api/games/$code/join")->assertOk();
        $this->actingAs($host)->post("/api/games/$code/leave")->assertOk();
        $this->actingAs($friend)->get("/api/games/$code/state")->assertJsonPath('isHost', true);
    }

    public function test_unknown_game_code_gives_a_greek_not_found_message(): void
    {
        $response = $this->actingAs($this->makeUser())->get('/api/games/ZZZZZZ/state');
        $response->assertStatus(404)->assertJsonPath('message', 'Δεν βρέθηκε. Έλεγξε τον κωδικό ή τη διεύθυνση.');
    }

    public function test_stranger_cannot_see_the_game_or_its_images(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $stranger = $this->makeUser('Ξένος');
        $this->actingAs($stranger)->get("/api/games/$code/state")->assertStatus(403);
        $this->actingAs($stranger)->get("/api/games/$code/rounds/1/image")->assertStatus(403);
    }

    public function test_future_round_image_is_not_available(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $this->actingAs($host)->get("/api/games/$code/rounds/1/image")->assertOk();
        $this->actingAs($host)->get("/api/games/$code/rounds/2/image")->assertStatus(404);
    }

    public function test_reveal_updates_decade_stats(): void
    {
        $host = $this->makeUser();
        $code = $this->startGame($host);
        $this->actingAs($host)->post("/api/games/$code/guesses", ['year' => 1950]);
        $played = $this->db->value('SELECT rounds_played FROM user_decade_stats WHERE user_id = ?', [$host->id()]);
        $this->assertSame(1, (int) $played);
    }

    public function test_game_cannot_start_without_photos(): void
    {
        $this->db->run("UPDATE photos SET status = 'broken'");
        $host = $this->makeUser();
        $code = $this->createGame($host, 'solo');
        $this->actingAs($host)->post("/api/games/$code/start")->assertStatus(422);
    }
}
