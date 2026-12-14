<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProfileController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
        ];
    }
    /**
     * Show the user's profile.
     */
    public function index()
    {
        $user = auth()->user();
        return view('tenant.profile.index', compact('user'));
    }

    /**
     * Update the user's profile.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->hasFile('avatar')) {
            // Delete old disk avatar if it was a file path (not a data URI)
            if ($user->avatar && !str_starts_with($user->avatar, 'data:')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }

            // Store avatar directly as a compact data URI so it persists across stateless/serverless hosts (e.g. Wasmer)
            $file = $request->file('avatar');
            $mime = $file->getMimeType() ?: 'image/png';
            $raw = file_get_contents($file->getRealPath());

            if (function_exists('imagecreatefromstring') && $raw !== false) {
                $img = @imagecreatefromstring($raw);
                if ($img !== false) {
                    $w = imagesx($img);
                    $h = imagesy($img);
                    $max = 256;
                    if ($w > $max || $h > $max) {
                        $ratio = min($max / $w, $max / $h);
                        $nw = max(1, (int) round($w * $ratio));
                        $nh = max(1, (int) round($h * $ratio));
                        $resized = imagecreatetruecolor($nw, $nh);
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagedestroy($img);
                        $img = $resized;
                    }
                    ob_start();
                    imagepng($img, null, 7);
                    $encoded = ob_get_clean();
                    imagedestroy($img);
                    if ($encoded !== false && strlen($encoded) > 0) {
                        $raw = $encoded;
                        $mime = 'image/png';
                    }
                }
            }

            $user->avatar = 'data:' . $mime . ';base64,' . base64_encode((string) $raw);
        }

        if ($request->filled('new_password')) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        return redirect()->back()->with('success', ___('Profile updated successfully.'));
    }
}
