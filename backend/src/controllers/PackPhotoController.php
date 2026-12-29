<?php

/*
 * PackPhotoController.php (Υποσύστημα Ε: πακέτα, FR-23)
 *
 * GET    /api/packs/{pack}/photos                 οι φωτογραφίες του πακέτου, με τη σειρά τους
 * POST   /api/packs/{pack}/photos                 προσθήκη (ο browser στέλνει μόνο το europeana_id)
 * DELETE /api/packs/{pack}/photos/{photo}         αφαίρεση από το πακέτο
 * POST   /api/packs/{pack}/photos/{photo}/move    μία θέση πάνω ή κάτω (direction: up ή down)
 *
 * Όλα μόνο για τον δημιουργό ή τον διαχειριστή. Κάθε απάντηση έχει την ενημερωμένη λίστα,
 * ώστε η σελίδα να μη χρειάζεται δεύτερο αίτημα.
 */
class PackPhotoController extends Controller
{
    // το id ενός τεκμηρίου της Europeana: "/σύνολο/όνομα", μόνο γράμματα, ψηφία, _ . και -
    private const EUROPEANA_ID = '#^/[A-Za-z0-9_]+/[A-Za-z0-9_.\-]+$#';

    private Database $db;
    private PackRepository $packs;
    private PackPhotoService $service;
    private RateLimiter $rateLimiter;

    public function __construct(Auth $auth, Database $db, PackRepository $packs, PackPhotoService $service, RateLimiter $rateLimiter)
    {
        parent::__construct($auth);
        $this->db = $db;
        $this->packs = $packs;
        $this->service = $service;
        $this->rateLimiter = $rateLimiter;
    }

    /**
     * GET /api/packs/{pack}/photos
     */
    public function list(Request $request): Response
    {
        $pack = $this->packs->findEditable($request->param('pack'), $this->user());
        return $this->photosResponse($pack);
    }

    /**
     * POST /api/packs/{pack}/photos
     * Κάθε προσθήκη ρωτάει την Europeana, γι' αυτό έχει όριο: 60 το λεπτό.
     */
    public function add(Request $request): Response
    {
        $pack = $this->packs->findEditable($request->param('pack'), $this->user());
        $this->rateLimiter->hit('pack-photo', $request->ip(), 60, 60);
        $form = new Validator($request->body(), $this->db);
        $form->required('europeana_id', 'τεκμήριο');
        $form->length('europeana_id', 'τεκμήριο', 3, 255);
        $form->pattern('europeana_id', 'τεκμήριο', self::EUROPEANA_ID);
        $form->stopIfErrors();
        $this->service->add($pack, (string) $request->input('europeana_id'));
        return $this->photosResponse($pack, 201);
    }

    /**
     * DELETE /api/packs/{pack}/photos/{photo}
     */
    public function remove(Request $request): Response
    {
        $pack = $this->packs->findEditable($request->param('pack'), $this->user());
        $this->service->remove($pack, $this->photoId($request));
        return $this->photosResponse($pack);
    }

    /**
     * POST /api/packs/{pack}/photos/{photo}/move
     */
    public function move(Request $request): Response
    {
        $pack = $this->packs->findEditable($request->param('pack'), $this->user());
        $form = new Validator($request->body(), $this->db);
        $form->required('direction', 'κατεύθυνση');
        $form->inList('direction', 'κατεύθυνση', ['up', 'down']);
        $form->stopIfErrors();
        $this->service->move($pack, $this->photoId($request), (string) $request->input('direction'));
        return $this->photosResponse($pack);
    }

    /**
     * Το id της φωτογραφίας από τη διεύθυνση: μόνο ψηφία, αλλιώς 404.
     */
    private function photoId(Request $request): int
    {
        $id = $request->param('photo');
        if (!ctype_digit($id)) {
            throw ApiError::notFound();
        }
        return (int) $id;
    }

    /**
     * Η απάντηση: οι φωτογραφίες με τη σειρά τους και πόσες χρειάζονται για να παιχτεί το πακέτο.
     */
    private function photosResponse(Pack $pack, int $status = 200): Response
    {
        return Response::json(['photos' => $this->packs->photos($pack), 'minPhotos' => Pack::MIN_PHOTOS], $status);
    }
}
