{{-- The buttons of one row in the Approved and Blocked customer lists. --}}
<div class="customer-actions">
    <a title="View" class="btn btn-info" href="{{ route('user.approve_customer_view', $id) }}" data-toggle="modal" data-target="#modal-email"><i class="fa fa-eye"></i></a>
    <a title="Edit" class="btn btn-primary" href="{{ route('admin.user.edit', $id) }}"><i class="fa fa-pencil"></i></a>
    <a title="Reward Points" class="btn btn-success" href="{{ route('user.rewards', [$id, 'All']) }}"><i class="fa fa-gift"></i> Reward Points</a>
    @if ($status == 'Active')
        @if ($profile_status == 'Approve')
            <a title="Move to Pending" class="btn btn-warning" href="{{ route('confirm.approve.pending', [$id]) }}" data-toggle="modal" data-target="#modal-regular"><i class="fa fa-undo"></i></a>
        @endif
        <a title="Block" class="btn btn-default customer-block" href="{{ route('confirm.approve.status', [$id]) }}" data-toggle="modal" data-target="#modal-regular"><i class="fa fa-ban"></i></a>
    @else
        <a title="Unblock" class="btn btn-success" href="{{ route('confirm.approve.status', [$id]) }}" data-toggle="modal" data-target="#modal-regular"><i class="fa fa-unlock"></i> Unblock</a>
    @endif
    <a title="Delete" class="btn btn-danger" href="{{ route('confirm-delete/admin_user', $id) }}" data-toggle="modal" data-target="#modal-regular"><i class="fa fa-trash"></i></a>
</div>
