<?php

namespace App\Http\Controllers;

use App\Services\Designs\DesignCatalog;
use Illuminate\Contracts\View\View;

class DesignController extends Controller
{
    public function __construct(private readonly DesignCatalog $catalog) {}

    public function index(): View
    {
        return view('design-viewer.index', ['proposals' => $this->catalog->proposals()]);
    }

    public function show(string $proposal): View
    {
        return view('design-viewer.show', [
            'proposal' => $this->catalog->find($proposal) ?? abort(404),
        ]);
    }

    public function variant(string $proposal, string $variant): View
    {
        return view()->file($this->catalog->variantPath($proposal, $variant) ?? abort(404));
    }
}
