<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The message a customer gets when support revokes their points. It starts as an
 * app notification only; SMS and WhatsApp can be added under Messages once their
 * templates are approved.
 */
class AddPointsRevokedMessage extends Migration
{
    public function up()
    {
        // Also skipped if the admin has already saved (or removed) it.
        if (DB::table('messages_info')->where('title', 'Points Revoked')->exists()) {
            return;
        }

        $text = 'Dear {first_name}, {points} points for QR {qr_value} were removed after a support check. Your balance is {total_points}. For help call {contact_no}.';

        DB::table('messages_info')->insert([
            'title'             => 'Points Revoked',
            'recipient'         => 'user',
            'message'           => $text,
            'mode'              => 'AppNotification',
            'app_message'       => $text,
            'app_target_screen' => 'reward-history',
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
            'ip'                => '127.0.0.1',
            'site_id'           => DB::table('messages_info')->value('site_id') ?: 1,
        ]);
    }

    public function down()
    {
        DB::table('messages_info')->where('title', 'Points Revoked')->delete();
    }
}
