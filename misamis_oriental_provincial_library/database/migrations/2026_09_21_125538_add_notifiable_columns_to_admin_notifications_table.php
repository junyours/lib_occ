<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('admin_notifications', 'notifiable_type')) {
                $table->string('notifiable_type')->nullable()->after('admin_id');
            }

            if (!Schema::hasColumn('admin_notifications', 'notifiable_id')) {
                $table->unsignedBigInteger('notifiable_id')->nullable()->after('notifiable_type');
                $table->index(['notifiable_type', 'notifiable_id']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            if (Schema::hasColumn('admin_notifications', 'notifiable_id')) {
                $table->dropIndex(['notifiable_type', 'notifiable_id']);
                $table->dropColumn('notifiable_id');
            }

            if (Schema::hasColumn('admin_notifications', 'notifiable_type')) {
                $table->dropColumn('notifiable_type');
            }
        });
    }
};
