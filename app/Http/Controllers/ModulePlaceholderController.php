<?php

namespace App\Http\Controllers;

use App\Support\Navigation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shows the planned features of a module that is not built yet
 * ("rencana" = Fase 1, "segera" = Coming Soon, Fase 2–3).
 */
class ModulePlaceholderController extends Controller
{
    public function __invoke(Request $request, string $module): Response
    {
        $definition = Navigation::module($module);

        abort_if($definition === null, 404);

        return Inertia::render('modules/placeholder', [
            'module' => [
                'key' => $definition['key'],
                'title' => $definition['title'],
                'description' => $definition['description'],
                'status' => $definition['status'],
                'phase' => $definition['phase'],
                'features' => $definition['features'] ?? [],
                'decisions' => $definition['decisions'] ?? [],
            ],
        ]);
    }
}
