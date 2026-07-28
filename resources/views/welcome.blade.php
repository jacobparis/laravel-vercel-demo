<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Laravel on Vercel</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased">
        <main class="mx-auto flex min-h-screen max-w-6xl flex-col px-6 py-12 lg:px-8">
            <header class="flex flex-col gap-6 border-b border-white/10 pb-10 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="mb-3 font-mono text-xs uppercase tracking-[0.24em] text-emerald-400">
                        Zero-config framework experiment
                    </p>
                    <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-white sm:text-6xl">
                        The real Laravel runtime, on Vercel.
                    </h1>
                </div>
                <div class="flex gap-2 text-xs">
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">Laravel {{ app()->version() }}</span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">PHP {{ PHP_VERSION }}</span>
                </div>
            </header>

            <section class="grid flex-1 gap-8 py-10 lg:grid-cols-[1.1fr_0.9fr]">
                <div class="rounded-3xl border border-white/10 bg-white/[0.035] p-6 shadow-2xl shadow-black/20 sm:p-8">
                    <div class="mb-8 flex items-start justify-between gap-6">
                        <div>
                            <h2 class="text-xl font-medium text-white">Blob → Queue → WebSocket</h2>
                            <p class="mt-2 max-w-xl text-sm leading-6 text-zinc-400">
                                Upload an image. Laravel streams it to Vercel Blob, dispatches a normal queued job,
                                and publishes the result through a Reverb-compatible Vercel WebSocket.
                            </p>
                        </div>
                        <span id="socket-state" class="shrink-0 rounded-full bg-zinc-800 px-3 py-1 font-mono text-[11px] text-zinc-400">
                            socket idle
                        </span>
                    </div>

                    <form action="{{ route('assets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <label class="group flex min-h-64 cursor-pointer flex-col items-center justify-center rounded-2xl border border-dashed border-white/15 bg-black/20 px-6 text-center transition hover:border-emerald-400/60 hover:bg-emerald-400/[0.04]">
                            <svg class="mb-4 size-9 text-zinc-500 transition group-hover:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5V6.75A2.25 2.25 0 0 1 5.25 4.5h13.5A2.25 2.25 0 0 1 21 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 17.25v-.75Zm0 0 5.59-5.59a2.25 2.25 0 0 1 3.182 0L15 14.137l1.59-1.59a2.25 2.25 0 0 1 3.182 0L21 13.773M14.25 8.25h.008v.008h-.008V8.25Z"/>
                            </svg>
                            <span class="font-medium text-zinc-200">Choose an image</span>
                            <span id="file-name" class="mt-2 text-sm text-zinc-500">PNG, JPEG, GIF, or WebP up to 6 MB</span>
                            <input id="asset-input" class="sr-only" type="file" name="asset" accept="image/*" required>
                        </label>

                        @error('asset')
                            <p class="rounded-xl border border-red-400/20 bg-red-400/10 px-4 py-3 text-sm text-red-200">{{ $message }}</p>
                        @enderror

                        <button class="inline-flex w-full items-center justify-center rounded-xl bg-white px-4 py-3 text-sm font-medium text-zinc-950 transition hover:bg-emerald-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-zinc-950">
                            Run the Laravel pipeline
                        </button>
                    </form>
                </div>

                <aside class="flex flex-col gap-5">
                    <div id="result-card" class="min-h-80 overflow-hidden rounded-3xl border border-white/10 bg-white/[0.035]">
                        <div id="empty-result" class="flex min-h-80 flex-col items-center justify-center px-8 text-center">
                            <div class="mb-4 size-2 rounded-full bg-zinc-700"></div>
                            <h2 class="font-medium text-zinc-200">Waiting for a job</h2>
                            <p class="mt-2 max-w-xs text-sm leading-6 text-zinc-500">
                                The completed job metadata and Blob-backed preview appear here.
                            </p>
                        </div>
                        <div id="active-result" class="hidden">
                            <div class="aspect-video bg-black">
                                <img id="asset-preview" class="size-full object-contain" alt="Uploaded asset preview">
                            </div>
                            <div class="space-y-4 p-6">
                                <div class="flex items-center justify-between gap-4">
                                    <p id="job-state" class="font-medium text-amber-300">Processing in Vercel Queues…</p>
                                    <span id="job-attempt" class="font-mono text-[11px] text-zinc-500">at-least-once</span>
                                </div>
                                <dl class="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <dt class="text-zinc-500">Size</dt>
                                        <dd id="asset-size" class="mt-1 font-mono text-zinc-200">—</dd>
                                    </div>
                                    <div>
                                        <dt class="text-zinc-500">MIME</dt>
                                        <dd id="asset-mime" class="mt-1 font-mono text-zinc-200">—</dd>
                                    </div>
                                </dl>
                                <div>
                                    <p class="text-sm text-zinc-500">SHA-256</p>
                                    <p id="asset-hash" class="mt-1 break-all font-mono text-xs leading-5 text-zinc-300">—</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        @foreach ([
                            ['Vercel Blob', 'streamed'],
                            ['Vercel Queues', 'native job'],
                            ['WebSockets', 'Pusher 7'],
                        ] as [$label, $detail])
                            <div class="rounded-2xl border border-white/10 bg-white/[0.035] px-3 py-4">
                                <p class="font-medium text-zinc-200">{{ $label }}</p>
                                <p class="mt-1 text-zinc-500">{{ $detail }}</p>
                            </div>
                        @endforeach
                    </div>
                </aside>
            </section>

            <footer class="border-t border-white/10 pt-6 text-xs leading-5 text-zinc-500">
                No Dockerfile. No <code class="font-mono text-zinc-300">vercel.json</code>. The framework integration generated the container and queue consumer.
            </footer>
        </main>

        <script>
            const assetId = @json($assetId);
            const reverbUrl = @json($reverbUrl);
            const reverbKey = @json($reverbKey);
            const input = document.querySelector('#asset-input');
            const fileName = document.querySelector('#file-name');
            const socketState = document.querySelector('#socket-state');

            input.addEventListener('change', () => {
                fileName.textContent = input.files?.[0]?.name ?? 'PNG, JPEG, GIF, or WebP up to 6 MB';
            });

            const showPending = () => {
                document.querySelector('#empty-result').classList.add('hidden');
                document.querySelector('#active-result').classList.remove('hidden');
            };

            const showResult = (result) => {
                showPending();
                document.querySelector('#job-state').textContent = 'Completed by Laravel';
                document.querySelector('#job-state').className = 'font-medium text-emerald-300';
                document.querySelector('#asset-preview').src = result.previewUrl;
                document.querySelector('#asset-size').textContent = `${(result.size / 1024).toFixed(1)} KB`;
                document.querySelector('#asset-mime').textContent = result.mimeType;
                document.querySelector('#asset-hash').textContent = result.sha256;
            };

            const poll = async () => {
                if (!assetId) return;
                showPending();

                const response = await fetch(`/assets/${assetId}/status`, {
                    headers: { accept: 'application/json' },
                });

                if (response.status === 202) {
                    window.setTimeout(poll, 900);
                    return;
                }

                if (response.ok) showResult(await response.json());
            };

            const connect = () => {
                if (!reverbUrl || !reverbKey) return;

                const url = new URL(reverbUrl);
                url.protocol = url.protocol === 'https:' ? 'wss:' : 'ws:';
                url.pathname = `/app/${reverbKey}`;
                url.search = 'protocol=7&client=laravel-vercel-demo&version=1';
                const socket = new WebSocket(url);

                socket.addEventListener('open', () => {
                    socketState.textContent = 'socket connected';
                    socketState.className = 'shrink-0 rounded-full bg-emerald-400/10 px-3 py-1 font-mono text-[11px] text-emerald-300';
                });

                socket.addEventListener('message', ({ data }) => {
                    const message = JSON.parse(data);

                    if (message.event === 'pusher:connection_established') {
                        socket.send(JSON.stringify({
                            event: 'pusher:subscribe',
                            data: { channel: 'laravel-demo' },
                        }));
                    }

                    if (message.event === 'AssetProcessed') {
                        const result = JSON.parse(message.data);
                        if (!assetId || result.assetId === assetId) {
                            showResult({ ...result, previewUrl: `/assets/${result.assetId}` });
                        }
                    }
                });

                socket.addEventListener('close', () => {
                    socketState.textContent = 'socket reconnecting';
                    socketState.className = 'shrink-0 rounded-full bg-amber-400/10 px-3 py-1 font-mono text-[11px] text-amber-300';
                    window.setTimeout(connect, 1000);
                });
            };

            connect();
            poll();
        </script>
    </body>
</html>
