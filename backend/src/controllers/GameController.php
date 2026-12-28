<?php

/*
 * GameController.php (Υποσυστήματα Γ και Δ)
 *
 * Τα endpoints του παιχνιδιού. Η «λογική» είναι στις κλάσεις του φακέλου src/game
 * (Lobby, GameEngine, GuessService, GameView), εδώ μόνο ελέγχουμε και τις καλούμε.
 */

class GameController extends Controller
{
    private Database $db;
    private GameRepository $games;
    private PlayerRepository $players;
    private Lobby $lobby;
    private GameEngine $engine;
    private GuessService $guessService;
    private GameView $view;

    public function __construct(
        Auth $auth,
        Database $db,
        GameRepository $games,
        PlayerRepository $players,
        Lobby $lobby,
        GameEngine $engine,
        GuessService $guessService,
        GameView $view
    ) {
        parent::__construct($auth);
        $this->db = $db;
        $this->games = $games;
        $this->players = $players;
        $this->lobby = $lobby;
        $this->engine = $engine;
        $this->guessService = $guessService;
        $this->view = $view;
    }

    /**
     * POST /api/games
     * Νέο παιχνίδι. Επιστρέφει τον κωδικό του.
     */
    public function create(Request $request): Response
    {
        $user = $this->user();
        $this->checkGameForm($request);
        $code = $this->lobby->create($user, new GameSettings($request));
        return Response::json(['code' => $code], 201);
    }

    /**
     * POST /api/games/{code}/join
     * Είσοδος σε lobby με τον κωδικό.
     */
    public function join(Request $request): Response
    {
        $user = $this->user();
        $game = $this->games->findByCode($request->param('code'));
        $this->lobby->join($game, $user);
        return Response::json(['code' => $game->code()]);
    }

    /**
     * GET /api/games/{code}/state
     * Το «poll»: το frontend το καλεί κάθε 1-2 δευτερόλεπτα.
     * Πρώτα προχωράμε το παιχνίδι αν έληξε κάποιος χρόνος και μετά επιστρέφουμε την κατάσταση.
     */
    public function state(Request $request): Response
    {
        $user = $this->user();
        $game = $this->engine->advance($this->gameOfPlayer($request, $user));
        $this->players->touch($game, $user);
        return Response::json($this->view->build($game, $user));
    }

    /**
     * POST /api/games/{code}/start
     * Ο host ξεκινάει το παιχνίδι.
     */
    public function start(Request $request): Response
    {
        $user = $this->user();
        $game = $this->games->findByCode($request->param('code'));
        $game->checkIsHost($user);
        $this->engine->start($game);
        return $this->freshView($game, $user);
    }

    /**
     * POST /api/games/{code}/next
     * Ο host πάει στον επόμενο γύρο χωρίς να περιμένει να τελειώσει η αποκάλυψη.
     */
    public function next(Request $request): Response
    {
        $user = $this->user();
        $game = $this->games->findByCode($request->param('code'));
        $game->checkIsHost($user);
        $this->engine->skipReveal($game);
        return $this->freshView($game, $user);
    }

    /**
     * POST /api/games/{code}/guesses
     * Η απάντηση του παίκτη: μια χρονιά από 1850 έως 1999.
     */
    public function guess(Request $request): Response
    {
        $user = $this->user();
        $game = $this->gameOfPlayer($request, $user);
        $form = new Validator($request->body(), $this->db);
        $form->required('year', 'χρονιά');
        $form->integer('year', 'χρονιά', Photo::MIN_YEAR, Photo::MAX_YEAR);
        $form->stopIfErrors();
        $this->guessService->submit($game, $user, (int) $request->input('year'));
        return $this->freshView($game, $user);
    }

    /**
     * POST /api/games/{code}/leave
     * Ο παίκτης φεύγει από το παιχνίδι.
     */
    public function leave(Request $request): Response
    {
        $user = $this->user();
        $this->lobby->leave($this->gameOfPlayer($request, $user), $user);
        return Response::json(['ok' => true]);
    }

    /**
     * Το παιχνίδι της διεύθυνσης, αφού ελέγξουμε ότι ο χρήστης είναι παίκτης του (αλλιώς 403).
     */
    private function gameOfPlayer(Request $request, User $user): Game
    {
        $game = $this->games->findByCode($request->param('code'));
        $this->players->checkIsPlayer($game, $user);
        return $game;
    }

    /**
     * Η κατάσταση του παιχνιδιού ξαναδιαβασμένη από τη βάση (μετά από μια αλλαγή).
     */
    private function freshView(Game $game, User $user): Response
    {
        return Response::json($this->view->build($this->games->find($game->id()), $user));
    }

    /**
     * Ελέγχει τη φόρμα «Νέο παιχνίδι».
     */
    private function checkGameForm(Request $request): void
    {
        $sources = [RandomPhotoSource::NAME, CategoryPhotoSource::NAME, PackPhotoSource::NAME];
        $form = new Validator($request->body(), $this->db);
        $form->required('mode', 'τρόπος παιχνιδιού');
        $form->inList('mode', 'τρόπος παιχνιδιού', [Game::SOLO, Game::MULTI]);
        $form->required('source', 'πηγή φωτογραφιών');
        $form->inList('source', 'πηγή φωτογραφιών', $sources);
        $form->numberInList('total_rounds', 'γύροι', Game::ROUND_CHOICES);
        $form->integer('round_seconds', 'δευτερόλεπτα', 15, 120);
        $this->checkSourceChoice($form, $request->input('source'));
        $form->stopIfErrors();
    }

    /**
     * Η κατηγορία χρειάζεται μόνο αν ο χρήστης διάλεξε «κατηγορία» (το ίδιο και το πακέτο).
     */
    private function checkSourceChoice(Validator $form, mixed $source): void
    {
        if ($source === CategoryPhotoSource::NAME) {
            $form->required('category_id', 'κατηγορία');
            $form->exists('category_id', 'κατηγορία', 'categories');
        }
        if ($source === PackPhotoSource::NAME) {
            $form->required('pack_id', 'πακέτο');
            $form->exists('pack_id', 'πακέτο', 'packs');
        }
    }

    /**
     * GET /api/games/{code}/check
     * Έχει ο κωδικός σωστή μορφή; (το πρώτο endpoint του παιχνιδιού, από το μάθημα 4)
     */
    public function checkCode(Request $request): Response
    {
        $code = $request->param('code');
        if (strlen($code) !== 6) {
            throw new ApiError(422, 'Ο κωδικός πρέπει να έχει 6 χαρακτήρες.');
        }
        return Response::json(['code' => $code, 'valid' => true]);
    }
}
