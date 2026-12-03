@extends('admin.layouts.default')

@section('title')
    Deleted Customers Manager::CRM
    @parent
@stop

@section('header_styles')
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/datatables/css/dataTables.bootstrap.css') }}" />
    <link href="{{ asset('assets/css/pages/tables.css') }}" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/css/toastr.css') }}">
    <style>
        #table_deleted td { vertical-align: middle; }
        .deleted-filter { background: #f2f2f2; padding: 18px 15px 3px; margin-bottom: 17px; }
        .filter-buttons { padding-top: 25px; }
        .deleted-actions { display: flex; gap: 6px; white-space: nowrap; }
    </style>
@stop

@section('content')
    <section class="content-header">
        <h1>Deleted Customers Manager</h1>
        <ol class="breadcrumb">
            <li>
                <a href="{{ route('admin.dashboard') }}">
                    <i class="livicon" data-name="home" data-size="14" data-color="#000"></i>
                    Dashboard
                </a>
            </li>
            <li>Deleted Customers Manager</li>
            <li class="active">Deleted Customers List</li>
        </ol>
    </section>

    <section class="content paddingleft_right15">
        <div class="row">
            <div class="panel panel-primary">
                <div class="panel-heading clearfix">
                    <h4 class="panel-title pull-left">
                        <i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff" data-hc="white"></i>
                        Deleted Customers List
                    </h4>
                </div>
                <div class="panel-body">
                    <form method="get" action="{{ route('users-trash') }}" class="deleted-filter">
                        <div class="row">
                            <div class="col-sm-4 form-group">
                                <label for="fullname">Customer Name</label>
                                <input type="text" class="form-control" name="fullname" id="fullname" value="{{ request('fullname') }}">
                            </div>
                            <div class="col-sm-4 form-group">
                                <label for="mobileno">Mobile Number</label>
                                <input type="text" class="form-control" name="mobileno" id="mobileno" maxlength="10" inputmode="numeric" value="{{ request('mobileno') }}">
                            </div>
                            <div class="col-sm-4 form-group">
                                <label for="dealer_id">Dealer</label>
                                <select class="form-control" name="dealer_id" id="dealer_id">
                                    <option value="">All Dealers</option>
                                    @foreach ($dealers as $dealer)
                                        <option value="{{ $dealer->id }}" @if (request('dealer_id') == $dealer->id) selected @endif>{{ $dealer->dealer_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4 form-group">
                                <label for="deleted_from">Deleted From</label>
                                <input type="date" class="form-control" name="deleted_from" id="deleted_from" value="{{ request('deleted_from') }}">
                            </div>
                            <div class="col-sm-4 form-group">
                                <label for="deleted_to">Deleted To</label>
                                <input type="date" class="form-control" name="deleted_to" id="deleted_to" value="{{ request('deleted_to') }}">
                            </div>
                            <div class="col-sm-4 form-group filter-buttons">
                                <button type="submit" class="btn btn-danger">Search</button>
                                <a href="{{ route('users-trash') }}" class="btn btn-primary">Reset</a>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="table_deleted">
                            <thead>
                                <tr>
                                    <th style="width:5%;">Sr. No.</th>
                                    <th>Name</th>
                                    <th>Mobile No</th>
                                    <th>City</th>
                                    <th>Dealer Name</th>
                                    <th>Profile Status</th>
                                    <th>Deleted On</th>
                                    <th>Remark</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers as $customer)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $customer->full_name ?: '-' }}</td>
                                        <td>{{ $customer->mobileno ?: '-' }}</td>
                                        <td>{{ $customer->city ?: '-' }}</td>
                                        <td>{{ $customer->dealer_name ?: '-' }}</td>
                                        <td>{{ $customer->profile_status }}</td>
                                        {{-- data-order keeps the column sorted by date, not by text --}}
                                        <td data-order="{{ optional($customer->deleted_at)->timestamp }}">{{ optional($customer->deleted_at)->format('d M Y') }}</td>
                                        <td>{{ $customer->delete_remark ?: '-' }}</td>
                                        <td>
                                            <div class="deleted-actions">
                                                <a title="View Profile" class="btn btn-info" href="{{ route('user.show', $customer->id) }}" data-toggle="modal" data-target="#modal-email"><i class="fa fa-eye"></i></a>
                                                <a title="Restore" class="btn btn-success" href="{{ route('confirm-restore/user', $customer->id) }}" data-toggle="modal" data-target="#modal-regular"><i class="fa fa-undo"></i> Restore</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@stop

@section('footer_scripts')
    <script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/jquery.dataTables.js') }}"></script>
    <script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/dataTables.bootstrap.js') }}"></script>
    <script type="text/javascript">
        $(function() {
            // Newest deletion first, as the server sends it.
            $('#table_deleted').DataTable({ aaSorting: [] });
        });
    </script>
@stop
