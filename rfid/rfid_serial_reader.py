#!/usr/bin/env python3
"""
RFID Reader - USB Serial Mode
R10D/C-USB-2H+4H 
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
# Searching Serial Port 
# ============================================
def find_rfid_reader():
    """Search RFID reader's serial port"""
    ports = list(serial.tools.list_ports.comports())
    
    print(f"\n{'='*50}")
    print("Searching Serial Ports...")
    print(f"{'='*50}")
    
    for port in ports:
        print(f"    {port.device}")
        print(f"     Description: {port.description}")
        print(f"     HWID: {port.hwid}")
        print()
    
    # RFID reader classified
    for port in ports:
        desc = port.description.lower()
        if 'rfid' in desc or 'serial' in desc or 'usb' in desc:
            print(f"RFID Reader: {port.device}")
            return port.device
    
    print("No RFID Reader")
    print(" Check /dev/ttyUSB0 (or) /dev/ttyACM0")
    return None

# ============================================
# Scan RFID 
# ============================================
def read_rfid_serial(port):
    """Read RFID with Serial port ဖတ်ပါ"""
    try:
        ser = serial.Serial(
            port=port,
            baudrate=BAUD_RATE,
            timeout=TIMEOUT
        )
        
        print(f"\n{'='*50}")
        print(f"RFID Reader: {port}")
        print(f"   Baud Rate: {BAUD_RATE}")
        print(f"{'='*50}")
        print("Place RFID card on reader...")
        print("   (Ctrl+C to exit)\n")
        
        while True:
            # Read Data
            data = ser.read(12)  # 12 bytes
            
            if data:
                rfid_tag = data.hex().upper()
                timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                print(f"[{timestamp}] RFID: {rfid_tag}")
                
                # API
                process_rfid(rfid_tag)
                
    except serial.SerialException as e:
        print(f"Serial Error: {e}")
    except KeyboardInterrupt:
        print("\n\nIt is stop.")
    finally:
        if 'ser' in locals() and ser.is_open:
            ser.close()

# ============================================
# Send RFID to API
# ============================================
def process_rfid(rfid_tag):
    """Send RFID to API"""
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
                print(f"{book.get('title', 'N/A')}")
                return book
            else:
                print(f"{data.get('message', 'Not found')}")
        else:
            print(f"API Error: {response.status_code}")
            
    except requests.exceptions.ConnectionError:
        print("Not connect with Server")
    except Exception as e:
        print(f"Error: {e}")

# ===========================================
# Main
# ===========================================
if __name__ == "__main__":
    port = find_rfid_reader()
    if port:
        read_rfid_serial(port)
    else:
        print("\nNot found RFID Reader")
        print("Connect USB again.")