<?php

/*
 * PackController.php (Υποσύστημα Ε: πακέτα, FR-22)
 *
 * GET    /api/packs/mine     τα πακέτα μου
 * POST   /api/packs          νέο πακέτο (τίτλος, περιγραφή, δημόσιο ή ιδιωτικό)
 * GET    /api/packs/{pack}   ένα πακέτο (αν είναι δικό μου ή δημόσιο)
 * PUT    /api/packs/{pack}   αλλαγή (μόνο ο δημιουργός ή ο διαχειριστής)
 * DELETE /api/packs/{pack}   διαγραφή (μόνο ο δημιουργός ή ο διαχειριστής)
 *
 * Τα δικαιώματα τα ελέγχει ο server (κλάση Pack), όχι μόνο η σελίδα.
 */

class PackController extends Controller
{
    private Database $db;
    private PackRepository $packs;

    public function __construct(Auth $auth, Database $db, PackRepository $packs)
    {
        parent::__construct($auth);
        $this->db = $db;
        $this->packs = $packs;
    }

    /**
     * GET /api/packs/mine
     */
    public function mine(Request $request): Response
    {
        $user = $this->user();
        $list = [];
        foreach ($this->packs->ownedBy($user) as $pack) {
            $list[] = $pack->data($user);
        }
        return Response::json(['packs' => $list]);
    }

    /**
     * POST /api/packs
     */
    public function create(Request $request): Response
    {
        $user = $this->user();
        $this->validate($request);
        $id = $this->packs->create($user, ...$this->formValues($request));
        return Response::json(['pack' => $this->packs->find($id)->data($user)], 201);
    }

    /**
     * GET /api/packs/{pack}
     */
    public function show(Request $request): Response
    {
        $user = $this->user();
        $pack = $this->packs->findOrFail($request->param('pack'));
        $pack->checkCanView($user);
        return Response::json(['pack' => $pack->data($user)]);
    }

    /**
     * PUT /api/packs/{pack}
     */
    public function update(Request $request): Response
    {
        $user = $this->user();
        $pack = $this->packs->findEditable($request->param('pack'), $user);
        $this->validate($request);
        $this->packs->update($pack, ...$this->formValues($request));
        return Response::json(['pack' => $this->packs->find($pack->id())->data($user)]);
    }

    /**
     * DELETE /api/packs/{pack}
     */
    public function delete(Request $request): Response
    {
        $pack = $this->packs->findEditable($request->param('pack'), $this->user());
        $this->packs->delete($pack);
        return Response::json(['deleted' => true]);
    }

    /**
     * Τίτλος 3 έως 80 χαρακτήρες, περιγραφή έως 500, και το is_public πρέπει να είναι true ή false.
     */
    private function validate(Request $request): void
    {
        $form = new Validator($request->body(), $this->db);
        $form->required('title', 'τίτλος');
        $form->length('title', 'τίτλος', 3, 80);
        $form->length('description', 'περιγραφή', 0, 500);
        $form->stopIfErrors();
        if (!is_bool($request->input('is_public'))) {
            $message = 'Διάλεξε αν το πακέτο είναι δημόσιο ή ιδιωτικό.';
            throw new ApiError(422, $message, ['is_public' => [$message]]);
        }
    }

    /**
     * Οι τιμές της φόρμας με τη σειρά που τις θέλει το PackRepository: [τίτλος, περιγραφή, δημόσιο].
     * (Το ... στις κλήσεις παραπάνω «απλώνει» τον πίνακα σε τρεις ξεχωριστές παραμέτρους.)
     */
    private function formValues(Request $request): array
    {
        return [trim((string) $request->input('title')), trim((string) $request->input('description', '')), $request->input('is_public')];
    }
}
