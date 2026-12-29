<?php

/*
 * Tests για τη διαχείριση χρηστών (FR-03).
 * Το πιο σημαντικό: όποιος δεν είναι διαχειριστής παίρνει 403 σε ΟΛΑ τα /api/admin/...
 */

class AdminUsersTest extends TestCase
{
    public function test_player_gets_403_on_admin_endpoints(): void
    {
        $player = $this->makeUser();
        $other = $this->makeUser('Άλλος');
        $this->actingAs($player)->get('/api/admin/users')->assertStatus(403);
        $this->actingAs($player)->put("/api/admin/users/{$other->id()}/role", ['role' => 'admin'])->assertStatus(403);
        $this->actingAs($player)->put("/api/admin/users/{$other->id()}/ban", ['banned' => true])->assertStatus(403);
    }

    public function test_admin_lists_and_searches_users(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser('Μαρία');
        $this->makeUser('Γιώργος');
        $this->actingAs($admin)->get('/api/admin/users')->assertOk()->assertJsonCount(3, 'users');
        $found = $this->actingAs($admin)->get('/api/admin/users?search=' . urlencode('Μαρ'));
        $found->assertJsonCount(1, 'users')->assertJsonPath('users.0.name', 'Μαρία');
    }

    public function test_admin_changes_role(): void
    {
        $admin = $this->makeAdmin();
        $player = $this->makeUser();
        $this->actingAs($admin)->put("/api/admin/users/{$player->id()}/role", ['role' => 'admin'])
            ->assertOk()->assertJsonPath('user.role', 'admin');
        $this->actingAs($admin)->put("/api/admin/users/{$player->id()}/role", ['role' => 'king'])->assertStatus(422);
    }

    public function test_banned_user_is_logged_out_and_cannot_log_in(): void
    {
        $admin = $this->makeAdmin();
        $player = $this->makeUser();
        $this->actingAs($admin)->put("/api/admin/users/{$player->id()}/ban", ['banned' => true])
            ->assertOk()->assertJsonPath('user.isBanned', true);
        $this->actingAs($player)->get('/api/auth/me')->assertJsonPath('user', null);
        $_SESSION = [];
        $login = ['email' => $player->email(), 'password' => 'password123'];
        $this->post('/api/auth/login', $login)->assertStatus(422);
    }

    public function test_admin_cannot_change_their_own_account(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->put("/api/admin/users/{$admin->id()}/role", ['role' => 'player'])->assertStatus(409);
        $this->actingAs($admin)->put("/api/admin/users/{$admin->id()}/ban", ['banned' => true])->assertStatus(409);
    }
}
