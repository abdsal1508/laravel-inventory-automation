<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class CatalogSync
{
    public function run(string $url, string $token): int
    {
        $source = 'catalog';
        $run = DB::table('sync_runs')->insertGetId(['source' => $source, 'status' => 'running', 'created_at' => now(), 'updated_at' => now()]);
        $cursor = DB::table('sync_checkpoints')->where('source', $source)->value('cursor');
        $count = 0;
        $seen = [];
        try {
            for ($page = 0; $page < 1000; $page++) {
                $response = Http::withToken($token)->acceptJson()->timeout(15)->retry(4, function (int $attempt, \Exception $exception): int {
                    return min(30000, 500 * (2 ** ($attempt - 1)));
                }, function (\Exception $exception): bool {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException ||
                        ($exception instanceof \Illuminate\Http\Client\RequestException &&
                         ($exception->response->status() === 429 || $exception->response->serverError()));
                })->get($url, ['cursor' => $cursor])->throw()->json();
                $rows = $response['items'] ?? null;
                $next = $response['next_cursor'] ?? null;
                if (!is_array($rows) || ($next !== null && !is_string($next))) {
                    throw new RuntimeException('Invalid catalog response');
                }
                if ($next !== null && ($next === $cursor || isset($seen[$next]))) {
                    throw new RuntimeException('Repeated pagination cursor');
                }
                $batch = [];
                foreach ($rows as $row) {
                    $data = validator($row, ['sku' => 'required|string|max:64', 'name' => 'required|string|max:255', 'stock' => 'required|integer|min:0'])->validate();
                    $batch[$data['sku']] = $data + ['created_at' => now(), 'updated_at' => now()];
                }
                DB::transaction(function () use ($batch, $source, $next, $cursor): void {
                    if ($batch) {
                        DB::table('products')->upsert(array_values($batch), ['sku'], ['name', 'stock', 'updated_at']);
                    }
                    DB::table('sync_checkpoints')->updateOrInsert(['source' => $source], ['cursor' => $next ?? $cursor, 'updated_at' => now()]);
                });
                $count += count($batch);
                if ($next === null) {
                    DB::table('sync_runs')->where('id', $run)->update(['status' => 'completed', 'records' => $count, 'updated_at' => now()]);
                    return $count;
                }
                $seen[$next] = true;
                $cursor = $next;
            }
            throw new RuntimeException('Pagination limit exceeded');
        } catch (Throwable $error) {
            DB::table('sync_runs')->where('id', $run)->update(['status' => 'failed', 'records' => $count, 'updated_at' => now()]);
            Log::error('catalog_sync_failed', ['run_id' => $run, 'error_type' => get_class($error)]);
            throw $error;
        }
    }
}
