#!/usr/bin/env python3
"""
RFID Reader - USB HID Keyboard Emulation
R10D/C-USB-2H+4H 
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
# Read RFID (HID Keyboard)
# ============================================
def read_rfid_hid():
    """
    USB HID Keyboard mode 
    Reader with keyboard 
    Auto send Enter key 
    """
    print(f"\n{'='*50}")
    print(f"RFID Reader: {READER_NAME}")
    print(f"{'='*50}")
    print("Place RFID card on reader...")
    print("   (Ctrl+C to exit)\n")
    
    while True:
        try:
            # Read User input 
            rfid_tag = input("RFID > ").strip()
            
            if rfid_tag:
                timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                print(f"[{timestamp}] RFID: {rfid_tag}")
                
                # API 
                process_rfid(rfid_tag)
                
        except KeyboardInterrupt:
            print("\n\nIt is stop.")
            break
        except Exception as e:
            print(f"Error: {e}")

# ============================================
# Send RFID to API
# ============================================
def process_rfid(rfid_tag):
    """RFID to API """
    
    try:
        # Search books
        print("Book Searching.....")
        response = requests.get(
            f"{API_URL}/books/barcode.php",
            params={'rfid': rfid_tag},
            timeout=5
        )
        
        if response.status_code == 200:
            data = response.json()
            if data.get('success'):
                book = data.get('data', {})
                print(f"   Book: {book.get('title', 'N/A')}")
                print(f"   ISBN: {book.get('isbn', 'N/A')}")
                print(f"   Status: {book.get('status', 'N/A')}")
                return book
            else:
                print(f"Book not found: {data.get('message', 'Unknown')}")
                return None
        else:
            print(f"API Error: {response.status_code}")
            return None
            
    except requests.exceptions.ConnectionError:
        print("Not connect with Server")
        print(" Check Apache and My SQL")
        return None
    except Exception as e:
        print(f"Error: {e}")
        return None

# ============================================
# Main
# ============================================
if __name__ == "__main__":
    read_rfid_hid()