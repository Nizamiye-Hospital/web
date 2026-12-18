# Nizamiye Exclusive Clinics (Asokoro): clinic pages in the group's department layout. Output: asokoro/pages/dept__<slug>.html
# Starts from the tidied department text in tools/dept_data.py, then applies Asokoro's photos, its booking line and name.
# Facility claims that belong to the main hospital (MRI/CT models, operating theatres) are left out.
import os
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
NB = os.path.join(ROOT, 'tools', 'build_dept_pages.py')
src = open(NB).read().split("\nexec(open(os.path.join(os.path.dirname(__file__), 'dept_data.py')).read())")[0]
ns = {'__file__': NB}; exec(src, ns)
exec(open(os.path.join(ROOT, 'tools', 'dept_data.py')).read(), ns)
depts, dept_page = ns['depts'], ns['dept_page']
OUT = os.path.join(ROOT, 'asokoro', 'pages')
P = '/wp-content/uploads/2026/12/'
def ph(*n): return [P + x + '-1600.webp' for x in n]
WA_A = 'https://wa.me/2348131475461'

# Asokoro page slug -> key in dept_data
KEYS = {'internal-medicine': 'internal-medicine', 'cardiology': 'cardiology', 'dermatology': 'dermatology',
        'obstetrics-gynaecology': 'obstetrics-gynaecology', 'pediatrics': 'pediatrics', 'ophthalmology-eye-clinic': 'ophthalmology-eye-clinic',
        'ent': 'ent', 'dental-clinic': 'dentistry', 'physiotherapy': 'physiotherapy', 'dietitian-services': 'internal-branches/dietitian-services',
        'pharmacy': 'pharmacy', 'radiology': 'units/radiology'}
A = {s: dict(depts[k]) for s, k in KEYS.items()}
photos = {'cardiology': ph('aso-cardio-1', 'aso-cardio-2', 'aso-cardio-3'),
          'internal-medicine': ph('aso-intmed-1', 'aso-intmed-2', 'aso-intmed-3'),
          'obstetrics-gynaecology': ph('aso-gyn-1', 'aso-gyn-2', 'aso-gyn-3'),
          'pediatrics': ph('aso-peds-1', 'aso-peds-2', 'aso-peds-3'),
          'ophthalmology-eye-clinic': ph('aso-eye-1', 'aso-eye-2', 'aso-eye-clinic'),
          'ent': ph('aso-ent-1', 'aso-ent-2', 'aso-ent-3'),
          'dental-clinic': ph('aso-dental-1', 'aso-dental-clinic'),
          'physiotherapy': ph('aso-physio-1', 'aso-physio-3', 'aso-physio-5'),
          'dietitian-services': ph('aso-dietician'),
          'pharmacy': ph('aso-pharm-1', 'aso-pharm-2', 'aso-pharmacy')}
for s in A:
    A[s]['photos'] = photos.get(s, [])
    A[s].pop('prep', None)   # surgery preparation belongs to the main hospital's theatres
A['dental-clinic']['name'] = 'Dental Clinic'
A['radiology'].update(
  lead='Imaging that helps our specialists reach an accurate diagnosis, quickly.',
  intro='Our radiology team works with every clinic, so your scan and your consultation stay closely connected. Ask our patient team which scans are done here in Asokoro.',
  chips=['Results shared with your specialist', 'Calm, private setting', 'Part of Nizamiye Hospital'])
for k in ('treat', 'treat_title', 'treat_sub'): A['radiology'].pop(k, None)
A['radiology']['services_title'] = 'How it works'
A['radiology']['services'] = [('Your doctor requests the scan', 'Bring the request form to your visit.'),
                              ('We book a time that suits you', 'Message us on WhatsApp or call.'),
                              ('Your specialist reviews the results', 'And talks you through the next steps.')]
A['radiology']['book_title'] = 'Need a scan?'
A['radiology']['book_text'] = 'Bring your doctor’s request, or message us to ask about a scan and book a time.'
A['cardiology'].update(
  intro='Our cardiologists see patients for high blood pressure, heart rhythm problems, chest pain, heart failure and heart check-ups. When you need a procedure such as angiography or a stent, we arrange it in the cath lab of Nizamiye Hospital, our main hospital in Life Camp.',
  chips=['Echocardiography', 'Heart check-ups', '24-hour ECG and blood pressure monitoring'],
  services=[('Cardiac check-up packages', ''), ('Transthoracic echocardiography', ''), ('24-hour blood pressure monitoring', ''),
            ('24-hour ECG (Holter)', ''), ('Cardiac stress test', ''),
            ('Procedures at our main hospital', 'Angiography, stenting and pacemakers are done in the cath lab of Nizamiye Hospital, with the same team caring for you.')])
A['pharmacy']['lead'] = 'An in-clinic pharmacy, so you can collect your medicines before you leave.'
A['physiotherapy']['chips'] = ['Post-surgery rehabilitation', 'Sports injuries', 'Back and neck pain']

for s, d in A.items():
    if d.get('book_title') == 'No appointment needed':
        d['book_title'] = 'Book your consultation'
        d['book_text'] = 'Message our patient team on WhatsApp or call – we will find a time that suits you.'
    if d.get('outro'):
        d['outro'] = d['outro'].replace('Nizamiye Hospital’s', 'Nizamiye Exclusive Clinics’')
    out = dept_page(d)
    out = out.replace('at Nizamiye Hospital', 'at Nizamiye Exclusive Clinics, Asokoro').replace('Nizamiye Hospital’s', 'Nizamiye Exclusive Clinics’')
    out = out.replace(ns['WA'], WA_A).replace('tel:+2348056339444', 'tel:+2348131475461').replace('Call 0805 633 9444', 'Call +234 813 147 5461')
    out = out.replace('Our pediatric surgeons', 'Our specialists').replace('At Nizamiye Hospital, your recovery', 'At Nizamiye Exclusive Clinics, your recovery')
    assert '0805' not in out and '8056339444' not in out, s
    open(os.path.join(OUT, 'dept__' + s + '.html'), 'w').write(out)
print('built', len(A))
