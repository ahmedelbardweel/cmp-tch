<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The folders a person puts the services in. Everyone has their own. */
class ServiceFolderController extends Controller
{
    /** All the folders at once, as the page shows them. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'folders' => ['present', 'list', 'max:30'],
            'folders.*.id' => ['required', 'string', 'alpha_num:ascii', 'max:20', 'distinct'],
            'folders.*.name' => ['required', 'string', 'max:40'],
            'folders.*.types' => ['present', 'list', 'max:500'],
            'folders.*.types.*' => ['integer'],
        ], [
            'folders.max' => app()->getLocale() === 'ar' ? 'لا يمكن إنشاء أكثر من 30 مجلدًا.' : 'You can have 30 folders at most.',
        ]);

        $user = $request->user();
        if ($user->serviceFolders() !== null) {
            // A service is in one folder at most
            $placed = [];
            $folders = array_map(function (array $folder) use (&$placed) {
                $types = array_values(array_diff(array_unique(array_map('intval', $folder['types'])), $placed));
                $placed = [...$placed, ...$types];

                return ['id' => $folder['id'], 'name' => trim($folder['name']), 'types' => $types];
            }, $data['folders']);
            $user->forceFill(['service_layout' => [...$user->serviceLayout(), 'folders' => $folders]])->save();
        }

        return back();
    }
}
