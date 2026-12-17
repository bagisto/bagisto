<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations, first merging each email's rows on a channel into its oldest one.
     */
    public function up(): void
    {
        DB::table('subscribers_list')
            ->select('email', 'channel_id')
            ->groupBy('email', 'channel_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(fn ($duplicate) => $this->mergeSubscribers($duplicate->email, $duplicate->channel_id));

        Schema::table('subscribers_list', function (Blueprint $table): void {
            $table->unique(['email', 'channel_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscribers_list', function (Blueprint $table): void {
            $table->dropUnique(['email', 'channel_id']);
        });
    }

    /**
     * Keep the oldest row, subscribed only when every duplicate was, so an opt-out on any of them holds.
     */
    protected function mergeSubscribers(string $email, int $channelId): void
    {
        $rows = DB::table('subscribers_list')
            ->where('email', $email)
            ->where('channel_id', $channelId)
            ->orderBy('id')
            ->get();

        DB::table('subscribers_list')->where('id', $rows->first()->id)->update([
            'is_subscribed' => $rows->every(fn ($row): bool => (bool) $row->is_subscribed),
            'customer_id' => $rows->pluck('customer_id')->filter()->first(),
        ]);

        DB::table('subscribers_list')->whereIn('id', $rows->skip(1)->pluck('id'))->delete();
    }
};
