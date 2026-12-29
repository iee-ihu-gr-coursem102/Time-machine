<?php

/*
 * Tests για τους 3 δοκιμαστικούς λογαριασμούς (src/setup/Seeder.php).
 * Ο κωδικός τους στα tests ορίζεται στο phpunit.xml (DEMO_PASSWORD).
 */

class DemoUsersTest extends TestCase
{
    protected function tearDown(): void
    {
        // το test για το production αλλάζει το APP_ENV, το γυρνάμε πίσω
        putenv('APP_ENV=testing');
        parent::tearDown();
    }

    public function test_demo_players_are_created_and_can_log_in(): void
    {
        $this->services->seeder->seedDemoUsers();
        $count = $this->db->value("SELECT COUNT(*) FROM users WHERE email LIKE '%@example.org'");
        $this->assertSame(3, (int) $count);
        $response = $this->post('/api/auth/login', [
            'email' => 'maria@example.org',
            'password' => 'demo-password-for-tests',
        ]);
        $response->assertOk()->assertJsonPath('user.role', 'player');
    }

    public function test_running_the_seeder_twice_does_not_duplicate_players(): void
    {
        $this->services->seeder->seedDemoUsers();
        $this->services->seeder->seedDemoUsers();
        $this->assertSame(3, (int) $this->db->value('SELECT COUNT(*) FROM users'));
    }

    public function test_demo_players_are_never_created_in_production(): void
    {
        putenv('APP_ENV=production');
        $this->services->seeder->seedDemoUsers();
        $this->assertSame(0, (int) $this->db->value('SELECT COUNT(*) FROM users'));
    }
}
