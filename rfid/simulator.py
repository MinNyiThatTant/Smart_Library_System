# rfid-reader/simulator_pc.py
import time
import random
from pynput.keyboard import Controller  # pip install pynput

keyboard = Controller()
CARDS = ['A1B2C3D4', 'E5F6G7H8', '11223344']

print("RFID Simulator (PC) - Enter နှိပ်ပြီး card scan simulate")
while True:
    input("Press Enter to simulate RFID scan...")
    uid = random.choice(CARDS)
    print(f"Simulating card: {uid}")
    for ch in uid:
        keyboard.type(ch)
        time.sleep(0.05)
    keyboard.press('Enter')
    keyboard.release('Enter')