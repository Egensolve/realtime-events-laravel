<?php

declare(strict_types=1);

use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;














return new class extends Migration
{
    public function up(): void
    {
        $table = OutboxTable::resolve();

        Schema::connection($this->connection())->create($table, function (Blueprint $blueprint) use ($table): void {
            $blueprint->id();

             
             
            $blueprint->string('event_id', 26)->unique();

            $blueprint->string('kind', 16);
            $blueprint->string('domain', 64);
            $blueprint->string('type', 64);
            $blueprint->string('tenant', 64);

             
            $blueprint->json('channels');

             
             
             
            $blueprint->json('envelope');

             
             
            $blueprint->char('payload_fingerprint', 64);

            $blueprint->string('status', 16)->default('pending');
            $blueprint->unsignedInteger('attempts')->default(0);
            $blueprint->timestamp('next_attempt_at');

             
             
            $blueprint->string('leased_by', 64)->nullable();
            $blueprint->timestamp('leased_until')->nullable();

            $blueprint->timestamp('published_at')->nullable();

             
             
            $blueprint->string('last_error_category', 32)->nullable();
            $blueprint->string('last_error_detail', 255)->nullable();

            $blueprint->timestamps();

             
             
             
             
             
            $blueprint->index(['status', 'next_attempt_at'], self::indexName($table, 'status_next_attempt_idx'));

             
            $blueprint->index(['tenant', 'domain'], self::indexName($table, 'tenant_domain_idx'));
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection())->dropIfExists(OutboxTable::resolve());
    }

    private function connection(): ?string
    {
         
        $connection = config('realtime-outbox.connection');

        return $connection;
    }

    






    private static function indexName(string $table, string $suffix): string
    {
        $candidate = "{$table}_{$suffix}";
        if (\strlen($candidate) <= 63) {
            return $candidate;
        }

        $hash = substr(sha1($table), 0, 8);
        $prefixBudget = max(63 - \strlen($suffix) - \strlen($hash) - 2, 1);

        return substr($table, 0, $prefixBudget) . '_' . $hash . '_' . $suffix;
    }
};
