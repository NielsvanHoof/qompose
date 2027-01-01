<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel AI 1.0 stores each turn as `steps` with a `status`, replacing
 * tool_calls, tool_results and approval_state.
 *
 * No agent uses RemembersConversations yet, so there is nothing to backfill.
 * If that ever stops being true before this runs, it aborts rather than drop
 * tool history: port the backfill from laravel/ai's UPGRADE.md first.
 *
 * latestConversationId() now reads the messages table by participant and agent.
 * The index mirrors the vendor's participant_index with tenant_id leading.
 * Volume is zero, so there is no EXPLAIN ANALYZE to record.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->abortIfMessagesExist();

        Schema::table($this->messagesTable(), function (Blueprint $table): void {
            $table->dropColumn(['tool_calls', 'tool_results', 'approval_state']);
        });

        Schema::table($this->messagesTable(), function (Blueprint $table): void {
            $table->json('steps')->default('[]');
            $table->string('status', 25)->default('completed');
            $table->index(
                ['tenant_id', 'participant_type', 'participant_id', 'agent'],
                'participant_index',
            );
        });
    }

    public function down(): void
    {
        $this->abortIfMessagesExist();

        Schema::table($this->messagesTable(), function (Blueprint $table): void {
            $table->dropIndex('participant_index');
        });

        Schema::table($this->messagesTable(), function (Blueprint $table): void {
            $table->dropColumn(['steps', 'status']);
        });

        Schema::table($this->messagesTable(), function (Blueprint $table): void {
            $table->json('tool_calls')->default('[]');
            $table->json('tool_results')->default('[]');
            $table->json('approval_state')->nullable();
        });
    }

    private function abortIfMessagesExist(): void
    {
        throw_if(
            DB::table($this->messagesTable())->exists(),
            RuntimeException::class,
            'Stored agent conversation messages need a backfill before this migration; see laravel/ai UPGRADE.md.',
        );
    }

    private function messagesTable(): string
    {
        $table = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        return is_string($table) ? $table : 'agent_conversation_messages';
    }
};
