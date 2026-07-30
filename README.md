# Yale Connect API (Unofficial)

Unofficial documentation of the Yale Connect API used by the Yale Connect mobile app and web portal for Latin America (ASSA ABLOY).

This API controls Yale smart locks (YDM series) connected via the Yale Connect Hub.

> **Disclaimer:** This project is not affiliated with, endorsed by, or connected to Yale, ASSA ABLOY, or any of their subsidiaries. Use at your own risk. This documentation was obtained through legitimate use of the Yale Connect web portal with valid credentials.

## Base URL

```
https://mbc-yale.yaleconnect-services.com
```

## Required Headers

All API requests require these headers:

```
Content-Type: application/json
Accept: application/json, text/plain, */*
brandplatformguid: A46A26A6-2AE7-11ED-A261-0242AC120002.<your-app-uuid>
```

For authenticated endpoints, add:
```
access-token: <your-access-token>
```

The `brandplatformguid` is composed of a fixed platform ID (`A46A26A6-2AE7-11ED-A261-0242AC120002`) followed by a dot and a UUID generated per app installation.

## Endpoints

### 1. Login

Authenticates a user and returns an access token.

**POST** `/api/YaleConnect/Account/Login`

**Headers:** No `access-token` required (this is the login).

**Request body:**
```json
{
  "email": "your@email.com",
  "password": "your_password",
  "mobileInformation": {
    "os": "Windows 10",
    "information": "Chrome 150.0.0.0",
    "appVersion": "browser",
    "pushToken": "",
    "UUID": "random-uuid-per-device"
  }
}
```

**Response (200):**
```json
{
  "accessToken": "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
  "accountDeviceToken": null,
  "accountData": {
    "accountID": 0,
    "email": "your@email.com",
    "firstName": "John",
    "lastName": "Doe",
    "homeList": [...],
    "guestList": [...],
    ...
  }
}
```

**Key fields in response:**
- `accessToken` — Use this in the `access-token` header for all subsequent requests
- `accountData.homeList[].homeId` — Your home ID (needed for history)
- `accountData.homeList[].deviceList[].deviceId` — Your device ID
- `accountData.homeList[].deviceList[].deviceParameters.keyCode` — Entry code for lock/unlock commands
- `accountData.homeList[].deviceList[].state` — Current lock state: `1` = Locked, `2` = Unlocked
- `accountData.guestList[]` — Users with access, their PINs and schedules

---

### 2. Get Access History

Returns the usage log (who opened/closed, when, and how) for a specific date.

**POST** `/api/YaleConnect/AccessControl/GetAccessRegistersForHome`

**Headers:** Requires `access-token`.

**Request body:**
```json
{
  "homeId": 100000,
  "date": {
    "year": 2026,
    "month": 7,
    "day": 28
  }
}
```

**Response (200):**
```json
[
  {
    "deviceId": 123456,
    "category": "Lock",
    "deviceDescription": "My Lock",
    "operationDateTime": "2026-07-28T19:41:58",
    "statusId": 2,
    "sourceName": "by fingerprint",
    "statusName": "Unlocked",
    "reasonName": "",
    "userName": "John",
    "platformId": 1,
    "platformName": "Yale Connect"
  },
  {
    "deviceId": 123456,
    "category": "Lock",
    "deviceDescription": "My Lock",
    "operationDateTime": "2026-07-28T19:41:30",
    "statusId": 1,
    "sourceName": "manually",
    "statusName": "Locked",
    "reasonName": "auto lock",
    "userName": "",
    "platformId": 1,
    "platformName": "Yale Connect"
  }
]
```

**Field reference:**

| Field | Description |
|-------|-------------|
| `statusId` | 0 = failed attempt, 1 = locked, 2 = unlocked |
| `statusName` | "Locked", "Unlocked", or empty (failed) |
| `sourceName` | "by fingerprint", "by keypad", "by app", "manually" |
| `reasonName` | "auto lock", "by one touch", or empty |
| `userName` | Name of the user who performed the action (empty for auto-lock) |

---

### 3. Lock / Unlock

Controls the door lock remotely.

**POST** `/api/YaleConnect/DoorLock/DoorlockLockUnlock`

**Headers:** Requires `access-token`.

**Request body (unlock):**
```json
{
  "deviceId": 123456,
  "isLocked": false,
  "entryCode": "99999"
}
```

**Request body (lock):**
```json
{
  "deviceId": 123456,
  "isLocked": true,
  "entryCode": "99999"
}
```

**Parameters:**
- `deviceId` — From the login response (`accountData.homeList[].deviceList[].deviceId`)
- `isLocked` — `true` to lock, `false` to unlock
- `entryCode` — The device's key code from `deviceParameters.keyCode` in the login response

**Response (200):** Empty or acknowledgment JSON.

---

### 4. Sync Account

Returns the full account state including device online status, battery, and current lock state.

**POST** `/api/YaleConnect/App/SyncAccount`

**Headers:** Requires `access-token`.

**Request body:** The full `accountData` object from the login response. The API uses the group IDs to determine what has changed since last sync.

**Response (200):**
```json
{
  "account": {
    "homeList": [
      {
        "deviceList": [
          {
            "deviceId": 123456,
            "isOnline": true,
            "state": 1,
            "lowBattery": false,
            "description": "My Lock",
            ...
          }
        ]
      }
    ]
  },
  "status": {
    "code": "200",
    "status": "Success"
  }
}
```

---

## Authentication Notes

- The `accessToken` appears to be long-lived (hours to days), but may expire
- If you get a 401 response, re-authenticate with the Login endpoint
- There's no explicit token refresh endpoint — just login again
- Too many concurrent sessions may cause issues (similar to other IoT platforms)

## Device Types

| deviceModelId | Description |
|---------------|-------------|
| 15 | YDM 60 Yale Lock |
| 49 | Yale Connect Hub (Gateway) |

## Tested With

- Yale Connect Hub (WiFi)
- Yale YDM60 Smart Lock (ZigBee, connected via hub)
- Yale Connect app (iOS/Android)
- Yale Connect web portal (`mbc-yale.yaleconnect-services.com/WebLogin`)

## How This Was Discovered

By inspecting the network traffic of the official Yale Connect web portal using Chrome DevTools (Network tab → Fetch/XHR). No decompilation, no bypassing of security measures. Just observing what the official web app sends and receives using standard browser developer tools with a legitimate account.

## License

MIT

## Contributing

If you discover additional endpoints or test with different Yale devices, please open an issue or PR.
