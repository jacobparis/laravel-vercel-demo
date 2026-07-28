<?php

namespace App\Jobs;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProcessAsset implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $assetId,
        public readonly string $assetPath,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [2, 5, 10];
    }

    public function handle(): void
    {
        $disk = Storage::disk('vercel');
        $stream = $disk->readStream($this->assetPath);

        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read uploaded asset [{$this->assetPath}].");
        }

        $hash = hash_init('sha256');
        hash_update_stream($hash, $stream);
        fclose($stream);

        $result = [
            'assetId' => $this->assetId,
            'path' => $this->assetPath,
            'sha256' => hash_final($hash),
            'size' => $disk->size($this->assetPath),
            'mimeType' => $disk->mimeType($this->assetPath),
            'processedAt' => now()->toIso8601String(),
            'runtime' => [
                'framework' => app()->version(),
                'php' => PHP_VERSION,
                'queue' => config('queue.default'),
                'storage' => config('filesystems.default'),
            ],
        ];

        $disk->put(
            "results/{$this->assetId}.json",
            json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            ['visibility' => 'private'],
        );

        if (filled(config('vercel.reverb.url')) && filled(config('vercel.reverb.app_secret'))) {
            Broadcast::connection('vercel-reverb')->broadcast(
                [new Channel('laravel-demo')],
                'AssetProcessed',
                $result,
            );
        }
    }
}
