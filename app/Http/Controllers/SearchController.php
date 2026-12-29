<?php

namespace App\Http\Controllers;

use App\Services\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, SiteSearch $search): JsonResponse
    {
        $words = mb_substr(trim((string) $request->string('q')), 0, 80);

        return response()->json(['groups' => preg_match_all('/[\p{L}\p{N}]/u', $words) < 2 ? [] : $search->find($request->user(), $words)]);
    }
}
