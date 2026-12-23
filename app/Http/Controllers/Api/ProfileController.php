<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ProfileController extends Controller
{
    public function update(Request $request): Response
    {
        $input = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'not_regex:/[\p{Cc}]/u'],
            'phone' => ['sometimes', filled($request->user()->phone) ? 'required' : 'nullable', 'string', 'max:25'],
            'avatar' => ['bail', 'nullable', 'file', 'max:2048',
                'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'user_id' => ['prohibited'],
            'avatar_path' => ['prohibited'],
        ], [
            'name.*' => 'Masukkan nama dengan panjang maksimal 255 karakter.',
            'phone.*' => 'Masukkan nomor telepon yang valid.',
            'avatar.*' => 'Pilih foto JPG, PNG, atau WebP hingga 2 MB dan 4096 × 4096 piksel.',
        ]);
        $remove = $request->boolean('remove_avatar');
        if (($remove && isset($input['avatar'])) ||
            (! $remove && ! isset($input['name']) && ! isset($input['phone']) && ! isset($input['avatar']))) {
            throw ValidationException::withMessages(['avatar' => 'Pilih satu perubahan profil yang valid.']);
        }

        $id = $request->user()->getKey();
        $bytes = isset($input['avatar']) ? $this->encode($input['avatar']) : null;
        $path = $bytes === null ? null : 'avatars/'.$id.'/'.Str::random(40).'.jpg';
        $old = null;
        try {
            if ($path && ! Storage::disk('local')->put($path, $bytes, 'private')) {
                throw new \RuntimeException('Private media unavailable.');
            }
            $user = DB::transaction(function () use ($id, $input, $path, $remove, &$old) {
                $user = User::query()->lockForUpdate()->findOrFail($id);
                abort_unless(($user->account_status ?? 'active') === 'active', 403);
                if (! $user->profileEditable()) {
                    throw ValidationException::withMessages(['name' => 'Perubahan profil belum tersedia.']);
                }
                if (isset($input['phone']) && $input['phone'] !== $user->phone) {
                    if (! preg_match('/\A\+?[0-9]{8,15}\z/', $input['phone']) ||
                        User::where('phone', $input['phone'])->whereKeyNot($id)->lockForUpdate()->first(['id'])) {
                        throw ValidationException::withMessages([
                            'phone' => 'Gunakan nomor yang tersedia dengan 8–15 digit dan awalan + opsional.',
                        ]);
                    }
                    $user->phone = $input['phone'];
                }
                $user->name = $input['name'] ?? $user->name;
                if ($path || $remove) {
                    $old = $this->ownedPath($user);
                    $user->avatar_path = $path;
                }
                if (! $user->save()) {
                    throw new \RuntimeException('Profile write failed.');
                }

                return $user;
            });
        } catch (Throwable $e) {
            $this->discard($path);
            if ($e instanceof ValidationException || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }
            Log::warning('Profile persistence unavailable.');
            abort(503, 'Profil belum dapat disimpan. Coba lagi nanti.');
        }
        $this->discard($old);

        return $request->is('api/*') || $request->expectsJson()
            ? response()->json(['data' => $user->profileData()])->header('Cache-Control', 'private, no-store')
            : back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function avatar(Request $request): Response
    {
        $user = $request->user();
        $path = $this->ownedPath($user);
        abort_unless($path && $request->query('v', $user->avatarVersion()) === $user->avatarVersion(), 404);
        $storage = Storage::disk('local');
        abort_unless($storage->exists($path), 404);

        return $storage->response($path, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ownedPath(User $user): ?string
    {
        return preg_match('#\Aavatars/'.$user->getKey().'/[A-Za-z0-9]{40}\.jpg\z#', $user->avatar_path ?? '')
            ? $user->avatar_path : null;
    }

    private function discard(?string $path): void
    {
        if (! $path) {
            return;
        }
        try {
            if (Storage::disk('local')->delete($path)) {
                return;
            }
        } catch (Throwable) {
            // Never disclose storage paths, even in the log.
        }
        Log::warning('Private avatar cleanup failed.');
    }

    private function encode(UploadedFile $file): string
    {
        // Decode and re-encode to remove location metadata and any appended payload.
        abort_unless(function_exists('imagecreatefromstring') && function_exists('imagejpeg'), 503);
        $image = @imagecreatefromstring($file->get());
        if (! $image) {
            throw ValidationException::withMessages(['avatar' => 'Foto tidak dapat dibaca.']);
        }
        $ratio = min(1, 1024 / max(imagesx($image), imagesy($image)));
        $w = max(1, (int) round(imagesx($image) * $ratio));
        $h = max(1, (int) round(imagesy($image) * $ratio));
        $photo = imagecreatetruecolor($w, $h);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled($photo, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));
        ob_start();
        try {
            $encoded = imagejpeg($photo, null, 88);
        } finally {
            $bytes = ob_get_clean();
        }
        abort_unless($encoded && $bytes && strlen($bytes) <= 2097152, 503);

        return $bytes;
    }
}
