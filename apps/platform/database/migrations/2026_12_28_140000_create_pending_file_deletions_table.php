<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stored files whose database pointers a purge or an erasure already removed.
 *
 * Written in that same transaction and cleared once storage confirms the
 * delete, so a storage outage cannot leave a file nothing points at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_file_deletions', function (Blueprint $table): void {
            $table->id();
            // Restrict, not cascade: losing these rows would orphan the files.
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('disk');
            $table->string('path', 1024);
            $table->timestamps();

            $table->index(['tenant_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_file_deletions');
    }
};
