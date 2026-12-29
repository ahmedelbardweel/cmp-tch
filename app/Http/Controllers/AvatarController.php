<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A person's own photo, changed from their profile. */
class AvatarController extends Controller
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function update(Request $request): RedirectResponse
    {
        if (! User::avatarsReady()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'الصورة الشخصية تعمل بعد أن يشغّل مدير الموقع «تحديث الموقع».'
                : 'Photos work after an admin runs the site update.');
        }
        $request->validate(['avatar_file' => ['required', ...User::AVATAR_RULES]]);

        $user = $request->user();
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $this->files->store($request->file('avatar_file'), 'public-media', 'avatar_file')])->save();
        $this->files->delete($old);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حفظ صورتك.' : 'Your photo was saved.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($old = $user->avatar_path) {
            $user->forceFill(['avatar_path' => null])->save();
            $this->files->delete($old);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف صورتك.' : 'Your photo was removed.');
    }
}
