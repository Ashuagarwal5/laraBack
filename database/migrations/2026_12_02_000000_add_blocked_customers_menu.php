<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds "Blocked Customers" to the "Customers" menu, after "Approved Customers".
 */
class AddBlockedCustomersMenu extends Migration
{
    public function up()
    {
        $parent = DB::table('manager')->where('manager_name', 'Customers')
            ->where('parent_id', 0)->whereNull('deleted_at')->first();

        if (!$parent || DB::table('manager')->where('page_link', 'user/block-customers')->exists()) {
            return;
        }

        // Make room below "Approved Customers".
        DB::table('manager')->where('parent_id', $parent->mng_id)->where('display_order', '>=', 3)
            ->increment('display_order');

        DB::table('manager')->insert([
            'manager_name'  => 'Blocked Customers',
            'parent_id'     => $parent->mng_id,
            'page_set'      => 'user/block-customers',
            'page_link'     => 'user/block-customers',
            'display_order' => 3,
            'class_name'    => 'fa fa-angle-double-right',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
            'site_id'       => $parent->site_id,
            'ip'            => '127.0.0.1',
        ]);
    }

    public function down()
    {
        DB::table('manager')->where('page_link', 'user/block-customers')->delete();
    }
}
