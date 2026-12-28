<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** The guided tour shown on a first visit (its pages are in resources/js/utils/tourStops.js). */
class TourController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate(['tour' => ['required', Rule::in(User::TOURS)]]);
        $user = $request->user();

        if ($user->unseenTours() !== []) {
            $user->forceFill(['tours_seen' => array_values(array_unique([...($user->tours_seen ?? []), $data['tour']]))])->save();
        }

        return response()->noContent();
    }

    /** From the account page: show the tour again, starting at the home page */
    public function restart(Request $request): RedirectResponse
    {
        if ($request->user()->hasTours()) {
            $request->user()->forceFill(['tours_seen' => null])->save();
        }

        return to_route('dashboard');
    }
}
