<?php

/*
 * GameController.php
 *
 * Τα endpoints του παιχνιδιού. Τα γράφει ο υπεύθυνος του παιχνιδιού (μαθήματα 11-16).
 * Για την ώρα έχει μόνο τον έλεγχο του κωδικού παιχνιδιού.
 */

class GameController extends Controller
{
    public function checkCode(Request $request): Response
    {
        $code = $request->param('code');

        if (strlen($code) !== 6) {
            throw new ApiError(422, 'Ο κωδικός πρέπει να έχει 6 χαρακτήρες.');
        }
        return $this->json(['code' => $code, 'valid' => true]);
    }
}
