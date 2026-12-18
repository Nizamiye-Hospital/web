# Nizamiye Exclusive Clinics (Asokoro): homepage, contact and All Departments. Output: asokoro/pages/<slug>.html
# Reuses the layout helpers of the Anderson's builder; text, photos and numbers are Asokoro's own.
import os
HERE = os.path.dirname(os.path.abspath(__file__))
AB = os.path.join(HERE, '..', '..', 'anderson', 'tools', 'build_pages.py')
ns = {'__file__': AB}
exec(open(AB).read().split('\nhome = section(')[0], ns)
html, section, ic, I = ns['html'], ns['section'], ns['ic'], ns['I']
OUT = os.path.join(HERE, '..', 'pages')
P = '/wp-content/uploads/2026/12/'
TEL = 'tel:+2348131475461'
PHONE = '+234 813 147 5461'
WA = 'https://wa.me/2348131475461'
ADDR = '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'
MAPS = 'https://www.google.com/maps/search/?api=1&amp;query=Nizamiye+Exclusive+Clinic+%26+Beauty+Center%2C+129+Yakubu+Gowon+Cres%2C+Asokoro%2C+Aso+900103%2C+Federal+Capital+Territory&amp;query_place_id=ChIJTYTfMAALThARJih6aAHZNZk'
I['diamond'] = '<path d="M6 3h12l4 6-10 12L2 9z"/><path d="M2 9h20M9 3l3 6 3-6M12 9v12"/>'
I['leaf'] = '<path d="M5 21c0-9 5-15 15-16-1 10-7 15-15 16z"/><path d="M5 21l8-8"/>'
I['lock'] = '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'

def tile(img, title, text, href='', wide=False):
    inner = '<img src="%s%s-1600.webp" alt="%s at Nizamiye Exclusive Clinics, Asokoro" loading="lazy"><div><strong>%s</strong><span>%s</span></div>' % (P, img, title, title, text)
    cls = 'and-service' + (' and-service--wide' if wide else '')
    return ('<a class="%s" href="%s">%s</a>' % (cls, href, inner)) if href else '<div class="%s">%s</div>' % (cls, inner)

clinics = [('Internal Medicine', '/internal-medicine/'), ('Cardiology', '/cardiology/'), ('Dermatology', '/dermatology/'),
           ('Obstetrics &amp; Gynaecology', '/obstetrics-gynaecology/'), ('Pediatrics', '/pediatrics/'), ('Eye Clinic', '/ophthalmology-eye-clinic/'),
           ('ENT', '/ent/'), ('Dental Clinic', '/dental-clinic/'), ('Physiotherapy', '/physiotherapy/'), ('Dietitian Services', '/internal-branches/dietitian-services/'),
           ('Radiology', '/units/radiology/'), ('Pharmacy', '/pharmacy/'), ('Check-up', '/checkup/')]

home = section(html('''
<div class="and-hero__grid">
<div>
<p class="nzm-tag">Asokoro, Abuja · Nizamiye Hospital</p>
<h1>Exclusive care, <em>discreetly delivered</em>.</h1>
<p class="nzm-lead">Private consultations with experienced specialists, in an elegant and calm setting – with the full strength of Nizamiye Hospital behind you.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book a Consultation</a><a class="nzm-btn nzm-btn--ghost" href="/all-departments/">Our Clinics</a></p>
<ul class="and-hero__ticks"><li>Private, unhurried consultations</li><li>%d clinics and services</li><li>Part of Nizamiye Hospital</li></ul>
</div>
<div class="and-hero__media and-blob"><img src="%saso-lobby-staircase-1600.webp" alt="The grand staircase in the lobby of Nizamiye Exclusive Clinics, Asokoro" fetchpriority="high"><div class="and-hero__badge">%s<div><b>Book your visit</b><span>%s</span></div></div></div>
</div>''' % (WA, len(clinics), P, ic('phone'), PHONE)), 'and-hero') + \
 html('<div class="and-quick alignwide"><a href="%s">%s<span><strong>Call us</strong><small>%s</small></span></a><a href="%s">%s<span><strong>Get directions</strong><small>129 Yakubu Gowon Cres, Asokoro</small></span></a><a href="%s">%s<span><strong>Book a visit</strong><small>Message us on WhatsApp</small></span></a><a href="/doctors/">%s<span><strong>Our doctors</strong><small>Meet our specialists</small></span></a></div>' % (TEL, ic('phone'), PHONE, MAPS, ic('pin'), WA, ic('calendar'), ic('doctor'))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Inside Nizamiye Exclusive</p><h2>Refined spaces, <em class="and-em">personal care</em></h2><p>From our grand lobby to private consultation rooms – take a look at where our specialists care for you.</p></div>') +
   html('<div class="and-services alignwide">%s</div>' % ''.join([
     tile('aso-main-lobby', 'Our lobby', 'A calm, elegant welcome', '', True),
     tile('aso-eye-clinic', 'Eye Clinic', 'Eye examinations and treatment', '/ophthalmology-eye-clinic/'),
     tile('aso-e-n-t-clinic', 'ENT', 'Ear, nose and throat care', '/ent/'),
     tile('aso-dental-clinic', 'Dental Clinic', 'Dental care for the whole family', '/dental-clinic/'),
     tile('aso-pediatrics-clinic', 'Pediatrics', 'A friendly clinic for children', '/pediatrics/'),
     tile('aso-physio-1', 'Physiotherapy', 'Rehabilitation and pain relief', '/physiotherapy/'),
     tile('aso-pharmacy', 'Pharmacy', 'Your prescriptions, on site', '/pharmacy/')]))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Our clinics</p><h2>Specialists, under one elegant roof</h2><p>Choose a clinic to learn more – or message us and we will match you with the right specialist.</p></div>') +
   html('<div class="and-depts alignwide">%s</div>' % ''.join('<a href="%s">%s</a>' % (u, n) for n, u in clinics)) +
   html('<p style="text-align:center;margin-top:1.5rem"><a class="nzm-btn nzm-btn--ghost" href="/all-departments/">All clinics</a></p>'), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%saso-left-waiting-room-1-1600.webp" alt="A private waiting lounge at Nizamiye Exclusive Clinics" loading="lazy"></div>
<div><p class="nzm-eyebrow">Comfort and privacy</p><h2>Designed around you</h2><p>Elegant waiting lounges, private consultation rooms and a quiet, unhurried atmosphere – so every visit feels personal.</p>
<ul class="nzm-checks"><li>Private waiting lounges</li><li>Unhurried consultations with experienced specialists</li><li>A peaceful garden and quiet spaces to rest</li></ul>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book a Consultation</a></p></div>
</div>''' % (P, WA)), 'and-section--white') + \
 section(html('''<div class="and-feature and-feature--rev">
<div class="and-feature__img"><img src="%saso-exterior-1-1600.webp" alt="The Nizamiye Exclusive Clinics building in Asokoro, Abuja" loading="lazy"></div>
<div><p class="nzm-eyebrow">Part of Nizamiye Hospital</p><h2>The Nizamiye standard, <em class="and-em">in Asokoro</em></h2><p>Nizamiye Exclusive Clinics is part of Nizamiye Hospital and the Nizamiye Group of Hospitals – sharing one standard of care across Nigeria, Uganda and Kenya.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="https://nizamiye.ng/">Visit Nizamiye Hospital</a><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">Meet the group</a></p></div>
</div>''' % P)) + \
 section(html('<div class="nzm-cta alignwide"><h2>Book your private consultation</h2><p>Message our patient team on WhatsApp or give us a call – we will find a time that suits you.</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">Call %s</a></p></div>' % (WA, TEL, PHONE)))

def cinfo(icon, label, value): return '<li>%s<span><strong>%s</strong>%s</span></li>' % (ic(icon), label, value)
def branch(img, name, place, lines, site='', flag=''):
    body = ''.join('<li>%s<span>%s</span></li>' % (ic(i, 'and-branch__ico'), t) for i, t in lines)
    return '<article class="and-branch"><div class="and-branch__media"><img src="%s%s" alt="%s" loading="lazy"><span class="and-branch__flag">%s</span></div><div class="and-branch__body"><h3>%s</h3><p class="and-branch__place">%s</p><ul>%s</ul>%s</div></article>' % (P, img, name, flag, name, place, body, ('<a class="and-branch__link" href="%s">Visit website →</a>' % site) if site else '')
branches = ''.join([
  branch('and-branch-nizamiye-hospital-abuja-1600.webp', 'Nizamiye Hospital', 'Abuja, Nigeria – the group’s main hospital', [('pin', 'Plot 113, Sector S, Cadastral Zone, Life Camp, Abuja'), ('phone', '<a href="tel:+2348056339444">+234 805 633 9444</a>')], 'https://nizamiye.ng/', 'Nigeria'),
  branch('and-branch-nizamiye-beauty-clinic.avif', 'Nizamiye Beauty Clinic', 'Asokoro, Abuja – in the same building', [('pin', ADDR), ('phone', '<a href="tel:+2349123333376">+234 912 333 3376</a>')], 'https://beauty.nizamiye.ng/', 'Nigeria'),
  branch('and-branch-andersons-hospital-port-harcourt-1600.webp', 'Anderson’s Hospital', 'Port Harcourt, Nigeria', [('pin', '3-5 Amaji Street, New GRA, Port Harcourt'), ('phone', '<a href="tel:+2348131821516">+234 813 182 1516</a>')], 'https://andersonshospital.com/', 'Nigeria'),
  branch('and-branch-nile-international-hospital-1600.webp', 'Nile International Hospital', 'Jinja, Uganda', [('pin', 'Scott Road, Plot 2-16, Walukuba, Jinja'), ('phone', '<a href="tel:+256706202590">+256 706 202 590</a>'), ('mail', '<a href="mailto:info@nih.co.ug">info@nih.co.ug</a>')], 'https://nih.co.ug/', 'Uganda'),
  branch('and-branch-afya-international-hospital-1600.webp', 'AFYA International Hospital', 'Malindi, Kenya', [('pin', 'Malindi, Kenya')], '', 'Kenya')])
contact = section(html('''<div class="and-contact alignwide">
<div class="and-contact__card"><p class="nzm-tag">Asokoro, Abuja</p><h2>Nizamiye Exclusive <em class="and-em">Clinics</em></h2>
<p class="and-contact__lead">Call, message or visit us – our patient team will gladly help with appointments, questions and directions.</p>
<ul class="nzm-contact-list">%s</ul>
<div class="and-contact__actions"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="%s">Call now</a><a class="nzm-btn nzm-btn--ghost" href="%s">Directions</a></div></div>
<div class="and-contact__photo"><img src="%saso-exterior-2-1600.webp" alt="Nizamiye Exclusive Clinics building on Yakubu Gowon Crescent, Asokoro" loading="lazy"><span class="and-contact__badge">%s<span><strong>Book your visit</strong>%s</span></span></div>
</div>''' % (''.join([cinfo('pin', 'Address', '<a href="%s">%s</a>' % (MAPS, ADDR)),
   cinfo('phone', 'Phone', '<a href="%s">%s</a>' % (TEL, PHONE)),
   cinfo('chat', 'WhatsApp', '<a href="%s">Chat with us on WhatsApp</a>' % WA),
   cinfo('mail', 'Email', '<a href="mailto:info@nizamiye.ng">info@nizamiye.ng</a>')]), WA, TEL, MAPS, P, ic('phone'), PHONE)), 'and-section--white') + \
 html('<div class="nzm-map alignwide"><iframe data-nzm-map loading="lazy" title="Map to Nizamiye Exclusive Clinics, Asokoro" src="https://maps.google.com/maps?q=Nizamiye%20Exclusive%20Clinic%20%26%20Beauty%20Center%2C%20129%20Yakubu%20Gowon%20Cres%2C%20Asokoro%2C%20Aso%20900103%2C%20Federal%20Capital%20Territory&amp;z=17&amp;output=embed" allowfullscreen></iframe></div>') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Nizamiye Group of Hospitals</p><h2>Our hospitals and clinics</h2><p>Nizamiye Exclusive Clinics is part of a network across Nigeria, Uganda and Kenya. Contact a branch directly – or call us and we will connect you.</p></div>') +
   html('<div class="and-branches alignwide">%s</div>' % branches) +
   html('<p style="text-align:center;margin-top:1.75rem"><a class="nzm-btn nzm-btn--ghost" href="https://nizamiye.group/">Visit Nizamiye Group</a></p>'), 'and-section--sand')

alldepts = section(html('[and_dept_directory]'), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%saso-main-lobby-left-1600.webp" alt="The lobby of Nizamiye Exclusive Clinics" loading="lazy"></div>
<div><p class="nzm-eyebrow">Not sure where to start?</p><h2>We will guide you to the <em class="and-em">right specialist</em></h2><p class="nzm-lead">Tell our patient team what you are experiencing and we will book you with the right doctor.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="%s">Call %s</a></p></div>
</div>''' % (P, WA, TEL, PHONE)), 'and-section--white')

for slug, c in (('home', home), ('contact', contact), ('all-departments', alldepts)):
    assert 'Anderson’s Hospital,' not in c and 'Port Harcourt, Rivers' not in c
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)
print('built')
