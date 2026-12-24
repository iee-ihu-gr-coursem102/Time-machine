<?php
/*
* ImageStore.php (Υποσύστημα Β)
*
* Οι εικόνες των φωτογραφιών. Την πρώτη φορά που χρειάζεται μια εικόνα:
* 1. την κατεβάζουμε από το μουσείο (το πολύ 8 δευτερόλεπτα, το πολύ 8 MB)
* 2. την ξανασώζουμε σαν JPEG με τη βιβλιοθήκη GD. Έτσι φεύγουν τα EXIF, δηλαδή
* κρυφές πληροφορίες μέσα στο αρχείο που μπορεί να έχουν και την ημερομηνία (= η απάντηση!)
* 3. την κρατάμε στον δίσκο, στο storage/photos/ID.jpg, για να μην την ξανακατεβάσουμε
* Αν δεν κατέβει ούτε η μεγάλη ούτε η μικρογραφία, η φωτογραφία γίνεται 'broken'
* και δεν ξαναμπαίνει σε παιχνίδι.
*
* Τις εικόνες τις κατεβάζει ένα HttpClient. Στα tests του δίνουμε ένα FakeHttpClient,
* που δεν βγαίνει στο internet.
*/
class ImageStore
{
    // δεν κατεβάζουμε εικόνες πάνω από 8 MB
    private const MAX_BYTES = 8000000;
    // οι μεγάλες εικόνες μικραίνουν ώστε η μεγαλύτερη πλευρά να είναι 1600 pixels
    private const MAX_SIDE = 1600;
    private HttpClient $http;
    private PhotoRepository $photos;
    // ο φάκελος storage/ (τα tests βάζουν έναν προσωρινό, για να μην πειράξουν τις πραγματικές εικόνες)
    private string $storage;
    public function __construct(HttpClient $http, PhotoRepository $photos, string $storage)
    {
        $this->http = $http;
        $this->photos = $photos;
        $this->storage = $storage;
    }
    /**
     * Φροντίζει να υπάρχει η εικόνα στον δίσκο. Επιστρέφει true αν υπάρχει (ή κατέβηκε τώρα).
     */
    public function ensure(Photo $photo): bool
    {
        if ($photo->imagePath() !== null && file_exists($this->fullPath($photo->imagePath()))) {
            return true;
        }
        $jpeg = $this->downloadAsJpeg($photo->imageSourceUrl());
        if ($jpeg === null) {
            // δεύτερη ευκαιρία: η μικρογραφία μέσω της Europeana
            $jpeg = $this->downloadAsJpeg($this->thumbnailUrl($photo->imageSourceUrl()));
        }
        if ($jpeg === null) {
            $this->photos->markBroken($photo);
            return false;
        }
        $this->save($photo, $jpeg);
        return true;
    }
    /**
     * Η απάντηση με την εικόνα για τον browser (ή 404 αν δεν βρέθηκε).
     */
    public function response(Photo $photo): Response
    {
        if (!$this->ensure($photo)) {
            throw new ApiError(404, 'Η εικόνα δεν είναι διαθέσιμη.');
        }
        // "private": μόνο ο browser του χρήστη κρατάει την εικόνα στην cache του, για 1 ώρα
        return Response::fromFile($this->fullPath($photo->imagePath()), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
    /**
     * Η μικρογραφία μιας εικόνας από τα αποτελέσματα της αναζήτησης (FR-21).
     * Την κατεβάζουμε ΜΟΝΟ από την υπηρεσία μικρογραφιών της Europeana (όχι από όποια διεύθυνση μας δώσουν)
     * και την κρατάμε στο storage/thumbnails/, με όνομα το md5 της διεύθυνσης, για να μην την ξανακατεβάσουμε.
     */
    public function thumbnailResponse(string $imageUrl): Response
    {
        $relativePath = 'thumbnails/' . md5($imageUrl) . '.jpg';
        if (!file_exists($this->fullPath($relativePath))) {
            $jpeg = $this->downloadAsJpeg($this->thumbnailUrl($imageUrl));
            if ($jpeg === null) {
                throw new ApiError(404, 'Η εικόνα δεν είναι διαθέσιμη.');
            }
            $this->writeFile($relativePath, $jpeg);
        }
        return Response::fromFile($this->fullPath($relativePath), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
    private function save(Photo $photo, string $jpeg): void
    {
        $relativePath = 'photos/' . $photo->id() . '.jpg';
        $this->writeFile($relativePath, $jpeg);
        $this->photos->saveImagePath($photo, $relativePath);
    }
    /**
     * Γράφει ένα αρχείο μέσα στο storage/ (και φτιάχνει τον φάκελο, αν δεν υπάρχει).
     */
    private function writeFile(string $relativePath, string $bytes): void
    {
        $folder = dirname($this->fullPath($relativePath));
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }
        file_put_contents($this->fullPath($relativePath), $bytes);
    }
    private function fullPath(string $relativePath): string
    {
        return $this->storage . '/' . $relativePath;
    }
    /**
     * Κατεβάζει μια εικόνα και την επιστρέφει σαν «καθαρό» JPEG, ή null αν κάτι πήγε στραβά.
     */
    private function downloadAsJpeg(string $url): ?string
    {
        $result = $this->http->get($url, 8);
        if ($result === null || !$result->isOk()) {
            return null;
        }
        // πρέπει να είναι πραγματικά εικόνα και όχι πολύ μεγάλη
        if (!$result->isImage() || strlen($result->body()) > self::MAX_BYTES) {
            return null;
        }
        return $this->makeCleanJpeg($result->body());
    }
    /**
     * Ξαναφτιάχνει την εικόνα σαν JPEG (χωρίς EXIF) και τη μικραίνει αν είναι πολύ μεγάλη.
     */
    private function makeCleanJpeg(string $bytes): ?string
    {
        // το @ κρύβει το warning της PHP αν τα bytes δεν είναι εικόνα (τότε απλώς παίρνουμε false)
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }
        if (max(imagesx($image), imagesy($image)) > self::MAX_SIDE) {
            $image = $this->shrink($image);
        }
        // το imagejpeg τυπώνει την εικόνα, οπότε «πιάνουμε» την έξοδο με ob_start/ob_get_clean
        ob_start();
        imagejpeg($image, null, 85);
        return ob_get_clean();
    }
    private function shrink(GdImage $image): GdImage
    {
        $ratio = self::MAX_SIDE / max(imagesx($image), imagesy($image));
        $width = (int) round(imagesx($image) * $ratio);
        $height = (int) round(imagesy($image) * $ratio);
        return imagescale($image, $width, $height);
    }
    /**
     * Η μικρογραφία (400 pixels) που φτιάχνει η Europeana για κάθε εικόνα.
     */
    private function thumbnailUrl(string $imageUrl): string
    {
        return 'https://api.europeana.eu/thumbnail/v2/url.json?size=w400&type=IMAGE&uri=' . urlencode(
            $imageUrl
        );
    }
}
