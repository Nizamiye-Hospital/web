# Builds the designed page content for About Us, Why Nizamiye and From the Medical Director.
# Output: data/pages/<slug>.html (block markup). Apply on staging with tools/apply_pages.php.
import os
OUT = os.path.join(os.path.dirname(__file__), '..', 'data', 'pages')
WA = 'https://api.whatsapp.com/send?phone=2348056339444'
I = {
 'clipboard':'<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 14l2 2 4-4"/>',
 'heart':'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
 'cpu':'<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
 'users':'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
 'shield':'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
 'clock':'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'chat':'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
 'globe':'<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
}
def ic(n): return '<span class="nzm-ico"><svg viewBox="0 0 24 24" aria-hidden="true">%s</svg></span>' % I[n]
def html(s): return '<!-- wp:html -->\n%s\n<!-- /wp:html -->\n\n' % s.strip()
def h2(t, cls=''): 
    a = ' {"className":"%s"}' % cls if cls else ''
    c = ' %s' % cls if cls else ''
    return '<!-- wp:heading%s -->\n<h2 class="wp-block-heading%s">%s</h2>\n<!-- /wp:heading -->\n\n' % (a, c, t)
def p(t, cls=''):
    a = ' {"className":"%s"}' % cls if cls else ''
    c = ' class="%s"' % cls if cls else ''
    return '<!-- wp:paragraph%s -->\n<p%s>%s</p>\n<!-- /wp:paragraph -->\n\n' % (a, c, t)
def card(icon, title, text): return '<div class="nzm-card">%s<h3>%s</h3><p>%s</p></div>' % (ic(icon), title, text)
def cta(title, text):
    return html('''<div class="nzm-cta alignwide"><h2>%s</h2><p>%s</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Book an Appointment</a><a class="nzm-btn nzm-btn--ghost-light" href="/doctors/">Find a Doctor</a></p></div>''' % (title, text, WA))

about = html('''
<div class="nzm-split alignwide">
<figure class="nzm-split__img"><img src="/wp-content/uploads/2023/07/Building-2.jpg" alt="Nizamiye Hospital building in Abuja" loading="lazy"></figure>
<div class="nzm-split__text">
<p class="nzm-eyebrow">Since 2013 · Abuja</p>
<h2>Abuja Nizamiye Hospital</h2>
<p class="nzm-lead">A symbol of excellence in healthcare, bringing world-class medical services to your doorstep.</p>
<p>Nizamiye Hospital was established in 2013 in the heart of Abuja, Nigeria, and is registered and licensed under the FCTHMB. With specialists in more than 20 branches of medicine, we combine global expertise with local practice – from diagnosis to treatment.</p>
</div>
</div>''') + html('''
<div class="nzm-stats alignwide"><div class="nzm-stat"><b>2013</b><span>Caring for Abuja since</span></div><div class="nzm-stat"><b>20+</b><span>Branches of medicine</span></div><div class="nzm-stat"><b>450</b><span>Medical and non-medical staff</span></div><div class="nzm-stat"><b>89,000</b><span>Consultations and counting</span></div></div>''') + \
 '<!-- wp:paragraph {"className":"nzm-eyebrow nzm-center"} -->\n<p class="nzm-eyebrow nzm-center">What you can expect</p>\n<!-- /wp:paragraph -->\n\n' + h2('Care you can count on', 'nzm-center') + html('''
<div class="nzm-cardgrid alignwide">%s%s%s</div>''' % (
  card('users','A dedicated team','Our team of 450 skilled professionals is dedicated to your well-being, with unmatched care from diagnosis to treatment.'),
  card('clock','Open 24/7, 365 days','Our services are available around the clock, every day of the year – so you get the care you need, exactly when you need it.'),
  card('cpu','Modern technology','State-of-the-art equipment and advanced technology help us provide holistic, patient-centred care.'))) + \
 html('''<blockquote class="nzm-highlight alignwide"><p>Our commitment to excellence is unwavering as we strive to set new standards in patient satisfaction and treatment outcomes.</p></blockquote>''') + \
 cta('Your journey begins here', 'Join the thousands of patients who have trusted Nizamiye Hospital with their health.')

why = html('''
<div class="nzm-intro alignwide">
<p class="nzm-eyebrow">Why choose us</p>
<h2>A world-class standard in healthcare for Nigerians</h2>
<p class="nzm-lead">Supported by a humanitarian organisation that places <strong>service over profit</strong>, Nizamiye Hospital is equipped with modern diagnostic technology and staffed by highly trained resident doctors and experienced consultant specialists.</p>
</div>''') + html('''
<div class="nzm-stats alignwide"><div class="nzm-stat"><b>2013</b><span>In continuous operation since</span></div><div class="nzm-stat"><b>5</b><span>Storeys, purpose-built</span></div><div class="nzm-stat"><b>12,000 m²</b><span>Of hospital facilities</span></div><div class="nzm-stat"><b>24/7</b><span>Care system</span></div></div>''') + \
 p('One of the most important pillars of Abuja’s healthcare system, we deliver advanced, high-quality and reliable diagnostic and treatment services to internationally accepted medical standards – safe, effective and compassionate care for every patient.') + html('''
<div class="nzm-cardgrid nzm-cardgrid--2 alignwide">%s%s%s</div>''' % (
  card('clipboard','What we do','Choosing the right hospital is critical to recovery. We provide comprehensive, high-quality care across all major medical specialities, with timely, accurate diagnoses and effective treatment – managed with expertise, compassion and attention to detail.'),
  card('chat','We speak your language','We communicate primarily in English, and many of our professionals also speak major Nigerian languages – so patients and families feel comfortable, understood and confident.</p><p class="nzm-langs"><span class="nzm-pill">English</span><span class="nzm-pill">Hausa</span><span class="nzm-pill">Igbo</span><span class="nzm-pill">Yoruba</span>'),
  card('cpu','Cutting-edge equipment','State-of-the-art equipment lets us respond quickly to routine and emergency cases, perform complex tests, detect conditions early and deliver precise, evidence-based care.'))) + html('''
<div class="nzm-band nzm-band--box alignwide">
<div class="nzm-band__grid">
<div><span class="nzm-ico nzm-ico--dark"><svg viewBox="0 0 24 24" aria-hidden="true">%s</svg></span>
<h2>Your personal case manager</h2>
<p>From the moment you arrive and throughout your stay, a dedicated case manager is assigned to support you – for continuity of care, clear communication and peace of mind for you and your family.</p></div>
<ul class="nzm-checks nzm-checks--light">
<li>Assists with all administrative processes</li>
<li>Coordinates and supervises your diagnosis, treatment and follow-up care</li>
<li>Accompanies you during consultations and medical procedures</li>
<li>Supports any special requests for a smooth, comfortable stay</li>
</ul>
</div>
</div>''' % I['users']) + cta('Experience the Nizamiye difference', 'Speak to our team or find the right specialist for you.')

md = html('''
<div class="nzm-letter">
<p class="nzm-eyebrow">A message to our patients</p>
<p class="nzm-letter__lead">Despite our best efforts to protect our health, sudden illness can still disrupt our lives. Daily routines are interrupted, families become worried, and the distress of disease begins.</p>
<p>While some illnesses are temporary, others can be severe, long-term or even life-threatening. In moments like these, we often face challenges we cannot manage alone. The need for <strong>medical care</strong>, <strong>emotional reassurance</strong>, <strong>spiritual strength</strong> and <strong>practical support</strong> becomes essential – and many of these needs are met by the healthcare providers whom patients trust with their lives.</p>
</div>''') + html('''
<div class="nzm-questions alignwide">
<p class="nzm-questions__intro">When we place ourselves in the care of doctors and nurses, we carry fears and unanswered questions:</p>
<div class="nzm-questions__grid"><div><span>?</span>Will we receive an accurate diagnosis?</div><div><span>?</span>Will we be given clear and honest information?</div><div><span>?</span>Where can we find the best possible care?</div></div>
</div>''') + html('''
<div class="nzm-letter">
<p>As these concerns grow, patients and their families may feel overwhelmed. Beyond treatment and medication, there is a deep need for <strong>compassion, understanding and reassurance</strong>. True healing requires trust between patients and their caregivers – trust that supports recovery not only physically, but also emotionally and psychologically.</p>
<p>It is easy to think of the human body as a machine and believe that medicine alone can cure illness. But health goes far beyond medication.</p>
</div>''') + html('''
<figure class="nzm-who alignwide"><blockquote><p>“A state of complete physical, mental and social well-being, and not merely the absence of disease or infirmity.”</p></blockquote><figcaption>World Health Organization – definition of health</figcaption></figure>''') + html('''
<div class="nzm-letter">
<p>At Nizamiye Hospital, we are committed to providing Nigerians with <strong>high-quality healthcare supported by modern technology</strong>, while remaining deeply rooted in humanitarian values. Our hospital represents a balance of <strong>advanced medical care and genuine compassion</strong>, working together to promote healing and well-being.</p>
<p>We strive to be a role model in healthcare by upholding the core human values of love, trust and compassion, as we contribute to the journey toward a healthier Nigeria.</p>
<div class="nzm-values"><span>%sLove</span><span>%sTrust</span><span>%sCompassion</span></div>
<div class="nzm-signoff"><p>Wishing you a healthy and fulfilling life ahead.</p><strong>Medical Director</strong><span>Nizamiye Hospital, Abuja</span></div>
</div>''' % (ic('heart'), ic('shield'), ic('users'))) + cta('We are here for you', 'Book an appointment or find a specialist today.')

I['target'] = '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>'
I['eye'] = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>'
I['grid'] = '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'
I['pin'] = '<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'
def linkcard(icon, title, text, links):
    a = ''.join('<a class="nzm-card__link" href="%s">%s →</a>' % (u, t) for t, u in links)
    return '<div class="nzm-card">%s<h3>%s</h3><p>%s</p><p class="nzm-card__links">%s</p></div>' % (ic(icon), title, text, a)
def svg(n): return '<svg viewBox="0 0 24 24" aria-hidden="true">%s</svg>' % I[n]

mv = html("""
<div class="nzm-mv alignwide">
<div class="nzm-mv__card"><span class="nzm-ico">%s</span><p class="nzm-eyebrow">Our mission</p><h2>A trailblazer in exceptional care for all</h2><p>From inception, our founders had a goal beyond best practice in medicine – built on a team of highly experienced people and outstanding services. This drives our mission to be a trailblazer in providing exceptional care for all.</p></div>
<div class="nzm-mv__card nzm-mv__card--dark"><span class="nzm-ico nzm-ico--dark">%s</span><p class="nzm-eyebrow">Our vision</p><h2>To be a household name in healthcare from the heart of Africa.</h2></div>
</div>""" % (svg('target'), svg('eye'))) + \
 '<!-- wp:paragraph {"className":"nzm-eyebrow nzm-center"} -->\n<p class="nzm-eyebrow nzm-center">Get to know us</p>\n<!-- /wp:paragraph -->\n\n' + h2('Nizamiye Hospital at a glance', 'nzm-center') + html('<div class="nzm-cardgrid alignwide">%s%s%s</div>' % (
  linkcard('heart','About us','A premier healthcare institution with a highly experienced team and state-of-the-art facilities, delivering top-quality care and innovative solutions from the heart of Africa.',[('About Nizamiye','/about-us/')]),
  linkcard('grid','Departments','Specialists in more than 20 branches of medicine – surgical, internal and specialised units – with care tailored to your needs.',[('All departments','/all-departments/')]),
  linkcard('pin','We are expanding','Our new branches in Asokoro, Abuja: Asokoro Exclusive Clinics for personalised, premium healthcare, and Nizamiye Beauty for advanced aesthetic treatments.',[('Nizamiye Asokoro','https://asokoro.nizamiye.ng/'),('Nizamiye Beauty','https://beauty.nizamiye.ng/')]))) + \
 cta('Exceptional care, for everyone', 'Book an appointment or find the right specialist for you.')

principles = [
 ('Full compliance','We comply fully with all state regulations, laws and healthcare standards, meeting every legal and professional requirement.'),
 ('Service over profit','Our management philosophy puts service before financial interest, with patient well-being at the centre of every decision.'),
 ('Respect and dignity','We respect the rights, dignity and individuality of every patient, caring with compassion and empathy so each patient feels valued.'),
 ('Care as requested and needed','We provide care as requested and needed, with transparency, responsiveness and patient involvement in care decisions.'),
 ('Modern, reliable medicine','We deliver reliable, high-quality medical services using modern, advanced technology and evidence-based practice.'),
 ('Discharging the illness, not the patient','We focus on complete and effective treatment rather than premature discharge.'),
 ('Continuous training','We invest in the training and development of our medical and support staff, promoting teamwork, professionalism and excellence.'),
 ('Ethics and improvement','Every hospital activity is guided by ethical values, continuous improvement and the ongoing enhancement of healthcare quality.'),
]
qp = html("""
<div class="nzm-intro alignwide"><p class="nzm-eyebrow">Our commitment</p><h2>Safe, ethical, high-quality healthcare</h2><p class="nzm-lead">We are committed to healthcare services that meet both regulatory standards and patient expectations. Our Quality Policy is guided by eight principles.</p></div>""") + \
 html('<div class="nzm-principles alignwide">%s</div>' % ''.join('<div class="nzm-principle"><span class="nzm-principle__no">%02d</span><div><h3>%s</h3><p>%s</p></div></div>' % (i+1, t, d) for i, (t, d) in enumerate(principles))) + \
 html("""<div class="nzm-band nzm-band--box alignwide nzm-center"><p class="nzm-eyebrow">Our promise</p><h2>Building trust, improving outcomes and raising the standard of healthcare in Nigeria.</h2></div>""") + \
 cta('Quality you can trust', 'Book an appointment or find the right specialist for you.')

for slug, c in (('about-us', about), ('why-nizamiye-hospital', why), ('from-the-medical-director', md), ('mission-vision', mv), ('our-quality-policy', qp)):
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)
print('built 3 pages')
