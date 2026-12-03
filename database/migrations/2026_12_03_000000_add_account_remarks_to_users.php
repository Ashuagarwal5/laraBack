<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Why the admin blocked or deleted a customer. The customer sees this in the app. */
class AddAccountRemarksToUsers extends Migration
{
    public function up()
    {
        foreach (['block_remark', 'delete_remark'] as $column) {
            if (!Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column) {
                    $table->string($column, 255)->nullable();
                });
            }
        }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['block_remark', 'delete_remark']);
        });
    }
}
