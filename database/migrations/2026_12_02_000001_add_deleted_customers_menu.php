<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds "Deleted Customers" to the "Customers" menu and sets the menu's order.
 */
class AddDeletedCustomersMenu extends Migration
{
    public function up()
    {
        $parent = DB::table('manager')->where('manager_name', 'Customers')
            ->where('parent_id', 0)->whereNull('deleted_at')->first();

        if (!$parent) {
            return;
        }

        if (!DB::table('manager')->where('page_link', 'user/deleted-customers')->exists()) {
            DB::table('manager')->insert([
                'manager_name'  => 'Deleted Customers',
                'parent_id'     => $parent->mng_id,
                'page_set'      => 'user/deleted-customers',
                'page_link'     => 'user/deleted-customers',
                'display_order' => 5,
                'class_name'    => 'fa fa-angle-double-right',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
                'site_id'       => $parent->site_id,
                'ip'            => '127.0.0.1',
            ]);
        }

        // The customer's life cycle first, then the full list and the points.
        $order = [
            'user/pending-customers',
            'user/approved-customers',
            'user/reject-customers',
            'user/block-customers',
            'user/deleted-customers',
            'user',
            'wallet-transaction',
            'customer-point-history',
        ];
        foreach ($order as $index => $link) {
            DB::table('manager')->where('parent_id', $parent->mng_id)->where('page_link', $link)
                ->update(['display_order' => $index + 1]);
        }
    }

    public function down()
    {
        DB::table('manager')->where('page_link', 'user/deleted-customers')->delete();
    }
}
