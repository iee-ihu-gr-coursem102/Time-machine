<?php

/*
 * HealthController.php
 *
 * «Ζει» το backend; Το /api/ping το χρησιμοποιούμε για γρήγορο έλεγχο μετά από κάθε εγκατάσταση.
 */

class HealthController extends Controller
{
    public function ping(Request $request): Response
    {
        return $this->json(['ok' => true]);
    }
}
