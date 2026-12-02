@extends('admin/layouts/default')
@section('title')
{{ $manager_name }} Manager::CRM
@stop
{{-- page level styles --}}
@section('header_styles')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/vendors/datatables/css/dataTables.bootstrap.css') }}" />
<style>
	.reward-page .panel-title small{ color: rgba(255,255,255,.85); margin-left: 8px; }
	.reward-page .btn-default{ border: 1px solid #ddd; }

	/* Totals. Each one filters the table. */
	.reward-stats{
		display: grid;
		grid-template-columns: repeat(2, minmax(0, 1fr));
		gap: 12px;
		margin-bottom: 18px;
	}
	.reward-stat{
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 14px 16px;
		border: 1px solid #e5e7eb;
		border-radius: 10px;
		background: #fff;
		color: #1f2937;
		transition: box-shadow .15s, border-color .15s;
	}
	.reward-stat:hover, .reward-stat:focus{ color: #1f2937; text-decoration: none; box-shadow: 0 4px 14px rgba(0,0,0,.08); }
	.reward-stat.active{ border-color: var(--tone); box-shadow: inset 0 0 0 1px var(--tone); }
	.reward-stat-icon{
		display: flex;
		flex: 0 0 42px;
		align-items: center;
		justify-content: center;
		height: 42px;
		border-radius: 50%;
		background: var(--soft);
		color: var(--tone);
		font-size: 17px;
	}
	.reward-stat-label{ display: block; color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: .4px; }
	.reward-stat strong{ display: block; font-size: 22px; line-height: 1.3; font-variant-numeric: tabular-nums; }
	.reward-stat.is-balance{ background: var(--soft); }
	.reward-stat.is-balance .reward-stat-icon{ background: #fff; }
	.reward-stat.is-balance strong{ color: var(--tone); }
	.reward-stat.is-balance strong.is-negative{ color: #b42318; }

	@media screen and (min-width: 1100px) {
		.reward-stats{ grid-template-columns: repeat(4, minmax(0, 1fr)); }
	}
	@media screen and (max-width: 599.98px) {
		.reward-stats{ gap: 8px; }
		.reward-stat{ padding: 10px 12px; }
		.reward-stat-icon{ display: none; }
		.reward-stat-label{ font-size: 11px; }
		.reward-stat strong{ font-size: 18px; }
	}

	.tone-earn{ --tone: #1e7b3c; --soft: #e7f6ec; }
	.tone-redeem{ --tone: #a35200; --soft: #fff1de; }
	.tone-revoke{ --tone: #b42318; --soft: #fdeceb; }
	.tone-all{ --tone: #1d5fa8; --soft: #e5f0fd; }

	/* Type filter and the two actions */
	.reward-toolbar{
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		margin-bottom: 14px;
	}
	.reward-filters, .reward-actions{ display: flex; flex-wrap: wrap; gap: 8px; }
	.filter-chip{
		display: inline-flex;
		align-items: center;
		gap: 8px;
		padding: 6px 8px 6px 14px;
		border: 1px solid #d1d5db;
		border-radius: 999px;
		background: #fff;
		color: #374151;
		font-weight: bold;
	}
	.filter-chip:hover, .filter-chip:focus{ color: var(--tone); border-color: var(--tone); text-decoration: none; }
	.filter-chip span{
		min-width: 24px;
		padding: 0 7px;
		border-radius: 999px;
		background: var(--soft);
		color: var(--tone);
		font-size: 12px;
		line-height: 20px;
		text-align: center;
	}
	.filter-chip.active, .filter-chip.active:hover, .filter-chip.active:focus{ background: var(--tone); border-color: var(--tone); color: #fff; }
	.filter-chip.active span{ background: #fff; }

	/* Table. The remark takes the spare width; the rest fit their content. */
	#rewardTable{ width: 100%; }
	#rewardTable > thead > tr > th:not(:nth-child(5)), #rewardTable > tbody > tr > td:not(:nth-child(5)){ width: 1%; }
	#rewardTable > thead > tr > th{ white-space: nowrap; padding-right: 26px; }
	#rewardTable > tbody > tr > td:nth-child(5){ min-width: 180px; }
	#rewardTable_filter input{ width: 240px; max-width: 52vw; }
	#rewardTable > tbody > tr > td{ vertical-align: middle; }
	#rewardTable small{ display: block; color: #6b7280; }
	.chip{
		display: inline-block;
		padding: 3px 10px;
		border-radius: 999px;
		background: var(--soft, #eef0f3);
		color: var(--tone, #4b5563);
		font-size: 12px;
		font-weight: bold;
		line-height: 18px;
		white-space: nowrap;
	}
	.chip + .chip{ margin-left: 4px; }
	.chip-admin{ margin-top: 4px; font-weight: normal; }
	.reward-points{ color: var(--tone); font-size: 15px; font-weight: bold; white-space: nowrap; font-variant-numeric: tabular-nums; }
	.reward-qr{
		display: inline-block;
		padding: 2px 8px;
		border: 1px dashed #cbd5e1;
		border-radius: 6px;
		background: #f8fafc;
		color: #1f2937;
		white-space: nowrap;
	}
	.reward-balance{ font-weight: bold; font-variant-numeric: tabular-nums; }
	.reward-balance.is-negative{ color: #b42318; }
	.reward-date{ white-space: nowrap; }

	/* Dialogs */
	.points-dialog .points-methods .radio-inline{ margin: 0 18px 0 0; font-weight: bold; }
	.points-dialog textarea{ resize: vertical; }
	.points-dialog .help-block{ margin-bottom: 0; }
	.points-dialog .text-success, .points-dialog .text-danger{ font-weight: bold; }
	.points-dialog input[readonly]{ background: #eee; }
</style>
@stop
@section('content')
@php
  $balanceNow = (int) round($pointBalance['balance']);
  $stats = [
    ['Earn',   'Total Earned',   $pointBalance['total_earn'],   'tone-earn',   'fa-plus'],
    ['Redeem', 'Total Redeemed', $pointBalance['total_redeem'], 'tone-redeem', 'fa-gift'],
    ['Revoke', 'Total Revoked',  $pointBalance['total_revoke'], 'tone-revoke', 'fa-ban'],
    ['All',    'Balance Points', $balanceNow,                   'tone-all',    'fa-star'],
  ];
  $filters = ['All' => 'tone-all', 'Earn' => 'tone-earn', 'Redeem' => 'tone-redeem', 'Revoke' => 'tone-revoke'];
@endphp
<section class="content-header">
  <h1>Customer Transaction History</h1>
  <ol class="breadcrumb">
    <li> <a href="{{ route('admin.dashboard') }}"> <i class="livicon" data-name="home" data-size="14" data-color="#000"></i> Dashboard </a> </li>
    <li>Customer Transaction History </li>
    <li class="active">Customer Point History List</li>
  </ol>
</section>
<!-- Main content -->
<section class="content paddingleft_right15">
  <div class="row">
    <div class="panel panel-primary reward-page">
      <div class="panel-heading clearfix">
        <h4 class="panel-title pull-left"> <i class="livicon" data-name="list" data-size="20" data-loop="true" data-c="#fff" data-hc="white"></i> {{ $user->full_name }} Rewards Points Detail List @if($user->mobileno)<small>{{ $user->mobileno }}</small>@endif</h4>
        <div class="pull-right"> <a href="{{ route('admin.user') }}" class="btn btn-sm btn-danger"> <i class="fa fa-arrow-left" aria-hidden="true"></i> <span style="margin-left:8px">Back</span></a> </div>
      </div>
      <div class="panel-body">

        <div class="reward-stats">
          @foreach($stats as [$key, $label, $value, $tone, $icon])
          <a class="reward-stat {{ $tone }} @if($key === 'All') is-balance @elseif($type === $key) active @endif" href="{{ route('user.rewards', [$ID, $key]) }}">
            <span class="reward-stat-icon"><i class="fa {{ $icon }}" aria-hidden="true"></i></span>
            <span>
              <span class="reward-stat-label">{{ $label }}</span>
              <strong @if(round($value) < 0) class="is-negative" @endif>{{ round($value) }}</strong>
            </span>
          </a>
          @endforeach
        </div>

        <div class="reward-toolbar">
          <nav class="reward-filters" aria-label="Transaction type">
            @foreach($filters as $key => $tone)
            <a class="filter-chip {{ $tone }} @if($type === $key) active @endif" href="{{ route('user.rewards', [$ID, $key]) }}" @if($type === $key) aria-current="page" @endif>
              {{ $key }} <span>{{ $key === 'All' ? $typeCounts->sum() : ($typeCounts[$key] ?? 0) }}</span>
            </a>
            @endforeach
          </nav>
          <div class="reward-actions">
            <button type="button" class="btn btn-info" data-toggle="modal" data-target="#addPointsDialog"><i class="fa fa-plus" aria-hidden="true"></i> Add Points</button>
            @if($canRevoke)
            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#revokePointsDialog"><i class="fa fa-minus" aria-hidden="true"></i> Revoke Points</button>
            @endif
          </div>
        </div>

        <div>
          <table class="table table-bordered" id="rewardTable">
            <thead>
              <tr class="filters">
                <th>Transaction Id</th>
                <th>Transaction Type</th>
                <th>Reward Points</th>
                <th>QR Value</th>
                <th>Remark</th>
                <th>Current Balance</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              @foreach($points as $data)
              @php
                $tone = $filters[$data->transaction_type] ?? 'tone-all';
                $added = $data->transaction_type === 'Earn';
              @endphp
              <tr>
                <td>{{ $data->id }}</td>
                <td>
                  <span class="chip {{ $tone }}">{{ $data->transaction_type }}</span>
                  @if(in_array($data->id, $revokedIds))<span class="chip">Revoked</span>@endif
                </td>
                <td data-order="{{ $added ? (int) $data->point : -(int) $data->point }}">
                  <span class="reward-points {{ $tone }}">{{ $added ? '+' : '−' }}{{ (int) $data->point }}</span>
                </td>
                <td>
                  @if($data->qr_value)<span class="reward-qr">{{ $data->qr_value }}</span>@else<span class="text-muted">-</span>@endif
                  @if($data->product_id)<small>QR ID: {{ $data->product_id }}</small>@endif
                </td>
                <td>
                  {{ $data->description ?: '-' }}
                  @if($data->admin_id && isset($adminNames[$data->admin_id]))
                  <br><span class="chip chip-admin"><i class="fa fa-user" aria-hidden="true"></i> {{ $adminNames[$data->admin_id] }}</span>
                  @endif
                </td>
                <td data-order="{{ (int) $data->current_points }}">
                  <span class="reward-balance @if($data->current_points < 0) is-negative @endif">{{ $data->current_points }}</span>
                  @if($data->lg!='')<small>Longitude: {{ $data->lg }}</small>@endif
                  @if($data->lt!='')<small>Latitude: {{ $data->lt }}</small>@endif
                </td>
                <td class="reward-date" data-order="{{ $data->created_at ? strtotime($data->created_at) : 0 }}">{{ $data->created_at ? date('d M Y', strtotime($data->created_at)) : '-' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <!-- row-->
</section>

@include('admin.user._points_dialog', ['action' => 'add'])
@if($canRevoke)
@include('admin.user._points_dialog', ['action' => 'revoke'])
@endif
@stop
@section('footer_scripts')
<script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/jquery.dataTables.js') }}"></script>
<script type="text/javascript" src="{{ asset('assets/vendors/datatables/js/dataTables.bootstrap.js') }}"></script>
<script>
$(function () {
  $('#rewardTable').DataTable({
    order: [[0, 'desc']],
    autoWidth: false,
    language: {
      searchPlaceholder: 'QR value, points or remark',
      emptyTable: {!! json_encode($type === 'All' ? 'No transactions yet.' : 'No '.$type.' transactions.') !!}
    }
  });
});
</script>
<script>
$(function () {
  var checkUrl = {!! json_encode(route('admin.user.points.check', $ID)) !!};
  var doneUrl  = {!! json_encode(route('user.rewards', [$ID, 'All'])) !!};
  var token    = {!! json_encode(csrf_token()) !!};
  var balance  = {{ (int) round($pointBalance['balance']) }};

  $('.points-dialog').each(function () {
    var dialog   = $(this);
    var action   = dialog.data('action');
    var revoking = action === 'revoke';
    var form     = dialog.find('form');
    var qr       = dialog.find('[name=qr]');
    var point    = dialog.find('[name=point]');
    var result   = dialog.find('.points-qr-result');
    var after    = dialog.find('.points-after');
    var error    = dialog.find('.points-error');
    var submit   = dialog.find('.points-submit');
    var label    = submit.text();
    var checked  = null;   // the QR value last found to be right
    var asked    = 0;      // so that only the latest answer counts
    var confirmed = false; // revoking takes a second click
    var saving   = false;

    function method() { return dialog.find('[name=method]:checked').val(); }

    function showError(text) { error.text(text || '').toggle(!!text); }

    function resetButton() { confirmed = false; submit.prop('disabled', saving).text(label); }

    function showAfter() {
      var value = $.trim(point.val());
      after.removeClass('text-danger text-muted').text('');
      if (!/^\d+$/.test(value) || +value < 1) return;
      var left = revoking ? balance - (+value) : balance + (+value);
      var text = 'Balance after this: ' + left + ' points';
      if (revoking && left < 0 && method() === 'qr') {
        text += '. These points are already spent, so the balance goes below zero.';
        after.addClass('text-danger');
      } else if (revoking && left < 0) {
        text = 'You can revoke at most ' + Math.max(balance, 0) + ' points.';
        after.addClass('text-danger');
      } else {
        after.addClass('text-muted');
      }
      after.text(text);
    }

    function forgetQr() {
      checked = null;
      asked++;
      result.removeClass('text-success text-danger').text('');
      if (method() === 'qr') point.val('');
      showAfter();
    }

    function chooseMethod() {
      var byQr = method() === 'qr';
      dialog.find('.points-qr').toggle(byQr);
      point.prop('readonly', byQr).val('')
        .attr('placeholder', byQr ? 'Filled from the QR value' : 'Enter the reward points');
      qr.val('');
      forgetQr();
      showError('');
      resetButton();
    }

    function failed(xhr) {
      if (xhr.status === 403) return 'You are not allowed to do this.';
      if (xhr.status === 419 || xhr.status === 401) return 'Your session has ended. Reload the page and sign in again.';
      return 'Something went wrong. Reload the page to see whether it was saved.';
    }

    function check() {
      var value = $.trim(qr.val());
      if (value === '' || (checked && checked.typed === value)) return;
      forgetQr();
      var number = asked;
      result.text('Checking…');
      $.ajax({ url: checkUrl, type: 'POST', dataType: 'json', data: { _token: token, action: action, qr: value } })
        .done(function (response) {
          if (number !== asked) return;
          if (response.status !== 'success') {
            result.addClass('text-danger').text(response.message || 'This QR value is incorrect.');
            return;
          }
          checked = { typed: value, points: response.points };
          balance = response.before;
          dialog.find('.points-balance strong').text(balance);
          point.val(response.points);
          result.addClass('text-success').text('QR value is correct: ' + response.points + ' points.');
          showAfter();
        })
        .fail(function (xhr) {
          if (number !== asked) return;
          result.addClass('text-danger').text(failed(xhr));
        });
    }

    dialog.on('show.bs.modal', function () {
      if (saving) return;
      form[0].reset();
      chooseMethod();
    });
    dialog.on('change', '[name=method]', chooseMethod);
    dialog.on('click', '.points-check', function () { checked = null; check(); });
    qr.on('input', function () { forgetQr(); showError(''); resetButton(); })
      .on('change', check)
      .on('keydown', function (event) {
        // Enter (or a barcode scanner) checks the value; it does not submit.
        if (event.which === 13) { event.preventDefault(); check(); }
      });
    point.on('input', function () { showAfter(); showError(''); resetButton(); });
    dialog.find('[name=remark]').on('input', function () { showError(''); });

    form.on('submit', function (event) {
      event.preventDefault();
      if (saving) return;
      var byQr   = method() === 'qr';
      var value  = $.trim(point.val());
      var remark = $.trim(dialog.find('[name=remark]').val());
      showError('');

      if (byQr && $.trim(qr.val()) === '') return showError('Enter the QR value.');
      if (byQr && (!checked || checked.typed !== $.trim(qr.val()))) {
        check();
        return showError('The reward points appear once the QR value is found to be correct.');
      }
      if (!/^\d+$/.test(value) || +value < 1) return showError('Enter the reward points as a whole number.');
      if (revoking && !byQr && +value > balance) return showError('You can revoke at most ' + Math.max(balance, 0) + ' points.');
      if (remark === '') return showError('Write a remark.');

      if (revoking && !confirmed) {
        confirmed = true;
        submit.text('Confirm: revoke ' + value + ' points');
        return;
      }

      saving = true;
      submit.prop('disabled', true).text('Saving…');
      $.ajax({
        url: dialog.data('url'), type: 'POST', dataType: 'json',
        data: { _token: token, method: method(), qr: byQr ? $.trim(qr.val()) : '', point: value, remark: remark }
      })
        .done(function (response) {
          if (response.status === 'success') {
            // The new page shows the message and the new balance.
            window.location.href = doneUrl;
            return;
          }
          saving = false;
          resetButton();
          if (byQr) checked = null;
          showError(response.message || 'This could not be saved.');
        })
        .fail(function (xhr) {
          saving = false;
          resetButton();
          showError(failed(xhr));
        });
    });
  });
});
</script>
@stop
