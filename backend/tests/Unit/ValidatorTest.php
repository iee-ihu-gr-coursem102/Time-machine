<?php

/*
 * ValidatorTest.php
 *
 * Unit tests: ελέγχουμε ΜΙΑ κλάση μόνη της, χωρίς αιτήματα.
 * Η Validator χρειάζεται βάση μόνο για το unique, οπότε της δίνουμε τη βάση των tests.
 */

class ValidatorTest extends TestCase
{
    /**
     * Τρέχει τη stopIfErrors και επιστρέφει τα λάθη ανά πεδίο (ή [] αν δεν υπήρχαν).
     */
    private function errorsOf(Validator $form): array
    {
        try {
            $form->stopIfErrors();
            return [];
        } catch (ApiError $error) {
            $this->assertSame(422, $error->getCode());
            return json_decode($error->toResponse()->body(), true)['errors'];
        }
    }

    public function testRequired(): void
    {
        $form = new Validator(['name' => '   '], $this->db);
        $form->required('name', 'όνομα');
        $form->required('email', 'email');

        $this->assertSame(['name', 'email'], array_keys($this->errorsOf($form)));
    }

    public function testLengthCountsGreekLetters(): void
    {
        // «Νίκος» είναι 5 χαρακτήρες, αλλά 10 bytes: το mb_strlen μετράει σωστά
        $form = new Validator(['name' => 'Νίκος'], $this->db);
        $form->length('name', 'όνομα', 2, 5);

        $this->assertSame([], $this->errorsOf($form));
    }

    public function testEmptyFieldSkipsTheOtherChecks(): void
    {
        $form = new Validator([], $this->db);
        $form->email('email', 'email');
        $form->length('email', 'email', 3, 255);

        // κανένα λάθος: το κενό πεδίο το πιάνει μόνο το required
        $this->assertSame([], $this->errorsOf($form));
    }

    public function testSame(): void
    {
        $form = new Validator(['password' => 'abc12345', 'password_confirmation' => 'abc1234'], $this->db);
        $form->same('password', 'password_confirmation', 'κωδικός');

        $this->assertArrayHasKey('password', $this->errorsOf($form));
    }

    public function testPattern(): void
    {
        $good = new Validator(['color' => '#A1b2C3'], $this->db);
        $good->pattern('color', 'χρώμα', '/^#[0-9a-fA-F]{6}$/');
        $bad = new Validator(['color' => 'red'], $this->db);
        $bad->pattern('color', 'χρώμα', '/^#[0-9a-fA-F]{6}$/');

        $this->assertSame([], $this->errorsOf($good));
        $this->assertArrayHasKey('color', $this->errorsOf($bad));
    }

    public function testUnique(): void
    {
        $user = $this->makeUser();
        $form = new Validator(['email' => $user->email()], $this->db);
        $form->unique('email', 'email', 'users', 'email');

        $this->assertSame(['Αυτό το email χρησιμοποιείται ήδη.'], $this->errorsOf($form)['email']);
    }
}
