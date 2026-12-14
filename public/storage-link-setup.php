<?php

declare(strict_types=1);

const STORAGE_LINK_SETUP_TOKEN_HASH = '231dc9c5ce8230cf9aa87db1155e52f9d8fa25c7c7b2f2f4955f1879aaacccd2';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Set up image storage</title>
    </head>
    <body>
        <form method="post">
            <label for="token">One-time setup secret</label>
            <input id="token" name="token" type="password" autocomplete="off" required>
            <button type="submit">Create storage link</button>
        </form>
    </body>
    </html>
    <?php
    exit;
}

$submittedToken = (string) ($_POST['token'] ?? '');
$submittedTokenHash = hash('sha256', $submittedToken);

if (! hash_equals(STORAGE_LINK_SETUP_TOKEN_HASH, $submittedTokenHash)) {
    http_response_code(403);
    exit('Invalid setup secret.');
}

$target = realpath(__DIR__.'/../storage/app/public');
$link = __DIR__.'/storage';

if ($target === false || ! is_dir($target)) {
    http_response_code(500);
    exit('Laravel storage/app/public was not found. Check the deployed project folder layout.');
}

if (is_link($link)) {
    if (realpath($link) !== $target) {
        http_response_code(409);
        exit('public/storage links somewhere else. No changes were made.');
    }

    $message = 'The storage link is already correct.';
} elseif (file_exists($link)) {
    http_response_code(409);
    exit('public/storage already exists as a regular file or folder. No changes were made. Check its contents before renaming it.');
} elseif (! function_exists('symlink') || ! symlink($target, $link)) {
    http_response_code(500);
    exit('The host did not allow PHP to create the storage link. Remove this setup page and contact Namecheap.');
} else {
    $message = 'The storage link was created.';
}

$removedSetupPage = @unlink(__FILE__);
$message .= $removedSetupPage
    ? ' This one-time setup page has been removed.'
    : ' Remove this setup page manually in cPanel File Manager.';

echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
