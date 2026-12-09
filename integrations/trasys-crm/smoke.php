<?php

declare(strict_types=1);

use App\Http\Controllers\FunnelDashboardController;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
if (config('database.connections.mysql.database') !== 'trasys_test') {
    throw new RuntimeException('An isolated test database is required.');
}

config([
    'trasys-intake.token' => str_repeat('T', 40),
    'trasys-intake.owner' => DB::table('users')->min('id'),
    'trasys-intake.source' => DB::table('lead_sources')->min('id'),
    'trasys-intake.type' => DB::table('lead_types')->min('id'),
    'trasys-intake.pipeline' => DB::table('lead_pipelines')->min('id'),
    'trasys-intake.stage' => DB::table('lead_pipeline_stages')->min('id'),
]);
$payload = [
    'schema_version' => '1.0',
    'external_id' => '9c44c7dc-708b-4430-9f4b-86610e904608',
    'source' => 'fotovoltaicopro.it',
    'source_page' => 'direct',
    'created_at' => now()->toAtomString(),
    'company' => ['name' => 'Azienda sintetica', 'municipality' => 'Bergamo', 'province' => 'BG'],
    'contact' => ['full_name' => 'Contatto di prova', 'email' => 'test@example.invalid', 'phone' => '+39 000 0000000'],
    'energy' => ['monthly_bill_range' => null, 'roof_availability' => null],
    'privacy' => ['notice_version' => 'lead-1.0', 'acknowledged_at' => now()->toAtomString()],
    'campaign' => ['code' => 'li-bolletta', 'channel' => 'linkedin', 'medium' => 'organic'],
];
$send = static function (array $body, string $token, int $expect) use ($kernel): array {
    $request = Request::create('https://crm.example.invalid/api/v1/leads', 'POST', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        'HTTP_IDEMPOTENCY_KEY' => $body['external_id'],
    ], json_encode($body, JSON_THROW_ON_ERROR));
    $result = $kernel->handle($request);
    if ($result->getStatusCode() !== $expect) {
        throw new RuntimeException('Expected ' . $expect . ', got ' . $result->getStatusCode() . ': ' . $result->getContent());
    }
    return json_decode($result->getContent(), true, 4, JSON_THROW_ON_ERROR);
};
$token = str_repeat('T', 40);
$send($payload, 'wrong-token', 401);
$first = $send($payload, $token, 201);
$again = $send($payload, $token, 200);
$send(array_replace($payload, ['notes' => 'Prova di conflitto']), $token, 409);
if ($first !== $again || DB::table('trasys_funnel_intake')->count() !== 1) {
    throw new RuntimeException('Duplicate acquisition.');
}
$intake = DB::table('trasys_funnel_intake')->first();
if (str_contains($intake->payload, 'test@example.invalid') || $intake->campaign_code !== 'li-bolletta') {
    throw new RuntimeException('Payload storage mismatch.');
}

$path = tempnam(sys_get_temp_dir(), 'trasys-test-');
try {
    file_put_contents($path, "campaign_code,day,impressions,clicks,spend_cents\nli-bolletta," . now('UTC')->toDateString() . ",100,5,1200\n");
    for ($i = 0; $i < 2; ++$i) {
        if (Illuminate\Support\Facades\Artisan::call('trasys:funnel-import', ['file' => $path]) !== 0) {
            throw new RuntimeException('Metrics import failed.');
        }
    }
} finally {
    unlink($path);
}
if (DB::table('trasys_campaign_daily')->count() !== 1) throw new RuntimeException('Duplicate metrics.');
try {
    (new FunnelDashboardController())();
    throw new RuntimeException('Unauthenticated dashboard was accessible.');
} catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
    if ($error->getStatusCode() !== 403) throw $error;
}
auth()->guard('user')->loginUsingId((int) config('trasys-intake.owner'));
$view = (new FunnelDashboardController())()->render();
if (!str_contains($view, 'LinkedIn · Bolletta') || !str_contains($view, '12,00 €')) {
    throw new RuntimeException('Expected dashboard totals missing.');
}
echo "Authenticated acquisition, replay, campaign import and dashboard checks passed.\n";
