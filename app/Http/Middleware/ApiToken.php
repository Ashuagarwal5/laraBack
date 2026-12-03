<?php

namespace App\Http\Middleware;

use App\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Identifies the app user from their token, and makes the request act for that
 * user: whatever user_id the client sent is replaced by the token owner's.
 *
 * Every route in the group is protected unless it is listed as public, so a
 * new route is protected without anyone having to remember to.
 */
class ApiToken
{
    /** Needed before sign-in, or retired routes that only return a message. */
    const PUBLIC_ROUTES = [
        'v1.settings',
        'v1.state',
        'v1.district',
        'v1.login',
        'v1.user_verification',
        'v1.redeem.points',
        'v1.redeemRequest',
    ];

    /** Routes that pick the account by mobile number instead of user_id. */
    const MOBILE_ROUTES = [
        'v1.editProfile',
        'v1.skipeditProfile',
    ];

    const MAX_LOG_BYTES = 5242880;

    public function handle($request, Closure $next)
    {
        $route = $request->route() ? $request->route()->getName() : null;

        if (in_array($route, self::PUBLIC_ROUTES, true)) {
            return $next($request);
        }

        // The app sends a "token" header; a Bearer token works too.
        $plain = $request->bearerToken() ?: $request->header('token');
        $token = $plain ? PersonalAccessToken::findToken($plain) : null;
        $user  = $token ? $token->tokenable : null;   // null if the account was deleted

        // A blocked or deleted customer is refused in every mode, with a code
        // the app turns into a popup before signing out.
        if ($token && ($closed = $this->closedAccount($token, $user))) {
            $this->record($request, $route, strtolower($closed['code']));

            return response()->json($closed, 401);
        }

        if ($user && $user->status !== 'Inactive' && User::isCustomerAccount($user->id)) {
            $identity = ['user_id' => $user->id];
            if (in_array($route, self::MOBILE_ROUTES, true)) {
                $identity['mobileno'] = $user->mobileno;
            }
            $request->merge($identity);
            $request->attributes->set('api_token', $token);
            $token->forceFill(['last_used_at' => now()])->save();

            return $next($request);
        }

        $reason = !$plain ? 'no-token' : ($user ? 'account-not-allowed' : 'invalid-token');
        $this->record($request, $route, $reason);

        if (config('api_auth.mode') === 'log') {
            return $next($request);
        }

        return response()->json([
            'replyStatus'  => false,
            'replyMessage' => 'Please sign in again.',
        ], 401);
    }

    /** The reply for a blocked or deleted customer, or null if the account is open. */
    protected function closedAccount($token, $user)
    {
        $account = $user ?: User::withTrashed()->find($token->tokenable_id);

        if (!$account || $account->trashed()) {
            $code    = 'ACCOUNT_DELETED';
            $message = 'Your account has been deleted by the admin. If you need help, please contact your dealer.';
        } elseif ($account->status === 'Inactive') {
            $code    = 'ACCOUNT_BLOCKED';
            $message = 'Your account has been blocked by the admin. If you need help, please contact your dealer.';
        } else {
            return null;
        }

        $dealer = $account && $account->dealer_id
            ? DB::table('dealers')->where('user_id', $account->dealer_id)->first()
            : null;

        return [
            'replyStatus'  => false,
            'replyMessage' => $message,
            'code'         => $code,
            'remark'       => $account
                ? ($code === 'ACCOUNT_DELETED' ? $account->delete_remark : $account->block_remark)
                : null,
            'dealer'       => $dealer
                ? ['name' => $dealer->dealer_name, 'mobile' => $dealer->mobile_no]
                : null,
        ];
    }

    /**
     * One line per request that had no valid token: enough to see which app
     * versions still lack one. No token, user or phone number is written.
     */
    protected function record($request, $route, $reason)
    {
        $info = json_decode((string) $request->header('VersionInfo'), true);
        $clean = function ($value) {
            $value = is_scalar($value) ? preg_replace('/[^A-Za-z0-9._-]/', '', (string) $value) : '';
            return $value === '' ? '-' : substr($value, 0, 20);
        };

        $line = sprintf(
            "[%s] %s mode=%s route=%s platform=%s version=%s build=%s\n",
            date('Y-m-d H:i:s'),
            $reason,
            $clean(config('api_auth.mode')),
            $clean($route),
            $clean($request->header('Platform')),
            $clean(is_array($info) && isset($info['appVersion']) ? $info['appVersion'] : null),
            $clean(is_array($info) && isset($info['buildVersion']) ? $info['buildVersion'] : null)
        );

        // Writing the log must never break the request.
        $path = config('api_auth.log_path');
        if (is_file($path) && filesize($path) > self::MAX_LOG_BYTES) {
            @rename($path, $path.'.old');
        }
        @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }
}
