<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Removes "Sent To Dealer" from the Product Claims menu: dispatched claims now
 * stay on "Approved Claims" until they are delivered.
 */
class RemoveSentToDealerMenu extends Migration
{
    public function up()
    {
        DB::table('manager')->where('page_link', 'reward-claims/dispatched-list')->whereNull('deleted_at')
            ->update(array('deleted_at' => date('Y-m-d H:i:s')));
    }

    public function down()
    {
        DB::table('manager')->where('page_link', 'reward-claims/dispatched-list')->update(array('deleted_at' => null));
    }
}
