<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pictures for the slider at the top of the app's home screen, and the admin
 * menu entry to manage them (under "Banners Adverts").
 */
class CreateAppSlidersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('app_sliders')) {
            Schema::create('app_sliders', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('image');
                $table->timestamps();
            });
        }

        $parent = DB::table('manager')->where('page_link', 'page-banner')
            ->where('parent_id', 0)->whereNull('deleted_at')->first();

        if ($parent && !DB::table('manager')->where('page_link', 'app-slider')->exists()) {
            DB::table('manager')->insert([
                'manager_name'  => 'App Home Slider',
                'parent_id'     => $parent->mng_id,
                'page_set'      => 'app-slider',
                'page_link'     => 'app-slider',
                'display_order' => 2,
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
        DB::table('manager')->where('page_link', 'app-slider')->delete();
        Schema::dropIfExists('app_sliders');
    }
}
