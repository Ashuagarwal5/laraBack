@extends('admin/layouts/default')

{{-- Page title --}}
@section('title')
@parent
@stop

{{-- page level styles --}}
@section('header_styles')

<link href="{{ asset('assets/admin/vendors/fullcalendar/css/fullcalendar.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/admin/css/pages/calendar_custom.css') }}" rel="stylesheet" type="text/css" />
<link rel="stylesheet" media="all" href="{{ asset('assets/admin/vendors/bower-jvectormap/css/jquery-jvectormap-1.2.2.css') }}" />
<link rel="stylesheet" href="{{ asset('assets/admin/vendors/animate/animate.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/pages/only_dashboard.css') }}" />
<meta name="_token" content="{{ csrf_token() }}">
<link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/vendors/bootstrap-datepicker/css/bootstrap-datepicker.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/css/toastr.css') }}">
<style>
	/* User registrations card */
	.reg-card { background: #fff; border-radius: 6px; border-top: 3px solid #418bca; box-shadow: 0 2px 10px rgba(35, 34, 46, .08); margin-bottom: 20px; }
	.reg-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid #eef0f4; }
	.reg-title { margin: 0; font-size: 18px; font-weight: 600; color: #23222e; }
	.reg-sub { margin: 4px 0 0; font-size: 13px; color: #6b7080; }
	.reg-range { display: inline-flex; padding: 3px; background: #f1f2f6; border-radius: 20px; }
	.reg-range button { border: 0; background: transparent; padding: 5px 16px; border-radius: 17px; font-size: 12px; font-weight: 600; color: #6b7080; }
	.reg-range button.active { background: #23222e; color: #fff; }
	.reg-range button:focus-visible { outline: 2px solid #418bca; outline-offset: 2px; }
	.reg-stats { display: flex; flex-wrap: wrap; padding: 16px 22px 0; }
	.reg-stat { min-width: 160px; margin: 0 36px 8px 0; padding-left: 12px; border-left: 3px solid #418bca; }
	.reg-stat:nth-child(2) { border-color: #f89a14; }
	.reg-stat:nth-child(3) { border-color: #01bc8c; }
	.reg-stat span { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #6b7080; }
	.reg-stat strong { display: block; font-size: 24px; line-height: 1.3; color: #23222e; }
	.reg-body { padding: 10px 22px 16px; }
	#chartContainer { position: relative; height: 300px; }
	#chartContainer canvas { height: 300px !important; }
	.reg-empty { display: flex; align-items: center; justify-content: center; height: 300px; color: #6b7080; font-size: 15px; }

	/* To do list card (shares .reg-card with the chart) */
	.todo-count { padding: 4px 12px; border-radius: 12px; background: #f1f2f6; font-size: 12px; font-weight: 600; color: #6b7080; }
	.todo-list { height: 300px; overflow-y: auto; margin: 0; padding: 6px 22px; list-style: none; }
	.todo-item { display: flex; align-items: center; padding: 11px 0; border-bottom: 1px solid #eef0f4; }
	.todo-item input[type=checkbox] { flex: 0 0 auto; width: 17px; height: 17px; margin: 0 12px 0 0; cursor: pointer; }
	.todo-main { flex: 1; min-width: 0; }
	.todo-text { display: block; font-size: 14px; color: #23222e; word-wrap: break-word; }
	.todo-date { display: inline-block; margin-top: 3px; font-size: 11px; color: #6b7080; }
	.todo-item.overdue .todo-date { color: #c9302c; font-weight: 600; }
	.todo-item.done .todo-text { color: #8a8f9c; text-decoration: line-through; }
	.todo-btn { flex: 0 0 auto; border: 0; background: transparent; padding: 6px 8px; margin-left: 2px; border-radius: 4px; color: #8a8f9c; }
	.todo-btn:hover, .todo-btn:focus { background: #f1f2f6; color: #23222e; }
	.todo-btn.todo-remove:hover { color: #c9302c; }
	.todo-edit { width: 100%; padding: 4px 8px; border: 1px solid #418bca; border-radius: 4px; }
	.todo-save, .todo-cancel { flex: 0 0 auto; align-self: flex-start; height: 30px; margin-left: 8px; padding: 0 14px; border-radius: 4px; font-size: 12px; font-weight: 600; }
	.todo-save { border: 0; background: #23222e; color: #fff; }
	.todo-save:disabled { opacity: .6; }
	.todo-cancel { border: 1px solid #d9dce3; background: #fff; color: #6b7080; }
	.todo-empty { padding: 110px 0; text-align: center; color: #6b7080; }
	.todo-form { display: flex; flex-wrap: wrap; padding: 14px 22px 18px; border-top: 1px solid #eef0f4; background: #fafbfc; border-radius: 0 0 6px 6px; }
	.todo-form input.form-control { height: 38px; border-radius: 4px; margin: 0 8px 8px 0; }
	.todo-form #task_description { flex: 1 1 180px; width: auto; }
	.todo-form #task_deadline { flex: 0 1 140px; width: 140px; }
	.todo-form button { height: 38px; padding: 0 18px; border: 0; border-radius: 4px; background: #23222e; color: #fff; font-weight: 600; }
	.todo-form button:disabled { opacity: .6; }
	.todo-error { flex-basis: 100%; margin: 0; color: #c9302c; font-size: 12px; }

	/* Activity calendar card (FullCalendar 2 overrides) */
	.cal-add { height: 36px; padding: 0 16px; border: 0; border-radius: 4px; background: #23222e; color: #fff; font-size: 13px; font-weight: 600; }
	.cal-add:hover { background: #418bca; }
	.cal-add .glyphicon { margin-right: 4px; font-size: 11px; }
	.cal-body { padding: 16px 22px 20px; }
	.cal-card #calendar .fc-toolbar { margin-bottom: 14px; }
	.cal-card #calendar .fc-toolbar h2 { margin: 0; font-size: 18px; font-weight: 600; line-height: 32px; color: #23222e; }
	.cal-card #calendar .fc-button { height: 32px; padding: 0 12px; border: 0; border-radius: 4px; margin-left: 4px; background: #f1f2f6; box-shadow: none; text-shadow: none; text-transform: capitalize; font-size: 12px; font-weight: 600; color: #23222e; }
	.cal-card #calendar .fc-button:hover { background: #e4e6ee; }
	.cal-card #calendar .fc-button.fc-state-active { background: #23222e; color: #fff; }
	.cal-card #calendar .fc-button.fc-state-disabled { opacity: .5; }
	.cal-card #calendar .fc-widget-header,
	.cal-card #calendar .fc-widget-content { border-color: #eef0f4; }
	.cal-card #calendar th.fc-day-header { padding: 8px 0; background: #fafbfc; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #6b7080; }
	.cal-card #calendar .fc-bg td,
	.cal-card #calendar .fc-content-skeleton td { background-image: none; }
	.cal-card #calendar .fc-content-skeleton .fc-day-number { padding: 5px 8px; background: transparent; font-size: 12px; color: #23222e; }
	.cal-card #calendar .fc-content-skeleton .fc-day-number.fc-other-month { color: #b6bac6; opacity: 1; }
	.cal-card #calendar td.fc-today { background: #eaf3fb; }
	.cal-card #calendar .fc-content-skeleton .fc-day-number.fc-today { background: transparent; font-weight: 700; color: #418bca; }
	.cal-card #calendar .fc-event { border: 0; border-radius: 3px; padding: 2px 5px; font-size: 11px; }

	/* Activity popups */
	.act-modal .modal-content { border: 0; border-radius: 8px; overflow: hidden; }
	.act-modal .modal-header { padding: 16px 22px; background: #fff; border-top: 3px solid #418bca; border-bottom: 1px solid #eef0f4; }
	.act-modal .modal-title { font-size: 17px; font-weight: 600; color: #23222e; }
	.act-modal .modal-body { padding: 18px 22px 6px; }
	.act-modal .modal-body > form label, .act-modal label[for], .act-modal legend { margin: 0 0 6px; border: 0; font-size: 12px; font-weight: 600; color: #6b7080; }
	.act-modal .form-control { height: 40px; margin-bottom: 14px; border-radius: 4px; }
	.act-modal .modal-footer { padding: 14px 22px; border-top: 1px solid #eef0f4; background: #fafbfc; }
	.act-modal .act-btn { height: 36px; margin-left: 8px; padding: 0 18px; font-size: 13px; }
	.act-types { display: flex; flex-wrap: wrap; }
	.act-type { margin: 0 8px 8px 0; cursor: pointer; }
	.act-type input { position: absolute; opacity: 0; }
	.act-type span { display: flex; align-items: center; padding: 7px 14px; border: 1px solid #d9dce3; border-radius: 18px; font-size: 12px; font-weight: 600; color: #23222e; }
	.act-type i { width: 10px; height: 10px; margin-right: 7px; border-radius: 50%; background: var(--act); }
	.act-type input:checked + span { border-color: var(--act); box-shadow: 0 0 0 1px var(--act); }
	.act-type input:focus-visible + span { outline: 2px solid #23222e; outline-offset: 2px; }
	.act-primary { --act: #418bca; }
	.act-success { --act: #01bc8c; }
	.act-info { --act: #5bc0de; }
	.act-warning { --act: #f89a14; }
	.act-danger { --act: #ef6f6c; }
	.act-default { --act: #a9b6bc; }
	.act-name { font-size: 16px; font-weight: 600; color: #23222e; word-wrap: break-word; }
	.act-delete { float: left; border: 0; border-radius: 4px; background: #c9302c; color: #fff; font-weight: 600; margin-left: 0 !important; }
	.act-error { color: #c9302c; font-size: 12px; }
	#calendar .fc-event { cursor: pointer; }

	/* Activity popups: premium finish */
	.act-modal .modal-dialog { width: auto; max-width: 500px; margin: 90px auto 20px; padding: 0 12px; }
	.act-modal .modal-dialog.act-narrow { max-width: 400px; }
	.act-modal .modal-content { border-radius: 10px; box-shadow: 0 24px 60px rgba(35, 34, 46, .35); }
	.act-modal .modal-header { padding: 20px 26px 18px; background: #23222e; border-top: 0; border-bottom: 3px solid #418bca; }
	.act-modal .modal-title { color: #fff; font-size: 18px; }
	.act-modal .act-sub { margin: 4px 0 0; font-size: 12px; color: #b9bccb; }
	.act-modal .close { color: #fff; opacity: .7; text-shadow: none; font-size: 24px; }
	.act-modal .close:hover, .act-modal .close:focus { opacity: 1; }
	.act-modal .modal-body { padding: 22px 26px 8px; }
	.act-modal label[for], .act-modal legend { display: block; width: auto; text-transform: uppercase; letter-spacing: .5px; font-size: 11px; }
	.act-modal .form-control { height: 44px; margin-bottom: 18px; padding: 0 14px; border: 1px solid #e0e3ea; border-radius: 6px; background: #fafbfc; box-shadow: none; font-size: 14px; }
	.act-modal .form-control:focus { border-color: #418bca; background: #fff; box-shadow: 0 0 0 3px rgba(65, 139, 202, .18); }
	.act-types { display: grid; grid-template-columns: repeat(3, 1fr); grid-gap: 8px; margin-bottom: 8px; }
	.act-type { margin: 0; }
	.act-type span { justify-content: center; padding: 9px 6px; border-radius: 6px; background: #fff; }
	.act-type input:checked + span { background: #f4f6fa; }
	.act-modal .modal-footer { padding: 16px 26px; }
	.act-modal .act-btn { height: 40px; min-width: 96px; border-radius: 6px; }
	.act-modal .todo-save.act-btn:hover { background: #418bca; }
	.act-modal .act-delete { min-width: 90px; background: #fff; border: 1px solid #ef6f6c; color: #c9302c; }
	.act-modal .act-delete:hover { background: #c9302c; border-color: #c9302c; color: #fff; }
	.act-view { padding-left: 14px; border-left: 4px solid #418bca; margin-bottom: 12px; }
	.act-view .act-name { margin: 0 0 4px; font-size: 18px; }
	.act-view .reg-sub { margin: 0; }

	/* Calendar and to do cards side by side at the same height */
	@media (min-width: 768px) {
		.dash-pair { display: flex; align-items: stretch; }
		.dash-pair:before, .dash-pair:after { display: none; }
		.dash-pair > div { display: flex; flex-direction: column; }
		.dash-pair .reg-card { display: flex; flex: 1; flex-direction: column; }
		/* the task list takes the spare space, so the add form stays at the bottom */
		.dash-pair .todo-list { flex: 1 1 0; height: auto; min-height: 300px; }
	}

	/* Stat cards: a flex grid, so every card in a line is the same height.
       With plain floats, one taller card pushed the next ones out of line. */
	/* As many cards per line as fit, up to three. This follows the width left
       for the page, which is less than the screen when the sidebar is open. */
	.dash-stats {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(max(230px, 30%), 1fr));
	}

	/* Bootstrap's clearfix would otherwise take up a place in the grid */
	.dash-stats:before,
	.dash-stats:after {
		display: none;
	}

	.dash-stats>.dash-stat {
		display: flex;
		float: none;
		width: auto;
	}

	.dash-stat>div {
		display: flex;
		flex-direction: column;
		justify-content: center;
		width: 100%;
	}

	.dash-stat .square_boxs .row {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin: 0;
		padding: 0;
	}

	.dash-stat .square_boxs .row:before,
	.dash-stat .square_boxs .row:after {
		display: none;
	}

	.dash-stat .square_box {
		flex: 1;
		float: none !important;
		width: auto;
		min-width: 0;
		padding: 0 10px 0 0;
		text-align: left;
	}

	.dash-stat .square_box span,
	.dash-stat .square_box .number {
		display: block;
		float: none;
	}

	.dash-stat .square_box .number {
		font-size: 28px;
		white-space: nowrap;
	}

	.dash-stat .livicon {
		flex: 0 0 auto;
		float: none !important;
	}
</style>

@stop

{{-- Page content --}}
@section('content')
@php
use Cartalyst\Sentinel\Native\Facades\Sentinel;
$users=(App\RoleUser::manager(Sentinel::getUser()->id));
$privileges=json_decode($users->privileges,true);
@endphp
@if(Sentinel::inRole('sub-admin') && ($privileges[0]==null))

<center>
	<h1>Welcome to Dashboard</h1>
</center>
@else
<section class="content-header">
	<div class="row">
		<div class="col-sm-8">
			<h1>Welcome to Dashboard</h1>
		</div>
	</div>
</section>
<section class="content">
	<div class="row dash-stats">

		<div class="col-xs-12 margin_10 dash-stat animated fadeInLeftBig">
			<div class="redbg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 text-right">
								<span>Total Customers</span>

								<div class="number" id="myTargetElement1">@if(isset($user)){{$user}}@else 0 @endif</div>
							</div>
							<i class="livicon  pull-right" data-name="user" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xs-12 margin_10 dash-stat animated fadeInRightBig">
			<div class="lightbluebg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 pull-left">
								<span>Total Reward Point</span>

								<div class="number" id="myTargetElement4">@if(isset($total_redeem_point)){{$total_redeem_point}}@else 0 @endif</div>
							</div>
							<i class="livicon pull-right" data-name="users" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xs-12 margin_10 dash-stat animated fadeInLeftBig">
			<div class="palebluecolorbg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 text-right">
								<span>Total Qr Codes</span>

								<div class="number" id="myTargetElement1">@if(isset($total_qrcode)){{$total_qrcode}}@else 0 @endif</div>
							</div>
							<i class="livicon  pull-right" data-name="desktop" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xs-12 margin_10 dash-stat animated fadeInDownBig">
			<div class="goldbg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 pull-left">
								<span>Total Points Earned </span>

								<div class="number" id="myTargetElement3">@if(isset($total_earn_point)){{$total_earn_point}}@else 0 @endif</div>
							</div>
							<i class="livicon pull-right" data-name="box-add" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xs-12 margin_10 dash-stat animated fadeInRightBig">
			<div class="palegreycolorbg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 pull-left">
								<span>Total Redemption Points</span>

								<div class="number" id="myTargetElement4">@if(isset($total_redeem_point_earned)){{$total_redeem_point_earned}}@else 0 @endif</div>
							</div>
							<i class="livicon pull-right" data-name="credit-card-out" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-xs-12 margin_10 dash-stat animated fadeInUpBig">
			<div class="palepurplecolorbg no-radius">
				<div class="panel-body squarebox square_boxs">
					<div class="col-xs-12 pull-left nopadmar">
						<div class="row">
							<div class="square_box col-xs-7 pull-left">
								<span>Total Balance Points</span>
								<div class="number" id="myTargetElement2">@if(isset($balanceTotal)){{$balanceTotal}}@else 0 @endif</div>
							</div>
							<i class="livicon pull-right" data-name="briefcase" data-l="true" data-c="#fff"
								data-hc="#fff" data-s="70"></i>
						</div>
					</div>
				</div>
			</div>
		</div>

	</div>

	<div class="row ">
		<div class="col-md-12 col-sm-12">
			<div class="reg-card">
				<div class="reg-head">
					<div>
						<h3 class="reg-title">User Registrations</h3>
						<p class="reg-sub" id="chart-summary">Last 30 days</p>
					</div>
					<div class="reg-range" role="group" aria-label="Chart period">
						<button type="button" data-days="7" aria-pressed="false">7 days</button>
						<button type="button" data-days="30" class="active" aria-pressed="true">30 days</button>
					</div>
				</div>
				<div class="reg-stats">
					<div class="reg-stat"><span>New users</span><strong id="reg-total">&ndash;</strong></div>
					<div class="reg-stat"><span>Best day</span><strong id="reg-peak">&ndash;</strong></div>
					<div class="reg-stat"><span>Daily average</span><strong id="reg-avg">&ndash;</strong></div>
				</div>
				<div class="reg-body">
					<div id="chartContainer"></div>
				</div>
			</div>
		</div>
	</div>


<div class=" clearfix"></div>
	<div class="row dash-pair">
		<div class="col-lg-6 col-md-6 col-sm-6">
			<div class="reg-card cal-card">
				<div class="reg-head">
					<div>
						<h3 class="reg-title">Activity Calendar</h3>
						<p class="reg-sub">Events and reminders</p>
					</div>
					<button type="button" class="cal-add" data-toggle="modal" data-target="#myModal">
						<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> Add activity
					</button>
				</div>
				<div class="cal-body">
					<div id='external-events'></div>
<div id="calendar"></div>
					<!-- Add activity -->
					<div class="modal fade act-modal" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
						aria-hidden="true" data-backdrop="static">
						<form method="POST" id="activity_cal_form" autocomplete="off">
							<input type="hidden" name="_token" value="{{ csrf_token() }}">
							<div class="modal-dialog">
								<div class="modal-content">
									<div class="modal-header">
										<button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
										<h4 class="modal-title" id="myModalLabel">Add activity</h4>
										<p class="act-sub" id="act-sub">Plan an event on the calendar</p>
									</div>
									<div class="modal-body">
										<label for="new-event">Event</label>
										<input type="text" id="new-event" name="event" class="form-control" placeholder="What is happening?" maxlength="255" required>

										<label for="event_date">Date</label>
										<input id="event_date" name="event_date" placeholder="Select a date" class="form-control" required>

										<fieldset>
											<legend>Type</legend>
											<div class="act-types">
												@foreach(['primary' => 'Primary', 'success' => 'Success', 'info' => 'Info', 'warning' => 'Warning', 'danger' => 'Danger', 'default' => 'Default'] as $value => $text)
												<label class="act-type act-{{ $value }}">
													<input type="radio" name="event_type" value="{{ $value }}" @if($value == 'primary') checked @endif>
													<span><i></i>{{ $text }}</span>
												</label>
												@endforeach
											</div>
										</fieldset>
										<p class="act-error" id="act-error" role="alert"></p>
									</div>
									<div class="modal-footer">
										<button type="button" class="todo-cancel act-btn" data-dismiss="modal">Cancel</button>
										<button type="submit" class="todo-save act-btn" id="act-submit">Add activity</button>
									</div>
								</div>
							</div>
						</form>
					</div>

					<!-- Activity details -->
					<div class="modal fade act-modal" id="viewActivity" tabindex="-1" role="dialog" aria-labelledby="viewActivityTitle"
						aria-hidden="true" data-backdrop="static">
						<div class="modal-dialog act-narrow">
							<div class="modal-content">
								<div class="modal-header">
									<button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
									<h4 class="modal-title" id="viewActivityTitle">Activity</h4>
								</div>
								<div class="modal-body">
									<div class="act-view" id="view-box">
										<p class="act-name" id="view-name"></p>
									<p class="reg-sub" id="view-date"></p>
									</div>
									<p class="act-error" id="view-error" role="alert"></p>
								</div>
								<div class="modal-footer">
									<button type="button" class="act-delete act-btn" id="delete-activity">Delete</button>
									<button type="button" class="todo-cancel act-btn" data-dismiss="modal">Close</button>
									<button type="button" class="todo-save act-btn" id="edit-activity">Edit</button>
								</div>
							</div>
						</div>
					</div>

				</div>
			</div>
		</div>

		<!-- To do list -->
		<div class="col-lg-6 col-md-6 col-sm-6">
			<div class="reg-card">
				<div class="reg-head">
					<div>
						<h3 class="reg-title">To Do List</h3>
						<p class="reg-sub">Tasks and deadlines</p>
					</div>
					<span class="todo-count" id="todo-count">0 open</span>
				</div>
				<ul class="todo-list" id="todo-list">
					<li class="todo-empty">Loading tasks&hellip;</li>
				</ul>
				<form class="todo-form" id="todo-form" autocomplete="off">
					<input type="hidden" name="_token" value="{{ csrf_token() }}">
					<input class="form-control" id="task_description" name="task_description" type="text" placeholder="Add a task" aria-label="Task description" required>
					<input class="form-control datepicker" id="task_deadline" name="task_deadline" type="text" data-date-format="yyyy-mm-dd" data-date-autoclose="true" data-date-today-highlight="true" placeholder="Deadline" aria-label="Deadline" required>
					<button type="submit">Add task</button>
					<p class="todo-error" id="todo-error" role="alert"></p>
				</form>
			</div>
		</div>
	</div>
<div class="clearfix"></div>

</section>
@endif
@stop

{{-- page level scripts --}}
@section('footer_scripts')
<script>
	var loadCalendarDataRoute = "{{route('load.calendar.data')}}";
</script>
<script type="text/javascript" src="{{ asset('assets/vendors/moment/js/moment.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('assets/vendors/bootstrap-datepicker/js/bootstrap-datepicker.js') }}"></script>

<script src="{{ asset('assets/admin/vendors/flotchart/js/jquery.flot.js') }}" type="text/javascript"></script>
<script src="{{ asset('assets/admin/vendors/flotchart/js/jquery.flot.resize.js') }}" type="text/javascript"></script>
<script type="text/javascript" src="{{ asset('assets/admin/vendors/countUp.js/js/countUp.js') }}"></script>
<script src="{{ asset('assets/vendors/fullcalendar/js/fullcalendar.min.js') }}" type="text/javascript"></script>

<script src="{{ asset('assets/admin/js/pages/dashboard.js') }}" type="text/javascript"></script>
<script src="{{ asset('assets/vendors/lib/chartjs/Chart.min.js') }}"></script>
<script>
	$(".datepicker").datepicker({});
</script>
<script>
	$(function() {
		var colors = { primary: '#418bca', success: '#01bc8c', info: '#5bc0de', warning: '#f89a14', danger: '#ef6f6c', 'default': '#a9b6bc' };
		var addUrl = "{{ route('add-activity') }}";
		var deleteUrl = "{{ url('cpmin/delete-activity') }}";
		var token = $('meta[name="_token"]').attr('content');
		var calendar = $('#calendar');
		var events = [];
		var selected = null;
		var editingId = null;
		var updateUrl = "{{ url('cpmin/update-activity') }}";

		function show(rows) {
			events = $.map(rows, function(row) {
				var date = new Date(row.event_date);
				return {
					id: row.act_cal_id,
					title: row.event,
					start: new Date(date.getFullYear(), date.getMonth(), date.getDate()),
					allDay: true,
					type: colors[row.event_type] ? row.event_type : 'default',
					rawDate: row.event_date,
					color: colors[row.event_type] || colors['default']
				};
			});
			calendar.fullCalendar('removeEvents');
			calendar.fullCalendar('addEventSource', events.slice());
		}

		// dashboard.js has already built a calendar; replace it with this one
		calendar.fullCalendar('destroy');
		calendar.fullCalendar({
			header: { left: 'prev,next today', center: 'title', right: 'month' },
			editable: false,
			height: 450,
			eventClick: function(event) {
				selected = event;
				$('#view-name').text(event.title);
				$('#view-date').text(event.start.format('DD MMM YYYY'));
				$('#view-error').text('');
				$('#view-box').css('border-left-color', event.color);
				$('#viewActivity').modal('show');
			}
		});

		$.getJSON("{{ route('load.calendar.data') }}").done(function(response) {
			show(response.content);
		});

		$('#activity_cal_form').on('submit', function(e) {
			e.preventDefault();
			var form = this;
			var submit = $(form).find('[type=submit]').prop('disabled', true);
			$('#act-error').text('');
			$.ajax({ url: editingId ? updateUrl + '/' + editingId : addUrl, type: 'POST', data: $(form).serialize(), dataType: 'json' })
				.done(function(response) {
					show(response.content);
					form.reset();
					$('#myModal').modal('hide');
				})
				.fail(function() {
					$('#act-error').text('Could not save the activity. Check the fields, or refresh the page and try again.');
				})
				.always(function() {
					submit.prop('disabled', false);
				});
		});

		function initDate() {
			$('#event_date').datepicker({ format: 'mm/dd/yyyy', autoclose: true, todayHighlight: true });
		}
		initDate();

		// one popup for both adding and editing
		function mode(id) {
			editingId = id;
			$('#myModalLabel').text(id ? 'Edit activity' : 'Add activity');
			$('#act-sub').text(id ? 'Update the details of this event' : 'Plan an event on the calendar');
			$('#act-submit').text(id ? 'Save changes' : 'Add activity');
		}

		$('#edit-activity').on('click', function() {
			if (!selected) return;
			var event = selected;
			// wait for the details popup to close before opening the form
			$('#viewActivity').one('hidden.bs.modal', function() {
				mode(event.id);
				$('#new-event').val(event.title);
				$('#event_date').val(event.rawDate).datepicker('update');
				$('#activity_cal_form [name=event_type]').filter('[value="' + event.type + '"]').prop('checked', true);
				$('#myModal').modal('show');
			}).modal('hide');
		});

		$('#myModal').on('hidden.bs.modal', function(e) {
			// the date picker also fires "hidden", so only react to the popup itself
			if (e.target !== this) return;
			$('#activity_cal_form')[0].reset();
			// rebuild the picker so it forgets the last date and opens on the current month
			$('#event_date').datepicker('remove');
			initDate();
			mode(null);
			$('#act-error').text('');
		});

		$('#delete-activity').on('click', function() {
			if (!selected || !confirm('Delete this activity?')) return;
			var button = $(this).prop('disabled', true);
			$.ajax({ url: deleteUrl + '/' + selected.id, type: 'POST', data: { _token: token }, dataType: 'json' })
				.done(function(response) {
					show(response.content);
					$('#viewActivity').modal('hide');
				})
				.fail(function() {
					$('#view-error').text('Could not delete the activity. Refresh the page and try again.');
				})
				.always(function() {
					button.prop('disabled', false);
				});
		});
	});
</script>

<script>
	$(function() {
		var base = "{{ url('task') }}";
		var token = $('meta[name="_token"]').attr('content');
		var list = $('#todo-list');
		var tasks = [];

		function fail(message) {
			$('#todo-error').text(message);
		}

		function post(path, data) {
			fail('');
			return $.post(base + '/' + path, $.extend({ _token: token }, data))
				.fail(function() {
					fail('Could not save the change. Refresh the page and try again.');
				});
		}

		function button(cls, icon, label) {
			return $('<button type="button" class="todo-btn"></button>').addClass(cls)
				.attr({ title: label, 'aria-label': label })
				.append($('<span class="glyphicon"></span>').addClass(icon));
		}

		function render() {
			var now = new Date();
			var pad = function(n) { return n < 10 ? '0' + n : '' + n; };
			var today = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
			var open = $.grep(tasks, function(t) { return t.finished != 1; }).length;

			$('#todo-count').text(open + ' open');
			list.empty();
			if (!tasks.length) {
				list.append('<li class="todo-empty">No tasks yet. Add your first one below.</li>');
				return;
			}

			$.each(tasks, function(i, task) {
				var done = task.finished == 1;
				var late = !done && task.task_deadline && task.task_deadline < today;
				var item = $('<li class="todo-item"></li>').toggleClass('done', done).toggleClass('overdue', !!late).data('task', task);
				var main = $('<div class="todo-main"></div>')
					.append($('<span class="todo-text"></span>').text(task.task_description))
					.append($('<span class="todo-date"></span>').text((late ? 'Overdue: ' : 'Due ') + task.task_deadline));

				item.append($('<input type="checkbox" aria-label="Mark as done">').prop('checked', done), main);
				if (!done) item.append(button('todo-rename', 'glyphicon-pencil', 'Edit task'));
				item.append(button('todo-remove', 'glyphicon-trash', 'Delete task'));
				list.append(item);
			});
		}

		list.on('change', 'input[type=checkbox]', function() {
			var task = $(this).closest('li').data('task');
			var finished = this.checked ? 1 : 0;
			post(task.id + '/edit', { finished: finished }).done(function() {
				task.finished = finished;
			}).always(render);
		});

		list.on('click', '.todo-remove', function() {
			var task = $(this).closest('li').data('task');
			if (!confirm('Delete this task?')) return;
			post(task.id + '/delete').done(function() {
				tasks.splice($.inArray(task, tasks), 1);
				render();
			});
		});

		// edit in place: Save or Enter saves, Cancel or Escape leaves the task as it was
		list.on('click', '.todo-rename', function() {
			var item = $(this).closest('li');
			var task = item.data('task');
			var input = $('<input type="text" class="todo-edit" aria-label="Task description">').val(task.task_description);
			var save = $('<button type="button" class="todo-save">Save</button>');
			var cancel = $('<button type="button" class="todo-cancel">Cancel</button>');

			function submit() {
				var text = $.trim(input.val());
				if (!text) {
					fail('A task needs a description.');
					input.focus();
					return;
				}
				if (text === task.task_description) return render();
				save.prop('disabled', true);
				post(task.id + '/edit', { task_description: text }).done(function() {
					task.task_description = text;
					render();
				}).fail(function() {
					// stay in edit mode so the typed text is not lost
					save.prop('disabled', false);
				});
			}

			item.find('.todo-text').replaceWith(input);
			item.find('.todo-btn').remove();
			item.append(save, cancel);

			save.on('click', submit);
			cancel.on('click', function() {
				fail('');
				render();
			});
			input.focus().on('keydown', function(e) {
				if (e.which === 13) submit();
				if (e.which === 27) cancel.click();
			});
		});

		$('#todo-form').on('submit', function(e) {
			e.preventDefault();
			var form = $(this);
			var submit = form.find('button').prop('disabled', true);
			var text = $('#task_description').val();
			var deadline = $('#task_deadline').val();

			fail('');
			$.post(base + '/create', form.serialize()).done(function(id) {
				tasks.unshift({ id: id, task_description: text, task_deadline: deadline, finished: 0 });
				$('#task_description, #task_deadline').val('');
				render();
			}).fail(function() {
				fail('Could not add the task. Refresh the page and try again.');
			}).always(function() {
				submit.prop('disabled', false);
			});
		});

		$.getJSON(base + '/data').done(function(result) {
			tasks = result;
			render();
		}).fail(function() {
			list.html('<li class="todo-empty">Could not load tasks. Refresh the page to try again.</li>');
		});
	});
</script>
<script>
	window.onload = function() {

		var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
		var pad = function(n) { return n < 10 ? '0' + n : '' + n; };
		var counts = {};
		var chart = null;

		function render(days) {
			var labels = [], values = [], total = 0, peak = 0, peakLabel = '';
			var today = new Date();

			// every day in the period, so quiet days show as 0
			for (var i = days - 1; i >= 0; i--) {
				var d = new Date(today.getFullYear(), today.getMonth(), today.getDate() - i);
				var key = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
				var label = pad(d.getDate()) + ' ' + months[d.getMonth()];
				var c = counts[key] || 0;
				labels.push(label);
				values.push(c);
				total += c;
				if (c > 0 && c >= peak) {
					peak = c;
					peakLabel = label;
				}
			}

			$('#chart-summary').text(labels[0] + ' to ' + labels[labels.length - 1]);
			$('#reg-total').text(total);
			$('#reg-peak').text(peak ? peak + ' on ' + peakLabel : '0');
			$('#reg-avg').text((total / days).toFixed(1));

			if (chart) {
				chart.destroy();
				chart = null;
			}
			var box = $('#chartContainer').empty();

			if (total === 0) {
				box.html('<div class="reg-empty">No user registrations in the last ' + days + ' days</div>');
				return;
			}

			var ctx = $('<canvas></canvas>').appendTo(box)[0].getContext('2d');
			var fill = ctx.createLinearGradient(0, 0, 0, 300);
			fill.addColorStop(0, '#418bca');
			fill.addColorStop(1, '#94a1e8');

			chart = new Chart(ctx, {
				type: 'bar',
				data: {
					labels: labels,
					datasets: [{
						label: 'New users',
						data: values,
						backgroundColor: fill,
						hoverBackgroundColor: '#f89a14'
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					legend: { display: false },
					hover: { mode: 'label' },
					tooltips: {
						mode: 'label',
						backgroundColor: '#23222e',
						cornerRadius: 4,
						xPadding: 12,
						yPadding: 10,
						callbacks: {
							label: function(item) {
								return item.yLabel + (item.yLabel === 1 ? ' new user' : ' new users');
							}
						}
					},
					scales: {
						xAxes: [{
							gridLines: { display: false },
							ticks: { fontColor: '#6b7080', fontSize: 11, maxRotation: 0, autoSkip: true, autoSkipPadding: 14 },
							barPercentage: 0.7
						}],
						yAxes: [{
							gridLines: { color: '#eef0f4', zeroLineColor: '#d9dce3', drawBorder: false },
							ticks: {
								beginAtZero: true,
								// whole numbers only
								stepSize: peak > 10 ? undefined : 1,
								suggestedMax: peak + 1,
								fontColor: '#6b7080',
								fontSize: 11,
								padding: 8
							}
						}]
					}
				}
			});
		}

		$('.reg-range button').on('click', function() {
			$('.reg-range button').removeClass('active').attr('aria-pressed', 'false');
			$(this).addClass('active').attr('aria-pressed', 'true');
			render(parseInt($(this).data('days'), 10));
		});

		$.ajax({
			url: "{{ URL::to('cpmin/user-chart')}}",
			type: "GET",
			dataType: 'json',
			success: function(response) {
				$.each(response.detail, function(key, val) {
					counts[val.reg_date] = parseInt(val.count, 10);
				});
				render(parseInt($('.reg-range button.active').data('days'), 10));
			},
			error: function() {
				$('#chartContainer').html('<div class="reg-empty">Could not load registrations. Refresh the page to try again.</div>');
			}
		});

	}
</script>

@stop