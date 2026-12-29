<?php

/*
 * Tests για το προφίλ: αλλαγή ονόματος, χρώματος και κωδικού.
 */

class ProfileTest extends TestCase
{
    public function test_player_changes_name_and_color(): void
    {
        $player = $this->makeUser('Μαρία');
        $result = $this->actingAs($player)->put('/api/me/profile', ['name' => 'Μαρία Π.', 'color' => '#3a7d44']);
        $result->assertOk()->assertJsonPath('user.name', 'Μαρία Π.')->assertJsonPath('user.color', '#3a7d44');
        $this->actingAs($player)->get('/api/auth/me')->assertJsonPath('user.name', 'Μαρία Π.');
    }

    public function test_bad_color_or_short_name_is_rejected(): void
    {
        $player = $this->makeUser();
        $this->actingAs($player)->put('/api/me/profile', ['name' => 'Μ', 'color' => '#3a7d44'])->assertStatus(422);
        $this->actingAs($player)->put('/api/me/profile', ['name' => 'Μαρία', 'color' => 'red'])->assertStatus(422);
    }

    public function test_password_changes_only_with_the_current_password(): void
    {
        $player = $this->makeUser();
        $new = ['password' => 'kainourgios1', 'password_confirmation' => 'kainourgios1'];
        $wrong = $this->actingAs($player)->put('/api/me/password', $new + ['current_password' => 'lathos']);
        $wrong->assertStatus(422);
        $this->assertNotNull($wrong->json('errors.current_password'));
        $this->actingAs($player)->put('/api/me/password', $new + ['current_password' => 'password123'])->assertOk();
        $this->assertTrue($this->services->users->findById($player->id())->checkPassword('kainourgios1'));
    }

    public function test_guest_cannot_change_a_profile(): void
    {
        $this->put('/api/me/profile', ['name' => 'Κάποιος', 'color' => '#3a7d44'])->assertStatus(401);
    }
}
