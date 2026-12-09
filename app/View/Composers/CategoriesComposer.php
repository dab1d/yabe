<?php

namespace App\View\Composers;

use App\Models\Category;
use Illuminate\View\View;

// The category marquee lives in the layout, so every page needs the categories list.
class CategoriesComposer
{
    public function compose(View $view): void
    {
        $view->with('categories', Category::orderBy('name')->get());
    }
}
