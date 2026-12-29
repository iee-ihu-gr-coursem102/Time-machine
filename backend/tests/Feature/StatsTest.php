<?php

/*
 * Tests για το ιστορικό (FR-20) και τα στατιστικά ανά δεκαετία (FR-29, FR-30).
 */

class StatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // όλες οι φωτογραφίες είναι της δεκαετίας του 1920, ώστε να ξέρουμε τι περιμένουμε.
        // Είναι μόνο 5, οπότε το παιχνίδι έχει 5 γύρους (όσες φωτογραφίες υπάρχουν)
        foreach ([1920, 1922, 1924, 1926, 1928] as $year) {
            $this->makePhoto($year);
        }
    }

    public function test_finished_solo_game_appears_in_history(): void
    {
        $player = $this->makeUser();
        $this->playAllRounds($player, $this->startGame($player), 1930);
        $games = $this->actingAs($player)->get('/api/me/games')->assertOk();
        $games->assertJsonCount(1, 'games')->assertJsonPath('games.0.mode', 'solo');
        $games->assertJsonPath('games.0.rank', null)->assertJsonPath('games.0.totalRounds', 5);
    }

    public function test_stats_show_rounds_and_bias_per_decade(): void
    {
        $player = $this->makeUser();
        // λέει πάντα 1930, ενώ οι φωτογραφίες είναι 1920-1928: πέφτει πάντα «αργότερα» (θετική τάση)
        $this->playAllRounds($player, $this->startGame($player), 1930);
        $stats = $this->actingAs($player)->get('/api/me/stats')->assertOk();
        $stats->assertJsonCount(1, 'decades')->assertJsonPath('decades.0.decade', 1920);
        $stats->assertJsonPath('totals.rounds', 5)->assertJsonPath('totals.games', 1);
        $this->assertGreaterThan(0, $stats->json('decades.0.bias'));
        $stats->assertJsonPath('worst.decade', 1920);
        $this->assertCount(1, $stats->json('records'));
    }

    public function test_new_player_has_empty_stats(): void
    {
        $stats = $this->actingAs($this->makeUser())->get('/api/me/stats')->assertOk();
        $stats->assertJsonCount(0, 'decades')->assertJsonPath('worst', null)->assertJsonPath('totals.rounds', 0);
    }

    public function test_rebuild_gives_the_same_numbers(): void
    {
        $player = $this->makeUser();
        $this->playAllRounds($player, $this->startGame($player), 1925);
        $before = $this->db->all('SELECT decade, rounds_played, total_points, sum_diff, sum_signed_diff, exact_hits FROM user_decade_stats');
        $this->db->run('UPDATE user_decade_stats SET rounds_played = 999');
        $this->assertSame(1, $this->services->decadeStats->rebuildAll());
        $after = $this->db->all('SELECT decade, rounds_played, total_points, sum_diff, sum_signed_diff, exact_hits FROM user_decade_stats');
        $this->assertEquals($before, $after);
    }

    public function test_guest_gets_401(): void
    {
        $this->get('/api/me/stats')->assertStatus(401);
        $this->get('/api/me/games')->assertStatus(401);
    }
}
