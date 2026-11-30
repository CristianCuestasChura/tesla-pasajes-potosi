#!/usr/bin/env python3
import sys
import qrcode
qr=qrcode.QRCode(error_correction=qrcode.constants.ERROR_CORRECT_M,box_size=7,border=2)
qr.add_data(sys.argv[1]); qr.make(fit=True)
qr.make_image(fill_color='black',back_color='white').save(sys.stdout.buffer,format='PNG')
