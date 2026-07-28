<?php

namespace Tests\Feature;

use App\Jobs\ProcessAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetPipelineTest extends TestCase
{
    public function test_an_image_is_streamed_to_blob_and_dispatched_to_the_native_queue(): void
    {
        Storage::fake('vercel');
        Queue::fake();

        $response = $this->post('/assets', [
            'asset' => UploadedFile::fake()->createWithContent(
                'demo.png',
                base64_decode(
                    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
                    true,
                ),
            ),
        ]);

        $response->assertRedirect();
        Storage::disk('vercel')->assertCount('uploads', 1);
        Queue::assertPushed(ProcessAsset::class);
    }

    public function test_the_queued_job_writes_verifiable_blob_metadata(): void
    {
        Storage::fake('vercel');
        Storage::disk('vercel')->put('uploads/demo.png', 'laravel-on-vercel');

        $job = new ProcessAsset('01KTESTDEMO000000000000000', 'uploads/demo.png');
        $job->handle();

        Storage::disk('vercel')->assertExists('results/01KTESTDEMO000000000000000.json');
        $result = json_decode(
            Storage::disk('vercel')->get('results/01KTESTDEMO000000000000000.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame(hash('sha256', 'laravel-on-vercel'), $result['sha256']);
        $this->assertSame(17, $result['size']);
    }
}
