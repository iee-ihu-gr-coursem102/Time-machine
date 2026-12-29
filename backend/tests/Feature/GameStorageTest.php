<?php

/*
* GameStorageTest.php
*
* Τα repositories του παιχνιδιού: φτιάχνουμε ένα παιχνίδι, βάζουμε παίκτες, τους βγάζουμε.
* Δεν υπάρχουν ακόμα endpoints, οπότε μιλάμε κατευθείαν με τα repositories.
*/
class GameStorageTest extends TestCase
{
    /**
     * Οι ρυθμίσεις ενός παιχνιδιού, όπως θα τις έστελνε η φόρμα «Νέο παιχνίδι».
     */
    private function settings(string $mode): GameSettings
    {
        $form = ['mode' => $mode, 'source' => 'random', 'total_rounds' => 10];
        return new GameSettings(new Request('POST', '/api/games', $form));
    }
    public function test_new_game_waits_in_the_lobby(): void
    {
        $host = $this->makeUser('Μαρία');
        $this->services->games->create('ABC234', $host, $this->settings('multi'));
        $game = $this->services->games->findByCode('ABC234');
        $this->assertTrue($game->isWaiting());
        $this->assertTrue($game->isHostedBy($host));
        $this->assertSame(10, $game->totalRounds());
        $this->assertFalse($game->isSolo());
    }
    public function test_players_join_and_leave(): void
    {
        $host = $this->makeUser('Μαρία');
        $guest = $this->makeUser('Νίκος');
        $id = $this->services->games->create('ABC234', $host, $this->settings('multi'));
        $this->services->players->add($id, $host->id());
        $this->services->players->add($id, $guest->id());
        $game = $this->services->games->find($id);
        $this->assertSame(2, $this->services->players->countActive($game));
        $this->services->players->markLeft($game, $guest);
        $this->assertSame(1, $this->services->players->countActive($game));
        $this->assertSame([$host->id()], array_map('intval', $this->services->players->activeUserIds($game)));
    }
    public function test_unknown_code_is_404(): void
    {
        $this->expectException(ApiError::class);
        $this->services->games->findByCode('ZZZZZZ');
    }
}
