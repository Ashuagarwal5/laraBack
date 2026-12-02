<?php

namespace App\Http\Controllers\Admin;

use App\AppSlider;
use App\Manager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Upload and remove the pictures of the app's home screen slider. */
class AppSliderController extends CodespurController
{
    const MAX_FILES_PER_UPLOAD = 10;
    const MAX_KILOBYTES = 4096;

    public function index()
    {
        // Keeps the "Banners Adverts" menu open.
        $PARENT_ID = Manager::where('page_link', 'page-banner')->where('parent_id', 0)->value('mng_id');
        $slides = AppSlider::orderBy('id')->get();

        return view('admin.app-slider.index', compact('PARENT_ID', 'slides'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'images'   => 'required|array|max:'.self::MAX_FILES_PER_UPLOAD,
            'images.*' => 'file|mimes:jpg,jpeg,png,webp|max:'.self::MAX_KILOBYTES,
        ], [
            'images.required'   => 'Choose at least one image.',
            'images.max'        => 'Upload at most '.self::MAX_FILES_PER_UPLOAD.' images at a time.',
            'images.*.mimes'    => 'Only jpg, jpeg, png or webp images are allowed.',
            'images.*.max'      => 'Each image must be 4 MB or smaller.',
            'images.*.uploaded' => 'An image could not be uploaded. Each must be 4 MB or smaller.',
        ]);

        // Nothing is saved unless every chosen file is acceptable.
        if ($validator->fails()) {
            return $this->back_to_list($validator->errors()->first(), 'error');
        }

        $files = $request->file('images');
        foreach ($files as $file) {
            $name = Str::random(16).'.'.$file->extension();
            if (!Storage::disk('uploads')->putFileAs(AppSlider::FOLDER, $file, $name)) {
                return $this->back_to_list('An image could not be saved. Please try again.', 'error');
            }
            AppSlider::create(['image' => $name]);
        }

        $count = count($files);

        return $this->back_to_list($count.($count === 1 ? ' image' : ' images').' uploaded.', 'success');
    }

    public function destroy($id)
    {
        $slide = AppSlider::find($id);
        if (!$slide) {
            return $this->back_to_list('That image no longer exists.', 'warning');
        }

        Storage::disk('uploads')->delete(AppSlider::FOLDER.'/'.$slide->image);
        $slide->delete();

        return $this->back_to_list('Image removed.', 'success');
    }

    private function back_to_list($message, $type)
    {
        return redirect()->route('admin.app-slider')
            ->with(['message' => $message, 'alert-type' => $type]);
    }
}
