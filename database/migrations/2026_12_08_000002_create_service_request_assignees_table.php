<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_request_assignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['service_request_id', 'user_id']);
            $table->index('user_id');
        });

        DB::table('service_requests')
            ->whereNotNull('assigned_user_id')
            ->orderBy('id')
            ->chunkById(500, function ($requests) {
                $timestamp = now();
                $assignees = $requests->map(fn ($request) => [
                    'service_request_id' => $request->id,
                    'user_id' => $request->assigned_user_id,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->all();

                if ($assignees !== []) {
                    DB::table('service_request_assignees')->insertOrIgnore($assignees);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_assignees');
    }
};
