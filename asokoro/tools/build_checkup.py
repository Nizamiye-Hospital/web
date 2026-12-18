# Check-up page for Asokoro: the same packages, comparison table (sticky headers) and preparation tips as Nizamiye
# and Anderson's, taken from the Anderson's build (same layout as the Asokoro theme) with Asokoro's booking line.
import os, subprocess
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
subprocess.run(['python3', os.path.join(ROOT, 'anderson', 'tools', 'build_pages.py')], check=True, stdout=subprocess.DEVNULL)
c = open(os.path.join(ROOT, 'anderson', 'pages', 'checkup.html')).read()
c = c.replace('wa.me/2348131821516', 'wa.me/2348131475461').replace('tel:+2348131821516', 'tel:+2348131475461').replace('+234 813 182 1516', '+234 813 147 5461')
c = c.replace('Anderson’s Hospital', 'Nizamiye Exclusive Clinics').replace("Anderson's Hospital", 'Nizamiye Exclusive Clinics')
assert '8131821516' not in c and 'Anderson' not in c
open(os.path.join(ROOT, 'asokoro', 'pages', 'checkup.html'), 'w').write(c)
print('built checkup')
