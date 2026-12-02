<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts the "Customers" menu in the order the work happens: a customer waits for
 * approval, is approved or rejected, and then earns and spends points.
 */
class ReorderCustomerMenu extends Migration
{
    public function up()
    {
        $this->order(array(
            'user/pending-customers'  => 1,
            'user/approved-customers' => 2,
            'user/reject-customers'   => 3,
            'user'                    => 4,
            'wallet-transaction'      => 5,
            'customer-point-history'  => 6,
        ));
    }

    public function down()
    {
        $this->order(array(
            'user/pending-customers'  => 1,
            'user/approved-customers' => 2,
            'user'                    => 3,
            'wallet-transaction'      => 4,
            'user/reject-customers'   => 4,
            'customer-point-history'  => 5,
        ));
    }

    private function order(array $positions)
    {
        $parent = DB::table('manager')->where('manager_name', 'Customers')
            ->where('parent_id', 0)->whereNull('deleted_at')->value('mng_id');
        if (!$parent) {
            return;
        }

        foreach ($positions as $link => $position) {
            DB::table('manager')->where('parent_id', $parent)->where('page_link', $link)
                ->update(array('display_order' => $position));
        }
    }
}
