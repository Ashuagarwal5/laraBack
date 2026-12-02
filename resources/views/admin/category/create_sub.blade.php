@extends('admin/layouts/default')
@section('title')
    Category Manager::CRM
@stop
{{-- page level styles --}}
@section('header_styles')
<link href="{{ asset('assets/css/pages/form2.css') }}" rel="stylesheet"/>
<link href="{{ asset('assets/vendors/bootstrap3-wysihtml5-bower/css/bootstrap3-wysihtml5.min.css') }}" rel="stylesheet" media="screen"/>
<link href="{{ asset('assets/css/pages/editor.css') }}" rel="stylesheet" type="text/css"/>
<link href="{{ asset('assets/vendors/bootstrapvalidator/css/bootstrapValidator.min.css') }}" rel="stylesheet"/>
<link href="{{ asset('assets/vendors/jasny-bootstrap/css/jasny-bootstrap.css') }}" rel="stylesheet" />
@stop
@section('content')
<section class="content-header">
    <h1>
Category Manager    </h1>
    <ol class="breadcrumb">
        <li>
            <a href="{{ route('admin.dashboard') }}">
                <i class="livicon" data-name="home" data-size="14" data-color="#000"></i>
               Dashboard
            </a>
        </li>
        <li>Category Manager</li>
        <li class="active">
          @if(isset($data))
	  Edit 
	  @else
		Create
		  @endif
        </li>
    </ol>
</section>
<section class="content">
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-primary">
                    <div class="panel-heading clearfix">
                        <h3 class="panel-title">
                            <i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff"
                               data-hc="white"></i>
                          						  
										  
                           @if(isset($data))
						  Edit Sub Category For {{$menuTitle}}
							@else
							Create Sub Category For {{$menuTitle}}
							@endif  
							  
							  										  
                        </h3>
				   <div class="pull-right">				
					   <a href="{{URL::to("cpmin/category/sub-list/$parent_menu")}}" class="btn btn-sm btn-danger"><span class="btn-label">					   
							<i class="glyphicon glyphicon-chevron-left"></i>
						</span><span style="margin-left:8px">Back</span></a>
                  </div>
             </div>
                    <div class="panel-body">
							
						<form method="post" id="page-form" novalidate>
							@csrf

							<div class="form-group {{ $errors->has('category_name') ? 'has-error' : '' }}">
								<label for="category_name">Category Name <span class="text-danger" title="Required">*</span></label>
								<input type="text" class="form-control" name="category_name" id="category_name" maxlength="255" value="{{ old('category_name', isset($data) ? $data->category_name : '') }}" placeholder="Enter category name">
								@error('category_name')<span class="help-block">{{ $message }}</span>@enderror
							</div>
							<div class="form-group {{ $errors->has('cat_description') ? 'has-error' : '' }}">
								<label for="cat_description">Category Description <small class="text-muted">(optional)</small></label>
								<textarea class="form-control" name="cat_description" id="cat_description" rows="3" placeholder="Enter category description">{{ old('cat_description', isset($data) ? $data->cat_description : '') }}</textarea>
								@error('cat_description')<span class="help-block">{{ $message }}</span>@enderror
							</div>

							<div class="col-md-12 mar-10">
								<div class="col-xs-4 col-md-4"></div>
								<div class="col-xs-4 col-md-2">
									<button type="submit" class="btn btn-primary btn-block btn-md submit">
										Save
									</button>
								</div>
								<div class="col-xs-4 col-md-2">
									<a class="btn btn-warning btn-block btn-md" href="{{URL::to("cpmin/category/sub-list/$parent_menu")}}">Cancel</a>
								</div>
							</div>
						</form>
           
           
                </div>


        </div>
    </div>
    <!-- row-->
</section>
@stop
@section('footer_scripts')
@if($errors->any())
@php($errorHtml = implode('<br>', array_map('e', $errors->all())))
<script>
	// The toast script loads after this block, so wait for the page to be ready.
	$(function () {
		toastr.error({!! json_encode($errorHtml) !!}, 'Not saved');
	});
</script>
@endif
@stop
