<?php

namespace App;

use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Database\QueryException;

/** One picture in the slider at the top of the app's home screen. */
class AppSlider extends Eloquent
{
    /** Folder on the "uploads" disk. */
    const FOLDER = 'app-slider';

    protected $table = 'app_sliders';
    protected $guarded = ['id'];

    public function imageUrl()
    {
        return url('uploads/'.self::FOLDER.'/'.$this->image);
    }

    /**
     * The slides in the order they were uploaded. A server whose table has not
     * been created yet gets no slides rather than a broken home screen.
     */
    public static function forApp()
    {
        try {
            return self::orderBy('id')->get()->map(function ($slide) {
                return ['id' => $slide->id, 'image_url' => $slide->imageUrl()];
            })->all();
        } catch (QueryException $e) {
            \Log::error('App slider could not be read: '.$e->getMessage());
            return [];
        }
    }
}
