<?php namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Limits for the app's SMS login code: how long it lives, how many wrong tries
 * it survives and how often a new one may be sent to a number.
 *
 * The state lives in the cache, so flushing the cache cancels the codes that
 * are waiting (the user asks for a new one) and resets the send limits.
 */
class OtpGuard
{
    const LIFETIME_SECONDS = 600;
    const MAX_WRONG_TRIES  = 5;

    // window in seconds => codes that may be sent to one number within it
    const SEND_LIMITS = array(30 => 1, 3600 => 5, 86400 => 15);

    /** Seconds to wait before another code may be sent; 0 if allowed now. */
    public static function secondsUntilSend($mobileno)
    {
        $wait = 0;
        foreach (self::SEND_LIMITS as $window => $max) {
            $key = self::sendKey($mobileno, $window);
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }
        return $wait;
    }

    public static function waitText($seconds)
    {
        if ($seconds < 90) {
            return $seconds.' seconds';
        }
        if ($seconds < 5400) {
            return ceil($seconds / 60).' minutes';
        }
        return ceil($seconds / 3600).' hours';
    }

    /**
     * Remember a code that was just created. $deviceToken is held here and
     * saved on the account only once the code has been verified.
     */
    public static function issued($mobileno, $userId, $code, $deviceToken = null)
    {
        foreach (self::SEND_LIMITS as $window => $max) {
            RateLimiter::hit(self::sendKey($mobileno, $window), $window);
        }

        // A resend carries no push token: keep the one from the first request.
        $previous = Cache::get(self::codeKey($mobileno));
        if (empty($deviceToken) && $previous && $previous['user_id'] == $userId) {
            $deviceToken = $previous['device_token'];
        }

        $expiresAt = time() + self::LIFETIME_SECONDS;
        Cache::put(self::codeKey($mobileno), array(
            'user_id'      => $userId,
            'code'         => (string) $code,
            'device_token' => $deviceToken,
            'wrong_tries'  => 0,
            'expires_at'   => $expiresAt,
        ), self::LIFETIME_SECONDS);
    }

    /**
     * Check a typed code. A correct code works once.
     *
     * @return array status is 'ok', 'wrong', 'locked' or 'expired'; user_id and
     *               device_token are set for 'ok', user_id also for 'locked'.
     */
    public static function verify($mobileno, $code)
    {
        try {
            // One check at a time per number, so parallel guesses are all counted.
            return Cache::lock('otp-lock:'.$mobileno, 10)->block(5, function () use ($mobileno, $code) {
                $key   = self::codeKey($mobileno);
                $entry = Cache::get($key);

                if (!$entry || $entry['expires_at'] <= time()) {
                    return array('status' => 'expired');
                }

                if (hash_equals($entry['code'], (string) $code)) {
                    Cache::forget($key);
                    return array('status' => 'ok', 'user_id' => $entry['user_id'], 'device_token' => $entry['device_token']);
                }

                $entry['wrong_tries']++;
                if ($entry['wrong_tries'] >= self::MAX_WRONG_TRIES) {
                    Cache::forget($key);
                    return array('status' => 'locked', 'user_id' => $entry['user_id']);
                }

                Cache::put($key, $entry, $entry['expires_at'] - time());
                return array('status' => 'wrong');
            });
        } catch (LockTimeoutException $e) {
            return array('status' => 'wrong');
        }
    }

    protected static function codeKey($mobileno)
    {
        return 'otp:'.$mobileno;
    }

    protected static function sendKey($mobileno, $window)
    {
        return 'otp-send:'.$window.':'.$mobileno;
    }
}
