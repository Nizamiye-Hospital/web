# Patient Rights, FAQ and Feedback for Asokoro: the same pages as Nizamiye's and Anderson's (Anderson's build, same theme
# layout), with Asokoro's address, number, email and insurance answer. Output: asokoro/pages/<slug>.html
import os, re, subprocess
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
subprocess.run(['python3', os.path.join(ROOT, 'anderson', 'tools', 'build_pages.py')], check=True, stdout=subprocess.DEVNULL)
R = [('We are at 3-5 Amaji Street, New GRA, Port Harcourt, Rivers State.', 'We are at 129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory.'),
     (' – the line is open 24/7.', '.'),
     ('Our antenatal and delivery rate at Anderson’s Hospital stands at 99%.', 'Our antenatal and delivery rate at Nizamiye Hospital stands at 99%.'),
     ('<br>Open 24/7', ''),
     ('<div class="and-hours__row"><span>Monday – Friday</span><strong>9:00 AM – 5:00 PM</strong></div>\n<div class="and-hours__row"><span>Saturday</span><strong>9:00 AM – 2:00 PM</strong></div>',
      '<div class="and-hours__row"><span>Monday – Saturday</span><strong>8:00 AM – 8:00 PM</strong></div>'),
     ('<strong>Emergency: open 24/7</strong><span>Our emergency doctors and staff work around the clock.</span>',
      '<strong>Emergency? Nizamiye Hospital is open 24/7</strong><span>Our main hospital in Life Camp – call <a href="tel:+2348056339444">+234 805 633 9444</a>.</span>'),
     ('placeholder="For example, Emergency"', 'placeholder="For example, Cardiology"'),
     ('info@andersonshospital.com', 'info@nizamiye.ng'),
     ('wa.me/2348131821516', 'wa.me/2348131475461'), ('tel:+2348131821516', 'tel:+2348131475461'), ('+234 813 182 1516', '+234 813 147 5461'),
     ('Anderson’s Hospital', 'Nizamiye Exclusive Clinics'), ("Anderson's Hospital", 'Nizamiye Exclusive Clinics'), ('Anderson’s', 'Nizamiye Exclusive')]
INS = '<p>We work with 25 Nigerian HMOs and international insurers – including Bupa, Allianz, Cigna, Henner, Aetna, Leadway and Hygeia – as well as companies, embassies, government bodies and foundations. <a href="/insurance/">See the full list of insurers</a>.</p>'
for slug in ('patients-right', 'faq', 'feedback'):
    c = open(os.path.join(ROOT, 'anderson', 'pages', slug + '.html')).read()
    for a, b in R: c = c.replace(a, b)
    if slug == 'faq':
        c, n = re.subn(r'(<summary><span>Which insurance do you accept\?</span>.*?<div class="and-faq__a">).*?(</div></details>)', lambda m: m.group(1) + INS + m.group(2), c, flags=re.S)
        assert n == 1, 'insurance answer not found'
        assert '8:00 AM – 8:00 PM' in c and '9:00 AM' not in c, 'hours not replaced'
    assert not re.search(r'Anderson|Port Harcourt|Amaji|8131821516|andersonshospital', c), slug
    open(os.path.join(ROOT, 'asokoro', 'pages', slug + '.html'), 'w').write(c)
print('built patients-right, faq, feedback')
