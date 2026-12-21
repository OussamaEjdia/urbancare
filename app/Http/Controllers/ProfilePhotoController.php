<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportPhotoSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ProfilePhotoController extends Controller
{
    public function store(Request $request, ReportPhotoSanitizer $photos): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048']]);
        $jpeg = $photos->toJpeg(file_get_contents($request->file('photo')->getRealPath()));
        if ($jpeg === null) {
            return back()->withErrors(['photo' => __('Cette image ne peut pas être utilisée.')]);
        }

        $user = $request->user();
        $previous = $user->profile_photo_path;
        $path = 'profile-photos/'.Str::uuid().'.jpg';
        if (! Storage::disk('local')->put($path, $jpeg)) {
            return back()->withErrors(['photo' => __('La photo n’a pas pu être enregistrée. Réessayez.')]);
        }
        $user->forceFill(['profile_photo_path' => $path])->save();
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('success', __('Votre photo de profil a été mise à jour.'));
    }

    public function show(Request $request, User $user): Response
    {
        $viewer = $request->user();
        abort_unless(($user->isAgent() && $user->is_active) || $viewer?->id === $user->id || $viewer?->isAdmin(), 404);
        abort_unless($user->profile_photo_path && Storage::disk('local')->exists($user->profile_photo_path), 404);

        return Storage::disk('local')->response($user->profile_photo_path, null, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
