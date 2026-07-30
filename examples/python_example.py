"""
Yale Connect API - Python Example
Demonstrates login, getting history, and controlling the lock.
"""
import requests
import hashlib

BASE_URL = 'https://mbc-yale.yaleconnect-services.com'
BRAND_GUID = 'A46A26A6-2AE7-11ED-A261-0242AC120002.' + 'your-random-uuid-here'

# Replace with your credentials
EMAIL = 'your@email.com'
PASSWORD = 'your_password'


def get_headers(access_token=None):
    headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json, text/plain, */*',
        'brandplatformguid': BRAND_GUID,
    }
    if access_token:
        headers['access-token'] = access_token
    return headers


def login(email, password):
    """Login and get access token"""
    url = f"{BASE_URL}/api/YaleConnect/Account/Login"
    body = {
        "email": email,
        "password": password,
        "mobileInformation": {
            "os": "server",
            "information": "Python script",
            "appVersion": "browser",
            "pushToken": "",
            "UUID": hashlib.md5(email.encode()).hexdigest()
        }
    }
    
    r = requests.post(url, headers=get_headers(), json=body, timeout=10)
    r.raise_for_status()
    data = r.json()
    return data['accessToken'], data['accountData']


def get_history(access_token, home_id, year, month, day):
    """Get access history for a specific date"""
    url = f"{BASE_URL}/api/YaleConnect/AccessControl/GetAccessRegistersForHome"
    body = {
        "homeId": home_id,
        "date": {"year": year, "month": month, "day": day}
    }
    
    r = requests.post(url, headers=get_headers(access_token), json=body, timeout=10)
    r.raise_for_status()
    return r.json()


def lock_unlock(access_token, device_id, entry_code, lock=True):
    """Lock or unlock the door"""
    url = f"{BASE_URL}/api/YaleConnect/DoorLock/DoorlockLockUnlock"
    body = {
        "deviceId": device_id,
        "isLocked": lock,
        "entryCode": entry_code
    }
    
    r = requests.post(url, headers=get_headers(access_token), json=body, timeout=15)
    r.raise_for_status()
    return r.json() if r.text else {"status": "ok"}


# --- Main ---
if __name__ == "__main__":
    print("Logging in...")
    token, account = login(EMAIL, PASSWORD)
    print(f"Token: {token[:8]}...")
    
    # Get home and device info from account data
    home = account['homeList'][0]
    home_id = home['homeId']
    
    # Find the lock device (not the hub)
    lock_device = None
    for device in home['deviceList']:
        if device['category'] == 'Lock':
            lock_device = device
            break
    
    if not lock_device:
        print("No lock device found!")
        exit(1)
    
    device_id = lock_device['deviceId']
    entry_code = lock_device['deviceParameters']['keyCode']
    state = lock_device['state']
    
    print(f"Device: {lock_device['description']} (ID: {device_id})")
    print(f"State: {'Locked' if state == 1 else 'Unlocked'}")
    
    # Get today's history
    from datetime import datetime
    now = datetime.now()
    print(f"\nHistory for {now.strftime('%Y-%m-%d')}:")
    
    events = get_history(token, home_id, now.year, now.month, now.day)
    for event in events[:10]:
        time = event['operationDateTime'].split('T')[1]
        status = event['statusName']
        source = event['sourceName']
        user = event['userName'] or '-'
        print(f"  {time} | {status:10} | {source:15} | {user}")
    
    # Uncomment to control:
    # print("\nUnlocking...")
    # lock_unlock(token, device_id, entry_code, lock=False)
    # print("Done!")
