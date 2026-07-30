<?php
/**
 * Yale Connect API - PHP Example
 * Demonstrates login, getting history, and controlling the lock.
 */

$BASE_URL = 'https://mbc-yale.yaleconnect-services.com';
$BRAND_GUID = 'A46A26A6-2AE7-11ED-A261-0242AC120002.your-random-uuid-here';

// Replace with your credentials
$EMAIL = 'your@email.com';
$PASSWORD = 'your_password';


function yale_request($url, $body, $accessToken = null) {
    global $BRAND_GUID;
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json, text/plain, */*',
        'brandplatformguid: ' . $BRAND_GUID,
    ];
    if ($accessToken) {
        $headers[] = 'access-token: ' . $accessToken;
    }
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'data' => json_decode($response, true)];
}


// 1. Login
echo "Logging in...\n";
$loginResult = yale_request(
    "$BASE_URL/api/YaleConnect/Account/Login",
    [
        'email' => $EMAIL,
        'password' => $PASSWORD,
        'mobileInformation' => [
            'os' => 'server',
            'information' => 'PHP ' . phpversion(),
            'appVersion' => 'browser',
            'pushToken' => '',
            'UUID' => md5($EMAIL . 'yale_connect'),
        ],
    ]
);

if ($loginResult['code'] !== 200) {
    die("Login failed: HTTP " . $loginResult['code'] . "\n");
}

$token = $loginResult['data']['accessToken'];
$account = $loginResult['data']['accountData'];
echo "Token: " . substr($token, 0, 8) . "...\n";

// Extract home and device info
$home = $account['homeList'][0];
$homeId = $home['homeId'];

$lockDevice = null;
foreach ($home['deviceList'] as $device) {
    if ($device['category'] === 'Lock') {
        $lockDevice = $device;
        break;
    }
}

if (!$lockDevice) {
    die("No lock device found!\n");
}

$deviceId = $lockDevice['deviceId'];
$entryCode = $lockDevice['deviceParameters']['keyCode'];
$state = $lockDevice['state'];

echo "Device: {$lockDevice['description']} (ID: $deviceId)\n";
echo "State: " . ($state == 1 ? 'Locked' : 'Unlocked') . "\n\n";


// 2. Get today's history
echo "Today's history:\n";
$historyResult = yale_request(
    "$BASE_URL/api/YaleConnect/AccessControl/GetAccessRegistersForHome",
    [
        'homeId' => $homeId,
        'date' => [
            'year' => (int)date('Y'),
            'month' => (int)date('n'),
            'day' => (int)date('j'),
        ],
    ],
    $token
);

if ($historyResult['code'] === 200 && is_array($historyResult['data'])) {
    foreach (array_slice($historyResult['data'], 0, 10) as $event) {
        $time = explode('T', $event['operationDateTime'])[1] ?? '?';
        $status = str_pad($event['statusName'], 10);
        $source = str_pad($event['sourceName'], 15);
        $user = $event['userName'] ?: '-';
        echo "  $time | $status | $source | $user\n";
    }
}


// 3. Lock/Unlock (uncomment to use)
// echo "\nUnlocking...\n";
// $unlockResult = yale_request(
//     "$BASE_URL/api/YaleConnect/DoorLock/DoorlockLockUnlock",
//     ['deviceId' => $deviceId, 'isLocked' => false, 'entryCode' => $entryCode],
//     $token
// );
// echo "Result: HTTP " . $unlockResult['code'] . "\n";
