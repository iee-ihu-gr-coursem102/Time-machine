<?php

/*
* CategoryController.php (Υποσύστημα Β)
*
* Οι θεματικές κατηγορίες (π.χ. «Μεταφορές & οχήματα»), για τη φόρμα «Νέο παιχνίδι».
*/
class CategoryController extends Controller
{
    private CategoryRepository $categories;
    private PhotoRepository $photos;
    public function __construct(Auth $auth, CategoryRepository $categories, PhotoRepository $photos)
    {
        parent::__construct($auth);
        $this->categories = $categories;
        $this->photos = $photos;
    }
    /**
     * GET /api/categories
     * Όλες οι κατηγορίες με το πόσες φωτογραφίες έχει η καθεμία.
     */
    public function list(Request $request): Response
    {
        $this->user();
        $list = [];
        foreach ($this->categories->allWithPhotoCounts() as $category) {
            $list[] = $category->toArray();
        }
        return Response::json(['categories' => $list, 'totalPhotos' => $this->photos->countActive()]);
    }
}
