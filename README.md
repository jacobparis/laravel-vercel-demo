# Laravel on Vercel: zero-config proof

This is an ordinary Laravel application deployed by the experimental Laravel
framework integration in the Vercel CLI.

There is intentionally no `Dockerfile` and no `vercel.json`. The integration
detects `artisan` and `laravel/framework`, builds a production PHP container,
and emits a native Vercel Queues push consumer.

The interactive demo proves one end-to-end path:

1. Laravel validates an uploaded image.
2. The normal `Storage` facade streams it to a private Vercel Blob store.
3. A normal `ShouldQueue` job is dispatched through Vercel Queues.
4. Laravel's own queue worker contract processes the job on Fluid compute.
5. The result is stored in Blob and broadcast through a Reverb-compatible
   server running on Vercel WebSockets.

## Local checks

```bash
composer install
npm install
npm run build
php artisan test
vendor/bin/pint --test
```

Local Blob and Queue calls can use long-lived development tokens. Deployed
requests use Vercel's request-scoped OIDC token automatically; the adapter
removes that token from Laravel's request and PHP globals before application
code runs.

## Deployment

Deploy with the Laravel-enabled Vercel CLI and connect a Blob store:

```bash
vercel
vercel blob create-store laravel-vercel-demo --access private
vercel --prod
```

Set `APP_KEY` in the project environment. To enable the real-time result event,
also set `VERCEL_REVERB_URL`, `VERCEL_REVERB_APP_ID`,
`VERCEL_REVERB_APP_KEY`, and `VERCEL_REVERB_APP_SECRET`.
