<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        return view('welcome', [
            'assetId' => $request->string('asset')->toString(),
            'reverbKey' => config('vercel.reverb.app_key'),
            'reverbUrl' => config('vercel.reverb.url'),
        ]);
    }

    public function show(string $assetId): StreamedResponse
    {
        $result = $this->result($assetId);
        $disk = Storage::disk('vercel');
        $stream = $disk->readStream($result['path']);

        abort_unless(is_resource($stream), 404);

        return response()->stream(
            static function () use ($stream): void {
                fpassthru($stream);
                fclose($stream);
            },
            200,
            [
                'Cache-Control' => 'private, no-store',
                'Content-Disposition' => 'inline',
                'Content-Length' => (string) $result['size'],
                'Content-Type' => (string) $result['mimeType'],
            ],
        );
    }

    public function status(string $assetId): JsonResponse
    {
        $path = "results/{$assetId}.json";
        $disk = Storage::disk('vercel');

        if (! $disk->exists($path)) {
            return response()->json([
                'assetId' => $assetId,
                'status' => 'processing',
            ], 202);
        }

        return response()->json([
            ...$this->result($assetId),
            'previewUrl' => route('assets.show', $assetId),
            'status' => 'complete',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset' => ['required', 'image', 'max:4096'],
        ]);
        $file = $validated['asset'];
        $assetId = (string) Str::ulid();
        $extension = strtolower($file->guessExtension() ?: 'bin');
        $path = "uploads/{$assetId}.{$extension}";
        $stream = fopen($file->getRealPath(), 'rb');

        abort_unless(is_resource($stream), 422, 'The uploaded asset could not be opened.');

        try {
            Storage::disk('vercel')->put($path, $stream, ['visibility' => 'private']);
        } finally {
            fclose($stream);
        }

        ProcessAsset::dispatch($assetId, $path);

        return to_route('home', ['asset' => $assetId]);
    }

    /**
     * @return array<string, mixed>
     */
    private function result(string $assetId): array
    {
        abort_unless(Str::isUlid($assetId), 404);

        $contents = Storage::disk('vercel')->get("results/{$assetId}.json");
        $result = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        abort_unless(is_array($result) && ($result['assetId'] ?? null) === $assetId, 404);

        return $result;
    }
}
