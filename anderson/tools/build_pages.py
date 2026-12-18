# Anderson's Hospital: designed content for the homepage and contact page. Output: anderson/pages/<slug>.html
import os
OUT = os.path.join(os.path.dirname(__file__), '..', 'pages')
P = '/wp-content/uploads/2026/12/'
TEL = 'tel:+2348131821516'
WA = 'https://wa.me/2348131821516'
MAPS = 'https://www.google.com/maps/search/?api=1&amp;query=Anderson%27s+Hospital+3-5+Amaji+Street+New+GRA+Port+Harcourt'
I = {
 'phone':'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
 'pin':'<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
 'calendar':'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
 'doctor':'<circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/><path d="M12 13v4M10 15h4"/>',
 'heart':'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
 'mail':'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
 'clock':'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'chat':'<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/>',
}
def ic(n, cls='nzm-ico'): return '<span class="%s"><svg viewBox="0 0 24 24" aria-hidden="true">%s</svg></span>' % (cls, I[n])
def html(s): return '<!-- wp:html -->\n%s\n<!-- /wp:html -->\n\n' % s.strip()
def section(inner, cls=''): return '<!-- wp:group {"align":"full","className":"and-section %s","layout":{"type":"constrained","contentSize":"1200px"}} -->\n<div class="wp-block-group alignfull and-section %s">%s</div>\n<!-- /wp:group -->\n\n' % (cls, cls, inner)
depts = [('General Surgery','/general-surgery/'),('Neurosurgery','/neurosurgery/'),('Orthopedic Surgery','/orthopaedics-traumatology/'),('Urology','/urology/'),('Anesthesiology','/anaesthesiology/'),('Internal Medicine','/internal-medicine/'),('Cardiology','/cardiology/'),('Nephrology & Dialysis','/nephrology/'),('Neurology','/neurology/'),('Obstetrics & Gynecology','/obstetrics-gynaecology/'),('Pediatrics','/pediatrics/'),('Ophthalmology','/ophthalmology-eye-clinic/'),('ENT','/ent/'),('Dentistry','/dentistry/'),('Radiology','/units/radiology/'),('Emergency','/emergency-services/')]
def tile(img, title, text, href='', wide=False):
    inner = '<img src="%s%s.webp" alt="%s at Anderson’s Hospital" loading="lazy"><div><strong>%s</strong><span>%s</span></div>' % (P, img, title, title, text)
    cls = 'and-service' + (' and-service--wide' if wide else '')
    return ('<a class="%s" href="%s">%s</a>' % (cls, href, inner)) if href else '<div class="%s">%s</div>' % (cls, inner)
home = section(html('''
<div class="and-hero__grid">
<div>
<p class="nzm-tag">Port Harcourt · Nizamiye Group of Hospitals</p>
<h1>Caring for Port Harcourt, <em>like family</em>.</h1>
<p class="nzm-lead">Experienced specialists, modern equipment and a warm, welcoming team – with emergency care and an ambulance ready around the clock.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book an Appointment</a><a class="nzm-btn nzm-btn--ghost" href="/doctors/">Find a Doctor</a></p>
<ul class="and-hero__ticks"><li>24/7 emergency &amp; ambulance</li><li>15+ specialties</li><li>Part of the Nizamiye Group</li></ul>
</div>
<div class="and-hero__media and-blob"><img src="%sand-cardiology-specialist.webp" alt="A cardiologist at Anderson’s Hospital" fetchpriority="high"><div class="and-hero__badge">%s<div><b>Emergency 24/7</b><span>+234 813 182 1516</span></div></div></div>
</div>''' % (TEL, P, ic('phone'))), 'and-hero') + \
 html('<div class="and-quick alignwide"><a class="is-em" href="%s">%s<span><strong>Emergency 24/7</strong><small>+234 813 182 1516</small></span></a><a href="%s">%s<span><strong>Get directions</strong><small>3-5 Amaji Street, New GRA</small></span></a><a href="%s">%s<span><strong>Book a visit</strong><small>Message us on WhatsApp</small></span></a><a href="/doctors/">%s<span><strong>Our doctors</strong><small>Meet our specialists</small></span></a></div>' % (TEL, ic('phone'), MAPS, ic('pin'), WA, ic('calendar'), ic('doctor'))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Inside Anderson’s</p><h2>Modern care, under one roof</h2><p>From the emergency entrance to the angiography suite – take a look at where our team cares for you.</p></div>') +
   html('<div class="and-services alignwide">%s</div>' % ''.join([
     tile('and-emergency-entrance', 'Emergency & Ambulance', 'Open 24 hours, with our own ambulance', '/emergency-services/', True),
     tile('and-cardiology-echocardiography', 'Cardiology', 'Echo, ECG and stress testing', '/cardiology/'),
     tile('and-angio-suite', 'Angiography', 'A modern cath lab for heart and vessels', '/cath-lab-2/'),
     tile('and-dialysis-unit', 'Dialysis', 'Kidney care in a calm, bright unit', '/nephrology/'),
     tile('and-delivery-room', 'Maternity', 'Private, comfortable delivery rooms', '/labor-delivery-rooms/'),
     tile('and-dental-clinic', 'Dentistry', 'Dental care for the whole family', '/dentistry/'),
     tile('and-endoscopy', 'Endoscopy', 'Dedicated endoscopy room')]))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Our departments</p><h2>Specialists for every stage of life</h2><p>Choose a department to learn more, or call us and we will guide you to the right doctor.</p></div>') +
   html('<div class="and-depts alignwide">%s</div>' % ''.join('<a href="%s">%s</a>' % (u, n.replace('&', '&amp;')) for n, u in depts)) +
   html('<p style="text-align:center;margin-top:1.5rem"><a class="nzm-btn nzm-btn--ghost" href="/all-departments/">All departments</a></p>'), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%sand-angio-observation-room.webp" alt="Patient observation room at Anderson’s Hospital" loading="lazy"></div>
<div><p class="nzm-eyebrow">Comfort and safety</p><h2>Rooms designed for healing</h2><p>Bright, clean rooms with modern hospital beds and monitoring – from observation and dialysis to our delivery rooms – so you can rest while our team takes care of the rest.</p>
<ul class="nzm-checks"><li>Modern monitoring at every bedside</li><li>Dedicated rooms for dialysis, endoscopy and angiography</li><li>Private, comfortable maternity rooms</li></ul>
<p class="and-hero__btns"><a class="nzm-btn nzm-btn--ghost" href="/rooms-and-suits/">See our rooms</a></p></div>
</div>''' % P), 'and-section--white') + \
 section(html('''<div class="and-feature and-feature--rev">
<div class="and-feature__img"><img src="%sand-angio-control-room.webp" alt="The angiography control room at Anderson’s Hospital" loading="lazy"></div>
<div><p class="nzm-eyebrow">Part of a bigger family</p><h2>The Nizamiye Group standard, in Port Harcourt</h2><p>Anderson’s Hospital is managed by the Nizamiye Group of Hospitals – six hospitals and clinics in Nigeria, Uganda and Kenya sharing one standard of care, close to home.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="https://nizamiye.group/">Meet the group</a><a class="nzm-btn nzm-btn--ghost" href="/mission-vision/">About Anderson’s</a></p></div>
</div>''' % P)) + \
 section(html('<div class="nzm-cta alignwide"><h2>We are here for you, day and night</h2><p>Call our patient team to book an appointment, or come straight to our emergency entrance – we are open 24/7.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">Get directions</a></p></div>' % (TEL, MAPS)))

def cinfo(icon, label, value): return '<li>%s<span><strong>%s</strong>%s</span></li>' % (ic(icon), label, value)
def branch(img, name, place, lines, site='', flag=''):
    body = ''.join('<li>%s<span>%s</span></li>' % (ic(i, 'and-branch__ico'), t) for i, t in lines)
    return '<article class="and-branch"><div class="and-branch__media"><img src="%s%s" alt="%s" loading="lazy"><span class="and-branch__flag">%s</span></div><div class="and-branch__body"><h3>%s</h3><p class="and-branch__place">%s</p><ul>%s</ul>%s</div></article>' % (P, img, name, flag, name, place, body, ('<a class="and-branch__link" href="%s">Visit website →</a>' % site) if site else '')
branches = ''.join([
  branch('and-branch-nizamiye-hospital-abuja-1600.webp', 'Nizamiye Hospital', 'Abuja, Nigeria – the group’s main hospital', [('pin', 'Plot 113, Sector S, Cadastral Zone, Life Camp, Abuja'), ('phone', '<a href="tel:+2348056339444">+234 805 633 9444</a>')], 'https://nizamiye.ng/', 'Nigeria'),
  branch('and-branch-nizamiye-exclusive-clinics-asokoro-1600.webp', 'Nizamiye Exclusive Clinics', 'Asokoro, Abuja', [('pin', '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'), ('phone', '<a href="tel:+2348131475461">+234 813 147 5461</a>')], 'https://asokoro.nizamiye.ng/', 'Nigeria'),
  branch('and-branch-nizamiye-beauty-clinic.avif', 'Nizamiye Beauty Clinic', 'Asokoro, Abuja', [('pin', '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'), ('phone', '<a href="tel:+2349123333376">+234 912 333 3376</a>')], 'https://beauty.nizamiye.ng/', 'Nigeria'),
  branch('and-branch-nile-international-hospital-1600.webp', 'Nile International Hospital', 'Jinja, Uganda', [('pin', 'Scott Road, Plot 2-16, Walukuba, Jinja'), ('phone', '<a href="tel:+256706202590">+256 706 202 590</a>'), ('mail', '<a href="mailto:info@nih.co.ug">info@nih.co.ug</a>')], 'https://nih.co.ug/', 'Uganda'),
  branch('and-branch-afya-international-hospital-1600.webp', 'AFYA International Hospital', 'Malindi, Kenya', [('pin', 'Malindi, Kenya')], '', 'Kenya')])
contact = section(html('''<div class="and-contact alignwide">
<div class="and-contact__card"><p class="nzm-tag">We are open 24/7</p><h2>Anderson’s Hospital, <em class="and-em">Port Harcourt</em></h2>
<p class="and-contact__lead">Call, message or visit us – our team will gladly help with appointments, questions and directions.</p>
<ul class="nzm-contact-list">%s</ul>
<div class="and-contact__actions"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="%s">Call now</a><a class="nzm-btn nzm-btn--ghost" href="%s">Directions</a></div></div>
<div class="and-contact__photo"><img src="%sand-branch-andersons-hospital-port-harcourt-1600.webp" alt="Anderson’s Hospital building in New GRA, Port Harcourt" loading="lazy"><span class="and-contact__badge">%s<span><strong>Emergency 24/7</strong>+234 813 182 1516</span></span></div>
</div>''' % (''.join([cinfo('pin', 'Address', '<a href="%s">3-5 Amaji Street, New GRA, Port Harcourt 500271, Rivers State</a>' % MAPS),
   cinfo('phone', 'Phone (24/7)', '<a href="%s">+234 813 182 1516</a>' % TEL),
   cinfo('chat', 'WhatsApp', '<a href="%s">Chat with us on WhatsApp</a>' % WA),
   cinfo('mail', 'Email', '<a href="mailto:info@andersonshospital.com">info@andersonshospital.com</a>'),
   cinfo('clock', 'Opening hours', 'Emergency: 24 hours, 7 days a week<br>Clinics: Monday–Friday 9 am–5 pm, Saturday 9 am–2 pm')]), WA, TEL, MAPS, P, ic('phone'))), 'and-section--white') + \
 html('<div class="nzm-map alignwide"><iframe loading="lazy" title="Map to Anderson’s Hospital, Port Harcourt" src="https://maps.google.com/maps?q=3-5%20Amaji%20Street%2C%20New%20GRA%2C%20Port%20Harcourt&amp;z=15&amp;output=embed" allowfullscreen></iframe></div>') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Nizamiye Group of Hospitals</p><h2>Our other hospitals and clinics</h2><p>Anderson’s Hospital is part of a network across Nigeria, Uganda and Kenya. Contact a branch directly – or call us and we will connect you.</p></div>') +
   html('<div class="and-branches alignwide">%s</div>' % branches) +
   html('<p style="text-align:center;margin-top:1.75rem"><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">Visit Nizamiye Group</a></p>'), 'and-section--sand')
I['target'] = '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/>'
I['eye'] = '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'
def net(name, place, text, href='', here=False):
    tag = '<span class="and-net__here">You are here</span>' if here else ''
    body = '%s<strong>%s</strong><small>%s</small><p>%s</p>' % (tag, name, place, text)
    cls = 'and-net__item' + (' and-net__item--here' if here else '')
    return ('<a class="%s" href="%s">%s</a>' % (cls, href, body)) if href else '<div class="%s">%s</div>' % (cls, body)
mission = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Who we are</p><h2>Excellence in medicine, <em class="and-em">from the heart</em></h2>
<p class="nzm-lead">From the very beginning, our founders wanted more than excellent medical practice. They wanted a hospital where skilled professionals give every patient outstanding, compassionate service.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="/about-us/">About Anderson’s</a><a class="nzm-btn nzm-btn--ghost" href="/all-departments/">Our departments</a></p></div>
<div class="and-feature__img"><img src="%sand-emergency-entrance.webp" alt="The emergency entrance at Anderson’s Hospital" loading="lazy"></div>
</div>''' % P), 'and-section--white') + \
 section(html('''<div class="and-mv alignwide">
<article class="and-mv__card"><div class="and-mv__top">%s<span class="and-mv__num">01</span></div><p class="nzm-eyebrow">Our mission</p>
<p class="and-mv__statement">To become a trailblazer in providing exceptional, compassionate healthcare for all.</p>
<p>With a team of highly skilled professionals and a commitment to outstanding service delivery.</p></article>
<article class="and-mv__card and-mv__card--dark"><div class="and-mv__top">%s<span class="and-mv__num">02</span></div><p class="nzm-eyebrow">Our vision</p>
<p class="and-mv__statement">To become a trusted and recognizable name in healthcare, delivering excellence from the heart of Africa.</p></article>
</div>''' % (ic('target', 'and-mv__ico'), ic('eye', 'and-mv__ico'))), 'and-section--sand') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Part of a bigger family</p><h2>One standard of care, from West to East Africa</h2><p>Anderson’s Hospital is managed by the Nizamiye Group of Hospitals – a growing network of hospitals and clinics in Nigeria, Uganda and Kenya.</p></div>') +
   html('<div class="and-net alignwide">%s</div>' % ''.join([
     net('Anderson’s Hospital', 'Port Harcourt, Nigeria', 'Specialist and 24/7 emergency care for Port Harcourt.', here=True),
     net('Nizamiye Hospital', 'Abuja, Nigeria', 'The group’s flagship hospital, known for multidisciplinary care.', 'https://nizamiye.ng/'),
     net('Nizamiye Exclusive Clinics', 'Asokoro, Abuja', 'Personal, premium care with complete discretion.', 'https://asokoro.nizamiye.ng/'),
     net('Nizamiye Beauty Clinic', 'Asokoro, Abuja', 'Advanced aesthetic and wellness treatments.'),
     net('Nile International Hospital', 'Jinja, Uganda', 'Modern, complete healthcare in East Africa.', 'https://nih.co.ug/'),
     net('AFYA International Hospital', 'Malindi, Kenya', 'Advanced, caring treatment on the Kenyan coast.')])) +
   html('<p style="text-align:center;margin-top:1.75rem"><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">Visit Nizamiye Group</a></p>'), 'and-section--white') + \
 section(html('<div class="nzm-cta alignwide"><h2>Your health is our priority</h2><p>Experience care without compromise. Call our patient team to book an appointment – emergencies are open 24/7.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/contact/">Contact us</a></p></div>' % TEL))
I.update({
 'shield': '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
 'compass': '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
 'hands': '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
 'user': '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
 'monitor': '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M6.5 10h3l1.5-2.5 2 5 1.5-2.5h3"/>',
 'check': '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>',
 'team': '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5"/>',
 'scale': '<path d="M12 3v18M7 21h10M5 7h14"/><path d="M5 7l-3 6a3 3 0 0 0 6 0zM19 7l-3 6a3 3 0 0 0 6 0z"/>',
})
pledges = [
 ('shield', 'Full compliance', 'We comply fully with all legal and regulatory standards set by the state and the health authorities.'),
 ('compass', 'Principled leadership', 'Financial gain never comes before patient welfare and ethical responsibility.'),
 ('hands', 'Patients’ rights', 'We respect and protect every patient’s rights, with compassion, dignity and personal care.'),
 ('user', 'Care the way you need it', 'Every patient’s needs and expectations are met with attention and professionalism.'),
 ('monitor', 'Modern technology', 'Modern technology and reliable equipment for consistent, accurate, high-quality care.'),
 ('check', 'Complete treatment', 'We discharge the illness, not the patient – treatment is thorough and complete.'),
 ('team', 'Growing our people', 'Continuous staff development and a culture of teamwork, learning and excellence.'),
 ('scale', 'Ethical and transparent', 'We keep improving our services and standards without compromising our core values.'),
]
def pledge(i, p): return '<div class="and-pledge">%s<span class="and-pledge__num">%02d</span><h3>%s</h3><p>%s</p></div>' % (ic(p[0], 'and-pledge__ico'), i + 1, p[1], p[2])
quality = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Our commitment</p><h2>Quality you can <em class="and-em">trust</em></h2>
<p class="nzm-lead">At Anderson’s Hospital, quality is grounded in integrity, compassion and continuous improvement. These are the promises we make to every patient.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book an Appointment</a><a class="nzm-btn nzm-btn--ghost" href="/mission-vision/">Mission &amp; Vision</a></p></div>
<div class="and-feature__img"><img src="%sand-angio-suite.webp" alt="The angiography suite at Anderson’s Hospital" loading="lazy"></div>
</div>''' % (TEL, P)), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Our quality policy</p><h2>Eight promises we keep</h2><p>We pledge to:</p></div>') +
   html('<div class="and-pledges alignwide">%s</div>' % ''.join(pledge(i, p) for i, p in enumerate(pledges))), 'and-section--sand') + \
 section(html('''<div class="and-quotes alignwide">
<figure class="and-quote"><span class="and-quote__mark">“</span><blockquote>Receive care the way you need it.</blockquote><figcaption>How we deliver every service</figcaption></figure>
<figure class="and-quote and-quote--dark"><span class="and-quote__mark">“</span><blockquote>Discharge the illness, not the patient.</blockquote><figcaption>How we approach every treatment</figcaption></figure>
</div>'''), 'and-section--white') + \
 section(html('<div class="nzm-cta alignwide"><h2>Building trust through quality</h2><p>For every patient, every time. Call our patient team to book an appointment – emergencies are open 24/7.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/contact/">Contact us</a></p></div>' % TEL))
I['quote'] = '<path d="M7 7h4v4c0 3-1.5 5-4 6M15 7h4v4c0 3-1.5 5-4 6"/>'
I['shieldh'] = '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>'
I['respect'] = '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'
director = section(html('''<div class="and-letter alignwide">
<aside class="and-letter__side">
<figure class="and-letter__photo"><img src="/wp-content/uploads/2025/07/MG_3241-1030x686.jpg" alt="Prof. Dr. Ibrahim Yanmış, Medical Director of Anderson’s Hospital, in his office" loading="lazy"></figure>
<div class="and-letter__card"><p class="nzm-eyebrow">A message from</p><strong>Prof. Dr. Ibrahim Yanmış</strong><span>Medical Director, Anderson’s Hospital</span>
<a class="nzm-btn" href="%s">Book an Appointment</a></div>
</aside>
<article class="and-letter__body">
<p class="nzm-eyebrow">Dear patients and families</p>
<h2>We are here for you, <em class="and-em">mind, body and spirit</em></h2>
<p class="and-letter__lead">Health is one of life’s greatest treasures, yet even with the best intentions and precautions, illness can strike when we least expect it. It disrupts our daily routine, unsettles our families, and challenges us emotionally, mentally, and physically. Whether the condition is brief or long-lasting, mild or life-altering, one thing remains clear – there are times when we simply can’t face it alone.</p>
<p>In these moments, we turn to those who have the skill and compassion to help us heal: doctors, nurses, and other health professionals. We come with questions, fears, and uncertainty – will we be diagnosed correctly? Will we recover? Where can we receive the care we deserve? Beyond treatment and medicine, what we truly need is reassurance, kindness, and a genuine human connection.</p>
<blockquote class="and-pull">%s<p>At Anderson’s Hospital, we believe healing goes beyond prescriptions.</p></blockquote>
<p>True care embraces the mind, body, and spirit. That’s why we are committed to delivering exceptional healthcare services powered by modern technology, while holding fast to the values of empathy, trust, and respect. We align ourselves with the WHO’s vision of health – not just the absence of disease, but a complete state of well-being.</p>
<p>Our mission is to provide Nigerians with accessible, reliable, and ethical medical care. More than a hospital, Anderson’s is a symbol of compassion, innovation, and unwavering support on your journey to better health.</p>
<p class="and-letter__close">Here’s to a future filled with strength, comfort, and good health.</p>
<p class="and-letter__sign"><span>With warm regards,</span><strong>Prof. Dr. Ibrahim Yanmış</strong><small>Medical Director, Anderson’s Hospital</small></p>
</article>
</div>''' % (TEL, ic('quote', 'and-pull__ico'))), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">The values we hold fast to</p><h2>Empathy, trust and respect</h2></div>') +
   html('<div class="and-values alignwide">%s</div>' % ''.join(
     '<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in [
       ('heart', 'Empathy', 'Reassurance, kindness and a genuine human connection at every visit.'),
       ('shieldh', 'Trust', 'Accessible, reliable and ethical medical care you can count on.'),
       ('respect', 'Respect', 'Care for the whole person – mind, body and spirit.')])), 'and-section--sand') + \
 section(html('<div class="nzm-cta alignwide"><h2>Your journey to better health starts here</h2><p>Call our patient team to book an appointment – emergencies are open 24/7.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/doctors/">Meet our doctors</a></p></div>' % TEL))
alldepts = section(html('[and_dept_directory]'), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%sand-emergency-entrance.webp" alt="The emergency entrance at Anderson’s Hospital" loading="lazy"></div>
<div><p class="nzm-eyebrow">Not sure where to start?</p><h2>We will guide you to the <em class="and-em">right doctor</em></h2><p class="nzm-lead">Tell our patient team what you are experiencing and we will book you with the right specialist. In an emergency, come straight to our emergency entrance – we are open 24/7.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost" href="/doctors/">Find a Doctor</a></p></div>
</div>''' % (P, TEL)), 'and-section--white')
# Check-up: package contents read from the old table, with its columns put in the right order
# (old headers were swapped: Pap smear/mammography were ticked under "Male", PSA under "Female").
# Package keys: C = Comprehensive, F40 = 40+ Female, M40 = 40+ Male, EF = Exclusive Female, EM = Exclusive Male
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
def cu_count(k): return sum(1 for g, rows in cu_groups for n, ks in rows if k in ks)
I['flask'] = '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3"/><path d="M7.5 15h9"/>'
I['file'] = '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>'
I['noalc'] = '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0z"/><path d="M12 13v7M9 21h6"/><path d="M4 4l16 16"/>'
I['pill'] = '<rect x="3" y="8" width="18" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M9.2 9.2l5.6 5.6"/>'
I['bag'] = '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V5a3 3 0 0 1 6 0v2M12 11v5M9.5 13.5h5"/>'
I['woman'] = '<circle cx="12" cy="6" r="3"/><path d="M12 9c-3 0-4 3-4 5h8c0-2-1-5-4-5zM10 14v7M14 14v7"/>'
I['cal'] = '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'
I['fast'] = '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/>'
prep = [('fast', 'Fast for at least 6 hours', 'before your appointment.'),
        ('file', 'Bring previous reports', 'and any medical documents you have.'),
        ('noalc', 'No alcohol or hard exercise', 'for at least 24 hours before.'),
        ('pill', 'Pause non-prescribed vitamins', 'and supplements 48 hours before.'),
        ('bag', 'Bring your current medicines', 'so your doctor can see them.'),
        ('woman', 'Tell us if you might be pregnant', 'before any test or X-ray.'),
        ('cal', 'Avoid your period', 'female patients: book for a day outside menstruation.')]
tick = '<span class="and-cu__yes" aria-label="Included">✓</span>'
dash = '<span class="and-cu__no" aria-label="Not included">–</span>'
table = '<table class="and-cu__table" aria-label="Check-up packages compared"><thead><tr><th scope="col" class="and-cu__testcol">Test</th>%s</tr></thead>%s</table>' % (
  ''.join('<th scope="col"><small><span class="and-cu__l">%s</span><span class="and-cu__s">%s</span></small><span class="and-cu__l">%s</span><span class="and-cu__s">%s</span></th>' % (w, 'All' if w == 'Everyone' else w, n, sh) for k, n, w, d, sh in cu_pk),
  ''.join('<tbody><tr class="and-cu__grp"><th colspan="6" scope="colgroup"><span>%s</span></th></tr>' % g + ''.join('<tr><th scope="row">%s</th>%s</tr>' % (n, ''.join('<td>%s</td>' % (tick if k in ks else dash) for k, *_ in cu_pk)) for n, ks in rows) + '</tbody>' for g, rows in cu_groups))
checkup = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Why check up?</p><h2>Catch problems early, <em class="and-em">stay well</em></h2>
<p class="nzm-lead">Regular check-ups help us find risk factors, detect diseases early and manage long-term conditions before complications arise.</p>
<p>Early diagnosis and treatment stop many diseases from getting worse. A check-up is also a good moment to get professional help with habits such as smoking, alcohol and diet.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book a Check-up</a><a class="nzm-btn nzm-btn--ghost" href="#packages">See the packages</a></p></div>
<aside class="and-cu__note"><span class="and-cu__note-big">1–2×</span><strong>a year</strong><p>The earlier a disease is found, the more successful its treatment. Book a check-up once or twice a year, as your doctor recommends.</p></aside>
</div>''' % TEL), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Before your check-up</p><h2>How to prepare</h2><p>A little preparation gives accurate results and a smoother visit.</p></div>') +
   html('<div class="and-prep alignwide">%s</div>' % ''.join('<div class="and-prep__item">%s<div><strong>%s</strong><span>%s</span></div></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in prep)), 'and-section--sand') + \
 section(html('<div class="and-head" id="packages"><p class="nzm-eyebrow">Our packages</p><h2>Choose your check-up</h2><p>Every package starts with a doctor consultation. The 40+ and Exclusive packages add tests that matter more with age.</p></div>') +
   html('<div class="and-pk alignwide">%s</div>' % ''.join('<div class="and-pk__card%s"><span class="and-pk__who">%s</span><h3>%s</h3><p>%s</p><div class="and-pk__count"><b>%d</b> tests and consultations</div></div>' % (' and-pk__card--top' if k in EXC else '', w, n, d, cu_count(k)) for k, n, w, d, sh in cu_pk)) +
   html('<h3 class="and-cu__title alignwide">Compare what is included</h3><div class="and-cu__tablewrap alignwide">' + table + '</div>') +
   html('<p class="and-cu__foot alignwide">For prices and appointments, call our patient team.</p>'), 'and-section--white') + \
 section(html('<div class="nzm-cta alignwide"><h2>Book your check-up today</h2><p>Call our patient team to choose a package and a date that suits you.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/contact/">Contact us</a></p></div>' % TEL))
# Rooms & Suites
I['ac'] = '<path d="M3 5h18v7H3z"/><path d="M6 9h12M7 15c0 1.5-1 2-1 3M12 15v4M17 15c0 1.5 1 2 1 3"/>'
I['wardrobe'] = '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M12 3v18M10 11v2M14 11v2"/>'
I['bath'] = '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M6 12V5a2 2 0 0 1 4 0M7 19l-1 2M17 19l1 2"/>'
I['bed'] = '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>'
I['monitor'] = '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M6.5 10h3l1.5-2.5 2 5 1.5-2.5h3"/>'
I['shield'] = '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>'
I['baby'] = '<circle cx="12" cy="8" r="4"/><path d="M10.5 7.5h.01M13.5 7.5h.01M10.5 9.5a2 2 0 0 0 3 0"/><path d="M6 21a6 6 0 0 1 12 0"/>'
I['drip'] = '<path d="M9 3h6v8a3 3 0 0 1-6 0z"/><path d="M12 14v7M9 21h6"/>'
amen = {'bed': 'Adjustable bed', 'bed2': 'Two beds', 'ac': '24/7 air conditioning', 'wardrobe': 'Wardrobe', 'bath': 'Private bathroom', 'monitor': 'Monitoring', 'shield': 'Isolation systems', 'drip': 'Infusion systems'}
def tags(keys): return '<ul class="and-room__tags">%s</ul>' % ''.join('<li>%s%s</li>' % (ic('bed' if k == 'bed2' else k, 'and-room__tagico'), amen[k]) for k in keys)
def room(img, title, text, keys, badge=''):
    media = ('<img src="%s%s.webp" alt="%s at Anderson’s Hospital" loading="lazy">' % (P, img, title)) if img else '<span class="and-room__noimg">%s</span>' % ic('baby' if 'Baby' in title else 'drip', 'and-room__bigico')
    return '<article class="and-room">%s<div class="and-room__media">%s</div><div class="and-room__body"><h3>%s</h3><p>%s</p>%s</div></article>' % ('<span class="and-room__badge">%s</span>' % badge if badge else '', media, title, text, tags(keys))
patient_rooms = [
 room('and-room-king', 'King Room', 'Our most exclusive room – spacious and private, with a lounge area for family and visitors.', ['bed', 'ac', 'wardrobe', 'bath'], 'Premium'),
 room('and-room-vip', 'VIP Room', 'Enhanced privacy and comfort for patients who want a premium stay.', ['bed', 'ac', 'wardrobe', 'bath'], 'Premium'),
 room('and-room-big-single', 'Big Bed Single Room', 'A private room with an advanced hospital bed, designed for comfort and privacy.', ['bed', 'ac', 'wardrobe', 'bath']),
 room('and-room-small-single', 'Small Bed Single Room', 'A cosy, well-equipped room for a comfortable stay.', ['bed', 'ac', 'wardrobe', 'bath']),
 room('and-room-double', 'Double Room', 'Two patients with equal comfort and privacy, each bed with its own controls.', ['bed2', 'ac', 'wardrobe', 'bath'])]
treat_rooms = [
 room('and-angio-suite', 'Angio Room', 'Equipped with the technology needed for angiography procedures.', ['bed', 'ac']),
 room('and-emergency-ward', 'Emergency Room', 'Ready for immediate medical attention, focused on urgent treatment.', ['bed', 'ac']),
 room('and-emergency-bay', 'Emergency VIP Room', 'Immediate medical attention with more privacy.', ['bed', 'ac']),
 room('and-delivery-room', 'Delivery Room', 'A private, hygienic room for labor and childbirth, with an adjustable delivery bed and monitoring.', ['bed', 'monitor', 'ac']),
 room('and-room-recovery', 'Recovery Room', 'A quiet, comfortable space to recover after surgery.', ['bed', 'monitor', 'ac']),
 room('', 'Chemotherapy Room', 'A calm, supportive space for cancer treatment, monitored by trained staff.', ['bed', 'drip', 'ac'])]
icu_rooms = [
 room('and-icu-adult', 'Adult ICU', 'Fully equipped for critical, life-saving care.', ['bed', 'monitor', 'ac']),
 room('and-icu-cardio', 'KVC ICU (Cardiovascular)', 'For patients recovering from heart procedures.', ['bed', 'monitor', 'ac']),
 room('and-icu-hdu', 'High Dependency Unit', 'A higher level of care for seriously ill patients.', ['bed', 'monitor', 'ac']),
 room('and-icu-isolation', 'Isolation ICU', 'Intensive care with systems that keep isolation safe.', ['bed', 'shield', 'ac']),
 room('', 'Baby ICU', 'Neonatal intensive care with beds designed for babies.', ['bed', 'monitor', 'ac']),
 room('', 'Baby Incubator ICU', 'Advanced incubators for the best neonatal care environment.', ['bed', 'monitor', 'ac'])]
rooms = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Rooms and suites</p><h2>Comfort for every <em class="and-em">stage of care</em></h2>
<p class="nzm-lead">From private King and VIP rooms to intensive care for adults and babies, every room is designed for safe medical care and a comfortable stay.</p>
<nav class="and-rooms__jump" aria-label="Room types"><a href="#patient-rooms">Patient rooms <span>5</span></a><a href="#treatment-rooms">Treatment rooms <span>6</span></a><a href="#intensive-care">Intensive care <span>6</span></a></nav></div>
<div class="and-feature__img"><img src="%sand-room-king-lounge.webp" alt="The King Room lounge at Anderson’s Hospital" loading="lazy"></div>
</div>''' % P), 'and-section--white') + \
 section(html('<div class="and-head" id="patient-rooms"><p class="nzm-eyebrow">Stay with us</p><h2>Patient rooms</h2><p>Every patient room has an adjustable hospital bed, 24/7 air conditioning, a wardrobe and a private bathroom.</p></div>') +
   html('<div class="and-rooms and-rooms--patient alignwide">%s</div>' % ''.join(patient_rooms)), 'and-section--sand') + \
 section(html('<div class="and-head" id="treatment-rooms"><p class="nzm-eyebrow">Care and treatment</p><h2>Treatment rooms</h2><p>Specialised rooms equipped for procedures, emergencies, childbirth and recovery.</p></div>') +
   html('<div class="and-rooms alignwide">%s</div>' % ''.join(treat_rooms)), 'and-section--white') + \
 section(html('<div class="and-head" id="intensive-care"><p class="nzm-eyebrow">Critical care</p><h2>Intensive care</h2><p>Round-the-clock monitoring and life-saving care for adults, heart patients and newborns.</p></div>') +
   html('<div class="and-rooms alignwide">%s</div>' % ''.join(icu_rooms)), 'and-section--sand') + \
 section(html('<div class="nzm-cta alignwide"><h2>Planning a stay or a visit?</h2><p>Call our patient team to ask about rooms, or check visiting hours before you come.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/visiting-hours/">Visiting hours</a></p></div>' % TEL))
# Visiting hours
I['ward'] = '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>'
I['icu'] = '<path d="M3 12h4l2-5 4 10 2-5h6"/>'
I['quiet'] = '<path d="M11 5L6 9H2v6h4l5 4z"/><path d="M22 9l-6 6M16 9l6 6"/>'
I['team'] = '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5"/>'
I['change'] = '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>'
VH0, VH1 = 12, 20   # timeline from 12 noon to 8 PM
def vbar(a, b): return 'left:%.2f%%;width:%.2f%%' % ((a - VH0) * 100 / (VH1 - VH0), (b - a) * 100 / (VH1 - VH0))
def hlabel(h): return '%d %s' % (h - 12 if h > 12 else h, 'PM' if h >= 12 else 'AM')
visiting = section(html('''<div class="and-vh alignwide">
<div class="and-vh__intro"><p class="nzm-eyebrow">Plan your visit</p><h2>Visit your loved ones <em class="and-em">at the right time</em></h2>
<p class="nzm-lead">Family and friends are welcome during the hours below. Keeping to these times helps every patient rest and get uninterrupted care.</p></div>
<div class="and-vh__cards">
<div class="and-vh__card">%s<div><span class="and-vh__label">Wards</span><strong class="and-vh__time">4:00 – 7:00 <small>PM</small></strong><span class="and-vh__sub">Every day</span></div></div>
<div class="and-vh__card and-vh__card--dark">%s<div><span class="and-vh__label">ICU (Intensive Care Unit)</span><strong class="and-vh__time">3:00 – 5:00 <small>PM</small></strong><span class="and-vh__sub">Every day</span></div></div>
</div>
</div>''' % (ic('ward', 'and-vh__ico'), ic('icu', 'and-vh__ico'))), 'and-section--white') + \
 section(html('''<div class="and-head"><p class="nzm-eyebrow">At a glance</p><h2>Visiting times through the day</h2></div>
<div class="and-tl alignwide" role="img" aria-label="Wards open to visitors 4 to 7 PM; ICU 3 to 5 PM">
<div class="and-tl__row"><span class="and-tl__name">Wards</span><div class="and-tl__track"><span class="and-tl__bar" style="%s">4 – 7 PM</span></div></div>
<div class="and-tl__row"><span class="and-tl__name">ICU</span><div class="and-tl__track"><span class="and-tl__bar and-tl__bar--dark" style="%s">3 – 5 PM</span></div></div>
<div class="and-tl__row and-tl__row--scale"><span class="and-tl__name"></span><div class="and-tl__track and-tl__track--scale">%s</div></div>
</div>''' % (vbar(16, 19), vbar(15, 17), ''.join('<span style="left:%.2f%%">%s</span>' % ((h - VH0) * 100 / (VH1 - VH0), hlabel(h)) for h in range(VH0, VH1 + 1, 2)))), 'and-section--sand') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Good to know</p><h2>When you visit</h2></div>') +
   html('<div class="and-values alignwide">%s</div>' % ''.join('<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in [
     ('quiet', 'Keep it peaceful', 'Help us keep a calm, restful environment for every patient.'),
     ('team', 'Follow our team', 'Please follow hospital guidelines and the instructions of our medical team.'),
     ('change', 'Times can change', 'Visiting may be adjusted for a patient’s condition or special medical needs.')])), 'and-section--white') + \
 section(html('<div class="nzm-cta alignwide"><h2>Not sure if you can visit?</h2><p>Call our patient team before you come – we will tell you the best time to see your loved one.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Call +234 813 182 1516</a><a class="nzm-btn nzm-btn--ghost-light" href="/rooms-and-suits/">Rooms &amp; Suites</a></p></div>' % TEL))
# Patient rights
I['star'] = '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>'
I['folder'] = '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>'
I['bulb'] = '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2V16h5v-.1c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>'
I['ask'] = '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>'
I['speak'] = '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12z"/><path d="M12 8v4M12 15.5h.01"/>'
I['thanks'] = '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>'
def right(n, icon, title, intro, items):
    return '<article class="and-right"><div class="and-right__top">%s<span class="and-right__num">%02d</span></div><h3>%s</h3>%s<ul class="and-right__list">%s</ul></article>' % (ic(icon, 'and-pledge__ico'), n, title, ('<p>%s</p>' % intro) if intro else '', ''.join('<li>%s</li>' % i for i in items))
prights = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Rights and responsibilities</p><h2>Working together, <em class="and-em">in trust</em></h2>
<p class="nzm-lead">Our goal is to support your health and well-being – helping you stay healthy, and guiding you through recovery when you are unwell.</p>
<p>The best outcomes happen when patients and caregivers work together with trust and understanding. Here is a summary of your rights and responsibilities as our patient.</p></div>
<aside class="and-cu__note"><span class="and-cu__note-big">3</span><strong>rights every patient has</strong><p>Quality care and fair treatment, access to your medical information, and a clear understanding of your care.</p></aside>
</div>'''), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Your rights</p><h2>What you can expect from us</h2></div>') +
   html('<div class="and-rights alignwide">%s</div>' % ''.join([
     right(1, 'star', 'Quality care and fair treatment', '', ['High-quality, evidence-based medical care.', 'Dignity, respect and compassion – whatever your age, gender, religion, ethnicity or social status.', 'Your beliefs, privacy and personal values respected at all times.']),
     right(2, 'folder', 'Access to your medical information', '', ['To be told about your health, diagnosis and treatment options without needing to ask.', 'To refuse a medical report if you choose.', 'To review your medical records and ask for corrections if anything is wrong.', 'An interpreter if there is a language barrier, or a speech or sensory difficulty.']),
     right(3, 'bulb', 'A clear understanding', 'You are entitled to full explanations of:', ['Your condition and how we plan to manage it.', 'Any test or procedure – its purpose, risks and alternatives.', 'Whether a procedure is experimental or part of research.', 'The expected outcomes and possible complications.', 'An itemized breakdown of your charges and our payment policies.'])])), 'and-section--sand') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Your role</p><h2>A partner in your care</h2><p>Being an informed, active part of your healthcare matters. We encourage you to:</p></div>') +
   html('<div class="and-values alignwide">%s</div>' % ''.join('<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in [
     ('ask', 'Ask questions', 'Whenever anything about your care is not clear.'),
     ('speak', 'Speak up', 'If something does not feel right, tell us straight away.'),
     ('thanks', 'Share your thanks', 'Let us know when our care exceeds your expectations.')])), 'and-section--white') + \
 section(html('<div class="nzm-cta alignwide"><h2>Were your rights not respected?</h2><p>If you have a concern, a suggestion or feedback, fill in our feedback form or speak with our Patient Relations team.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="/feedback/">Give feedback</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">Call +234 813 182 1516</a></p></div>' % TEL))
# FAQ
I['search'] = '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>'
I['shield2'] = '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>'
I['siren'] = '<path d="M7 18v-6a5 5 0 0 1 10 0v6"/><path d="M5 21h14M12 2v2M4.2 5.2l1.4 1.4M19.8 5.2l-1.4 1.4"/>'
def chips(items): return '<ul class="and-faq__chips">%s</ul>' % ''.join('<li>%s</li>' % i for i in items)
faq_items = [
 ('Appointments and check-ups', [
   ('Can I book an appointment?', '<p>We don’t have an appointment system yet – you can see the doctor on the day you visit. Every department has two or more doctors, so waiting times stay short.</p>'),
   ('Can I do a check-up test today?', '<p>Yes – you can do a check-up test on the day you visit the hospital. <a href="/checkup/">See our check-up packages</a>.</p>')]),
 ('Location and contact', [
   ('Where is your hospital located?', '<p>We are at 3-5 Amaji Street, New GRA, Port Harcourt, Rivers State. <a href="/contact/">Get directions</a>.</p>'),
   ('What is your contact number?', '<p>Call or message us on WhatsApp on <a href="tel:+2348131821516">+234 813 182 1516</a> – the line is open 24/7. You can also find all our details on the <a href="/contact/">Contact page</a>.</p>')]),
 ('Insurance', [
   ('Which insurance do you accept?', '<p><strong>International insurance</strong></p>' + chips(['BUPA', 'Allianz', 'Cigna', 'Henner', 'Aetna', 'Healix', 'NextCare Health', 'DavidShield', 'Eurocentre', 'MSH']) + '<p><strong>Local insurance</strong></p>' + chips(['United Health Care', 'Liberty Blue / Total Health Trust (GE, Ericsson and Elite staff only)', 'Precious Healthcare']))]),
 ('Maternity', [
   ('What is your antenatal and delivery rate?', '<p>Our antenatal and delivery rate at Anderson’s Hospital stands at 99%.</p>')]),
]
def faq_q(q, a): return '<details class="and-faq__item" data-and-faq-item><summary><span>%s</span><span class="and-faq__plus" aria-hidden="true"></span></summary><div class="and-faq__a">%s</div></details>' % (q, a)
faq = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Help centre</p><h2>Questions? <em class="and-em">We have answers</em></h2>
<p class="nzm-lead">Find quick answers about appointments, check-ups, insurance and how to reach us.</p>
<label class="and-dir__search and-faq__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search the questions</span><input type="search" placeholder="Search questions, e.g. insurance" data-and-faq-search></label></div>
<aside class="and-hours"><p class="and-hours__title">Opening hours</p>
<div class="and-hours__row"><span>Monday – Friday</span><strong>9:00 AM – 5:00 PM</strong></div>
<div class="and-hours__row"><span>Saturday</span><strong>9:00 AM – 2:00 PM</strong></div>
<div class="and-hours__row"><span>Sunday</span><strong>Closed</strong></div>
<div class="and-hours__em">%s<div><strong>Emergency: open 24/7</strong><span>Our emergency doctors and staff work around the clock.</span></div></div></aside>
</div>''' % ic('siren', 'and-hours__ico')), 'and-section--white') + \
 section(html('<div class="and-faq alignwide">%s<p class="and-dir__none" data-and-faq-none hidden>No question matches your search. Call us on <a href="%s">+234 813 182 1516</a> and we will help.</p></div>' % (''.join('<section class="and-faq__group" data-and-faq-group><h2>%s</h2>%s</section>' % (g, ''.join(faq_q(q, a) for q, a in items)) for g, items in faq_items), TEL)), 'and-section--sand') + \
 section(html('<div class="nzm-cta alignwide"><h2>Still have a question?</h2><p>Our team is happy to help – send us a message on WhatsApp or give us a call.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">Chat on WhatsApp</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">Call +234 813 182 1516</a></p></div>' % (WA, TEL)))
# Feedback
I['sun'] = '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>'
I['moon'] = '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>'
I['insta'] = '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>'
def shift(icon, who, when, num, tel, key):
    return '<div class="and-shift" data-and-shift="%s">%s<div><span class="and-shift__now">On duty now</span><strong>%s</strong><span class="and-shift__when">%s</span><a href="tel:%s">%s</a></div></div>' % (key, ic(icon, 'and-shift__ico'), who, when, tel, num)
fb_types = [('compliment', 'Compliment'), ('suggestion', 'Suggestion'), ('complaint', 'Complaint')]
feedback = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Your voice matters</p><h2>We would love to <em class="and-em">hear from you</em></h2>
<p class="nzm-lead">Tell us what went well, what we can do better, or anything that worried you. Every message is read by our management team.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="#feedback-form">Write to us</a></p></div>
<div class="and-shifts"><p class="and-shifts__title">Speak to a shift manager</p>%s%s</div>
</div>''' % (shift('sun', 'Day Shift Manager', 'Before 5:00 PM', '+234 811 695 0787', '+2348116950787', 'day'), shift('moon', 'Night Shift Manager', 'After 5:00 PM', '+234 706 999 9298', '+2347069999298', 'night'))), 'and-section--white') + \
 section(html('''<div class="and-fb alignwide" id="feedback-form">
<div class="and-fb__head"><p class="nzm-eyebrow">Feedback form</p><h2>Share your experience</h2><p>When you press send, WhatsApp opens with your message ready – just press send there.</p></div>
<form class="and-fb__form" data-and-feedback data-wa="%s">
<fieldset class="and-fb__types"><legend>What would you like to share?</legend>%s</fieldset>
<div class="and-fb__grid">
<label><span>Your name</span><input type="text" name="name" autocomplete="name" required></label>
<label><span>Phone or email</span><input type="text" name="contact" autocomplete="email" placeholder="So we can reply"></label>
<label><span>Department or service</span><input type="text" name="dept" placeholder="For example, Emergency"></label>
<label><span>Date of your visit</span><input type="date" name="date"></label>
</div>
<label class="and-fb__msg"><span>Your message</span><textarea name="message" rows="6" required placeholder="Tell us what happened"></textarea></label>
<div class="and-fb__actions"><button type="submit" class="nzm-btn">Send on WhatsApp</button><span class="and-fb__note">Please don’t include card numbers or other sensitive details.</span></div>
</form>
</div>''' % (WA, ''.join('<label class="and-fb__type"><input type="radio" name="type" value="%s"%s><span>%s</span></label>' % (n, ' checked' if n == 'suggestion' else '', l) for n, l in fb_types))), 'and-section--sand') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Other ways to reach us</p><h2>We are always listening</h2></div>') +
   html('<div class="and-values alignwide">%s</div>' % ''.join('<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(i, 'and-pledge__ico'), t, d) for i, t, d in [
     ('phone', 'Call us', '<a href="%s">+234 813 182 1516</a><br>Open 24/7' % TEL),
     ('mail', 'Email us', '<a href="mailto:info@andersonshospital.com">info@andersonshospital.com</a>'),
     ('chat', 'WhatsApp us', '<a href="%s">+234 813 182 1516</a><br>Our quickest way to reply' % WA)])), 'and-section--white')
def wa_booking(c): return c.replace('href="%s">Book' % TEL, 'href="%s">Book' % WA)
for slug, c in (('home', home), ('contact', contact), ('mission-vision', mission), ('our-quality-policy', quality), ('from-the-medical-director', director), ('all-departments', alldepts), ('checkup', checkup), ('rooms-and-suits', rooms), ('visiting-hours', visiting), ('patients-right', prights), ('faq', faq), ('feedback', feedback)):
    open(os.path.join(OUT, slug + '.html'), 'w').write(wa_booking(c))
print('built')
