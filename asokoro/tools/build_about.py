# Nizamiye Exclusive Clinics (Asokoro): Mission & Vision, Quality Policy, Medical Director and Insurance.
# Content follows Nizamiye Hospital's pages (same mission, vision, eight principles, director's letter and insurer list);
# layouts are the Asokoro/Anderson's ones. Output: asokoro/pages/<slug>.html
import os
HERE = os.path.dirname(os.path.abspath(__file__))
AB = os.path.join(HERE, '..', '..', 'anderson', 'tools', 'build_pages.py')
ns = {'__file__': AB}
exec(open(AB).read().split('\nhome = section(')[0], ns)
html, section, ic, I = ns['html'], ns['section'], ns['ic'], ns['I']
OUT = os.path.join(HERE, '..', 'pages')
P = '/wp-content/uploads/2026/12/'
TEL, PHONE, WA = 'tel:+2348131475461', '+234 813 147 5461', 'https://wa.me/2348131475461'
I.update({
 'target': '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/>',
 'eye': '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
 'shield': '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
 'compass': '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
 'user': '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
 'monitor': '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M6.5 10h3l1.5-2.5 2 5 1.5-2.5h3"/>',
 'check': '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
 'team': '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5"/>',
 'scale': '<path d="M12 3v18M7 21h10M5 7h14"/><path d="M5 7l-3 6a3 3 0 0 0 6 0zM19 7l-3 6a3 3 0 0 0 6 0z"/>',
 'quote': '<path d="M7 7h4v4c0 3-1.5 5-4 6M15 7h4v4c0 3-1.5 5-4 6"/>',
 'shieldh': '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>',
 'idcard': '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2.5"/><path d="M13 10h5M13 14h4"/>',
 'file': '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
 'help': '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
 'building': '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
 'flag': '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
 'landmark': '<path d="M3 21h18M5 18h14M6 18v-7M10 18v-7M14 18v-7M18 18v-7M3 10l9-6 9 6z"/>',
 'wallet': '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M16 13h2M3 10h18M6 6l9-3 1 3"/>',
 'handshake': '<path d="M2 12l4-4 4 2 3-2 3 2 4-2 2 2"/><path d="M7 13l3 3a1.5 1.5 0 0 0 2-2M10 16l2 2a1.5 1.5 0 0 0 2-2l-1-1M13 17l1 1a1.5 1.5 0 0 0 2-2l-3-3"/>',
})
def cta(title, text, second=('Contact us', '/contact/')):
    return section(html('<div class="nzm-cta alignwide"><h2>%s</h2><p>%s</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">%s</a></p></div>' % (title, text, WA, second[1], second[0])))
def feature(eyebrow, title, lead, img, alt, btns):
    return section(html('<div class="and-feature"><div><p class="nzm-eyebrow">%s</p><h2>%s</h2><p class="nzm-lead">%s</p><p class="and-hero__btns">%s</p></div><div class="and-feature__img"><img src="%s%s-1600.webp" alt="%s" loading="lazy"></div></div>' % (eyebrow, title, lead, btns, P, img, alt)), 'and-section--white')
def head(eyebrow, title, text=''): return html('<div class="and-head"><p class="nzm-eyebrow">%s</p><h2>%s</h2>%s</div>' % (eyebrow, title, ('<p>%s</p>' % text) if text else ''))
def net(name, place, text, href='', here=False):
    tag = '<span class="and-net__here">You are here</span>' if here else ''
    body = '%s<strong>%s</strong><small>%s</small><p>%s</p>' % (tag, name, place, text)
    cls = 'and-net__item' + (' and-net__item--here' if here else '')
    return ('<a class="%s" href="%s">%s</a>' % (cls, href, body)) if href else '<div class="%s">%s</div>' % (cls, body)

pages = {}
# ---------- Mission & Vision ----------
pages['mission-vision'] = feature('Who we are', 'Beyond best practice, <em class="and-em">in Asokoro</em>',
  'From inception, Nizamiye’s founders had a goal beyond best practice in medicine – built on a team of highly experienced people and outstanding services. Nizamiye Exclusive Clinics brings that goal to Asokoro, with personal, premium care.',
  'aso-main-lobby', 'The lobby of Nizamiye Exclusive Clinics, Asokoro',
  '<a class="nzm-btn" href="%s">Book a Consultation</a><a class="nzm-btn nzm-btn--ghost" href="/all-departments/">Our clinics</a>' % WA) + \
 section(html('''<div class="and-mv alignwide">
<article class="and-mv__card"><div class="and-mv__top">%s<span class="and-mv__num">01</span></div><p class="nzm-eyebrow">Our mission</p>
<p class="and-mv__statement">A trailblazer in exceptional care for all.</p>
<p>Built on a team of highly experienced people and outstanding services.</p></article>
<article class="and-mv__card and-mv__card--dark"><div class="and-mv__top">%s<span class="and-mv__num">02</span></div><p class="nzm-eyebrow">Our vision</p>
<p class="and-mv__statement">To be a household name in healthcare from the heart of Africa.</p></article>
</div>''' % (ic('target', 'and-mv__ico'), ic('eye', 'and-mv__ico'))), 'and-section--sand') + \
 section(head('Part of a bigger family', 'One standard of care, from West to East Africa', 'Nizamiye Exclusive Clinics is part of Nizamiye Hospital and the Nizamiye Group of Hospitals – a growing network of hospitals and clinics in Nigeria, Uganda and Kenya.') +
   html('<div class="and-net alignwide">%s</div>' % ''.join([
     net('Nizamiye Exclusive Clinics', 'Asokoro, Abuja', 'Personal, premium care with complete discretion.', here=True),
     net('Nizamiye Hospital', 'Life Camp, Abuja', 'The group’s main hospital, with specialists in more than 20 branches of medicine.', 'https://nizamiye.ng/'),
     net('Nizamiye Beauty Clinic', 'Asokoro, Abuja', 'Advanced aesthetic and wellness treatments, in the same building.', 'https://beauty.nizamiye.ng/'),
     net('Anderson’s Hospital', 'Port Harcourt, Nigeria', 'Specialist and 24/7 emergency care for Port Harcourt.', 'https://andersonshospital.com/'),
     net('Nile International Hospital', 'Jinja, Uganda', 'Modern, complete healthcare in East Africa.', 'https://nih.co.ug/'),
     net('AFYA International Hospital', 'Malindi, Kenya', 'Advanced, caring treatment on the Kenyan coast.')])) +
   html('<p style="text-align:center;margin-top:1.75rem"><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">Visit Nizamiye Group</a></p>'), 'and-section--white') + \
 cta('Exceptional care, for everyone', 'Message our patient team to book a private consultation with the right specialist.')

# ---------- Quality Policy (Nizamiye's eight principles) ----------
principles = [
 ('shield', 'Full compliance', 'We comply fully with all state regulations, laws and healthcare standards, meeting every legal and professional requirement.'),
 ('compass', 'Service over profit', 'Our management philosophy puts service before financial interest, with patient well-being at the centre of every decision.'),
 ('heart', 'Respect and dignity', 'We respect the rights, dignity and individuality of every patient, caring with compassion and empathy so each patient feels valued.'),
 ('user', 'Care as requested and needed', 'We provide care as requested and needed, with transparency, responsiveness and patient involvement in care decisions.'),
 ('monitor', 'Modern, reliable medicine', 'We deliver reliable, high-quality medical services using modern, advanced technology and evidence-based practice.'),
 ('check', 'Discharging the illness, not the patient', 'We focus on complete and effective treatment rather than premature discharge.'),
 ('team', 'Continuous training', 'We invest in the training and development of our medical and support staff, promoting teamwork, professionalism and excellence.'),
 ('scale', 'Ethics and improvement', 'Every activity is guided by ethical values, continuous improvement and the ongoing enhancement of healthcare quality.')]
pages['our-quality-policy'] = feature('Our commitment', 'Safe, ethical, <em class="and-em">high-quality</em> healthcare',
  'We are committed to healthcare services that meet both regulatory standards and patient expectations. Our Quality Policy – shared with Nizamiye Hospital – is guided by eight principles.',
  'aso-2nd-floor-right', 'A lounge at Nizamiye Exclusive Clinics, Asokoro',
  '<a class="nzm-btn" href="%s">Book a Consultation</a><a class="nzm-btn nzm-btn--ghost" href="/mission-vision/">Mission &amp; Vision</a>' % WA) + \
 section(head('Our policy', 'Eight principles guide every part of our care') +
   html('<div class="and-pledges alignwide">%s</div>' % ''.join('<div class="and-pledge">%s<span class="and-pledge__num">%02d</span><h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), k + 1, t, d) for k, (i, t, d) in enumerate(principles))), 'and-section--sand') + \
 section(html('''<div class="and-quotes alignwide">
<figure class="and-quote"><span class="and-quote__mark">“</span><blockquote>Care as requested and needed.</blockquote><figcaption>How we deliver every service</figcaption></figure>
<figure class="and-quote and-quote--dark"><span class="and-quote__mark">“</span><blockquote>Discharging the illness, not the patient.</blockquote><figcaption>How we approach every treatment</figcaption></figure>
</div>'''), 'and-section--white') + \
 cta('Building trust, improving outcomes', 'Raising the standard of care for every patient, every time.')

# ---------- From the Medical Director (Nizamiye's letter) ----------
pages['from-the-medical-director'] = section(html('''<div class="and-letter alignwide">
<aside class="and-letter__side">
<figure class="and-letter__photo"><img src="%snzm-photo-prof-dr-ibrahim-yanmis.webp" alt="Prof. Dr. Ibrahim Yanmış, Medical Director of Nizamiye Exclusive Clinics" style="object-position:50%% 22%%" loading="lazy"></figure>
<div class="and-letter__card"><p class="nzm-eyebrow">A message from</p><strong>Prof. Dr. Ibrahim Yanmış</strong><span>Medical Director, Nizamiye Exclusive Clinics</span>
<a class="nzm-btn" href="%s">Book a Consultation</a></div>
</aside>
<article class="and-letter__body">
<p class="nzm-eyebrow">Dear patients and families</p>
<h2>A message to <em class="and-em">our patients</em></h2>
<p class="and-letter__lead">Despite our best efforts to protect our health, sudden illness can still disrupt our lives. Daily routines are interrupted, families become worried, and the distress of disease begins.</p>
<p>While some illnesses are temporary, others can be severe, long-term or even life-threatening. In moments like these, we often face challenges we cannot manage alone. The need for <strong>medical care</strong>, <strong>emotional reassurance</strong>, <strong>spiritual strength</strong> and <strong>practical support</strong> becomes essential – and many of these needs are met by the healthcare providers whom patients trust with their lives.</p>
<p>When we place ourselves in the care of doctors and nurses, we carry fears and unanswered questions: Will we receive an accurate diagnosis? Will we be given clear and honest information? Where can we find the best possible care?</p>
<p>As these concerns grow, patients and their families may feel overwhelmed. Beyond treatment and medication, there is a deep need for <strong>compassion, understanding and reassurance</strong>. True healing requires trust between patients and their caregivers – trust that supports recovery not only physically, but also emotionally and psychologically.</p>
<p>It is easy to think of the human body as a machine and believe that medicine alone can cure illness. But health goes far beyond medication.</p>
<blockquote class="and-pull">%s<p>“A state of complete physical, mental and social well-being, and not merely the absence of disease or infirmity.” – World Health Organization</p></blockquote>
<p>At Nizamiye, we are committed to providing Nigerians with <strong>high-quality healthcare supported by modern technology</strong>, while remaining deeply rooted in humanitarian values. Our clinics represent a balance of <strong>advanced medical care and genuine compassion</strong>, working together to promote healing and well-being.</p>
<p>We strive to be a role model in healthcare by upholding the core human values of love, trust and compassion, as we contribute to the journey toward a healthier Nigeria.</p>
<p class="and-letter__close">Wishing you a healthy and fulfilling life ahead.</p>
<p class="and-letter__sign"><span>With warm regards,</span><strong>Prof. Dr. Ibrahim Yanmış</strong><small>Medical Director, Nizamiye Exclusive Clinics</small></p>
</article>
</div>''' % (P, WA, ic('quote', 'and-pull__ico'))), 'and-section--white') + \
 section(head('The values we hold fast to', 'Love, trust and compassion') +
   html('<div class="and-values alignwide">%s</div>' % ''.join('<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in [
     ('heart', 'Love', 'Care given with warmth and genuine human connection.'),
     ('shieldh', 'Trust', 'Honest information and reliable, ethical medical care.'),
     ('user', 'Compassion', 'Care for the whole person – body, mind and spirit.')])), 'and-section--sand') + \
 cta('We are here for you', 'Book a private consultation or find the right specialist today.', ('Meet our doctors', '/doctors/'))

# ---------- Insurance (same list and sections as Nizamiye Hospital) ----------
INSURERS = ['Allianz', 'Ally Healthcare', 'Aman Health HMO', 'Avon', 'Cigna International', 'DavidShield', 'Eurocenter',
            'GGA (Groupement de Gestion et d’Assurance)', 'Healix International', 'Henner', 'Hygeia', 'International SOS', 'Leadway',
            'MetroHealth Insurance', 'MSH International', 'MSO – Aetna', 'MSO – Bupa', 'MSO – Cigna', 'NextCare', 'NEM Health Limited',
            'Precious Health Care Ltd', 'Tertiary Education Trust Fund (TETFund)', 'Total Health Trust', 'United Healthcare',
            'World Health Organization (WHO)']
def mono(n):
    for k, v in (('WHO', 'WHO'), ('GGA', 'GGA'), ('TETFund', 'TET'), ('International SOS', 'SOS')):
        if k in n: return v
    if n.startswith('MSO'): return 'MSO'
    w = [x for x in n.replace('–', ' ').replace('(', ' ').split() if x[:1].isalpha()]
    return (w[0][:2] if len(w) == 1 else w[0][0] + w[1][0]).upper()
def value(i, t, d): return '<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d)
pages['insurance'] = feature('Insurance', 'Use your health insurance <em class="and-em">with ease</em>',
  'We work with %d Nigerian HMOs and international insurers, as well as companies, embassies, government bodies and foundations – so you can focus on getting better.' % len(INSURERS),
  'aso-cashier-s-office', 'The patient office at Nizamiye Exclusive Clinics, Asokoro',
  '<a class="nzm-btn" href="%s">Ask about your cover</a><a class="nzm-btn nzm-btn--ghost" href="/contact/">Contact us</a>' % WA) + \
 section(head('Insurers we work with', 'Find your insurer or HMO') +
   html('<div class="aso-ins alignwide"><label class="and-dir__search aso-ins__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search insurers</span><input type="search" placeholder="Search %d insurers, e.g. Leadway, Bupa" data-aso-ins-search></label><ul class="aso-ins__grid">%s</ul><p class="aso-ins__none" hidden>Your insurer isn’t on this list. Message us on WhatsApp or call %s – we may still be able to help, and you can always pay for your care directly.</p></div>' % (
     len(INSURERS), ''.join('<li data-aso-ins-item="%s"><span class="aso-ins__mono" aria-hidden="true">%s</span><span>%s</span></li>' % (n.lower(), mono(n), n) for n in INSURERS), PHONE)), 'and-section--sand') + \
 section(head('Beyond insurance', 'Other organisations we work with, and ways to pay') +
   html('<div class="and-values alignwide">%s</div>' % ''.join([
     value('building', 'Companies and corporates', 'Many organisations have agreements with us to cover their staff – and often their families. Ask your HR team, or ask us to check.'),
     value('flag', 'Embassies and international organisations', 'We care for diplomatic staff, their families and the staff of international organisations, under their own cover or agreements.'),
     value('landmark', 'Government and state bodies', 'We work with federal and state agencies and public institutions that cover care for their staff or the people they support.'),
     value('heart', 'Foundations and NGOs', 'We partner with foundations, charities and non-governmental organisations that fund treatment for their beneficiaries.'),
     value('wallet', 'Private patients', 'No insurance? You can pay for your care directly – our team will explain costs before treatment.'),
     value('handshake', 'Become a partner', 'If your organisation would like an agreement with us, message us and our team will get in touch.')])), 'and-section--white') + \
 section(head('Before your visit', 'Three things that make your visit smoother') +
   html('<div class="and-values alignwide">%s</div>' % ''.join([
     value('idcard', 'Bring your insurance card', 'Bring your insurance or HMO card and a photo ID to every visit.'),
     value('file', 'Check if you need approval', 'Some plans need an authorisation code from your insurer before tests or treatment. Ask your insurer, or ask us to help.'),
     value('help', 'Ask what is covered', 'Cover differs from plan to plan. Our patient team can check your cover with your insurer before your treatment.')])), 'and-section--sand') + \
 cta('Questions about your cover?', 'Our patient team will check your insurance and help you plan your visit.')

for slug, c in pages.items():
    assert 'Anderson’s Hospital,' not in c and '8131821516' not in c and '0805' not in c, slug
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)
print('built', ', '.join(pages))
