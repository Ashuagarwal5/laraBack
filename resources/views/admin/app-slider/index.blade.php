@extends('admin/layouts/default')
@section('title')
App Home Slider
@stop
{{-- page level styles --}}
@section('header_styles')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/css/toastr.css') }}">
<style>
	.slide-card { border: 1px solid #ddd; border-radius: 6px; padding: 10px; margin-bottom: 20px; text-align: center; background: #fff; }
	.slide-card img { width: 100%; height: 150px; object-fit: contain; background: #f7f7f7; margin-bottom: 10px; }
</style>
@stop
@section('content')
<section class="content-header">
	<h1>App Home Slider</h1>
	<ol class="breadcrumb">
		<li>
			<a href="{{ route('admin.dashboard') }}">
				<i class="livicon" data-name="home" data-size="14" data-color="#000"></i>
				Dashboard
			</a>
		</li>
		<li class="active">App Home Slider</li>
	</ol>
</section>
<section class="content">
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-primary">
				<div class="panel-heading clearfix">
					<h3 class="panel-title">
						<i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff" data-hc="white"></i>
						Upload images
					</h3>
				</div>
				<div class="panel-body">
					<form id="sliderForm" method="post" action="{{ route('admin.app-slider.store') }}" enctype="multipart/form-data">
						@csrf
						<div class="form-group">
							<label for="images">Images *</label>
							<input type="file" class="form-control" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple required>
							<p class="help-block">
								These appear at the top of the app's home screen. One image shows as a single picture; two or more slide automatically.<br>
								Best size: 1200 × 600 pixels (twice as wide as tall). jpg, png or webp, up to 4 MB each, 10 at a time.
							</p>
						</div>
						<button type="submit" class="btn btn-primary">Upload</button>
					</form>
				</div>
			</div>

			<div class="panel panel-primary">
				<div class="panel-heading clearfix">
					<h3 class="panel-title">
						<i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff" data-hc="white"></i>
						Current images ({{ $slides->count() }})
					</h3>
				</div>
				<div class="panel-body">
					<div class="row">
						@forelse($slides as $slide)
						<div class="col-xs-12 col-sm-6 col-md-3">
							<div class="slide-card">
								<img src="{{ $slide->imageUrl() }}" alt="Slide {{ $loop->iteration }}">
								<div class="clearfix">
									<span class="pull-left">Slide {{ $loop->iteration }}</span>
									<form class="pull-right delete-slide" method="post" action="{{ route('admin.app-slider.delete', ['id' => $slide->id]) }}">
										@csrf
										<button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-trash"></i> Delete</button>
									</form>
								</div>
							</div>
						</div>
						@empty
						<div class="col-xs-12">No images yet. The app shows no slider until you upload one.</div>
						@endforelse
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
@stop
@section('footer_scripts')
<script>
	// Catch oversized uploads here: past the server's limit it can only show an error page.
	document.getElementById('sliderForm').addEventListener('submit', function (event) {
		var files = Array.prototype.slice.call(document.getElementById('images').files);
		var problem = '';
		if (files.length > 10) {
			problem = 'Upload at most 10 images at a time.';
		} else if (files.some(function (file) { return file.size > 4 * 1024 * 1024; })) {
			problem = 'Each image must be 4 MB or smaller.';
		} else if (files.reduce(function (total, file) { return total + file.size; }, 0) > 35 * 1024 * 1024) {
			problem = 'These images are too large to send together. Upload fewer at a time.';
		}
		if (problem) {
			event.preventDefault();
			toastr.error(problem);
		}
	});

	Array.prototype.forEach.call(document.querySelectorAll('.delete-slide'), function (form) {
		form.addEventListener('submit', function (event) {
			if (!window.confirm('Delete this image from the app slider?')) {
				event.preventDefault();
			}
		});
	});
</script>
@stop
