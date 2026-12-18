# Designed content for the Patients & Visitors pages. Output: data/pages/<slug>.html
import os, importlib.util
spec = importlib.util.spec_from_file_location('bp', os.path.join(os.path.dirname(__file__), 'build_pages.py'))
src = open(spec.origin).read().split('\nfor slug, c in (')[0]   # reuse helpers without writing the About pages again
ns = {'__file__': spec.origin}; exec(src, ns)
html, h2, p, ic, card, cta, I, WA, OUT = (ns[k] for k in ('html','h2','p','ic','card','cta','I','WA','OUT'))
I.update({
 'plane':'<path d="M17.8 19.2L16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
 'car':'<path d="M5 17h14M5 17a2 2 0 1 1-4 0v-5l2-5h18l2 5v5a2 2 0 1 1-4 0M5 17a2 2 0 0 0 4 0m6 0a2 2 0 0 0 4 0"/>',
 'bed':'<path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"/>',
 'video':'<rect x="2" y="6" width="14" height="12" rx="2"/><path d="M22 8l-6 4 6 4z"/>',
 'refresh':'<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
 'file':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
 'calendar':'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
 'compass':'<circle cx="12" cy="12" r="10"/><path d="M16.2 7.8l-2.1 6.3-6.3 2.1 2.1-6.3z"/>',
 'phone':'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
 'scale':'<path d="M12 3v18M5 7h14M5 7l-3 7a4 4 0 0 0 6 0zM19 7l-3 7a4 4 0 0 0 6 0zM8 21h8"/>',
 'help':'<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
 'flask':'<path d="M9 2h6M10 2v7L4 20a1 1 0 0 0 .9 1.5h14.2A1 1 0 0 0 20 20L14 9V2"/><path d="M7 15h10"/>',
 'sun':'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
 'alert':'<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
 'mail':'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
 'pin':'<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
})
def svg(n): return '<svg viewBox="0 0 24 24" aria-hidden="true">%s</svg>' % I[n]
def intro(title, sub, lead): return html('<div class="nzm-intro alignwide"><h2>%s</h2><p class="nzm-subhead">%s</p><p class="nzm-lead">%s</p></div>' % (title, sub, lead))
def head(title, sub=''): return h2(title, 'nzm-center') + (p(sub, 'nzm-subhead nzm-center') if sub else '')
def grid(cards, n=3): return html('<div class="nzm-cardgrid%s alignwide">%s</div>' % (' nzm-cardgrid--4' if n == 4 else (' nzm-cardgrid--two' if n == 2 else ''), ''.join(cards)))
def checks(items, cls=''): return '<ul class="nzm-checks %s">%s</ul>' % (cls, ''.join('<li>%s</li>' % i for i in items))
def mcta(title, text, btn, href, second=None):
    b2 = '<a class="nzm-btn nzm-btn--ghost-light" href="%s">%s</a>' % (second[1], second[0]) if second else ''
    return html('<div class="nzm-cta alignwide"><h2>%s</h2><p>%s</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">%s</a>%s</p></div>' % (title, text, href, btn, b2))
pages = {}

# ---------- Check-up packages ----------
# Package contents from the old table, with its columns put in the right order (the old headers were swapped:
# Pap smear/mammography were ticked under "Male", PSA under "Female"). Same packages as Anderson's Hospital.
I.update({
 'fast': '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/>',
 'noalc': '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0z"/><path d="M12 13v7M9 21h6"/><path d="M4 4l16 16"/>',
 'pill': '<rect x="3" y="8" width="18" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M9.2 9.2l5.6 5.6"/>',
 'bag': '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V5a3 3 0 0 1 6 0v2M12 11v5M9.5 13.5h5"/>',
 'woman': '<circle cx="12" cy="6" r="3"/><path d="M12 9c-3 0-4 3-4 5h8c0-2-1-5-4-5zM10 14v7M14 14v7"/>',
})
ALL = ['C', 'F40', 'M40', 'EF', 'EM']; P40 = ['F40', 'M40', 'EF', 'EM']; EXC = ['EF', 'EM']
cu_groups = [
 ('Consultations', [('Doctor consultation', ALL), ('Dietitian consultation', EXC), ('Dental consultation', EXC)]),
 ('Infection screening', [('Hepatitis B (HBsAg) rapid test', ALL), ('Hepatitis C (HCV) rapid test', ALL), ('HIV rapid test', ALL), ('Malaria (rapid test, thick smear)', ALL)]),
 ('Blood and urine', [('Full blood count', ALL), ('ESR (sedimentation rate)', ALL), ('Urinalysis', ALL), ('Stool occult blood', P40)]),
 ('Diabetes and thyroid', [('Fasting blood glucose', ALL), ('HbA1c', EXC), ('Insulin', EXC), ('TSH', ALL), ('Free T4', ALL)]),
 ('Kidney and liver', [('Urea', ALL), ('Creatinine', ALL), ('Uric acid', P40), ('ALT', ALL), ('AST', ALL), ('Total protein', EXC), ('Albumin', EXC)]),
 ('Cholesterol', [('Total cholesterol', ALL), ('Triglycerides', ALL), ('LDL cholesterol', ALL), ('HDL cholesterol', ALL)]),
 ('Minerals and vitamins', [('Calcium', ALL), ('Potassium', ALL), ('Sodium', P40), ('Phosphorus', EXC), ('Ferritin', EXC), ('Vitamin D', ALL)]),
 ('Imaging and heart', [('ECG', ALL), ('Chest X-ray', ALL), ('Abdominal and pelvic ultrasound', ALL), ('Echocardiography (transthoracic)', EXC), ('Mammography (both breasts)', ['F40', 'EF']), ('Breast ultrasound', ['EF'])]),
 ('Cancer screening', [('Pap smear', ['F40', 'EF']), ('PSA (prostate)', ['M40', 'EM']), ('CEA', EXC), ('CA 15-3', ['EF'])]),
]
cu_pk = [('M40', 'Comprehensive 40+', 'Men', 'Adds a PSA prostate test and more.', '40+'),
         ('EM', 'Exclusive', 'Men', 'Our most complete check-up for men.', 'Exclu&shy;sive'),
         ('F40', 'Comprehensive 40+', 'Women', 'Adds Pap smear, mammography and more.', '40+'),
         ('EF', 'Exclusive', 'Women', 'Our most complete check-up for women.', 'Exclu&shy;sive'),
         ('C', 'Comprehensive', 'Everyone', 'A complete yearly picture of your health.', 'Compre&shy;hensive')]
def cu_count(k): return sum(1 for g, rs in cu_groups for n, ks in rs if k in ks)
cu_yes = '<span class="nzm-cu__yes" aria-label="Included">✓</span>'
cu_no = '<span class="nzm-cu__no" aria-label="Not included">–</span>'
cu_table = '<table class="nzm-cu__table" aria-label="Check-up packages compared"><thead><tr><th scope="col" class="nzm-cu__testcol">Test</th>%s</tr></thead>%s</table>' % (
  ''.join('<th scope="col"><small><span class="nzm-cu__l">%s</span><span class="nzm-cu__s">%s</span></small><span class="nzm-cu__l">%s</span><span class="nzm-cu__s">%s</span></th>' % (w, 'All' if w == 'Everyone' else w, n, sh) for k, n, w, d, sh in cu_pk),
  ''.join('<tbody><tr class="nzm-cu__grp"><th colspan="6" scope="colgroup"><span>%s</span></th></tr>' % g + ''.join('<tr><th scope="row">%s</th>%s</tr>' % (n, ''.join('<td>%s</td>' % (cu_yes if k in ks else cu_no) for k, *_ in cu_pk)) for n, ks in rs) + '</tbody>' for g, rs in cu_groups))
cu_prep = [('fast', 'Fast for at least 6 hours', 'before your appointment.'),
        ('file', 'Bring previous reports', 'and any medical documents you have.'),
        ('noalc', 'No alcohol or hard exercise', 'for at least 24 hours before.'),
        ('pill', 'Pause non-prescribed vitamins', 'and supplements 48 hours before.'),
        ('bag', 'Bring your current medicines', 'so your doctor can see them.'),
        ('woman', 'Tell us if you might be pregnant', 'before any test or X-ray.'),
        ('calendar', 'Avoid your period', 'female patients: book for a day outside menstruation.')]
pages['checkup'] = html('''<div class="nzm-cu-intro alignwide">
<div><p class="nzm-cu__eyebrow">Why have a check-up?</p><h2>Early detection means more successful treatment</h2>
<p class="nzm-lead">Regular check-ups identify risk factors, detect disease early and catch complications of chronic illness before they progress.</p>
<p>Medical counselling during a check-up can also help change habits such as smoking, alcohol use and an unhealthy diet.</p>
<p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Book a Check-up</a><a class="nzm-btn nzm-btn--ghost" href="#packages">See the packages</a></p></div>
<aside class="nzm-cu__note"><span class="nzm-cu__big">1–2×</span><strong>a year</strong><p>The sooner a disease is noticed, the higher the success rate of treatment. Protect your health with a check-up once or twice a year, as your doctor advises.</p></aside>
</div>''' % WA) + \
 head('Before your check-up', 'A little preparation gives faster, more reliable results') + \
 html('<div class="nzm-cu-prep alignwide">%s</div>' % ''.join('<div class="nzm-cu-prep__item"><span class="nzm-cu-prep__ico">%s</span><div><strong>%s</strong><span>%s</span></div></div>' % (svg(i), t, d) for i, t, d in cu_prep)) + \
 html('<div id="packages"></div>') + head('Check-up packages', 'Every package starts with a doctor consultation. The 40+ and Exclusive packages add tests that matter more with age.') + \
 html('<div class="nzm-cu-pk alignwide">%s</div>' % ''.join('<div class="nzm-cu-pk__card%s"><span class="nzm-cu-pk__who">%s</span><h3>%s</h3><p>%s</p><div class="nzm-cu-pk__count"><b>%d</b> tests and consultations</div></div>' % (' nzm-cu-pk__card--top' if k in EXC else '', w, n, d, cu_count(k)) for k, n, w, d, sh in cu_pk)) + \
 html('<h3 class="nzm-cu__title alignwide">Compare what is included</h3><div class="nzm-cu__wrap alignwide">' + cu_table + '</div>') + \
 mcta('Book your check-up', 'Check-ups can be done on the day you visit. Message us to plan yours.', 'Book a Check-up', WA, ('Find a Doctor', '/doctors/'))

# ---------- Telemedicine ----------
pages['telemedicine'] = intro('Nizamiye Telemedicine', 'Expert care from the comfort of your home',
  'Our telemedicine service lets you consult our specialist physicians remotely – convenient, efficient access to our medical expertise wherever you are, including for international patients.') + \
 grid([card('video', 'Initial consultations', 'Speak to a specialist by video before you travel or visit.'),
       card('refresh', 'Follow-up appointments', 'Keep up with your care after treatment without an extra journey.'),
       card('file', 'Second opinions', 'Get an expert view on a diagnosis or treatment plan.')]) + \
 mcta('Book a telemedicine consultation', 'Your health and well-being are our top priorities – we are here to support you every step of the way.', 'Book for Telemedicine', WA, ('International Patients', '/nizamiye-international/'))

# ---------- International patients ----------
pages['nizamiye-international'] = intro('International Department', 'Exceptional care for patients from around the globe',
  'Our team of multilingual professionals makes your experience seamless and comfortable, with personal care and support throughout your medical journey.') + \
 grid([card('video', 'Telemedicine', 'Consult our physicians remotely for initial consultations, follow-ups or second opinions.</p><p><a class="nzm-card__link" href="/telemedicine/">About telemedicine →</a>'),
       card('car', 'Transportation', 'We help with all transport needs, including airport transfers and local travel, so you arrive safely and can focus on your health.'),
       card('bed', 'Accommodation', 'Help with accommodation for every preference and budget – partner hotels and on-campus lodging.</p><p><a class="nzm-card__link" href="/accommodation/">About accommodation →</a>')]) + \
 html('<div class="nzm-band nzm-band--box alignwide nzm-center"><h2>Choose Nizamiye Hospital</h2><p class="nzm-promise">Experience the excellence and compassion that set us apart. Your health and well-being are our top priorities.</p></div>') + \
 mcta('Contact the International Department', 'Tell us about your plans and we will help you arrange your visit.', 'Contact Int’l Department', WA, ('Find a Doctor', '/doctors/'))

# ---------- Rooms & Suites ----------
U = '/wp-content/uploads/2025/05/'
def room(img, title, text, tags):
    return '<article class="nzm-room"><img src="%s%s.jpg" alt="%s at Nizamiye Hospital" loading="lazy" width="1024" height="683"><div><h3>%s</h3><p>%s</p><p class="nzm-room__tags">%s</p></div></article>' % (U, img, title, title, text, ''.join('<span>%s</span>' % t for t in tags))
B, AC, W, WC = 'Hospital bed', '24/7 air conditioning', 'Wardrobe', 'Private bathroom'
rooms_p = [room('SmallBedSingleRoom', 'Small Bed Single Room', 'A cosy, well-equipped room for a comfortable stay.', ['Adjustable bed', AC, W, WC]),
  room('SingleBigRoom', 'Big Bed Single Room', 'Designed for comfort and privacy, with an advanced hospital bed.', ['Advanced bed', AC, W, WC]),
  room('DoubleBedRoom', 'Double Room', 'Two patients with equal comfort and privacy, each bed with its own controls.', ['2 beds', AC, 'Shared wardrobe', WC]),
  room('VIPRoom', 'VIP Room', 'Enhanced privacy and luxury for a premium stay.', [B, AC, 'Spacious wardrobe', WC]),
  room('KingRoom', 'King Room', 'Our most exclusive, spacious room for utmost privacy and care.', ['State-of-the-art bed', AC, 'Expansive wardrobe', 'Premium bathroom'])]
rooms_e = [room('AngioRoom', 'Angio Room', 'Equipped with the medical technology for angiography procedures.', [B, AC]),
  room('EmergencyRoom', 'Emergency Room', 'Ready for immediate medical attention, focused on urgent treatment.', [B, AC]),
  room('EmergencyVIP', 'Emergency VIP Room', 'Immediate and private medical attention.', [B, AC]),
  room('LaborRoom', 'Delivery Room', 'Private, hygienic and fully equipped for labour and childbirth, with an adjustable delivery bed, vital monitoring and emergency equipment.', ['Delivery bed', 'Monitoring', AC]),
  room('ChemoteraphyRoom', 'Chemotherapy Room', 'A calm, supportive space for cancer treatment, monitored by trained oncology staff.', ['Recliner or bed', 'Infusion systems', AC]),
  room('RecoveryRoom', 'Recovery Room', 'A quiet, comfortable space for recovery after surgery.', ['Adjustable bed', AC])]
rooms_i = [room('NeoICU-2', 'Baby ICU', 'Neonatal intensive care with beds designed for babies.', ['Neonatal bed', AC]),
  room('NeoICU', 'Baby Incubator ICU', 'Advanced incubator systems for an optimal neonatal care environment.', ['Incubators', AC]),
  room('AdultICU-1', 'Adult ICU', 'Fully equipped for critical, life-saving care.', ['Critical-care bed', AC]),
  room('KVCIcu', 'KVC ICU (Cardiovascular)', 'For patients recovering from heart-related procedures.', ['Specialised bed', AC]),
  room('HDU-2', 'High Dependency Unit', 'An elevated level of care for critically ill patients.', ['Advanced bed', AC]),
  room('IsolationICU', 'Isolation ICU', 'Intensive care with systems that maintain isolation protocols.', ['Isolation systems', AC])]
def roomgrid(r): return html('<div class="nzm-rooms alignwide">%s</div>' % ''.join(r))
pages['rooms-and-suits'] = intro('Rooms & Suites', 'Thoughtfully designed for every patient’s needs',
  'From premium King and VIP rooms to specialised intensive care, emergency and recovery units, every space is designed for exceptional care, comfort, professionalism and compassion at every stage of treatment.') + \
 head('Patient rooms', 'Comfort and privacy during your stay') + roomgrid(rooms_p) + \
 head('Emergency and procedure rooms', 'Equipped for immediate and specialised treatment') + roomgrid(rooms_e) + \
 head('Intensive care', 'Critical care for babies and adults') + roomgrid(rooms_i) + \
 mcta('Plan your stay', 'Ask us about room availability for your admission.', 'Contact Us', WA, ('Visiting Hours', '/visiting-hours/'))

# ---------- Accommodation ----------
pages['accommodation'] = intro('Accommodation', 'A comfortable stay, close to your care',
  'We help with accommodation to suit different preferences and budgets, so your medical journey is as stress-free as possible.') + \
 grid([card('bed', 'Partner hotels', 'We work with local hotels to find a comfortable, convenient place to stay.'),
       card('pin', 'On-campus lodging', 'On-campus options keep you close to the hospital during treatment.'),
       card('heart', 'Every budget', 'Tell us your needs and we will help you choose what suits you.')]) + \
 mcta('Need help with accommodation?', 'Contact us and our team will help you arrange your stay.', 'Contact Us', WA, ('International Patients', '/nizamiye-international/'))

# ---------- Visiting hours ----------
I.update({
 'icu': '<path d="M3 12h4l2-5 4 10 2-5h6"/>',
 'quiet': '<path d="M11 5L6 9H2v6h4l5 4z"/><path d="M22 9l-6 6M16 9l6 6"/>',
 'team': '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5"/>',
})
VH0, VH1 = 12, 20   # timeline from 12 noon to 8 PM
def vbar(a, b): return 'left:%.2f%%;width:%.2f%%' % ((a - VH0) * 100 / (VH1 - VH0), (b - a) * 100 / (VH1 - VH0))
def hlabel(h): return '%d %s' % (h - 12 if h > 12 else h, 'PM' if h >= 12 else 'AM')
pages['visiting-hours'] = html('''<div class="nzm-vh alignwide">
<div><p class="nzm-cu__eyebrow">Plan your visit</p><h2>Visit your loved ones at the right time</h2>
<p class="nzm-lead">Family and friends are welcome during the hours below. Visiting within these times lets patients rest and receive care.</p></div>
<div class="nzm-vh__cards">
<div class="nzm-vh__card"><span class="nzm-vh__ico">%s</span><div><span class="nzm-vh__label">Wards</span><strong class="nzm-vh__time">4:00 – 7:00 <small>PM</small></strong><span class="nzm-vh__sub">Every day</span></div></div>
<div class="nzm-vh__card nzm-vh__card--dark"><span class="nzm-vh__ico">%s</span><div><span class="nzm-vh__label">ICU (Intensive Care Unit)</span><strong class="nzm-vh__time">3:00 – 5:00 <small>PM</small></strong><span class="nzm-vh__sub">Every day</span></div></div>
</div></div>''' % (svg('bed'), svg('icu'))) + \
 head('Visiting times through the day', 'See at a glance when each area is open to visitors') + \
 html('''<div class="nzm-tl alignwide" role="img" aria-label="Wards open to visitors 4 to 7 PM; ICU 3 to 5 PM">
<div class="nzm-tl__row"><span class="nzm-tl__name">Wards</span><div class="nzm-tl__track"><span class="nzm-tl__bar" style="%s">4 – 7 PM</span></div></div>
<div class="nzm-tl__row"><span class="nzm-tl__name">ICU</span><div class="nzm-tl__track"><span class="nzm-tl__bar nzm-tl__bar--dark" style="%s">3 – 5 PM</span></div></div>
<div class="nzm-tl__row"><span class="nzm-tl__name"></span><div class="nzm-tl__track nzm-tl__track--scale">%s</div></div>
</div>''' % (vbar(16, 19), vbar(15, 17), ''.join('<span style="left:%.2f%%">%s</span>' % ((h - VH0) * 100 / (VH1 - VH0), hlabel(h)) for h in range(VH0, VH1 + 1, 2)))) + \
 head('When you visit', 'A few things that help every patient') + \
 html('<div class="nzm-vh__tips alignwide">%s</div>' % ''.join('<div class="nzm-vh__tip"><span class="nzm-cu-prep__ico">%s</span><h3>%s</h3><p>%s</p></div>' % (svg(i), t, d) for i, t, d in [
   ('quiet', 'Keep it peaceful', 'Help us keep a calm, restful environment for every patient.'),
   ('team', 'Follow our team', 'Please follow hospital guidelines and the instructions of our medical team.'),
   ('refresh', 'Times can change', 'Visiting may be adjusted for a patient’s condition or special medical needs.')])) + \
 mcta('Questions about your visit?', 'Call us or send a message and we will be happy to help.', 'Contact Us', WA, ('Get directions', '/contact/'))

# ---------- Patient rights ----------
pages['patients-right'] = intro('Patient rights', 'Your rights and responsibilities as our patient',
  'We are here to advise you on staying healthy and to help you recover if you become ill. We work together best when we know what to expect from each other.') + \
 html('<div class="nzm-cardgrid nzm-cardgrid--two alignwide">%s%s</div>' % (
   '<div class="nzm-card">%s<h3>Good quality healthcare and fair treatment</h3>%s</div>' % (ic('shield'), checks(['You have the right to expect good quality healthcare.', 'You have the right to be treated with respect for your beliefs, privacy and dignity.'])),
   '<div class="nzm-card">%s<h3>Access to your medical records</h3>%s</div>' % (ic('file'), checks(['You must be told about your health without having to ask.', 'You have the right to refuse a medical report.', 'You can ask for an interpreter if a healthcare professional does not speak your language, or you cannot be understood because of a speech or sensory disorder.', 'You can examine your own medical records and ask for a correction if something is wrong.'])))) + \
 head('Your right to understand', 'You have the right to know and understand') + \
 html('<div class="nzm-prep alignwide">%s</div>' % checks(['Our assessment of your medical problem', 'What tests are being done and why', 'The risks of any test or procedure', 'Alternatives to procedures and their risks', 'Whether any procedure is experimental or part of research', 'The recommended treatment, its side effects and risks', 'The prospects for resolving your problem', 'The charges for your care and what they mean', 'Our payment policies'], 'nzm-checks--grid')) + \
 html('<div class="nzm-band nzm-band--box alignwide"><div class="nzm-center"><h2>Remember</h2><p class="nzm-promise">Being a good healthcare consumer does not mean being a silent partner.</p></div><div class="nzm-tiles"><div><b>Ask</b><span>when you have questions</span></div><div><b>Speak up</b><span>when you have problems</span></div><div><b>Share</b><span>your appreciation when you like what happens</span></div></div></div>') + \
 mcta('Share a complaint, compliment or suggestion', 'If you feel your rights have not been respected, let us know.', 'Give Feedback', '/feedback/')

# ---------- Patient liaisons ----------
pages['patient-liaisons-hostess'] = intro('Patient Liaisons / Hostess', 'A warm welcome from the moment you arrive',
  'Our dedicated team greets you with a friendly smile and makes sure you feel welcome and comfortable throughout your visit.') + \
 html('<div class="nzm-cardgrid nzm-cardgrid--two alignwide">%s</div>' % ''.join([
   card('flask', 'Test and analysis results', 'Our system tracks all test and analysis results, so you receive the information you need promptly and accurately.'),
   card('calendar', 'Appointment scheduling', 'We make booking as convenient as possible, minimising waiting times and ensuring timely access to our services.'),
   card('compass', 'Guidance around the hospital', 'Our staff help you find your way around our facilities and reach the services you need.'),
   card('phone', 'Communication between departments', 'We coordinate between departments so your healthcare needs are addressed promptly and completely.')])) + \
 mcta('We are here to help', 'Speak to our team before or during your visit.', 'Contact Us', WA, ('Visiting Hours', '/visiting-hours/'))

# ---------- Vaccination ----------
pages['vaccination'] = intro('Vaccinations', 'International certificate of vaccination and travel health',
  'Important information about the international vaccination certificate, protection against malaria and staying healthy when you travel.') + \
 html('<div class="nzm-cardgrid nzm-cardgrid--two alignwide">%s%s</div>' % (
   '<div class="nzm-card">%s<h3>Requirements for validity</h3>%s</div>' % (ic('shield'), checks(['Valid only if the vaccine or prophylaxis is approved by the World Health Organization.', 'Must be signed by the supervising clinician – a medical practitioner or other authorised health worker – and bear the administering centre’s official stamp. The stamp does not replace the signature.', 'Any amendment, erasure or incomplete part may make it invalid.', 'Valid until the date indicated for the particular vaccination or prophylaxis.', 'Must be completed in English or French, and may also be completed in another language on the same document.'])),
   '<div class="nzm-card">%s<h3>Information for travellers</h3><p>Travellers often meet diseases that are rare or absent at home. Ask your doctor or health department how to protect yourself before you go.</p><p>Besides yellow fever vaccination, which some countries require for entry, protection may be advisable against malaria, polio, infectious hepatitis, diphtheria, tetanus and typhoid fever. Also consider unusual climates, mental strain, poor hygiene, insects and animals, and injuries.</p><p>Tell your doctor about any travel in the previous twelve months if you fall ill after returning.</p></div>' % ic('plane'))) + \
 html('<div class="nzm-note alignwide"><h3>Yellow fever</h3><p>Under the International Health Regulations (2005), yellow fever is the only disease for which proof of vaccination or prophylaxis may be required for entry to a country. When giving this vaccine, the clinician must write “Yellow Fever” in the space provided on the certificate. The same certificate will be used if the Regulations are amended or the World Health Organization designates another disease.</p></div>') + \
 html('<div class="nzm-warn alignwide"><span class="nzm-ico">%s</span><div><h3>Protection against malaria</h3><p>Malaria is serious and sometimes fatal, and remains common in many tropical and subtropical countries. There is no vaccine, but you can protect yourself from mosquito bites with nets and repellents, and antimalarial tablets may help. Ask your doctor or a specialised institution for advice, or see the latest WHO booklet “International Travel and Health”.</p><p><strong>No method gives complete protection.</strong> Suspect falciparum malaria if you develop a fever from one week after first possible exposure up to three months (rarely later) after the last. Seek medical attention immediately and tell your doctor you have been in a malaria area.</p></div></div>' % svg('alert')) + \
 head('Information for physicians') + \
 html('<div class="nzm-prep alignwide">%s</div>' % checks(['Record vaccination dates as day, month (in letters), year – for example, 1 January 2018.', 'If vaccination is medically contraindicated, give the traveller a written opinion for health authorities to consider.', 'Country certificate requirements are published by WHO in “International Travel and Health”; designated yellow fever centres are listed by local or national health offices.', 'Always consider that your patient may have a travel-associated illness.'])) + \
 mcta('Planning to travel?', 'Speak to our doctors about the vaccinations and protection you need.', 'Contact Us', WA)

# ---------- FAQ ----------
I['siren'] = '<path d="M7 18v-6a5 5 0 0 1 10 0v6"/><path d="M5 21h14M12 2v2M4.2 5.2l1.4 1.4M19.8 5.2l-1.4 1.4"/>'
def q(question, answer): return '<details class="nzm-fq__item" data-nzm-faq-item><summary><span>%s</span><span class="nzm-fq__plus" aria-hidden="true"></span></summary><div class="nzm-fq__a">%s</div></details>' % (question, answer)
def fchips(xs): return '<ul class="nzm-fq__chips">%s</ul>' % ''.join('<li>%s</li>' % x for x in xs)
faq_groups = [
 ('Appointments and check-ups', [
   q('Can I book an appointment?', '<p>We don’t have an appointment system yet, but you can see a doctor on the day you visit. We have two or more doctors in every department, so waiting times are short.</p>'),
   q('Can I do a check-up test today?', '<p>Yes – you can do a check-up test on the day you visit the hospital. <a href="/checkup/">See our check-up packages</a>.</p>'),
   q('Are doctors available on Sundays?', '<p>Our working days are Monday to Saturday – weekdays 9 am to 5 pm and Saturdays 9 am to 2 pm. Emergency doctors and staff work 24/7.</p>')]),
 ('Location and contact', [
   q('Where is the hospital located?', '<p>Plot 113, Sector S, Cadastral Zone, Life Camp, Abuja, Nigeria. <a href="/contact/">Get directions</a>.</p>'),
   q('How can I contact you?', '<p>Call or text <a href="tel:+2348056339444">0805 633 9444</a>, or see all our details on the <a href="/contact/">Contact page</a>.</p>')]),
 ('Insurance', [
   q('Which insurance do you accept?', '<p><strong>International insurance</strong></p>' + fchips(['BUPA', 'Allianz', 'Cigna', 'Henner', 'Aetna', 'Healix', 'NextCare Health', 'DavidShield', 'Eurocentre', 'MSH']) + '<p><strong>Local insurance</strong></p>' + fchips(['United Health Care', 'Liberty Blue / Total Health Trust (GE, Ericsson and Elite staff only)', 'Precious Healthcare']))]),
 ('Maternity', [
   q('What is your antenatal and delivery rate?', '<p>Our antenatal and delivery rate at Nizamiye Hospital stands at 99%.</p>')]),
]
pages['faq'] = html('''<div class="nzm-fq-intro alignwide">
<div><p class="nzm-cu__eyebrow">Help centre</p><h2>Questions? We have answers</h2>
<p class="nzm-lead">Find quick answers about appointments, check-ups, insurance and how to reach us.</p>
<label class="nzm-fq__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search the questions</span><input type="search" placeholder="Search questions, e.g. insurance" data-nzm-faq-search></label></div>
<aside class="nzm-fq-hours"><p class="nzm-fq-hours__title">Opening hours</p>
<div class="nzm-fq-hours__row"><span>Monday – Friday</span><strong>9:00 AM – 5:00 PM</strong></div>
<div class="nzm-fq-hours__row"><span>Saturday</span><strong>9:00 AM – 2:00 PM</strong></div>
<div class="nzm-fq-hours__row"><span>Sunday</span><strong>Closed</strong></div>
<div class="nzm-fq-hours__em"><span class="nzm-fq-hours__ico">%s</span><div><strong>Emergency: open 24/7</strong><span>Our emergency doctors and staff work around the clock.</span></div></div></aside>
</div>''' % svg('siren')) + \
 html('<div class="nzm-fq alignwide">%s<p class="nzm-fq__none" data-nzm-faq-none hidden>No question matches your search. Call us on <a href="tel:+2348056339444">0805 633 9444</a> and we will help.</p></div>' % ''.join('<section class="nzm-fq__group" data-nzm-faq-group><h2>%s</h2>%s</section>' % (g, ''.join(items)) for g, items in faq_groups)) + \
 mcta('Still have a question?', 'Our support team is here to help. Reach us on WhatsApp, Instagram or Facebook.', 'Message Us', WA, ('Instagram', 'https://www.instagram.com/nizamiye_hospital/'))

# ---------- Feedback ----------
def cinfo(icon, label, value): return '<li><span class="nzm-ico">%s</span><span><strong>%s</strong>%s</span></li>' % (svg(icon), label, value)
MAPS = 'https://www.google.com/maps/dir//Nizamiye+Hospital+394W%2BMQ4+Cadastral+Zone,+Life+Camp+Abuja+900108,+Federal+Capital+Territory/@9.0594898,7.3907354,14z'
FB_WA = 'https://wa.me/2348056339444'   # main WhatsApp number
I.update({'moon': '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>'})
def nshift(icon, who, when, num, tel, key):
    return '<div class="nzm-shift" data-nzm-shift="%s"><span class="nzm-shift__ico">%s</span><div><span class="nzm-shift__now">On duty now</span><strong>%s</strong><span class="nzm-shift__when">%s</span><a href="tel:%s">%s</a></div></div>' % (key, svg(icon), who, when, tel, num)
fb_types = [('compliment', 'Compliment'), ('suggestion', 'Suggestion'), ('complaint', 'Complaint')]
pages['feedback'] = html('''<div class="nzm-cu-intro alignwide">
<div><p class="nzm-cu__eyebrow">Your voice matters</p><h2>We would love to hear from you</h2>
<p class="nzm-lead">Share a compliment, complaint or suggestion with the Nizamiye Group of Hospitals. Every message is read by our management team.</p>
<p class="nzm-cta__btns"><a class="nzm-btn" href="#feedback-form">Write to us</a></p></div>
<div class="nzm-shifts"><p class="nzm-shifts__title">Speak to a shift manager</p>%s%s</div>
</div>''' % (nshift('sun', 'Day Shift Manager', 'Before 5:00 PM', '+234 811 695 0787', '+2348116950787', 'day'), nshift('moon', 'Night Shift Manager', 'After 5:00 PM', '+234 706 999 9298', '+2347069999298', 'night'))) + \
 html('''<div class="nzm-fb alignwide" id="feedback-form">
<div class="nzm-fb__head"><p class="nzm-cu__eyebrow">Feedback form</p><h2>Share your experience</h2><p>When you press send, WhatsApp opens with your message ready – just press send there.</p></div>
<form class="nzm-fb__form" data-nzm-feedback data-wa="%s">
<fieldset class="nzm-fb__types"><legend>What would you like to share?</legend>%s</fieldset>
<div class="nzm-fb__grid">
<label><span>Your name</span><input type="text" name="name" autocomplete="name" required></label>
<label><span>Phone or email</span><input type="text" name="contact" autocomplete="email" placeholder="So we can reply"></label>
<label><span>Department or service</span><input type="text" name="dept" placeholder="For example, Emergency"></label>
<label><span>Date of your visit</span><input type="date" name="date"></label>
</div>
<label class="nzm-fb__msg"><span>Your message</span><textarea name="message" rows="6" required placeholder="Tell us what happened"></textarea></label>
<div class="nzm-fb__actions"><button type="submit" class="nzm-btn">Send on WhatsApp</button><span class="nzm-fb__note">Please don’t include card numbers or other sensitive details.</span></div>
</form>
</div>''' % (FB_WA, ''.join('<label class="nzm-fb__type"><input type="radio" name="type" value="%s"%s><span>%s</span></label>' % (n, ' checked' if n == 'suggestion' else '', l) for n, l in fb_types))) + \
 head('Other ways to reach us', 'We are always listening') + \
 html('<div class="nzm-vh__tips alignwide">%s</div>' % ''.join('<div class="nzm-vh__tip"><span class="nzm-cu-prep__ico">%s</span><h3>%s</h3><p>%s</p></div>' % (svg(i), t, d) for i, t, d in [
   ('phone', 'Call us', '<a href="tel:+2348166666023">+234 816 666 6023</a><br><a href="tel:+2348056339444">+234 805 633 9444</a>'),
   ('chat', 'WhatsApp us', '<a href="%s">+234 805 633 9444</a><br>Our quickest way to reply' % FB_WA),
   ('mail', 'Email us', '<a href="mailto:info@nizamiye.ng">info@nizamiye.ng</a>')]))

# ---------- Contact ----------
I['clock'] = '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'
I['globe'] = '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>'
U26 = '/wp-content/uploads/2026/12/'
main_list = ''.join([
  cinfo('pin', 'Address', '<a href="%s">Plot 113, Sector S, Cadastral Zone, Life Camp, Abuja, Nigeria</a>' % MAPS),
  cinfo('phone', 'Phone', '<a href="tel:+2348166666023">+234 816 666 6023</a><br><a href="tel:+2348056339444">+234 805 633 9444</a> (24/7 emergency)'),
  cinfo('chat', 'WhatsApp', '<a href="%s">Chat with us on WhatsApp</a>' % WA),
  cinfo('mail', 'Email', '<a href="mailto:info@nizamiye.ng">info@nizamiye.ng</a>'),
  cinfo('clock', 'Opening hours', 'Emergency, pharmacy and admissions: 24 hours, 7 days a week<br>Clinics: Monday–Friday 9 am–5 pm, Saturday 9 am–2 pm')])
def branch(img, name, place, lines, site='', flag=''):
    body = ''.join('<li><span class="nzm-br__ico">%s</span><span>%s</span></li>' % (svg(i), t) for i, t in lines)
    return '<article class="nzm-br"><div class="nzm-br__media"><img src="%s" alt="%s" loading="lazy"><span class="nzm-br__flag">%s</span></div><div class="nzm-br__body"><h3>%s</h3><p class="nzm-br__place">%s</p><ul>%s</ul>%s</div></article>' % (img, name, flag, name, place, body, ('<a class="nzm-br__link" href="%s">Visit website →</a>' % site) if site else '')
branches = ''.join([
  branch(U26 + 'nizamiye-exclusive-clinics-asokoro-1600-768x431.webp', 'Nizamiye Exclusive Clinics', 'Asokoro, Abuja', [('pin', '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'), ('phone', '<a href="tel:+2348131475461">+234 813 147 5461</a>')], 'https://asokoro.nizamiye.ng/', 'Nigeria'),
  branch('/wp-content/uploads/2025/10/main_beauty-1000x430-1.avif', 'Nizamiye Beauty Clinic', 'Asokoro, Abuja', [('pin', '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'), ('phone', '<a href="tel:+2349123333376">+234 912 333 3376</a>')], 'https://beauty.nizamiye.ng/', 'Nigeria'),
  branch(U26 + 'andersons-hospital-port-harcourt-1600-768x552.webp', 'Anderson’s Hospital', 'Port Harcourt, Nigeria', [('pin', '3-5 Amaji Street, New GRA, Port Harcourt'), ('phone', '<a href="tel:+2348131821516">+234 813 182 1516</a>')], 'https://andersonshospital.com/', 'Nigeria'),
  branch(U26 + 'nile-international-hospital-1600-768x574.webp', 'Nile International Hospital', 'Jinja, Uganda', [('pin', 'Scott Road, Plot 2-16, Walukuba, Jinja'), ('phone', '<a href="tel:+256706202590">+256 706 202 590</a>'), ('mail', '<a href="mailto:info@nih.co.ug">info@nih.co.ug</a>')], 'https://nih.co.ug/', 'Uganda'),
  branch(U26 + 'afya-international-hospital-1600-768x611.webp', 'AFYA International Hospital', 'Malindi, Kenya', [('pin', 'Malindi, Kenya')], '', 'Kenya')])
pages['contact'] = html('''<div class="nzm-ct alignwide">
<div class="nzm-ct__card"><p class="nzm-tag">Main point of contact</p><h2>Nizamiye Hospital, Abuja</h2>
<p class="nzm-ct__lead">Call, message or visit us – our team will gladly help with appointments, questions and directions for any of our hospitals and clinics.</p>
<ul class="nzm-contact-list">%s</ul>
<div class="nzm-ct__actions"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="tel:+2348056339444">Call now</a><a class="nzm-btn nzm-btn--ghost" href="%s">Directions</a></div>
<p class="nzm-social-row"><a href="https://www.instagram.com/nizamiye_hospital/">Instagram</a><a href="https://www.facebook.com/NizamiyeHospital">Facebook</a><a href="https://www.youtube.com/@nizamiyehospital">YouTube</a><a href="https://www.linkedin.com/company/nizamiyehospital">LinkedIn</a><a href="https://x.com/NizamiyeHospitl">X (Twitter)</a></p></div>
<div class="nzm-ct__photo"><img src="%snizamiye-hospital-abuja-1600.webp" alt="Nizamiye Hospital building, Life Camp, Abuja" loading="lazy"><span class="nzm-ct__badge"><span class="nzm-ct__badgeico">%s</span><span><strong>Emergency 24/7</strong>+234 805 633 9444</span></span></div>
</div>''' % (main_list, WA, MAPS, U26, svg('phone'))) + \
  html('<div class="nzm-map alignwide"><iframe data-nzm-map loading="lazy" title="Map to Nizamiye Hospital, Life Camp, Abuja" src="https://maps.google.com/maps?q=Nizamiye%%20Hospital%%2C%%20Life%%20Camp%%2C%%20Abuja&amp;z=15&amp;output=embed" allowfullscreen></iframe><div class="nzm-map__blocked"><span class="nzm-map__ico">%s</span><p><strong>The map is hidden by your cookie settings</strong>Google Maps sets its own cookies, so we only show it if you allow it.</p><p class="nzm-map__btns"><button type="button" class="nzm-btn cmplz-accept-service" data-service="google-maps">Show the map</button><a class="nzm-btn nzm-btn--ghost" href="%s">Open in Google Maps</a></p></div></div>' % (svg('pin'), MAPS)) + \
  head('Our hospitals and clinics', 'Contact a branch directly – or call the main hospital and we will connect you') + \
  html('<div class="nzm-brs alignwide">%s</div>' % branches)

# ---------- Insurance (list from NIZAMIYE_INSURANCE_LIST.xlsx, names tidied) ----------
INSURERS = ['Allianz', 'Ally Healthcare', 'Aman Health HMO', 'Avon', 'Cigna International', 'DavidShield', 'Eurocenter',
            'GGA (Groupement de Gestion et d’Assurance)', 'Healix International', 'Henner', 'Hygeia', 'International SOS', 'Leadway',
            'MetroHealth Insurance', 'MSH International', 'MSO – Aetna', 'MSO – Bupa', 'MSO – Cigna', 'NextCare', 'NEM Health Limited',
            'Precious Health Care Ltd', 'Tertiary Education Trust Fund (TETFund)', 'Total Health Trust', 'United Healthcare',
            'World Health Organization (WHO)']
def mono(n):
    for k, v in (('WHO', 'WHO'), ('GGA', 'GGA'), ('TETFund', 'TET'), ('International SOS', 'SOS')):
        if k in n: return v
    w = [x for x in n.replace('–', ' ').replace('(', ' ').split() if x[:1].isalpha()]
    return (w[0][:2] if len(w) == 1 else w[0][0] + w[1][0]).upper() if not n.startswith('MSO') else 'MSO'
I['building'] = '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>'
I['flag'] = '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>'
I['landmark'] = '<path d="M3 21h18M5 18h14M6 18v-7M10 18v-7M14 18v-7M18 18v-7M3 10l9-6 9 6z"/>'
I['wallet'] = '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M16 13h2M3 10h18M6 6l9-3 1 3"/>'
I['handshake'] = '<path d="M2 12l4-4 4 2 3-2 3 2 4-2 2 2"/><path d="M7 13l3 3a1.5 1.5 0 0 0 2-2M10 16l2 2a1.5 1.5 0 0 0 2-2l-1-1M13 17l1 1a1.5 1.5 0 0 0 2-2l-3-3"/>'
I['idcard'] = '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2.5"/><path d="M13 10h5M13 14h4"/>'
I['check2'] = '<path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/>'
pages['insurance'] = intro('Insurance', 'Use your health insurance at Nizamiye Hospital',
    'We work with %d Nigerian HMOs and international insurers, as well as companies, embassies, government bodies and foundations – so you can focus on getting better. Find your insurer below, and talk to our patient team if you have any questions about your cover.' % len(INSURERS)) + \
  head('Insurers we work with', 'Search for your insurer or HMO') + \
  html('<div class="nzm-ins alignwide"><label class="nzm-dir__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search insurers</span><input type="search" placeholder="Search %d insurers, e.g. Leadway, Bupa" data-nzm-ins-search></label><ul class="nzm-ins__grid">%s</ul><p class="nzm-ins__none" hidden>Your insurer isn’t on this list. Message us on WhatsApp or call 0805 633 9444 – we may still be able to help, and you can always pay for your care directly.</p></div>' % (
      len(INSURERS), ''.join('<li data-nzm-ins-item="%s"><span class="nzm-ins__mono" aria-hidden="true">%s</span><span>%s</span></li>' % (n.lower(), mono(n), n) for n in INSURERS))) + \
  head('Beyond insurance', 'Other organisations we work with, and ways to pay') + \
  grid([card('building', 'Companies and corporates', 'Many organisations have agreements with us to cover their staff – and often their families. Ask your HR team, or ask us to check.'),
        card('flag', 'Embassies and international organisations', 'We care for diplomatic staff, their families and the staff of international organisations, under their own cover or agreements.'),
        card('landmark', 'Government and state bodies', 'We work with federal and state agencies and public institutions that cover care for their staff or the people they support.'),
        card('heart', 'Foundations and NGOs', 'We partner with foundations, charities and non-governmental organisations that fund treatment for their beneficiaries.'),
        card('wallet', 'Private patients', 'No insurance? You can pay for your care directly – our team will explain costs before treatment.'),
        card('handshake', 'Become a partner', 'If your organisation would like an agreement with Nizamiye Hospital, message us and our team will get in touch.')]) + \
  head('Before your visit', 'Three things that make your visit smoother') + \
  grid([card('idcard', 'Bring your insurance card', 'Bring your insurance or HMO card and a photo ID to every visit.'),
        card('file', 'Check if you need approval', 'Some plans need an authorisation code from your insurer before tests or treatment. Ask your insurer, or ask us to help.'),
        card('help', 'Ask what is covered', 'Cover differs from plan to plan. Our patient team can check your cover with your insurer before your treatment.')]) + \
  mcta('Questions about your cover?', 'Our patient team will check your insurance and help you plan your visit.', 'WhatsApp us', WA, ('Call 0805 633 9444', 'tel:+2348056339444'))

for slug, c in pages.items():
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)
print('built', len(pages), 'pages')
