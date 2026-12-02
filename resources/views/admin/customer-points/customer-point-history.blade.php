@extends('admin.layouts.default')

{{-- Page title --}}
@section('title')
@parent
@stop

{{-- page level styles --}}
@section('header_styles')

<link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/datatables/css/dataTables.bootstrap.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/css/toastr.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/css/select2.min.css') }}">
@stop

{{-- Page content --}}
@section('content')

<section class="content-header">
    <h1>Customer Transactions History</h1>
    <ol class="breadcrumb">
        <li>
            <a href="{{ route('admin.dashboard') }}">
                <i class="livicon" data-name="home" data-size="14" data-color="#000"></i>
                Dashboard
            </a>
        </li>
        <li>Customer Point History </li>
        <li class="active">Customer Point History List</li>
    </ol>
</section>


<!-- Main content -->
<section class="content paddingleft_right15">
    <div class="row">
     <div class="panel panel-primary ">
      <div class="panel-heading clearfix">
        <h4 class="panel-title pull-left"> <i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff" data-hc="white"></i>
           Customer Transactions History List
       </h4>
       <a href="{{ route('admin.customer.point.export') }}" class="btn btn-default pull-right export_button"><span class="glyphicon glyphicon-download-alt"></span> Export Data</a>
   </div>
   <div class="panel-body">
   

                  <form id="filterForm">
                  <div class="row">
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="user">Select Customer :</label>
                        <div class="input-group">
                            <select class="form-control" name="user" id="user" style="width: 100%;">
                                <option value="">All Records</option>
                                @if(!empty($users))
                                @foreach($users as $key=>$value)
                                @if(!empty($value->full_name))
                                <option value="{{$value->id}}" @if(isset($userid) && $userid == $value->id) selected="selected" @endif>{{$value->full_name}} - {{$value->mobileno}}</option>
                                @endif
                                @endforeach
                                @endif
                            </select>
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-user"></span>
                            </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="mobileno">Mobile Number :</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="mobileno" id="mobileno" inputmode="numeric" maxlength="15" placeholder="Full number or part of it" value="{{ $chosen['mobileno'] }}">
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-phone"></span>
                            </span>
                        </div>
                      </div>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="dealer">Dealer :</label>
                        <div class="input-group">
                            <select class="form-control" name="dealer" id="dealer">
                                <option value="">All Dealers</option>
                                @foreach($dealers as $dealer)
                                <option value="{{ $dealer->user_id }}" @if($chosen['dealer'] === (string) $dealer->user_id) selected @endif>{{ $dealer->dealer_name }}</option>
                                @endforeach
                            </select>
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-briefcase"></span>
                            </span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="state">State :</label>
                        <div class="input-group">
                            <select class="form-control" name="state" id="state">
                                <option value="">All States</option>
                                @foreach($states as $state)
                                <option value="{{ $state }}" @if(mb_strtolower($chosen['state']) === mb_strtolower($state)) selected @endif>{{ $state }}</option>
                                @endforeach
                            </select>
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-globe"></span>
                            </span>
                        </div>
                      </div>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="city">City :</label>
                        <div class="input-group">
                            {{-- Filled by the script: only the cities of the chosen state. --}}
                            <select class="form-control" name="city" id="city">
                                <option value="">All Cities</option>
                            </select>
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-map-marker"></span>
                            </span>
                        </div>
                      </div>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                      <div class="form-group">
                        <label for="balance">Balance Points :</label>
                        <div class="input-group">
                            <select class="form-control" name="balance" id="balance">
                                <option value="">All Balances</option>
                                <option value="available" @if($chosen['balance'] === 'available') selected @endif>With points left (above 0)</option>
                                <option value="none" @if($chosen['balance'] === 'none') selected @endif>No points left (0 or less)</option>
                            </select>
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-star"></span>
                            </span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="row">
		                <div class="col-xs-12 col-sm-12" style="">
			                	<center>
				                	<a href="{{ route('admin.customer.point.history') }}">Reset Search</a>
				                	<button type="submit" class="btn btn-danger">Search</button>
			                	</center>
						</div>
                  </div>
                  </form>

    <div class="table-responsive">
        <table class="table table-bordered " id="table1" style="margin-top: 10px;">
            <thead>
                <tr class="filters">
                    <th>User Id</th>
                    <th>Customer Name</th>
                    <th>Mobile</th>
                    <th>City</th>
                    <th>State</th>
                    <th>Total Earned Points</th>
                    <th>Total Redeemed Points</th>
                    <th>Total Revoked Points</th>
                    <th>Balance Points</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>    <!-- row-->
</section>



@stop

{{-- page level scripts --}}
@section('footer_scripts')
<script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/jquery.dataTables.js') }}"></script>
<script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/dataTables.bootstrap.js') }}"></script>
<script src="{{ asset('assets/admin/js/select2.js') }}" type="text/javascript"></script>
<script>
	$(function () {
		$('#user').select2();

		var userUrl = "{{ url('cpmin/user') }}";
		var cities = {!! json_encode($cities, JSON_HEX_TAG) !!};

		// The city list follows the chosen state.
		function fillCities(keep) {
			var state = ($('#state').val() || '').toLowerCase();
			var list = $('#city').empty().append($('<option>').val('').text('All Cities'));
			var added = {};
			$.each(cities, function (index, place) {
				var name = place.city.toLowerCase();
				if ((state && place.state !== state) || added.hasOwnProperty(name)) return;
				added[name] = true;
				list.append($('<option>').val(place.city).text(place.city).prop('selected', name === (keep || '').toLowerCase()));
			});
		}
		fillCities({!! json_encode($chosen['city'], JSON_HEX_TAG) !!});
		$('#state').on('change', function () { fillCities($('#city').val()); });

		function readFilters() {
			var filters = {};
			$('#filterForm').find('input[name], select[name]').each(function () {
				filters[this.name] = $.trim($(this).val() || '');
			});
			return filters;
		}

		// The filters last searched with. The table and the export both use these.
		var applied = readFilters();
		applied.user = {!! json_encode((string) $userid) !!} || applied.user;

		// "?state=...&city=..." from the filters in use.
		function queryString(leaveOut) {
			var used = {};
			$.each(applied, function (name, value) {
				if (value && name !== leaveOut) used[name] = value;
			});
			var query = $.param(used);
			return query ? '?' + query : '';
		}

		// A total that opens the customer's matching point records.
		function records(type) {
			return function (data, display, row) {
				return '<a href="' + userUrl + '/rewards/' + row.id + '/' + type + '" target="_blank">' + Number(data) + '</a>';
			};
		}

		var table = $('#table1').DataTable({
			processing: true,
			serverSide: true,
			aaSorting: [[0, 'asc']],
			ajax: {
				url: "{{ route('admin.customer.point.history.data') }}",
				data: function (params) { $.extend(params, applied); }
			},
			columns: [
				{ data: 'id', name: 'id' },
				{ data: 'full_name', name: 'full_name', defaultContent: '', render: function (data, display, row) {
					return '<a href="' + userUrl + '/show/' + row.id + '" data-toggle="modal" data-target="#modal-email">' + (data || 'Not Available') + '</a>';
				} },
				{ data: 'mobileno', name: 'mobileno', defaultContent: '' },
				{ data: 'city', name: 'city', defaultContent: '' },
				{ data: 'state', name: 'state', defaultContent: '' },
				{ data: 'total_earned', name: 'total_earned', searchable: false, render: records('Earn') },
				{ data: 'total_redeemed', name: 'total_redeemed', searchable: false, render: records('Redeem') },
				{ data: 'total_revoked', name: 'total_revoked', searchable: false, render: records('Revoke') },
				{ data: 'balance', name: 'balance', searchable: false, render: records('All') }
			]
		});
		table.on('draw', function () {
			$('.livicon').each(function () {
				$(this).updateLivicon();
			});
		});

		// The export covers the same customers as the table.
		function updateExportLink() {
			$('.export_button').attr('href', "{{ route('admin.customer.point.export') }}" + queryString());
		}
		updateExportLink();

		// Like the other list pages: choose, then press Search.
		$('#filterForm').on('submit', function (event) {
			event.preventDefault();
			applied = readFilters();
			// Keep the address in step, so a refresh shows the same results.
			var customer = applied.user ? '/' + encodeURIComponent(applied.user) : '';
			window.history.replaceState(null, '', "{{ url('cpmin/customer-point-history') }}" + customer + queryString('user'));
			table.ajax.reload();
			updateExportLink();
		});
	});
</script>



@stop
