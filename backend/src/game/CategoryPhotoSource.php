<?php

/*
 * CategoryPhotoSource.php (Υποσύστημα Δ)
 *
 * Φωτογραφίες μιας κατηγορίας (ή των υποκατηγοριών της), π.χ. μόνο «Μεταφορές & οχήματα».
 * Όλη η δουλειά γίνεται στην DecadeBalancedSource, εδώ λέμε μόνο ποιες φωτογραφίες επιτρέπονται.
 */

class CategoryPhotoSource extends DecadeBalancedSource
{
    public const NAME = 'category';

    protected function filter(Game $game): array
    {
        $sql = "p.status = 'active' AND p.id IN (
                    SELECT pc.photo_id FROM photo_category pc
                    JOIN categories c ON c.id = pc.category_id
                    WHERE c.id = ? OR c.parent_id = ?)";
        return [$sql, [$game->categoryId(), $game->categoryId()]];
    }
}
