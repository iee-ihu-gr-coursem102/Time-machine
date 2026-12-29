<?php

/*
 * Tests για τους δύο τρόπους παιχνιδιού (solo και εναντίον άλλων), τους γύρους (10 ή 20)
 * και το high score του solo.
 */

class GameModeTest extends TestCase
{
    /**
     * Πριν από κάθε test: 12 φωτογραφίες, αρκετές για ένα παιχνίδι 10 γύρων.
     */
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1890, 1905, 1921, 1934, 1948, 1952, 1963, 1971, 1977, 1985, 1990, 1999] as $year) {
            $this->makePhoto($year);
        }
    }

    public function test_only_10_or_20_rounds_are_allowed(): void
    {
        $player = $this->makeUser();
        $settings = ['mode' => 'solo', 'source' => 'random', 'total_rounds' => 15];
        $this->actingAs($player)->post('/api/games', $settings)->assertStatus(422);
        $this->createGame($player, 'solo', 20);
    }

    public function test_mode_must_be_solo_or_multi(): void
    {
        $player = $this->makeUser();
        $this->actingAs($player)->post('/api/games', ['mode' => 'team', 'source' => 'random'])->assertStatus(422);
        $this->actingAs($player)->post('/api/games', ['source' => 'random'])->assertStatus(422);
    }

    public function test_nobody_else_can_join_a_solo_game(): void
    {
        $code = $this->createGame($this->makeUser('Α'), 'solo');
        $this->actingAs($this->makeUser('Β'))->post("/api/games/$code/join")->assertStatus(409);
    }

    public function test_game_against_others_needs_a_second_player_to_start(): void
    {
        $host = $this->makeUser('Α');
        $code = $this->createGame($host, 'multi');
        $this->actingAs($host)->post("/api/games/$code/start")->assertStatus(409);
        $this->actingAs($this->makeUser('Β'))->post("/api/games/$code/join")->assertOk();
        $this->actingAs($host)->post("/api/games/$code/start")->assertOk();
    }

    public function test_first_solo_game_is_saved_as_high_score(): void
    {
        $player = $this->makeUser();
        $state = $this->playAllRounds($player, $this->startGame($player), 1950);
        $score = $state->json('players.0.score');
        $state->assertJsonPath('final.solo.score', $score);
        $state->assertJsonPath('final.solo.previousBest', null);
        $state->assertJsonPath('final.solo.isNewRecord', true);
        $this->assertSame($score, $this->services->highScores->bestScore($player->id(), 10));
    }

    public function test_lower_score_does_not_replace_the_high_score(): void
    {
        $player = $this->makeUser();
        $this->db->run(
            'INSERT INTO high_scores (user_id, total_rounds, best_score, created_at, updated_at) VALUES (?, 10, 999999, NOW(), NOW())',
            [$player->id()]
        );
        $state = $this->playAllRounds($player, $this->startGame($player), 1950);
        $state->assertJsonPath('final.solo.previousBest', 999999);
        $state->assertJsonPath('final.solo.isNewRecord', false);
        $this->assertSame(999999, $this->services->highScores->bestScore($player->id(), 10));
    }

    public function test_game_against_others_has_no_solo_result(): void
    {
        $host = $this->makeUser('Α');
        $friend = $this->makeUser('Β');
        $code = $this->createGame($host, 'multi');
        $this->actingAs($friend)->post("/api/games/$code/join")->assertOk();
        $this->actingAs($host)->post("/api/games/$code/start")->assertOk();
        $this->actingAs($host)->get("/api/games/$code/state")->assertJsonPath('mode', 'multi')->assertJsonPath('final', null);
    }
}
