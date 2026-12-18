# Anderson's department and unit pages in the same layout as Nizamiye's. Output: anderson/pages/dept__<slug>.html
# Starts from the tidied department text in tools/dept_data.py (Anderson's pages were written from the same template),
# then applies Anderson's own details: its photos, its 3 operating suites, its GE imaging equipment, its own Urology and
# Anesthesiology content, Port Harcourt instead of Abuja, its WhatsApp/phone line, and American spelling.
import os, re
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
NB = os.path.join(ROOT, 'tools', 'build_dept_pages.py')
src = open(NB).read().split("\nexec(open(os.path.join(os.path.dirname(__file__), 'dept_data.py')).read())")[0]
ns = {'__file__': NB}; exec(src, ns)
exec(open(os.path.join(ROOT, 'tools', 'dept_data.py')).read(), ns)
depts, dept_page, checklist, SURG_PREP = ns['depts'], ns['dept_page'], ns['checklist'], ns['SURG_PREP']
OUT = os.path.join(ROOT, 'anderson', 'pages')
WA_N = 'https://wa.me/2348131821516'
P = '/wp-content/uploads/2026/12/'
def ph(*n): return [P + x for x in n]

def walkin(who):
    return dict(book_title='No appointment needed',
                book_text='Walk in at your convenience – our %s see patients without an appointment. You can also message us on WhatsApp to plan your visit.' % who)
def outro(d): return 'Choosing Anderson’s Hospital’s %s means choosing excellence, compassion and dedication to your health.' % d

SLUGS = ['general-surgery', 'neurosurgery', 'orthopaedics-traumatology', 'urology', 'anaesthesiology', 'internal-medicine', 'cardiology',
         'nephrology', 'neurology', 'obstetrics-gynaecology', 'pediatrics', 'ophthalmology-eye-clinic', 'ent', 'dentistry',
         'emergency-services', 'cath-lab-2', 'units/radiology', 'labor-delivery-rooms', 'laboratory', 'operating-theatres', 'pharmacy']
A = {s: dict(depts[s]) for s in SLUGS}

# Names as Anderson's lists them
for s, n in {'orthopaedics-traumatology': 'Orthopedic Surgery', 'anaesthesiology': 'Anesthesiology', 'nephrology': 'Nephrology &amp; Dialysis',
             'obstetrics-gynaecology': 'Obstetrics &amp; Gynecology', 'emergency-services': 'Emergency', 'cath-lab-2': 'Angiography (Cath Lab)'}.items():
    A[s]['name'] = n

# Anderson's own photos (none for departments without one)
photos = {'general-surgery': ph('and-theatre.webp', 'and-endoscopy.webp', 'and-endoscopy-2.webp'),
          'anaesthesiology': ph('and-icu-adult.webp', 'and-icu-hdu.webp', 'and-room-recovery.webp'),
          'cardiology': ph('and-cardiology-specialist.webp', 'and-cardiology-echocardiography.webp', 'and-cardiology-stress-test.webp'),
          'nephrology': ph('and-dialysis-unit.webp', 'and-dialysis-room.webp'),
          'obstetrics-gynaecology': ph('and-delivery-room.webp'),
          'labor-delivery-rooms': ph('and-delivery-room-2.webp', 'and-delivery-room.webp'),
          'dentistry': ph('and-dental-treatment.webp', 'and-dental-clinic.webp'),
          'emergency-services': ph('and-emergency-entrance.webp', 'and-emergency-bay.webp', 'and-emergency-ward.webp'),
          'cath-lab-2': ph('and-angio-suite.webp', 'and-angio-control-room.webp', 'and-angio-observation-room.webp'),
          'operating-theatres': ph('and-theatre.webp', 'and-room-recovery.webp')}
for s in SLUGS: A[s]['photos'] = photos.get(s, [])

# Department-by-department details from Anderson's own pages
A['nephrology']['chips'] = ['Dialysis unit', 'Chronic kidney disease care', 'Transplant follow-up']
A['urology'].update(
  intro='We treat kidney stones, prostate conditions, bladder problems, urological cancers, incontinence and men’s reproductive health – for men, women and children.',
  treat=[('Urological cancers', 'Cancers of the kidney, bladder, prostate and testicles.'),
         ('Kidney and urinary stones', 'Minimally invasive treatment, including laser lithotripsy and endoscopic techniques.'),
         ('Men’s health', 'Prostate disorders, varicocele and sexual health, including transurethral resection and microsurgery.'),
         ('Erectile dysfunction and male infertility', 'Care for men’s reproductive health.'),
         ('Women’s urology', 'Urinary incontinence and pelvic organ prolapse, including tension-free vaginal tape (TVT).'),
         ('Bladder cancer', 'Diagnosis and treatment based on the stage of the cancer.'),
         ('Neurourology and reconstruction', 'Nerve-related urinary problems and surgery to correct structural problems.'),
         ('Pediatric urology', 'Urinary and reproductive conditions in children.')],
  services=[('Diagnostic tests', 'Ultrasound, urine flow studies, cystoscopy and lab tests.'),
            ('Minimally invasive procedures', 'Endoscopic and laparoscopic treatment of stones, prostate and bladder problems.'),
            ('Day-case surgery', 'Vasectomy, circumcision, varicocele repair and other quick-recovery procedures.'),
            ('Incontinence treatment', 'TVT and sling procedures for women and men.'),
            ('Prostate care', 'Screening, diagnosis and treatment of an enlarged prostate or prostate cancer.'),
            ('Sexual and reproductive health', 'Medicines, counseling or microsurgery for erectile dysfunction and infertility.'),
            ('Follow-up care', 'Ongoing monitoring and adjustments to your treatment.')])
A['anaesthesiology'].update(
  treat_title='Procedures and care', treat_sub='What our anesthesiologists do beyond the operating room',
  treat=[('Dialysis catheter placement', 'A special catheter placed in a large vein for safe dialysis access.'),
         ('Chemotherapy port insertion', 'A small port under the skin for easier, repeated chemotherapy with fewer needles.'),
         ('Pain management', 'Medicines, nerve blocks and other treatments for acute or chronic pain.'),
         ('ICU follow-up care', 'Support and follow-up after discharge from intensive care.')])
A['operating-theatres'].update(
  lead='Three fully equipped operating suites, built for maximum care and safety.',
  chips=['3 operating suites', 'HEPA-filtered air', 'In-house sterilization unit'])
A['operating-theatres']['services'] = [('Three operating suites', 'Each equipped for maximum patient safety.')] + A['operating-theatres']['services'][1:]
A['emergency-services']['intro'] = ['Our Emergency Department provides emergency care for Port Harcourt and the surrounding area. Emergency patients can see a specialist doctor 24 hours a day when needed.',
                                    'For heart patients, emergency CT angiography, emergency angioplasty and – when necessary – open heart surgery are available around the clock. Coming in quickly during a heart attack protects the “golden hour”, when treatment works best.']
A['emergency-services']['chips'] = ['Open 24/7', 'Ambulance service', '24/7 heart attack care']
A['emergency-services']['services'] = A['emergency-services']['services'] + [('Ambulance service', 'Our ambulance brings patients to us, 24/7.')]
A['units/radiology'].update(
  lead='Accurate diagnosis through advanced imaging, with low-dose, high-definition equipment.',
  intro='Our radiologists work with every department to give precise, timely results – from routine scans to complex imaging studies.',
  chips=['1.5T MRI', '128-slice CT', 'Digital and mobile X-ray'],
  treat=[('MRI – GE 1.5T Signa Creator', 'High-resolution scans with faster scan times and more comfort.'),
         ('CT – GE Revolution EVO 128-slice', 'Fast, detailed 3D images with low-dose technology.'),
         ('X-ray – GE Definium XR/f', 'Clear digital X-rays of bones, chest and organs.'),
         ('Mobile X-ray – GE Optima XR240amx', 'Bedside imaging in the ICU, emergency department and wards.'),
         ('Ultrasound – GE Logiq E10', 'Whole-body ultrasound, from heart and abdomen to blood vessels and muscles.'),
         ('Panoramic dental X-ray', 'One picture of the whole mouth – teeth, jaw and surrounding structures.')])
for s in SLUGS:
    d = A[s]
    if d.get('book_title') == 'No appointment needed':
        who = re.search(r'our (.+?) see patients', d['book_text'])
        d.update(walkin(who.group(1) if who else 'doctors'))
    if d.get('outro', '').startswith('Choosing Nizamiye'):
        d['outro'] = d['outro'].replace('Nizamiye Hospital’s', 'Anderson’s Hospital’s')

US = [(r'Anaesthes', 'Anesthes'), (r'anaesthes', 'anesthes'), (r'Anaesthet', 'Anesthet'), (r'anaesthet', 'anesthet'),
      (r'Orthopaed', 'Orthoped'), (r'orthopaed', 'orthoped'), (r'Gynaecolog', 'Gynecolog'), (r'gynaecolog', 'gynecolog'),
      (r'Paediatr', 'Pediatr'), (r'paediatr', 'pediatr'), (r'Oesophag', 'Esophag'), (r'oesophag', 'esophag'), (r'umour', 'umor'),
      (r'\bcentre', 'center'), (r'\bCentre', 'Center'), (r'centred', 'centered'), (r'\blabour', 'labor'), (r'\bLabour', 'Labor'),
      (r'colour', 'color'), (r'programme', 'program'), (r'Diarrhoea', 'Diarrhea'), (r'diarrhoea', 'diarrhea'), (r'apnoea', 'apnea'),
      (r'\bageing', 'aging'), (r'\bAgeing', 'Aging'), (r'counselling', 'counseling'), (r'ischaemic', 'ischemic'), (r'Ischaemic', 'Ischemic'),
      (r'\bhaemat', 'hemat'), (r'\bHaemat', 'Hemat'), (r'anaemia', 'anemia'), (r'\bspecialis(e|ed|es|ing|ation)\b', r'specializ\1'), (r'\borganis(e|ed|es|ing|ation)\b', r'organiz\1'),
      (r'theatre', 'theater'), (r'Theatre', 'Theater'), (r'Day-case', 'Same-day')]
def us(t):
    for a, b in US: t = re.sub(a, b, t)
    return t

for s in SLUGS:
    out = dept_page(A[s])
    out = out.replace('Nizamiye Hospital', 'Anderson’s Hospital').replace('other Nizamiye specialists', 'other Anderson’s specialists').replace(ns['WA'], WA_N)
    out = out.replace('tel:+2348056339444', 'tel:+2348131821516').replace('Call 0805 633 9444', 'Call +234 813 182 1516')
    out = us(out)
    # keep page addresses and image file names untouched by the spelling pass
    out = out.replace('/operating-theaters/', '/operating-theatres/').replace('and-theater.webp', 'and-theatre.webp')
    assert 'Nizamiye' not in out and '0805' not in out and 'Abuja' not in out, s
    open(os.path.join(OUT, 'dept__' + s.replace('/', '__') + '.html'), 'w').write(out)
print('built', len(SLUGS))
