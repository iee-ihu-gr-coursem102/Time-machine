<?php

/*
 * RandomPhotoSource.php (Υποσύστημα Δ)
 *
 * Τυχαίες φωτογραφίες από όλο τον κατάλογο (μόνο οι ενεργές).
 * Όλη η δουλειά γίνεται στην DecadeBalancedSource, εδώ λέμε μόνο ποιες φωτογραφίες επιτρέπονται.
 */

class RandomPhotoSource extends DecadeBalancedSource
{
    // το όνομα της πηγής, όπως το στέλνει η φόρμα «Νέο παιχνίδι»
    public const NAME = 'random';

    protected function filter(Game $game): array
    {
        return ["p.status = 'active'", []];
    }
}
