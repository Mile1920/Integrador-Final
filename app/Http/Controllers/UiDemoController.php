<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class UiDemoController extends Controller
{
    public function __invoke(Request $request): View
    {
        if (!config('app.debug')) {
            abort(404);
        }
        if (!auth()->check() || !auth()->user()->hasRole('administrador-principal')) {
            abort(403);
        }
        return view('ui-demo');
    }
}
