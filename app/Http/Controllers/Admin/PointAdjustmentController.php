<?php

namespace App\Http\Controllers\Admin;

use App\Services\PointAdjustmentService;
use App\User;
use Cartalyst\Sentinel\Native\Facades\Sentinel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The "Add Points" and "Revoke Points" dialogs on a customer's reward points page. */
class PointAdjustmentController extends CodespurController
{
    private $points;

    public function __construct(PointAdjustmentService $points)
    {
        $this->points = $points;
    }

    /** Is this QR value right, and how many points is it? */
    public function checkQr(Request $request, $userid)
    {
        $action = $request->input('action') === 'revoke' ? 'revoke' : 'add';
        $this->allow($action);
        $this->customer($userid);

        $qr = $request->input('qr');
        if (!is_string($qr)) {
            return $this->refuse('Enter the QR value.');
        }

        try {
            $plan = $action === 'revoke' ? $this->points->checkRevoke($userid, $qr) : $this->points->checkAdd($userid, $qr);
        } catch (\RuntimeException $e) {
            return $this->refuse($e->getMessage());
        }

        return response()->json(array(
            'status' => 'success',
            'qr'     => $plan['qr'],
            'points' => $plan['points'],
            'before' => $plan['before'],
            'after'  => $plan['after'],
        ));
    }

    public function add(Request $request, $userid)
    {
        return $this->save($request, $userid, 'add');
    }

    public function revoke(Request $request, $userid)
    {
        return $this->save($request, $userid, 'revoke');
    }

    private function save(Request $request, $userid, $action)
    {
        $this->allow($action);
        $this->customer($userid);

        $validator = Validator::make($request->all(), array(
            'method' => 'required|in:qr,manual',
            'qr'     => 'required_if:method,qr|nullable|string|max:191',
            'point'  => 'nullable|numeric',
            'remark' => 'required|string|max:255',
        ), array(
            'method.required' => 'Choose "By QR value" or "Manual".',
            'point.numeric'   => 'Enter the reward points as a whole number.',
            'qr.required_if'  => 'Enter the QR value.',
            'remark.required' => 'Write a remark.',
            'remark.max'      => 'The remark can be at most 255 characters.',
        ));
        if ($validator->fails()) {
            return $this->refuse($validator->errors()->first());
        }

        try {
            $entry = $this->points->$action(
                $userid,
                $request->input('method'),
                $request->input('qr'),
                $request->input('point'),
                trim($request->input('remark')),
                Sentinel::getUser()->id
            );
        } catch (\RuntimeException $e) {
            // A database problem is also a RuntimeException: do not show its text.
            if ($e instanceof \PDOException) {
                throw $e;
            }

            return $this->refuse($e->getMessage());
        }

        $message = $entry->point.($action === 'revoke' ? ' points revoked.' : ' points added.');
        $type    = 'success';
        if (!$this->points->notify($entry)) {
            $message .= ' Some messages to the customer could not be sent.';
            $type = 'warning';
        }
        session()->flash('message', $message);
        session()->flash('alert-type', $type);

        return response()->json(array('status' => 'success'));
    }

    /** Sub-admins reach the admin panel too, but only the main admin takes points away. */
    private function allow($action)
    {
        abort_if($action === 'revoke' && !Sentinel::inRole('admin'), 403, 'Only the main admin can revoke points.');
    }

    private function customer($userid)
    {
        abort_unless(User::where('id', $userid)->exists(), 404);
    }

    private function refuse($message)
    {
        return response()->json(array('status' => 'error', 'message' => $message));
    }
}
