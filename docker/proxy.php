<?php
// Render はHTTPSをプロキシで受けて中継する。そのことを Laravel に伝え、URLが https で作られるようにする
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}
