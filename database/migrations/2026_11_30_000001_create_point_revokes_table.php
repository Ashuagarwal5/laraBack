<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The history of points that support moved from one customer to another (or gave
 * after a failed scan), and the admin menu entry for it (under "Customers").
 */
class CreatePointRevokesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('point_revokes')) {
            Schema::create('point_revokes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                // Unique: one QR code can be corrected only once.
                $table->string('qr_value', 191)->unique();
                $table->integer('product_id')->nullable();
                // Empty when nobody held the points (the scan simply failed).
                $table->integer('from_user_id')->nullable()->index();
                $table->integer('to_user_id')->index();
                $table->integer('points');
                $table->integer('from_balance_after')->nullable();
                $table->integer('to_balance_after')->nullable();
                // Rows in customer_points: the original scan, the deduction, the new points.
                $table->integer('old_points_id')->nullable();
                $table->integer('debit_points_id')->nullable();
                $table->integer('credit_points_id')->nullable();
                $table->text('reason');
                $table->integer('admin_id');
                $table->timestamps();
            });
        }

        $parent = DB::table('manager')->where('manager_name', 'Customers')
            ->where('parent_id', 0)->whereNull('deleted_at')->first();

        if ($parent && !DB::table('manager')->where('page_link', 'point-revoke')->exists()) {
            DB::table('manager')->insert([
                'manager_name'  => 'Point Revoke',
                'parent_id'     => $parent->mng_id,
                'page_set'      => 'point-revoke',
                'page_link'     => 'point-revoke',
                'display_order' => 6,
                'class_name'    => 'fa fa-angle-double-right',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
                'site_id'       => $parent->site_id,
                'ip'            => '127.0.0.1',
            ]);
        }
    }

    public function down()
    {
        DB::table('manager')->where('page_link', 'point-revoke')->delete();
        Schema::dropIfExists('point_revokes');
    }
}
