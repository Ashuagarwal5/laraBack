<?php

namespace App\Http\Controllers\Admin;

use App\CustomerPoints;
use App\RewardClaim;
use App\RewardProduct;
use App\SendMessage;
use App\User;
use App\WebsiteSetting;
use Datatables;
use DB;
use Illuminate\Http\Request;
use Redirect;
use Validator;
use View;

class RewardClaimController extends CodespurController
{
    protected $manager = 'Product Claim';
    protected $PARENT_ID = 124;

    /*
    |--------------------------------------------------------------------------
    | Listing screens - one per stage of the fulfilment chain
    |
    | Pending -> Approved -> Dispatched (to dealer) -> Delivered (to carpenter)
    | A dispatched claim stays on the Approved list until it is delivered, and a
    | claim can be rejected at any stage before that.
    */

    public function index()
    {
        return $this->listScreen('Pending', 'Pending Claims');
    }

    public function approvedList()
    {
        return $this->listScreen('Approved', 'Approved Claims');
    }

    public function deliveredList()
    {
        return $this->listScreen('Delivered', 'Delivered Claims');
    }

    public function rejectedList()
    {
        return $this->listScreen('Rejected', 'Rejected Claims');
    }

    protected function listScreen($status, $manager_name)
    {
        $PARENT_ID  = $this->PARENT_ID;
        $route_data = route('admin.reward-claims.data', ['status' => $status]);

        return view('admin.reward-claims.list', compact('PARENT_ID', 'manager_name', 'route_data', 'status'));
    }

    public function data(Request $request, $status = 'Pending')
    {
        $prefix = DB::getTablePrefix();

        # Scoped to the list's own stages, so the figure actually
        # differs page to page - an unscoped lifetime total looked identical
        # (and so broken) everywhere the same carpenter had several claims.
        $validStatuses = array('Pending', 'Approved', 'Dispatched', 'Delivered', 'Rejected');
        $status = in_array($status, $validStatuses) ? $status : 'Pending';
        # The Approved list keeps a claim until it is delivered.
        $stages = $status === 'Approved' ? array('Approved', 'Dispatched') : array($status);
        $stagesForTotals = "'".implode("','", $stages)."'";

        $claimedUnits = "(SELECT COALESCE(SUM(c2.quantity), 0) FROM {$prefix}reward_claims c2
            WHERE c2.user_id = {$prefix}reward_claims.user_id
              AND c2.status IN ({$stagesForTotals})
              AND c2.deleted_at IS NULL) as user_claimed_units";

        $claimedOrders = "(SELECT COUNT(*) FROM {$prefix}reward_claims c3
            WHERE c3.user_id = {$prefix}reward_claims.user_id
              AND c3.status IN ({$stagesForTotals})
              AND c3.deleted_at IS NULL) as user_claimed_orders";

        # How many products came in on the same submission, so the admin can tell a
        # single-product claim from one line of a multi-product basket at a glance.
        $groupSize = "(SELECT COUNT(*) FROM {$prefix}reward_claims c4
            WHERE c4.claim_group_id IS NOT NULL
              AND c4.claim_group_id = {$prefix}reward_claims.claim_group_id
              AND c4.deleted_at IS NULL) as group_size";

        $data = RewardClaim::join('users', 'users.id', 'reward_claims.user_id')
            ->select(
                'reward_claims.*',
                'users.full_name as user_name',
                'users.mobileno as user_mobile',
                DB::raw($claimedUnits, false),
                DB::raw($claimedOrders, false),
                DB::raw($groupSize, false),
                DB::raw("DATE_FORMAT(tbl_reward_claims.created_at, '%d %M %Y') as add_date")
            )
            ->whereIn('reward_claims.status', $stages);

        # Which buttons a row gets depends on the stage that claim is at.
        $actions = function ($claim) {
            $button = function ($route, $style, $icon, $title) use ($claim) {
                return '<a class="btn btn-'.$style.' btn-xs" data-toggle="modal" data-target="#modal-regular" title="'.$title.'" href="'
                    .e(route($route, ['id' => $claim->id])).'"><i class="fa fa-'.$icon.'"></i></a>';
            };

            $buttons = [$button('admin.reward-claims.view', 'info', 'eye', 'View Claim')];
            if ($claim->status == 'Pending') {
                $buttons[] = $button('admin.reward-claims.approve.modal', 'success', 'check', 'Approve Claim');
            }
            if ($claim->status == 'Approved') {
                $buttons[] = $button('admin.reward-claims.dispatch.modal', 'primary', 'truck', 'Send To Dealer');
            }
            if (in_array($claim->status, RewardClaim::REJECTABLE)) {
                $buttons[] = $button('admin.reward-claims.reject.modal', 'danger', 'ban', 'Reject Claim');
            }

            return implode(' ', $buttons);
        };
        # No manual "Mark Delivered" action - delivery is only confirmed by the
        # dealer verifying the carpenter's pickup code over WhatsApp (see
        # WhatsappBotService), so the admin panel can't fake a handover.
        return Datatables::of($data)
            ->addIndexColumn()
            ->editColumn('quantity', function ($claim) {
                return max(1, (int) $claim->quantity);
            })
            ->editColumn('product_name', function ($claim) {
                if ((int) $claim->group_size > 1) {
                    return e($claim->product_name)
                        .'<br><small class="text-muted">1 of '.(int) $claim->group_size.' products in '.e($claim->claim_group_id).'</small>';
                }

                return e($claim->product_name);
            })
            ->addColumn('user_claimed', function ($claim) {
                return (int) $claim->user_claimed_units.' item(s) / '.(int) $claim->user_claimed_orders.' claim(s)';
            })
            ->addColumn('actions', $actions)
            ->editColumn('status', function ($claim) {
                $colours = ['Pending' => 'warning', 'Approved' => 'success', 'Dispatched' => 'primary', 'Delivered' => 'info', 'Rejected' => 'danger'];

                return '<span class="label label-'.($colours[$claim->status] ?? 'default').'">'.e($claim->status).'</span>';
            })
            ->rawColumns(['actions', 'product_name', 'status'])
            ->make(true);
    }

    /*
    |--------------------------------------------------------------------------
    | Claim detail
    |--------------------------------------------------------------------------
    */

    public function view($id)
    {
        $claim = RewardClaim::join('users', 'users.id', 'reward_claims.user_id')
            ->select('reward_claims.*', 'users.full_name as user_name', 'users.mobileno as user_mobile')
            ->where('reward_claims.id', $id)->first();

        if (empty($claim)) {
            return '<div class="modal-body">Data Not Found</div>';
        }

        $product = RewardProduct::withTrashed()->find($claim->reward_product_id);

        #====Everything this carpenter has pulled out of the catalog so far====#
        $summary = RewardClaim::where('user_id', $claim->user_id)
            ->where('status', '!=', 'Rejected')
            ->select(
                DB::raw('COUNT(*) as total_claims'),
                DB::raw('COALESCE(SUM(quantity), 0) as total_units'),
                DB::raw('COALESCE(SUM(points_spent), 0) as total_points')
            )->first();

        #====Other products submitted in the same basket=======================#
        $groupItems = collect();
        if (!empty($claim->claim_group_id)) {
            $groupItems = RewardClaim::where('claim_group_id', $claim->claim_group_id)
                ->orderBy('id', 'asc')->get();

            if ($groupItems->count() < 2) {
                $groupItems = collect();
            }
        }

        return View('admin.reward-claims.view', compact('claim', 'product', 'summary', 'groupItems'));
    }

    /*
    |--------------------------------------------------------------------------
    | Pending -> Approved
    |--------------------------------------------------------------------------
    */

    public function approveModal($id)
    {
        $detail = RewardClaim::find($id);
        $model  = 'Approve Product Claim';
        $error  = empty($detail) ? 'Data Not Found' : null;
        $type   = !empty($detail)
            ? 'approve this claim for '.$detail->product_name.'. It will then be sent to '.$detail->dealer_name
            : 'approve this claim';
        $confirm_route = route('admin.reward-claims.approve', ['id' => $id]);

        return View('admin/layouts/status_modal_confirmation', compact('error', 'type', 'confirm_route', 'model'));
    }

    public function approve($id)
    {
        $claim = RewardClaim::find($id);
        if (empty($claim) || $claim->status != 'Pending') {
            return redirect()->route('admin.reward-claims')
                ->with('error', 'This is not a valid action.');
        }

        $claim->status = 'Approved';
        $claim->save();

        SendMessage::getSendMessage('Redemption Approval', $claim->user_id, $claim->points_spent, 'user', ['claim' => $claim]);

        return redirect()->route('admin.reward-claims.approved.list')
            ->with('success', 'Claim approved successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Approved -> Dispatched to the dealer
    |--------------------------------------------------------------------------
    */

    public function dispatchModal($id)
    {
        $claim = RewardClaim::find($id);
        $error = empty($claim) ? 'Data Not Found' : ($claim->status != 'Approved' ? 'Only an approved claim can be sent to the dealer.' : null);
        $confirm_route = route('admin.reward-claims.dispatch', ['id' => $id]);

        return View('admin.reward-claims.dispatch_modal', compact('error', 'claim', 'confirm_route'));
    }

    public function dispatchToDealer(Request $request, $id)
    {
        $claim = RewardClaim::find($id);
        if (empty($claim) || $claim->status != 'Approved') {
            return response()->json([
                'status'     => 'error',
                'error_msg'  => 'This is not a valid action.',
                'slideToTop' => true,
            ]);
        }

        $rules = [
            'courier_name'    => 'nullable|max:255',
            'tracking_number' => 'nullable|max:255',
            'admin_remark'    => 'nullable|max:1000',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'errorArray' => $validator->errors(),
                'error_msg'  => 'Oops ! Please fill required fields.',
                'slideToTop' => true,
            ]);
        }

        $changes = [
            'status'            => 'Dispatched',
            'courier_name'      => $request->courier_name,
            'tracking_number'   => $request->tracking_number,
            'dispatched_at'     => date('Y-m-d H:i:s'),
            # The pickup code is only meaningful once the product is actually at
            # the dealer, so it is generated here rather than on approval.
            'redemption_code'   => RewardClaim::generateRedemptionCode(),
            'code_generated_at' => date('Y-m-d H:i:s'),
        ];
        if ($request->filled('admin_remark')) {
            $changes['admin_remark'] = $request->admin_remark;
        }
        # Only if it is still approved: it may have been rejected meanwhile.
        if (!RewardClaim::where('id', $claim->id)->where('status', 'Approved')->update($changes)) {
            return response()->json([
                'status'     => 'error',
                'error_msg'  => 'This claim has changed. Reload the page.',
                'slideToTop' => true,
            ]);
        }
        $claim->forceFill($changes)->syncOriginal();
        #====Tell the carpenter the product is waiting at the dealer=========#
        SendMessage::getSendMessage('Redemption Processing', $claim->user_id, $claim->points_spent, 'user', ['claim' => $claim]);

        return response()->json([
            'status'      => 'success',
            'msgType'     => 'success',
            'success'     => true,
            'slideToTop'  => true,
            'success_msg' => 'Claim marked as sent to '.$claim->dealer_name.'.',
            'url'         => route('admin.reward-claims.approved.list'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Dispatched -> Delivered - no admin action here. Only the dealer's
    | WhatsApp bot can make this transition, by verifying the carpenter's
    | pickup code (see WhatsappBotService::handleCode() -> RewardClaim::markDelivered()).
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Reject - refunds the points back to the carpenter
    |--------------------------------------------------------------------------
    */

    public function rejectModal($id)
    {
        $claim = RewardClaim::find($id);
        $error = empty($claim) ? 'Data Not Found' : (!in_array($claim->status, RewardClaim::REJECTABLE) ? 'This claim can no longer be rejected.' : null);
        $confirm_route = route('admin.reward-claims.reject', ['id' => $id]);

        $allowPointRefund = WebsiteSetting::where('id', 1)->first()->refund_points_redeem_cancelled;

        return View('admin.reward-claims.reject_modal', compact('error', 'claim', 'confirm_route', 'allowPointRefund'));
    }

    public function reject(Request $request, $id)
    {
        $claim = RewardClaim::find($id);
        if (empty($claim) || !in_array($claim->status, RewardClaim::REJECTABLE)) {
            return response()->json([
                'status'     => 'error',
                'error_msg'  => 'This is not a valid action.',
                'slideToTop' => true,
            ]);
        }
        $validator = Validator::make($request->all(), ['admin_remark' => 'required|max:1000']);
        if ($validator->fails()) {
            return response()->json([
                'errorArray' => $validator->errors(),
                'error_msg'  => 'Oops ! Please add a reason for rejection.',
                'slideToTop' => true,
            ]);
        }

        # One query changes the stage, so a second click, or the dealer confirming
        # delivery at the same moment, cannot return the points a second time.
        $changes = ['status' => 'Rejected', 'admin_remark' => $request->admin_remark];
        if (!RewardClaim::where('id', $claim->id)->whereIn('status', RewardClaim::REJECTABLE)->update($changes)) {
            return response()->json([
                'status'     => 'error',
                'error_msg'  => 'This claim has changed. Reload the page.',
                'slideToTop' => true,
            ]);
        }
        $claim->forceFill($changes)->syncOriginal();

        #====Put the stock back when the product tracks it=============#
        if ($claim->reward_product_id) {
            $product = RewardProduct::find($claim->reward_product_id);
            if ($product && $product->stock !== null) {
                RewardProduct::where('id', $product->id)->increment('stock', max(1, (int) $claim->quantity));
            }
        }

        #====Refund the points, same rule the cash flow used===========#
        $allowPointRefund = WebsiteSetting::where('id', 1)->first()->refund_points_redeem_cancelled;

        if (isset($allowPointRefund) && $allowPointRefund == 'Yes') {
            #====Mark the original deduction as cancelled on the ledger====#
            if ($claim->customer_points_id) {
                CustomerPoints::where('id', $claim->customer_points_id)
                    ->update(array('reward_status' => 'cancelled'));
            }

            $pointBalance  = CustomerPoints::getUserBalance($claim->user_id);
            $currentPoints = $pointBalance['balance'] + $claim->points_spent;

            DB::table('customer_points')->insert(
                array(
                    'point'            => $claim->points_spent,
                    'qr_value'         => null,
                    'product_id'       => null,
                    'user_id'          => $claim->user_id,
                    'transaction_type' => 'Earn',
                    'current_points'   => $currentPoints,
                    'added_from'       => 'admin',
                    'description'      => 'Product Claim Rejected - '.$claim->product_name,
                    'redeem_req_id'    => $claim->customer_points_id,
                )
            );
        }

        SendMessage::getSendMessage('Redemption Cancelled', $claim->user_id, $claim->points_spent, 'user', ['claim' => $claim]);

        return response()->json([
            'status'      => 'success',
            'msgType'     => 'success',
            'success'     => true,
            'slideToTop'  => true,
            'success_msg' => 'Claim rejected successfully.',
            'url'         => route('admin.reward-claims.rejected.list'),
        ]);
    }
}
