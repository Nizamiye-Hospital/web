# Anderson's Hospital: designed content for the homepage and contact page. Output: anderson/pages/<slug>.html
import os
OUT = os.path.join(os.path.dirname(__file__), '..', 'pages')
P = '/wp-content/uploads/2026/12/'
TEL = 'tel:+2348131821516'
MAPS = 'https://www.google.com/maps/search/?api=1&amp;query=Anderson%27s+Hospital+3-5+Amaji+Street+New+GRA+Port+Harcourt'
I = {
 'phone':'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
 'pin':'<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
 'calendar':'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
 'doctor':'<circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/><path d="M12 13v4M10 15h4"/>',
 'heart':'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
 'mail':'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
 'clock':'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
}
def ic(n, cls='nzm-ico'): return '<span class="%s"><svg viewBox="0 0 24 24" aria-hidden="true">%s</svg></span>' % (cls, I[n])
def html(s): return '<!-- wp:html -->\n%s\n<!-- /wp:html -->\n\n' % s.strip()
def section(inner, cls=''): return '<!-- wp:group {"align":"full","className":"and-section %s","layout":{"type":"constrained","contentSize":"1200px"}} -->\n<div class="wp-block-group alignfull and-section %s">%s</div>\n<!-- /wp:group -->\n\n' % (cls, cls, inner)
depts = [('General Surgery','/general-surgery/'),('Neurosurgery','/neurosurgery/'),('Orthopaedic Surgery','/orthopaedics-traumatology/'),('Urology','/urology/'),('Anaesthesiology','/anaesthesiology/'),('Internal Medicine','/internal-medicine/'),('Cardiology','/cardiology/'),('Nephrology & Dialysis','/nephrology/'),('Neurology','/neurology/'),('Obstetrics & Gynaecology','/obstetrics-gynaecology/'),('Paediatrics','/pediatrics/'),('Ophthalmology','/ophthalmology-eye-clinic/'),('ENT','/ent/'),('Dentistry','/dentistry/'),('Radiology','/units/radiology/'),('Emergency','/emergency-services/')]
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
 html('<div class="and-quick alignwide"><a class="is-em" href="%s">%s<span><strong>Emergency 24/7</strong><small>+234 813 182 1516</small></span></a><a href="%s">%s<span><strong>Get directions</strong><small>3-5 Amaji Street, New GRA</small></span></a><a href="%s">%s<span><strong>Book a visit</strong><small>Call our patient team</small></span></a><a href="/doctors/">%s<span><strong>Our doctors</strong><small>Meet our specialists</small></span></a></div>' % (TEL, ic('phone'), MAPS, ic('pin'), TEL, ic('calendar'), ic('doctor'))) + \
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
contact = section(html('''<div class="and-feature">
<div><p class="nzm-tag">We would love to hear from you</p><h2>Get in touch</h2><p>Call us for appointments, questions and directions. For emergencies, come straight to our emergency entrance – we are open 24 hours a day.</p>
<ul class="nzm-contact-list">%s</ul></div>
<div class="and-feature__img"><img src="%sand-emergency-entrance.webp" alt="The emergency entrance and ambulance at Anderson’s Hospital" loading="lazy"></div>
</div>''' % (''.join([cinfo('pin', 'Address', '<a href="%s">3-5 Amaji Street, New GRA, Port Harcourt 500271, Rivers State</a>' % MAPS),
   cinfo('phone', 'Phone (24/7)', '<a href="%s">+234 813 182 1516</a>' % TEL),
   cinfo('mail', 'Email', '<a href="mailto:info@andersonshospital.com">info@andersonshospital.com</a>'),
   cinfo('clock', 'Emergency', 'Open 24 hours, 7 days a week')]), P))) + \
 html('<div class="nzm-map alignwide"><iframe loading="lazy" title="Map to Anderson’s Hospital, Port Harcourt" src="https://maps.google.com/maps?q=3-5%20Amaji%20Street%2C%20New%20GRA%2C%20Port%20Harcourt&amp;z=15&amp;output=embed" allowfullscreen></iframe></div>') + \
 section(html('<div class="and-group alignwide"><div><strong>Part of the Nizamiye Group of Hospitals</strong><p>Looking for our hospitals in Abuja, Uganda or Kenya?</p></div><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">See all group hospitals</a></div>'))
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
for slug, c in (('home', home), ('contact', contact), ('mission-vision', mission)):
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)
print('built')
