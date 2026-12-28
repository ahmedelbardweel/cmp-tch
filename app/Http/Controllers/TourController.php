<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** The short tours shown on a first visit (steps are in resources/js/utils/tours.js). */
class TourController extends Controller
{
    /** Finishing a tour ends that one. Skipping ends them all. */
    public function store(Request $request): Response
    {
        $data = $request->validate(['tour' => ['required', Rule::in([...User::TOURS, 'all'])]]);
        $user = $request->user();

        if ($user->unseenTours() !== []) {
            $seen = $data['tour'] === 'all' ? User::TOURS : [...($user->tours_seen ?? []), $data['tour']];
            $user->forceFill(['tours_seen' => array_values(array_unique($seen))])->save();
        }

        return response()->noContent();
    }

    /** From the account page: show every tour again, starting at the home page */
    public function restart(Request $request): RedirectResponse
    {
        if ($request->user()->hasTours()) {
            $request->user()->forceFill(['tours_seen' => null])->save();
        }

        return to_route('dashboard');
    }
}
