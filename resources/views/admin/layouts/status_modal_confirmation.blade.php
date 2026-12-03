<div class="modal-header">
  <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
  <h4 class="modal-title" id="user_delete_confirm_title">{{$model}}</h4>
</div>
<div class="modal-body">
   
        @if($error)
        <div>{!! $error !!}</div>
    @else
       {{ $question ?? 'Are you sure want to ' . $type . ' this Record?' }}
    @endif
 
</div>
@if(!$error && !empty($askRemark))
<form method="GET" action="{{ $confirm_route }}">
  <div class="modal-body" style="padding-top:0">
    <label for="remark">Remark <span class="text-danger">*</span> (the customer sees this in the app)</label>
    <textarea class="form-control" id="remark" name="remark" rows="3" maxlength="255" placeholder="Reason" required oninput="this.setCustomValidity(this.value.trim() ? '' : 'Please enter a remark.')"></textarea>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-danger">Confirm</button>
  </div>
</form>
@else
<div class="modal-footer">
  <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
 
  @if(!$error)
    <a href="{{ $confirm_route }}" type="button" class="btn btn-danger">Confirm</a>
  @endif
   
 
</div>
@endif
