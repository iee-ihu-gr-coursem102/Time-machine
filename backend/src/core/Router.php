<?php

/*
 * Router.php
 *
 * Ο «κατάλογος» του API: για κάθε μέθοδο και διαδρομή, ποια συνάρτηση απαντάει.
 *   $router->add('GET', '/api/ping', function (Request $request) { ... });
 * Για κάθε αίτημα, η dispatch() βρίσκει ποια ταιριάζει και την καλεί.
 */

class Router
{
    // κάθε στοιχείο: ['method' => 'GET', 'path' => '/api/ping', 'handler' => συνάρτηση]
    private array $routes = [];

    /**
     * Προσθέτει μια διεύθυνση στον κατάλογο.
     */
    public function add(string $method, string $path, callable $handler): void
    {
        // TODO: πρόσθεσε στο $this->routes έναν πίνακα με τα τρία στοιχεία
        //       (υπόδειξη: $this->routes[] = [...]; το [] σημαίνει «βάλε στο τέλος»)
        $this->routes[] = ['method' => $method, 'path' => $path, 'handler' => $handler];
    }

    /**
     * Βρίσκει ποια διεύθυνση ταιριάζει στο αίτημα και καλεί τη συνάρτησή της.
     * Αν δεν ταιριάζει καμία: 404.
     */
    public function dispatch(Request $request): Response
    {
        // TODO: για κάθε $route μέσα στο $this->routes (foreach):
        //         αν η μέθοδος ΚΑΙ η διαδρομή ταιριάζουν με του $request,
        //         κάλεσε τον handler με το $request και ΕΠΙΣΤΡΕΨΕ αυτό που δίνει
        //         (υπόδειξη: $route['handler']($request))
        foreach($this->routes as $route){
            if($route['method']===$request->method() && $route['path']===$request->path()){
                return $route['handler']($request);
            }
        }
        return Response::json(['message' => 'Δεν βρέθηκε.'], 404);
        // TODO: αν φτάσαμε εδώ, δεν ταίριαξε καμία: επίστρεψε Response::json(..., 404)
    }
}