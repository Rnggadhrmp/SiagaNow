<?php

namespace App\Http\Controllers\Api;

use App\Http\Middleware\ExhibitionScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Shared family and emergency destinations in the exhibition website.
final class VisitorController
{
    public function __invoke(Request $request, FamilyGroupController $groups): View
    {
        abort_unless(ExhibitionScope::enabled(), 404);
        $emergency = $request->routeIs('emergency.index');

        return view('visitor', [
            'emergency' => $emergency,
            'groups' => $emergency ? [] : $groups->index($request)->getData(true)['data'],
        ]);
    }
}
