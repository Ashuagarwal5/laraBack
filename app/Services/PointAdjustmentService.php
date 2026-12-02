<?php

namespace App\Services;

use App\CustomerPoints;
use App\Products;
use App\SendMessage;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The admin's "Add Points" and "Revoke Points" on a customer's reward points
 * page. Either one works from a QR value, which fixes the number of points, or
 * from a number the admin types.
 *
 * Nothing is deleted. A revoke is its own entry. Revoking by QR value also frees
 * the code, so it can be given to the right customer; the app does not let the
 * customer it was taken from scan it again.
 *
 * Methods throw \RuntimeException with a message for the admin.
 */
class PointAdjustmentService
{
    const MAX_POINTS = 999999;

    /** What adding by this QR value would give. */
    public function checkAdd($userId, $qr)
    {
        $qr      = $this->cleanQr($qr);
        $product = Products::where('qr_value', $qr)->first();

        if (!$product) {
            throw new \RuntimeException('This QR value is incorrect. No QR code has this value.');
        }
        // As it is saved on the QR code, whatever capitals were typed.
        $qr     = $product->qr_value;
        $holder = $this->holderRow($qr);

        if ($holder && (int) $holder->user_id === (int) $userId) {
            throw new \RuntimeException('This customer already has the points of this QR code.');
        }
        if ($holder) {
            throw new \RuntimeException('This QR code is already used. Its points are with '.$this->describe($holder->user_id).'. Revoke them there first.');
        }
        // A deleted entry can still carry the code, which keeps it used.
        if ($product->used_status === 'Yes' || DB::table('customer_points')->where('qrcode_no', $qr)->exists()) {
            throw new \RuntimeException('This QR code is already used.');
        }
        if ((int) $product->reward_points <= 0) {
            throw new \RuntimeException('This QR code has no reward points.');
        }

        return $this->plan($userId, $qr, (int) $product->reward_points) + array('product_id' => (int) $product->id);
    }

    /** What revoking by this QR value would take back. */
    public function checkRevoke($userId, $qr)
    {
        $qr      = $this->cleanQr($qr);
        $product = Products::where('qr_value', $qr)->first();
        $holder  = $this->holderRow($qr);

        if ($holder && (int) $holder->user_id !== (int) $userId) {
            throw new \RuntimeException('This QR code was not added to this customer. Its points are with '.$this->describe($holder->user_id).'.');
        }
        if (!$holder) {
            $revoked = CustomerPoints::where('user_id', $userId)->where('transaction_type', 'Revoke')
                ->where('qr_value', $qr)->orderBy('id', 'desc')->first();
            if ($revoked) {
                throw new \RuntimeException('These points were already revoked from this customer on '.date('d-m-Y', strtotime($revoked->created_at)).'.');
            }
            if (!$product) {
                throw new \RuntimeException('This QR value is incorrect. No QR code has this value.');
            }
            throw new \RuntimeException('This customer has no points from this QR code. It has not been used.');
        }
        if ((int) $holder->point <= 0) {
            throw new \RuntimeException('This QR code gave no points.');
        }

        // What the customer actually received, which may differ from the code's value today.
        return $this->plan($userId, $holder->qr_value ?: $holder->qrcode_no, -(int) $holder->point)
            + array('holder' => $holder);
    }

    /**
     * Adds points. $method is "qr" or "manual"; $points is used for "manual" and,
     * for "qr", is what the admin saw (so a change in between is noticed).
     * Returns the saved entry.
     */
    public function add($userId, $method, $qr, $points, $remark, $adminId)
    {
        return $this->locked(function () use ($userId, $method, $qr, $points, $remark, $adminId) {
            $row = array('transaction_type' => 'Earn', 'description' => $remark, 'admin_id' => $adminId);

            if ($method === 'qr') {
                $plan = $this->checkAdd($userId, $qr);
                $this->unchanged($plan['points'], $points);
                $row += array(
                    'qr_value'   => $plan['qr'],
                    'qrcode_no'  => $plan['qr'],
                    'product_id' => $plan['product_id'],
                    // Counts for the dealer, like a scan in the app.
                    'dealer_id'  => (int) User::where('id', $userId)->value('dealer_id'),
                );
            } else {
                $plan = $this->plan($userId, null, $this->wholeNumber($points));
            }

            try {
                $id = $this->insert($userId, $plan['points'], $plan['after'], $row);
            } catch (\Illuminate\Database\QueryException $e) {
                // The app may have scanned the code a moment ago: it is unique.
                if ($method === 'qr' && DB::table('customer_points')->where('qrcode_no', $plan['qr'])->exists()) {
                    throw new \RuntimeException('This QR code is already used.');
                }
                throw $e;
            }

            if ($method === 'qr') {
                Products::where('id', $plan['product_id'])->update(array('used_status' => 'Yes'));
            }

            // Adding points can reach a bonus level, as a scan does.
            try {
                CustomerPoints::checkAwardBonusPoints($userId, $plan['after']);
            } catch (\Throwable $e) {
                Log::error('Bonus check after adding points entry '.$id.' failed: '.$e->getMessage());
            }

            return CustomerPoints::find($id);
        });
    }

    /**
     * Revokes points. By QR value the balance may go below zero, when the points
     * are already spent. A typed number cannot be more than the balance.
     * Returns the saved entry.
     */
    public function revoke($userId, $method, $qr, $points, $remark, $adminId)
    {
        return $this->locked(function () use ($userId, $method, $qr, $points, $remark, $adminId) {
            $row = array('transaction_type' => 'Revoke', 'description' => $remark, 'admin_id' => $adminId);

            if ($method !== 'qr') {
                $points  = $this->wholeNumber($points);
                $balance = $this->balance($userId);
                if ($points > $balance) {
                    throw new \RuntimeException($balance > 0
                        ? 'You can revoke at most '.$balance.' points. That is this customer\'s balance.'
                        : 'This customer has no points to revoke.');
                }
                $id = $this->insert($userId, $points, $balance - $points, $row);

                return CustomerPoints::find($id);
            }

            $plan   = $this->checkRevoke($userId, $qr);
            $holder = $plan['holder'];
            $this->unchanged($plan['points'], $points);

            // Free the code. The points table has no transactions, so undo by hand.
            $carried = $holder->qrcode_no;
            DB::table('customer_points')->where('id', $holder->id)->update(array('qrcode_no' => null));
            try {
                $id = $this->insert($userId, $plan['points'], $plan['after'], $row + array(
                    'qr_value'         => $plan['qr'],
                    'product_id'       => $holder->product_id,
                    'dealer_id'        => (int) $holder->dealer_id,
                    'source_points_id' => $holder->id,
                ));
            } catch (\Throwable $e) {
                DB::table('customer_points')->where('id', $holder->id)->update(array('qrcode_no' => $carried));
                throw $e;
            }

            if (!DB::table('customer_points')->where('qrcode_no', $plan['qr'])->exists()) {
                Products::where('qr_value', $plan['qr'])->update(array('used_status' => 'No'));
            }

            return CustomerPoints::find($id);
        });
    }

    /**
     * Tells the customer about a saved entry. Returns false if a message could not
     * be sent; the points stay as saved.
     */
    public function notify($entry)
    {
        $revoke = $entry->transaction_type === 'Revoke';
        $event  = $revoke ? 'Points Revoked' : 'Add Points';

        try {
            $user = User::where('id', $entry->user_id)->first();
            if (!$user) {
                return true;
            }
            $result = SendMessage::getSendMessage($event, $user->id, (int) $entry->point, 'user', array('qr_value' => (string) $entry->qr_value));

            $sent     = ($result['status'] ?? '') !== 'error';
            $notified = false;
            foreach ($result['recipients'] ?? array() as $channels) {
                foreach ($channels as $mode => $channel) {
                    $failed = ($channel['status'] ?? '') === 'error';
                    $sent   = $sent && !$failed;
                    $notified = $notified || ($mode === 'AppNotification' && !$failed);
                }
            }

            // The app's notification list always hears about it, message or not.
            if (!$notified) {
                $this->plainNotification($user, $entry, $revoke);
            }

            return $sent;
        } catch (\Throwable $e) {
            Log::error('Message "'.$event.'" for points entry '.$entry->id.' failed: '.$e->getMessage());

            return false;
        }
    }

    private function plainNotification($user, $entry, $revoke)
    {
        $role = DB::table('role_users')->join('roles', 'roles.id', '=', 'role_users.role_id')
            ->where('role_users.user_id', $user->id)->value('roles.slug');
        $what = $revoke ? ' reward points were removed from your wallet.' : ' reward points were added to your wallet.';

        DB::table('notifications')->insert(array(
            'user_id'       => $user->id,
            'title'         => $revoke ? 'Points Revoked' : 'Reward Details',
            'description'   => 'Dear '.($user->full_name ?: 'User').",\n".$entry->point.$what,
            'type'          => in_array($role, array('dealer', 'user', 'sales', 'interior')) ? $role : 'user',
            'target_screen' => 'reward-history',
            'image'         => ($revoke ? 'Redeem' : 'Earn').'.png',
            'status'        => 'Pending',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ));
    }

    /** The entry that gave this QR code's points to a customer, unless revoked since. */
    private function holderRow($qr)
    {
        $earned = CustomerPoints::where('transaction_type', 'Earn')
            ->where(function ($code) use ($qr) {
                // Scans fill qrcode_no; some older admin entries only have qr_value.
                $code->where('qrcode_no', $qr)->orWhere(function ($older) use ($qr) {
                    $older->whereNull('qrcode_no')->where('qr_value', $qr);
                });
            })
            ->orderBy('id', 'desc')->get();

        if ($earned->isEmpty()) {
            return null;
        }

        $revoked = CustomerPoints::where('transaction_type', 'Revoke')
            ->whereIn('source_points_id', $earned->pluck('id'))->pluck('source_points_id')->all();

        return $earned->first(function ($row) use ($revoked) {
            return !in_array($row->id, $revoked);
        });
    }

    /** The balance now and after. $change is positive when adding, negative when revoking. */
    private function plan($userId, $qr, $change)
    {
        $before = $this->balance($userId);

        return array('qr' => $qr, 'points' => abs($change), 'before' => $before, 'after' => $before + $change);
    }

    private function insert($userId, $points, $balanceAfter, array $row)
    {
        return DB::table('customer_points')->insertGetId($row + array(
            'user_id'        => $userId,
            'point'          => $points,
            'current_points' => $balanceAfter,
            'order_id'       => 0,
            'dealer_id'      => 0,
            // "pending" would put a deduction in the redemption work queue.
            'reward_status'  => 'approved',
            'added_from'     => 'admin',
            'ip'             => (string) request()->ip(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ));
    }

    /** One change at a time, so a double click or a second admin cannot do it twice. */
    private function locked(\Closure $work)
    {
        $name = DB::getDatabaseName().'.point_adjustment';
        if ((int) DB::selectOne('SELECT GET_LOCK(?, 10) AS held', array($name))->held !== 1) {
            throw new \RuntimeException('Another points change is being saved. Please try again.');
        }
        try {
            return $work();
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS released', array($name));
        }
    }

    private function cleanQr($qr)
    {
        $qr = trim((string) $qr);
        if ($qr === '') {
            throw new \RuntimeException('Enter the QR value.');
        }

        return $qr;
    }

    private function wholeNumber($points)
    {
        $points = trim((string) $points);
        if (!ctype_digit($points) || (int) $points < 1 || (int) $points > self::MAX_POINTS) {
            throw new \RuntimeException('Enter the reward points as a whole number from 1 to '.self::MAX_POINTS.'.');
        }

        return (int) $points;
    }

    private function unchanged($now, $seen)
    {
        if ((int) $seen !== (int) $now) {
            throw new \RuntimeException('This QR code changed after it was checked. Check it again.');
        }
    }

    public function balance($userId)
    {
        return (int) CustomerPoints::getUserBalance($userId)['balance'];
    }

    private function describe($userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user) {
            return 'a deleted customer (ID '.$userId.')';
        }

        return ($user->full_name ?: 'customer ID '.$userId).($user->mobileno ? ' ('.$user->mobileno.')' : '');
    }
}
