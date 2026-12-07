#!/usr/bin/env php
<?php

$ch = curl_init('http://127.0.0.1:8080/up');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 4,
    CURLOPT_CONNECTTIMEOUT => 2,
]);

curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

exit($status === 200 ? 0 : 1);
