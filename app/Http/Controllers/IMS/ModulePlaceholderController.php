<?php

namespace App\Http\Controllers\IMS;

use App\Http\Controllers\Controller;

class ModulePlaceholderController extends Controller
{
    /**
     * Display a Coming Soon placeholder page for upcoming IMS modules.
     */
    public function show(string $module)
    {
        $modules = config('ims.placeholder_modules', []);

        if (!isset($modules[$module])) {
            abort(404);
        }

        return view('ims.placeholder', [
            'moduleKey' => $module,
            'module' => $modules[$module],
        ]);
    }
}
