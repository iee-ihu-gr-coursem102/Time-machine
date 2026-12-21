<?php

/*
 * CategoryController.php
 *
 * Οι θεματικές κατηγορίες, για τη φόρμα «Νέο παιχνίδι».
 */

class CategoryController extends Controller
{
    private CategoryRepository $categories;

    public function __construct(Auth $auth, CategoryRepository $categories)
    {
        parent::__construct($auth);
        $this->categories = $categories;
    }

    /**
     * GET /api/categories
     * Όλες οι κατηγορίες. Μόνο για συνδεδεμένους χρήστες.
     */
    public function list(Request $request): Response
    {
        $this->user();
        $list = [];
        foreach ($this->categories->all() as $category) {
            $list[] = $category->toArray();
        }
        return $this->json(['categories' => $list]);
    }
}