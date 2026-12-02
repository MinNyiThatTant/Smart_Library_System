#!/usr/bin/env python3
"""
Barcode Scanner - USB HID Keyboard
SC-TBH01 
"""

import sys
import requests
from datetime import datetime

API_URL = "http://localhost/smart-library-system/api"

def read_barcode():
    """Scan Barcode (keyboard input)"""
    print(f"\n{'='*50}")
    print("📷 Barcode Scanner: SC-TBH01")
    print(f"{'='*50}")
    print("Scan Barcode here.....")
    print("   (Ctrl+C to exit)\n")
    
    while True:
        try:
            barcode = input("Barcode > ").strip()
            
            if barcode:
                timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                print(f"[{timestamp}] Barcode: {barcode}")
                
                # API
                process_barcode(barcode)
                
        except KeyboardInterrupt:
            print("\n\n It is stop.")
            break
        except Exception as e:
            print(f"Error: {e}")

def process_barcode(barcode):
    """Send Barcode to API """
    try:
        # Search books
        response = requests.get(
            f"{API_URL}/books/barcode.php",
            params={'barcode': barcode},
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

if __name__ == "__main__":
    read_barcode()