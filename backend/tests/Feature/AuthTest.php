<?php

/*
 * AuthTest.php
 *
 * Εγγραφή, σύνδεση, αποσύνδεση, «ποιος είμαι», CSRF και όριο προσπαθειών.
 */

class AuthTest extends TestCase
{
    private const REGISTER_FORM = [
        'name' => 'Μαρία',
        'email' => 'maria@example.org',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    public function testRegisterCreatesAccountAndLogsIn(): void
    {
        $this->post('/api/auth/register', self::REGISTER_FORM)
            ->assertStatus(201)
            ->assertJsonPath('user.name', 'Μαρία')
            ->assertJsonPath('user.color', '#e8a33d');

        // μετά την εγγραφή είναι ήδη συνδεδεμένη
        $this->get('/api/auth/me')->assertOk()->assertJsonPath('user.email', 'maria@example.org');
    }

    public function testLoginWithWrongPassword(): void
    {
        $user = $this->makeUser();

        $this->post('/api/auth/login', ['email' => $user->email(), 'password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Λάθος email ή κωδικός.');
        $this->get('/api/auth/me')->assertJsonPath('user', null);
    }

    public function testRegisterNeverReturnsThePassword(): void
    {
        $json = $this->post('/api/auth/register', self::REGISTER_FORM)->json();
        $this->assertArrayNotHasKey('password', $json['user']);
        $this->assertStringNotContainsString('password123', json_encode($json));
    }

    public function testRegisterChecksTheForm(): void
    {
        $form = [
            'name' => 'Μ',
            'email' => 'maria@',
            'password' => 'short',
            'password_confirmation' => 'other',
        ];
        $result = $this->post('/api/auth/register', $form)->assertStatus(422);
        $this->assertArrayHasKey('name', $result->json('errors'));
        $this->assertArrayHasKey('email', $result->json('errors'));
        $this->assertArrayHasKey('password', $result->json('errors'));
    }

    public function testRegisterRejectsAnEmailThatExists(): void
    {
        $this->post('/api/auth/register', self::REGISTER_FORM)->assertStatus(201);
        $_SESSION = [];
        $this->post('/api/auth/register', self::REGISTER_FORM)
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Αυτό το email χρησιμοποιείται ήδη.');
    }

    public function testLoginWithCorrectPassword(): void
    {
        $user = $this->makeUser('Νίκος');
        $this->post('/api/auth/login', ['email' => $user->email(), 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Νίκος');
    }

    public function testBannedUserCannotLogIn(): void
    {
        $user = $this->makeUser();
        $this->db->run('UPDATE users SET is_banned = 1 WHERE id = ?', [$user->id()]);
        $this->post('/api/auth/login', ['email' => $user->email(), 'password' => 'password123'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Ο λογαριασμός έχει απενεργοποιηθεί.');
    }

    public function testMeWithoutLoginIsNull(): void
    {
        $this->get('/api/auth/me')->assertOk()->assertJsonPath('user', null);
    }

    public function testLogout(): void
    {
        $this->actingAs($this->makeUser())->post('/api/auth/logout')->assertOk();
        $this->get('/api/auth/me')->assertJsonPath('user', null);
    }

    public function testLogoutNeedsLogin(): void
    {
        $this->post('/api/auth/logout')->assertStatus(401);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->send('POST', '/api/auth/register', self::REGISTER_FORM, false)->assertStatus(419);
        // και ο λογαριασμός ΔΕΝ φτιάχτηκε
        $this->assertSame(0, (int) $this->db->value('SELECT COUNT(*) FROM users'));
    }

    public function testTooManyLoginAttempts(): void
    {
        $user = $this->makeUser();
        $form = ['email' => $user->email(), 'password' => 'wrong-password'];
        for ($i = 1; $i <= 10; $i++) {
            $this->post('/api/auth/login', $form)->assertStatus(422);
        }
        // η 11η προσπάθεια σταματάει, ακόμα και με σωστό κωδικό
        $correct = ['email' => $user->email(), 'password' => 'password123'];
        $this->post('/api/auth/login', $correct)->assertStatus(429);
    }
}
