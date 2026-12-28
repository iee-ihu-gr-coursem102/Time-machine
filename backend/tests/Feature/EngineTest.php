<?php

/*
 * EngineTest.php
 *
 * Η μηχανή του παιχνιδιού χωρίς endpoints: lobby, έναρξη, απάντηση, αποκάλυψη, επόμενος γύρος.
 * Το ρολόι το «πάμε μπροστά» με το $clock->travel(), αντί να περιμένουμε στ' αλήθεια.
 */

class EngineTest extends TestCase
{
    private function soloGame(User $host): Game
    {
        for ($year = 1900; $year < 1960; $year += 4) {
            $this->makePhoto($year);
        }
        $form = ['mode' => 'solo', 'source' => 'random', 'total_rounds' => 10];
        $code = $this->services->lobby->create($host, new GameSettings(new Request('POST', '/', $form)));
        return $this->services->games->findByCode($code);
    }

    public function test_start_opens_the_first_round(): void
    {
        $host = $this->makeUser();
        $game = $this->soloGame($host);

        $this->services->engine->start($game);

        $game = $this->services->games->find($game->id());
        $this->assertTrue($game->isRoundActive());
        $this->assertSame(1, $game->currentRound());
    }

    public function test_answer_of_the_only_player_reveals_the_round(): void
    {
        $host = $this->makeUser();
        $game = $this->soloGame($host);
        $this->services->engine->start($game);

        $this->services->guessService->submit($game, $host, 1930);

        $game = $this->services->games->find($game->id());
        $this->assertTrue($game->isInReveal());
    }

    public function test_when_time_runs_out_the_game_moves_on(): void
    {
        $host = $this->makeUser();
        $game = $this->soloGame($host);
        $this->services->engine->start($game);

        // 46 δευτερόλεπτα μετά: ο χρόνος του γύρου (45) έληξε → αποκάλυψη
        $this->services->clock->travel(46);
        $game = $this->services->engine->advance($game);
        $this->assertTrue($game->isInReveal());

        // άλλα 16: τέλος της αποκάλυψης (15) → γύρος 2
        $this->services->clock->travel(16);
        $game = $this->services->engine->advance($game);
        $this->assertTrue($game->isRoundActive());
        $this->assertSame(2, $game->currentRound());
    }

    public function test_cannot_answer_after_the_round_closed(): void
    {
        $host = $this->makeUser();
        $game = $this->soloGame($host);
        $this->services->engine->start($game);
        $this->services->guessService->submit($game, $host, 1930);

        $this->expectException(ApiError::class);
        $this->services->guessService->submit($game, $host, 1931);
    }
}
