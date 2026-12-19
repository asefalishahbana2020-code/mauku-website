<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('agent_messages', 'needs_owner')) {
            return;
        }
        Schema::table('agent_messages', function (Blueprint $t) {
            $t->boolean('needs_owner')->default(false)->index(); // agen memanggil @owner
            $t->timestamp('resolved_at')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agent_messages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('resolved_by');
            $t->dropColumn(['needs_owner', 'resolved_at']);
        });
    }
};
