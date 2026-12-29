<?php

/*
 * ReportController.php
 *
 * POST /api/photos/{photo}/reports   αναφορά λάθους για μια φωτογραφία
 *
 * Η λογική (μία αναφορά ανά χρήστη, αποκλεισμός στις 3) είναι στο ReportService.
 */

class ReportController extends Controller
{
    private Database $db;
    private PhotoRepository $photos;
    private ReportService $reports;
    private RateLimiter $rateLimiter;

    public function __construct(
        Auth $auth,
        Database $db,
        PhotoRepository $photos,
        ReportService $reports,
        RateLimiter $rateLimiter
    ) {
        parent::__construct($auth);
        $this->db = $db;
        $this->photos = $photos;
        $this->reports = $reports;
        $this->rateLimiter = $rateLimiter;
    }

    /**
     * POST /api/photos/{photo}/reports
     * Στέλνουμε: reason (ένας από τους λόγους του ReportService::REASONS) και, αν θέλει, comment.
     * Μόνο για φωτογραφίες που ο παίκτης έχει ήδη δει (και αποκαλυφθεί) σε παιχνίδι.
     */
    public function create(Request $request): Response
    {
        $user = $this->user();
        // το πολύ 20 αναφορές το λεπτό από τον ίδιο υπολογιστή
        $this->rateLimiter->hit('report', $request->ip(), 20, 60);
        $photo = $this->photos->findOrFail($request->param('photo'));
        if (!$this->photos->wasRevealedTo($user, $photo)) {
            throw new ApiError(403, 'Δεν έχεις δει ακόμα αυτή τη φωτογραφία σε παιχνίδι.');
        }
        $this->validate($request);
        $comment = trim((string) $request->input('comment'));
        $excluded = $this->reports->report($user, $photo, $request->input('reason'), $comment);
        return Response::json(['reported' => true, 'excluded' => $excluded], 201);
    }

    /**
     * Ο λόγος είναι υποχρεωτικός και πρέπει να είναι ένας από τους γνωστούς. Το σχόλιο έως 300 χαρακτήρες.
     */
    private function validate(Request $request): void
    {
        $form = new Validator($request->body(), $this->db);
        $form->required('reason', 'λόγος');
        $form->inList('reason', 'λόγος', ReportService::REASONS);
        $form->length('comment', 'σχόλιο', 0, 300);
        $form->stopIfErrors();
    }
}
