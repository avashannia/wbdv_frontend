<?php
/*
 * Finds the logged-in customer in $_SESSION no matter which key names your login code uses.
 * Used by index.php (account icon + greeting) and account.php.
 *
 * Returns ['key' => id/email/name, 'name' => display name, 'email' => email]  or  null when logged out.
 * Not sure what your login saves? Open whoami.php on localhost after logging in.
 */
if (!function_exists('cssp_session_user')) {
    function cssp_session_user(): ?array
    {
        $s = (isset($_SESSION) && is_array($_SESSION)) ? $_SESSION : [];

        // Look at the session itself, plus arrays stored under user-like keys ($_SESSION['user'], ['customer'] ...).
        $sources = [$s];
        foreach ($s as $k => $v) {
            if (is_array($v) && preg_match('/user|customer|account|member|client|profile|auth|login/i', (string) $k)) {
                $sources[] = $v;
            }
        }
        $get = static function (array $keys) use ($sources): string {
            foreach ($sources as $src) {
                foreach ($keys as $want) {
                    foreach ($src as $k => $v) {
                        if (strcasecmp((string) $k, $want) === 0 && (is_string($v) || is_int($v)) && trim((string) $v) !== '') {
                            return trim((string) $v);
                        }
                    }
                }
            }
            return '';
        };

        $id = $get(['user_id', 'userid', 'uid', 'customer_id', 'customerid', 'account_id', 'member_id', 'client_id', 'users_id', 'id']);
        $email = $get(['email', 'user_email', 'customer_email', 'e_mail', 'mail']);
        $name = $get([
            'first_name',
            'firstname',
            'fname',
            'given_name',
            'full_name',
            'fullname',
            'display_name',
            'customer_name',
            'name',
            'username',
            'user_name',
            'login'
        ]);

        $flag = false;
        foreach ($sources as $src) {
            foreach (['logged_in', 'loggedin', 'is_logged_in', 'isloggedin', 'authenticated', 'is_authenticated', 'auth', 'is_login'] as $f) {
                foreach ($src as $k => $v) {
                    if (strcasecmp((string) $k, $f) === 0 && !empty($v) && !is_array($v)) {
                        $flag = true;
                    }
                }
            }
        }

        if ($id === '' && $email === '' && $name === '' && !$flag) {
            return null;
        }
        if ($name === '' && $email !== '') {
            $name = ucfirst(preg_split('/[@.+_-]/', $email)[0] ?? '');
        }
        if ($name === '') {
            $name = 'there';
        }
        $key = $id !== '' ? $id : ($email !== '' ? $email : $name);
        return ['key' => $key, 'name' => $name, 'email' => $email];
    }
}

/* Adds ?v=<file modified time> so the browser always loads the newest CSS/JS after you edit a file. */
if (!function_exists('cssp_asset')) {
    function cssp_asset(string $path): string
    {
        $file = __DIR__ . '/' . $path;
        return $path . '?v=' . (is_file($file) ? (string) filemtime($file) : '1');
    }
}