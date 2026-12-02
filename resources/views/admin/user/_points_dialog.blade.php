{{-- The "Add Points" / "Revoke Points" dialog. Needs $action ('add' or 'revoke'); the script is in rewards.blade.php. --}}
@php $revoking = $action === 'revoke'; @endphp
<div class="modal fade points-dialog" id="{{ $action }}PointsDialog" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="{{ $action }}PointsTitle"
  data-action="{{ $action }}"
  data-url="{{ route('admin.user.points.'.$action, $ID) }}">
  <div class="modal-dialog">
    <div class="modal-content">
      <form novalidate>
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="{{ $action }}PointsTitle">{{ $revoking ? 'Revoke Points from' : 'Add Points to' }} {{ $user->full_name }}</h4>
        </div>
        <div class="modal-body">
          <p class="points-balance">Current balance: <strong>{{ round($pointBalance['balance']) }}</strong> points</p>

          <div class="form-group points-methods">
            <label class="radio-inline">
              <input type="radio" name="method" value="qr" checked> {{ $revoking ? 'Revoke' : 'Add' }} by QR value
            </label>
            <label class="radio-inline">
              <input type="radio" name="method" value="manual"> {{ $revoking ? 'Revoke' : 'Add' }} manually
            </label>
          </div>

          <div class="form-group points-qr">
            <label for="{{ $action }}Qr">QR Value *</label>
            <div class="input-group">
              <input type="text" class="form-control" name="qr" id="{{ $action }}Qr" maxlength="191" autocomplete="off" placeholder="Enter the QR value">
              <span class="input-group-btn">
                <button type="button" class="btn btn-info points-check">Check</button>
              </span>
            </div>
            <p class="help-block points-qr-result" role="status"></p>
          </div>

          <div class="form-group">
            <label for="{{ $action }}Point">Reward Points *</label>
            <input type="number" class="form-control" name="point" id="{{ $action }}Point" min="1" step="1" inputmode="numeric">
            <p class="help-block points-after" role="status"></p>
          </div>

          <div class="form-group">
            <label for="{{ $action }}Remark">Remark *</label>
            <textarea class="form-control" name="remark" id="{{ $action }}Remark" rows="3" maxlength="255"
              placeholder="e.g. Points {{ $revoking ? 'revoked' : 'added' }} by admin"></textarea>
            <p class="help-block">The customer sees this remark in the app's reward history.</p>
          </div>

          <div class="alert alert-danger points-error" role="alert" style="display:none;"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn {{ $revoking ? 'btn-danger' : 'btn-primary' }} points-submit">{{ $revoking ? 'Revoke Points' : 'Add Points' }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
