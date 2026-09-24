<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            // Add the polymorphic columns
            $table->string('notifiable_type')->nullable()->after('admin_id');
            $table->unsignedBigInteger('notifiable_id')->nullable()->after('notifiable_type');
        });
    }

    public function down()
    {
        Schema::table('admin_notifications', function (Blueprint $table) {
            $table->dropColumn(['notifiable_type', 'notifiable_id']);
        });
    }
};
