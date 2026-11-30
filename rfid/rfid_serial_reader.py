#!/usr/bin/env python3
"""
RFID Reader - USB Serial Mode
R10D/C-USB-2H+4H အတွက်
"""

import serial
import serial.tools.list_ports
import time
import requests
from datetime import datetime

# ============================================
# Configuration
# ============================================
API_URL = "http://localhost/smart-library-system/api"
BAUD_RATE = 9600
TIMEOUT = 1

# ============================================
# Serial Port ရှာခြင်း
# ============================================
def find_rfid_reader():
    """RFID reader ရဲ့ serial port ကို ရှာပါ"""
    ports = list(serial.tools.list_ports.comports())
    
    print(f"\n{'='*50}")
    print("🔍 Serial Ports ရှာဖွေနေသည်...")
    print(f"{'='*50}")
    
    for port in ports:
        print(f"  📍 {port.device}")
        print(f"     Description: {port.description}")
        print(f"     HWID: {port.hwid}")
        print()
    
    # RFID reader ကို ခွဲခြား
    for port in ports:
        desc = port.description.lower()
        if 'rfid' in desc or 'serial' in desc or 'usb' in desc:
            print(f"✅ RFID Reader: {port.device}")
            return port.device
    
    print("⚠️ RFID Reader မတွေ့ပါ")
    print("   /dev/ttyUSB0 သို့မဟုတ် /dev/ttyACM0 ကို စမ်းပါ")
    return None

# ============================================
# RFID Tag ဖတ်ခြင်း
# ============================================
def read_rfid_serial(port):
    """Serial port ကနေ RFID tag ဖတ်ပါ"""
    try:
        ser = serial.Serial(
            port=port,
            baudrate=BAUD_RATE,
            timeout=TIMEOUT
        )
        
        print(f"\n{'='*50}")
        print(f"📡 RFID Reader: {port}")
        print(f"   Baud Rate: {BAUD_RATE}")
        print(f"{'='*50}")
        print("🔍 RFID card ကို reader ပေါ်တင်ပါ...")
        print("   (Ctrl+C နှိပ်ပြီး ရပ်နိုင်တယ်)\n")
        
        while True:
            # Data ဖတ်
            data = ser.read(12)  # 12 bytes
            
            if data:
                rfid_tag = data.hex().upper()
                timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                print(f"✅ [{timestamp}] RFID: {rfid_tag}")
                
                # API ကို ခေါ်
                process_rfid(rfid_tag)
                
    except serial.SerialException as e:
        print(f"❌ Serial Error: {e}")
    except KeyboardInterrupt:
        print("\n\n👋 ရပ်လိုက်ပါပြီ")
    finally:
        if 'ser' in locals() and ser.is_open:
            ser.close()

# ============================================
# RFID ကို API ဆီ ပို့ခြင်း
# ============================================
def process_rfid(rfid_tag):
    """RFID tag ကို API ဆီ ပို့ပါ"""
    try:
        response = requests.get(
            f"{API_URL}/books/barcode.php",
            params={'rfid': rfid_tag},
            timeout=5
        )
        
        if response.status_code == 200:
            data = response.json()
            if data.get('success'):
                book = data.get('data', {})
                print(f"📖 {book.get('title', 'N/A')}")
                return book
            else:
                print(f"❌ {data.get('message', 'Not found')}")
        else:
            print(f"❌ API Error: {response.status_code}")
            
    except requests.exceptions.ConnectionError:
        print("❌ Server နဲ့ ချိတ်ဆက်လို့ မရပါ")
    except Exception as e:
        print(f"❌ Error: {e}")

# ============================================
# Main
# ============================================
if __name__ == "__main__":
    port = find_rfid_reader()
    if port:
        read_rfid_serial(port)
    else:
        print("\n⚠️ RFID Reader မတွေ့ပါ")
        print("   USB ကို ပြန်ချိတ်ကြည့်ပါ")