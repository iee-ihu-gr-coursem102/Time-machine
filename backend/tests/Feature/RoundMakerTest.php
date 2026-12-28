<?php

/*
 * RoundMakerTest.php
 *
 * Οι γύροι ενός παιχνιδιού: από πού έρχονται οι φωτογραφίες (Strategy) και πόσοι γύροι φτιάχνονται.
 */

class RoundMakerTest extends TestCase
{
    private function game(string $source, array $extra = []): Game
    {
        $host = $this->makeUser();
        $form = array_merge(['mode' => 'solo', 'source' => $source, 'total_rounds' => 10], $extra);
        $id = $this->services->games->create('ABC234', $host, new GameSettings(new Request('POST', '/', $form)));
        $this->services->players->add($id, $host->id());
        return $this->services->games->find($id);
    }

    public function test_random_game_gets_ten_rounds(): void
    {
        for ($year = 1900; $year < 1960; $year += 4) {
            $this->makePhoto($year);
        }
        $game = $this->game('random');

        $this->assertSame(10, $this->services->roundMaker->prepare($game));
        $this->assertNotNull($this->services->rounds->findByNumber($game, 10));
        $this->assertNull($this->services->rounds->findByNumber($game, 11));
    }

    public function test_fewer_photos_means_fewer_rounds(): void
    {
        $this->makePhoto(1920);
        $this->makePhoto(1950);
        $this->makePhoto(1980);

        $this->assertSame(3, $this->services->roundMaker->prepare($this->game('random')));
    }

    public function test_category_game_uses_only_that_category(): void
    {
        $this->services->seeder->seedCategories();
        $category = $this->services->categories->forHarvest(['transport'])[0];
        $inCategory = $this->makePhoto(1930);
        $this->services->photos->linkToCategory($inCategory->id(), $category, 5);
        $this->makePhoto(1940);

        $game = $this->game('category', ['category_id' => $category->id()]);

        $this->assertSame(1, $this->services->roundMaker->prepare($game));
        $this->assertSame($inCategory->id(), $this->services->rounds->findByNumber($game, 1)->photoId());
    }
}
