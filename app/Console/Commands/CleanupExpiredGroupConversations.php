<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupExpiredGroupConversations extends Command
{
    protected $signature   = 'messaging:cleanup-expired-groups';
    protected $description = 'Supprime les conversations de groupe dont la classe est terminée (ends_at dépassé)';

    public function handle(): int
    {
        $ids = Conversation::where('type', 'group')
            ->whereNotNull('classroom_id')
            ->whereHas('classroom', fn ($q) => $q->whereNotNull('ends_at')->where('ends_at', '<', now()))
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->info('Aucune conversation expirée à supprimer.');
            return self::SUCCESS;
        }

        DB::table('messages')->whereIn('conversation_id', $ids)->delete();
        DB::table('conversation_participants')->whereIn('conversation_id', $ids)->delete();
        Conversation::whereIn('id', $ids)->delete();

        $this->info("{$ids->count()} conversation(s) de groupe expirée(s) supprimée(s).");

        return self::SUCCESS;
    }
}
