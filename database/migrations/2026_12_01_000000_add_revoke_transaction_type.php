<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "Revoke" transaction type, which the admin uses on a customer's
 * reward points page, and retires the separate "Point Revoke" screen.
 */
class AddRevokeTransactionType extends Migration
{
    /** The message as it was first saved, when it was always about a QR code. */
    const OLD_TEXT = 'Dear {first_name}, {points} points for QR {qr_value} were removed after a support check. Your balance is {total_points}. For help call {contact_no}.';

    const NEW_TEXT = 'Dear {first_name}, {points} reward points were removed from your account by support. Your balance is {total_points}. For help call {contact_no}.';

    public function up()
    {
        $table = DB::getTablePrefix().'customer_points';

        DB::statement("ALTER TABLE `$table` MODIFY `transaction_type` ENUM('Earn','Redeem','Revoke') NOT NULL");
        // A remark can be written in any language.
        DB::statement("ALTER TABLE `$table` MODIFY `description` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");

        if (!Schema::hasColumn('customer_points', 'source_points_id')) {
            Schema::table('customer_points', function (Blueprint $columns) {
                // On a Revoke made by QR value: the entry whose points it takes back.
                $columns->integer('source_points_id')->nullable()->index();
                // The admin who added or revoked the points.
                $columns->integer('admin_id')->nullable();
            });
        }

        // Corrections made on the old screen took points with a "Redeem" entry.
        if (Schema::hasTable('point_revokes')) {
            foreach (DB::table('point_revokes')->whereNotNull('debit_points_id')->get() as $old) {
                DB::table('customer_points')->where('id', $old->debit_points_id)->update(array(
                    'transaction_type' => 'Revoke',
                    'source_points_id' => $old->old_points_id,
                    'admin_id'         => $old->admin_id,
                ));
            }
            // Kept when it holds history.
            if (!DB::table('point_revokes')->exists()) {
                Schema::drop('point_revokes');
            }
        }

        DB::table('manager')->where('page_link', 'point-revoke')->delete();

        // Only while the text is still the original one, so an admin's edit stays.
        foreach (array('message', 'app_message') as $column) {
            DB::table('messages_info')->where('title', 'Points Revoked')->where($column, self::OLD_TEXT)
                ->update(array($column => self::NEW_TEXT));
        }
    }

    public function down()
    {
        $table = DB::getTablePrefix().'customer_points';

        DB::table('customer_points')->where('transaction_type', 'Revoke')->update(array('transaction_type' => 'Redeem', 'reward_status' => 'approved'));
        DB::statement("ALTER TABLE `$table` MODIFY `transaction_type` ENUM('Earn','Redeem') NOT NULL");

        if (Schema::hasColumn('customer_points', 'source_points_id')) {
            Schema::table('customer_points', function (Blueprint $columns) {
                $columns->dropColumn(array('source_points_id', 'admin_id'));
            });
        }
    }
}
