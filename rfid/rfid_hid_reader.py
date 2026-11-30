#!/usr/bin/env python3
"""
RFID Reader - USB HID Keyboard Emulation
R10D/C-USB-2H+4H အတွက်
"""

import sys
import time
import requests
from datetime import datetime

# ============================================
# Configuration
# ============================================
API_URL = "http://localhost/smart-library-system/api"
READER_NAME = "RFID-READER-01"

# ============================================
# RFID Tag ဖတ်ခြင်း (HID Keyboard)
# ============================================
def read_rfid_hid():
    """
    USB HID Keyboard mode မှာ RFID tag ဖတ်ပါ
    Reader က keyboard လို အလုပ်လုပ်တယ်
    Enter key ကို auto-send လုပ်တယ်
    """
    print(f"\n{'='*50}")
    print(f"📡 RFID Reader: {READER_NAME}")
    print(f"{'='*50}")
    print("🔍 RFID card ကို reader ပေါ်တင်ပါ...")
    print("   (Ctrl+C နှိပ်ပြီး ရပ်နိုင်တယ်)\n")
    
    while True:
        try:
            # User input ကို ဖတ် (reader က auto-type လုပ်တယ်)
            rfid_tag = input("RFID > ").strip()
            
            if rfid_tag:
                timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                print(f"✅ [{timestamp}] RFID: {rfid_tag}")
                
                # API ကို ခေါ်
                process_rfid(rfid_tag)
                
        except KeyboardInterrupt:
            print("\n\n👋 ရပ်လိုက်ပါပြီ")
            break
        except Exception as e:
            print(f"❌ Error: {e}")

# ============================================
# RFID ကို API ဆီ ပို့ခြင်း
# ============================================
def process_rfid(rfid_tag):
    """RFID tag ကို API ဆီ ပို့ပြီး ရလဒ် ပြပါ"""
    
    try:
        # စာအုပ် ရှာဖွေ
        print("🔍 စာအုပ် ရှာဖွေနေသည်...")
        response = requests.get(
            f"{API_URL}/books/barcode.php",
            params={'rfid': rfid_tag},
            timeout=5
        )
        
        if response.status_code == 200:
            data = response.json()
            if data.get('success'):
                book = data.get('data', {})
                print(f"📖 စာအုပ်: {book.get('title', 'N/A')}")
                print(f"   ISBN: {book.get('isbn', 'N/A')}")
                print(f"   Status: {book.get('status', 'N/A')}")
                return book
            else:
                print(f"❌ စာအုပ် မတွေ့ပါ: {data.get('message', 'Unknown')}")
                return None
        else:
            print(f"❌ API Error: {response.status_code}")
            return None
            
    except requests.exceptions.ConnectionError:
        print("❌ Server နဲ့ ချိတ်ဆက်လို့ မရပါ")
        print("   Apache နဲ့ MySQL အလုပ်လုပ်နေလား စစ်ပါ")
        return None
    except Exception as e:
        print(f"❌ Error: {e}")
        return None

# ============================================
# Main
# ============================================
if __name__ == "__main__":
    read_rfid_hid()