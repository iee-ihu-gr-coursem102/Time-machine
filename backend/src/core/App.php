<?php
/*
* App.php
*
* Η «καρδιά» του backend. Για κάθε αίτημα:
* 1. ξεκινάει το session (για να ξέρουμε ποιος είναι συνδεδεμένος)
* 2. ετοιμάζει και ελέγχει το CSRF token (προστασία από άλλα sites)
* 3. δίνει το αίτημα στον Router
* 4. εγγυάται ότι η απάντηση είναι ΠΑΝΤΑ JSON, ακόμα κι αν κάτι πάει στραβά
*/
class App
{
    private Router $router;
    private Session $session;
    private Csrf $csrf;
    private Database $db;
    private Logger $logger;
    private Config $config;
    public function __construct(
        Router $router,
        Session $session,
        Csrf $csrf,
        Database $db,
        Logger $logger,
        Config $config
    ) {
        $this->router = $router;
        $this->session = $session;
        $this->csrf = $csrf;
        $this->db = $db;
        $this->logger = $logger;
        $this->config = $config;
    }
    public function handle(Request $request): Response
    {
        try {
            $this->session->start($request->isHttps());
            $this->csrf->prepareToken($request);
            $this->csrf->check($request);
            return $this->router->dispatch($request);
        } catch (ApiError $error) {
            // Ένα «δικό μας» σφάλμα (401, 404, 422...): ακυρώνουμε ό,τι είχε αλλάξει στη βάση
            $this->db->rollBackIfOpen();
            return $error->toResponse();
        } catch (Throwable $error) {
            $this->db->rollBackIfOpen();
            return $this->crashResponse($error);
        }
    }
    /**
     * Κάτι χάλασε στον server (bug, έπεσε η βάση...). Το γράφουμε στο log και στον χρήστη
     * λέμε μόνο ένα γενικό μήνυμα. Τις λεπτομέρειες τις δείχνουμε μόνο στον υπολογιστή μας
     * (APP_DEBUG=true), ποτέ στον κανονικό server.
     */
    private function crashResponse(Throwable $error): Response
    {
        $this->logger->error($error);
        $data = ['message' => 'Κάτι πήγε στραβά στον server.'];
        if ($this->config->isDebug()) {
            $data['debug'] = $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')';
        }
        return Response::json($data, 500);
    }
}
