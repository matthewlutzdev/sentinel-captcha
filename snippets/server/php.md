# PHP: the check on your server

**sentinel.php, a new file next to the script that handles your form.** Paste all of it, including the first line.

```php
<?php
function check_sentinel($token) {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json',
        'content' => json_encode([
            'secret' => getenv('SENTINEL_SECRET'),
            'response' => (string) $token,
            'action' => 'signup',
        ]),
        'timeout' => 5,
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents('https://api.sentinelcaptcha.com/v1/siteverify', false, $context);
    $check = $body === false ? null : json_decode($body, true);
    return is_array($check) ? $check : ['success' => false];
}
```

**The very top of the script your form posts to**

If that script already starts with <?php, leave out the first line.

```php
<?php
require __DIR__ . '/sentinel.php';
$check = check_sentinel($_POST['sentinel-response'] ?? '');
if (($check['success'] ?? false) !== true) {
    http_response_code(403);
    exit('Please slide to verify, then try again.');
}
// your existing code continues here
```
