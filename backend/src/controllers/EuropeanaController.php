<?php

/*
 * EuropeanaController.php (Υποσύστημα Ε: πακέτα, FR-21)
 *
 * GET /api/europeana/search?category=&country=&decade=&text=&cursor=   αναζήτηση στην Europeana
 * GET /api/europeana/thumbnail?uri=...                                 η μικρογραφία ενός αποτελέσματος
 *
 * Ο browser δεν μιλάει ποτέ απευθείας με την Europeana: όλα περνούν από εδώ.
 */

class EuropeanaController extends Controller
{
    // οι δεκαετίες που δεχόμαστε (0 = όλες), ίδιες με αυτές του παιχνιδιού
    private const FIRST_DECADE = 1850;
    private const LAST_DECADE = 1990;

    private Database $db;
    private EuropeanaSearch $search;
    private ImageStore $images;
    private RateLimiter $rateLimiter;

    public function __construct(Auth $auth, Database $db, EuropeanaSearch $search, ImageStore $images, RateLimiter $rateLimiter)
    {
        parent::__construct($auth);
        $this->db = $db;
        $this->search = $search;
        $this->images = $images;
        $this->rateLimiter = $rateLimiter;
    }

    /**
     * GET /api/europeana/search
     */
    public function search(Request $request): Response
    {
        $this->user();
        // κάθε αναζήτηση είναι κλήση στην Europeana: το πολύ 30 το λεπτό από τον ίδιο υπολογιστή
        $this->rateLimiter->hit('europeana-search', $request->ip(), 30, 60);
        $filters = $this->filtersOf($request);
        $cursor = $request->query('cursor') === '' ? '*' : $request->query('cursor');
        return Response::json($this->search->search($filters, $cursor));
    }

    /**
     * GET /api/europeana/thumbnail?uri=...
     * Το uri είναι το imageUrl ενός αποτελέσματος της αναζήτησης.
     */
    public function thumbnail(Request $request): Response
    {
        $this->user();
        $uri = $request->query('uri');
        if (preg_match('#^https?://#', $uri) !== 1 || strlen($uri) > 1000) {
            throw new ApiError(422, 'Μη έγκυρη διεύθυνση εικόνας.');
        }
        return $this->images->thumbnailResponse($uri);
    }

    /**
     * Διαβάζει και ελέγχει τα φίλτρα από τη διεύθυνση (μετά το «?»).
     */
    private function filtersOf(Request $request): array
    {
        $filters = [
            'category' => $request->query('category'),
            'country' => $request->query('country'),
            'decade' => $request->query('decade') === '' ? '0' : $request->query('decade'),
            'text' => $request->query('text'),
        ];
        $this->validate($filters, $request->query('cursor'));
        return $filters;
    }

    private function validate(array $filters, string $cursor): void
    {
        $form = new Validator($filters + ['cursor' => $cursor], $this->db);
        $form->length('category', 'κατηγορία', 1, 40);
        $form->length('country', 'χώρα', 1, 40);
        $form->length('text', 'κείμενο', 1, 100);
        $form->length('cursor', 'σελίδα', 1, 500);
        $form->numberInList('decade', 'δεκαετία', array_merge([0], range(self::FIRST_DECADE, self::LAST_DECADE, 10)));
        $form->stopIfErrors();
    }
}
