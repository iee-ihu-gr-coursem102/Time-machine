<?php

/*
 * UserController.php
 *
 * ΔΟΚΙΜΑΣΤΙΚΟΣ controller του μαθήματος 6: δείχνει ότι User και UserRepository δουλεύουν.
 * Θα φύγει στο μάθημα 7, όταν θα έχουμε κανονική εγγραφή και σύνδεση.
 */

class UserController extends Controller
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    public function show(Request $request): Response
    {
        $user = $this->users->findById((int) $request->param('id'));
        $this->notFoundIfNull($user, 'Ο χρήστης δεν βρέθηκε.');
        return $this->json($user->publicData());
    }
}
