# Nizamiye Beauty Clinic (staging.beauty.nizamiye.ng): all page content. Output: beauty/pages/<slug>.html
# Layout helpers come from the Anderson's builder (same classes as the Asokoro and Anderson's themes);
# treatment pages use the department layout of tools/build_dept_pages.py. Text: beauty/tools/treatments.py.
import os
HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(HERE))
OUT = os.path.join(HERE, '..', 'pages'); os.makedirs(OUT, exist_ok=True)
ab = {'__file__': os.path.join(ROOT, 'anderson', 'tools', 'build_pages.py')}
exec(open(ab['__file__']).read().split('\nhome = section(')[0], ab)
html, section, ic, I = ab['html'], ab['section'], ab['ic'], ab['I']
NB = os.path.join(ROOT, 'tools', 'build_dept_pages.py')
dp = {'__file__': NB}; exec(open(NB).read().split("\nexec(open(os.path.join(os.path.dirname(__file__), 'dept_data.py')).read())")[0], dp)
dept_page = dp['dept_page']
tr = {}; exec(open(os.path.join(HERE, 'treatments.py')).read(), tr); T = tr['T']

P = '/wp-content/uploads/2026/12/'
PHONE, TEL, WA = '+234 912 333 3376', 'tel:+2349123333376', 'https://wa.me/2349123333376'
ADDR = '129 Yakubu Gowon Cres, Asokoro, Aso 900103, Federal Capital Territory'
MAPS = 'https://www.google.com/maps/search/?api=1&amp;query=Nizamiye+Exclusive+Clinic+%26+Beauty+Center%2C+129+Yakubu+Gowon+Cres%2C+Asokoro%2C+Aso+900103%2C+Federal+Capital+Territory&amp;query_place_id=ChIJTYTfMAALThARJih6aAHZNZk'
HOURS = [('Monday – Saturday', '8:00 AM – 8:00 PM'), ('Sunday', 'Closed')]
I['sparkle'] = '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>'
I['leaf'] = '<path d="M5 21c0-9 5-15 15-16-1 10-7 15-15 16z"/><path d="M5 21l8-8"/>'
I['lock'] = '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'
I['stetho'] = '<path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v3a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="12" r="2"/>'
I['insta'] = '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>'
I['clock'] = '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'
for k in ('chat', 'mail', 'pin', 'phone', 'calendar'):
    I.setdefault(k, dp['I'].get(k, ''))

def img(name, alt, size=1600, extra=''): return '<img src="%s%s-%d.webp" alt="%s" loading="lazy"%s>' % (P, name, size, alt, extra)
def tile(name, title, text, href):
    return '<a class="and-service" href="%s">%s<div><strong>%s</strong><span>%s</span></div></a>' % (href, img(name, title + ' at Nizamiye Beauty Clinic'), title, text)
def cta(title, text):
    return section(html('<div class="nzm-cta alignwide"><h2>%s</h2><p>%s</p><p class="nzm-cta__btns"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost-light" href="%s">Call %s</a></p></div>' % (title, text, WA, TEL, PHONE)))

names = [(d['name'], '/treatments/%s/' % s) for s, d in T.items()]

# ---------------- Home ----------------
home = section(html('''
<div class="and-hero__grid">
<div>
<p class="nzm-tag">Asokoro, Abuja · Nizamiye Hospital</p>
<h1>Skin you feel <em>good in</em>.</h1>
<p class="nzm-lead">Face, skin and body treatments with proven technology – planned around you by an experienced team, in a calm and private clinic.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book a consultation</a><a class="nzm-btn nzm-btn--ghost" href="/treatments/">Our treatments</a></p>
<ul class="and-hero__ticks"><li>Honest advice, no pressure</li><li>%d treatments</li><li>Part of Nizamiye Hospital</li></ul>
</div>
<div class="and-hero__media and-blob"><img src="%snb-hero-1600.webp" alt="A therapist giving an Ultherapy treatment at Nizamiye Beauty Clinic" fetchpriority="high"><div class="and-hero__badge">%s<div><b>Message us</b><span>%s</span></div></div></div>
</div>''' % (WA, len(T), P, ic('chat'), PHONE)), 'and-hero nb-hero') + \
 html('<div class="and-quick alignwide"><a href="%s">%s<span><strong>WhatsApp us</strong><small>The quickest way to book</small></span></a><a href="%s">%s<span><strong>Call us</strong><small>%s</small></span></a><a href="%s">%s<span><strong>Find us</strong><small>129 Yakubu Gowon Cres, Asokoro</small></span></a><a href="/contact/">%s<span><strong>Open Mon – Sat</strong><small>8:00 AM – 8:00 PM</small></span></a></div>' % (WA, ic('chat'), TEL, ic('phone'), PHONE, MAPS, ic('pin'), ic('clock'))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Treatments</p><h2>Care for your <em class="and-em">face, skin and body</em></h2><p>Choose an area to see the treatments – or tell us your concern and we will suggest what suits you.</p></div>') +
   html('<div class="and-services alignwide nb-areas">%s</div>' % ''.join([
     tile('nb-ult-1', 'Face', 'Lifting, firming, anti-wrinkle and fillers', '/treatments/?group=face'),
     tile('nb-hydra-1', 'Skin', 'Facials, peels, microneedling', '/treatments/?group=skin'),
     tile('nb-evx-1', 'Body', 'Contouring, fat reduction, cellulite', '/treatments/?group=body'),
     tile('nb-optimas', 'Laser &amp; light', 'Hair removal, sun spots, redness', '/treatments/?group=laser-light'),
     tile('nb-room-2', 'Cosmetic surgery', 'With the surgeons of Nizamiye Hospital', '/treatments/cosmetic-surgery/')]))) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">All treatments</p><h2>What we offer</h2></div>') +
   html('<div class="and-depts alignwide">%s</div>' % ''.join('<a href="%s">%s</a>' % (u, n) for n, u in names)), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%snb-room-3-1600.webp" alt="A treatment room at Nizamiye Beauty Clinic" loading="lazy"></div>
<div><p class="nzm-eyebrow">Your first visit</p><h2>It starts with a <em class="and-em">conversation</em></h2><p>Every treatment begins with a consultation. We look at your skin or the area that bothers you, ask about your health and explain the options – including when a treatment is not right for you.</p>
<ol class="nb-steps"><li><strong>Say hello</strong><span>Tell us your concern on WhatsApp or by phone. We suggest a time.</span></li><li><strong>Consultation</strong><span>An assessment, honest advice and a clear plan with prices.</span></li><li><strong>Treatment</strong><span>Start the same day only if you want to and it is safe – or take time to decide.</span></li></ol>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">Book a consultation</a></p></div>
</div>''' % (P, WA)), 'and-section--white') + \
 section(html('''<div class="and-feature and-feature--rev">
<div class="and-feature__img"><img src="%snb-treat-1600.webp" alt="A Hydra Beauty Facial at Nizamiye Beauty Clinic" loading="lazy"></div>
<div><p class="nzm-eyebrow">Medical care behind every treatment</p><h2>The safety of <em class="and-em">a hospital</em></h2><p>Nizamiye Beauty Clinic is the aesthetic clinic of Nizamiye Hospital. Injectables are given by doctors, devices are used by trained therapists, and a full hospital team is there if you ever need it.</p>
<ul class="nzm-checks"><li>Doctor-led injectables and medical checks</li><li>Proven devices: Ultherapy, Morpheus8, EvolveX, Cold Lipolysis, VelaShape</li><li>Single-use needles and hospital-standard hygiene</li><li>Settings chosen with care for darker skin</li></ul></div>
</div>''' % P)) + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Inside the clinic</p><h2>Calm, bright and <em class="and-em">private</em></h2></div>') +
   html('<div class="nb-gallery alignwide">%s%s%s%s</div>' % (img('nb-room-1', 'Treatment room with a facial bed and Hydra facial machine'), img('nb-room-5', 'Treatment room with a chandelier', 800), img('nb-shelves', 'Skin care products in the clinic', 800), img('nb-room-6', 'A treatment room at Nizamiye Beauty Clinic', 800))), 'and-section--sand') + \
 cta('Ready when you are', 'Message us on WhatsApp or call – we will answer your questions and find a time that suits you.')

# ---------------- Treatments directory ----------------
treatments = section(html('[and_dept_directory]'), 'and-section--sand') + \
 section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%snb-client-1600.webp" alt="A relaxed client after a facial at Nizamiye Beauty Clinic" loading="lazy"></div>
<div><p class="nzm-eyebrow">Not sure what you need?</p><h2>Tell us your concern – <em class="and-em">we will guide you</em></h2><p class="nzm-lead">Send a message about what bothers you, with a photo if you like. We will suggest the right treatment and book your consultation.</p>
<p class="and-hero__btns"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="%s">Call %s</a></p></div>
</div>''' % (P, WA, TEL, PHONE)), 'and-section--white')

# ---------------- About ----------------
def value(icon, title, text): return '<div class="and-value">%s<h3>%s</h3><p>%s</p></div>' % (ic(icon, 'and-pledge__ico'), title, text)
about = section(html('''<div class="and-feature">
<div class="and-feature__img"><img src="%snb-room-3-1600.webp" alt="Treatment room at Nizamiye Beauty Clinic, Asokoro" loading="lazy"></div>
<div><p class="nzm-eyebrow">About us</p><h2>The aesthetic clinic of <em class="and-em">Nizamiye Hospital</em></h2>
<p class="nzm-lead">Nizamiye Beauty Clinic brings proven skin, face and body treatments to Asokoro, Abuja – with the medical standards of Nizamiye Hospital behind every visit.</p>
<p>We share our building on Yakubu Gowon Crescent with Nizamiye Exclusive Clinics, the specialist clinics of Nizamiye Hospital. That means a doctor is always close by, and when you need a specialist – a dermatologist, a surgeon – we can arrange it easily.</p></div>
</div>''' % P), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">How we work</p><h2>What you can expect</h2></div>') +
   html('<div class="and-values alignwide">%s</div>' % ''.join([
     value('chat', 'Honest advice', 'We tell you what a treatment can and cannot do, and when it is not right for you.'),
     value('stetho', 'Medical safety', 'Doctor-led injectables, health checks before treatment, and a hospital team behind us.'),
     value('sparkle', 'Proven technology', 'Devices with strong clinical evidence, used by trained therapists.'),
     value('leaf', 'Care for every skin tone', 'Settings and products chosen carefully for darker skin.'),
     value('lock', 'Privacy', 'Private treatment rooms and discretion at every step.'),
     value('heart', 'Unhurried care', 'Time to ask questions, and follow-up after your treatment.')])), 'and-section--sand') + \
 section(html('<div class="nb-gallery alignwide">%s%s%s%s</div>' % (img('nb-room-2', 'Body treatment room with EvolveX and VelaShape devices'), img('nb-ult-2', 'Ultherapy treatment', 800), img('nb-hydra-2', 'Hydra Beauty Facial', 800), img('nb-vela-1', 'VelaShape treatment', 800))), 'and-section--white') + \
 cta('Come and meet us', 'Book a consultation on WhatsApp or by phone – we are open Monday to Saturday.')

# ---------------- Before & after your treatment ----------------
def fq(items): return '<div class="nzm-fq">%s</div>' % ''.join('<details class="nzm-fq__item"%s><summary><span>%s</span><span class="nzm-fq__plus" aria-hidden="true"></span></summary><div class="nzm-fq__a">%s</div></details>' % (' open' if k == 0 else '', t, b) for k, (t, b) in enumerate(items))
visit = section(html('<div class="and-head"><p class="nzm-eyebrow">Your visit</p><h2>Before your treatment</h2><p>A little preparation helps your treatment go smoothly and safely. Your therapist will also give you advice for your specific treatment.</p></div>') +
   html(fq([('Tell us about your health', '<p>Let us know about medicines, supplements, allergies, skin conditions, recent procedures and whether you are pregnant or breastfeeding. Some treatments need to wait or are not suitable.</p>'),
            ('Protect your skin from the sun', '<p>Avoid strong sun, sunbeds and self-tan for 2 to 4 weeks before laser, IPL and peels. Tanned skin is more likely to react.</p>'),
            ('Pause strong skin products', '<p>Stop retinol, exfoliating acids and scrubs on the area 3 to 5 days before facials, peels, microneedling and Morpheus8.</p>'),
            ('Laser hair removal', '<p>Shave the area the day before. Do not wax, pluck or use hair-removal cream for 4 weeks before your session.</p>'),
            ('Injectables', '<p>If you can, avoid alcohol, aspirin and fish oil for a day or two before to reduce bruising. Do not stop prescribed medicines without asking your doctor.</p>'),
            ('On the day', '<p>Come with clean skin and no make-up on the area, and allow time for the consultation and, if needed, numbing cream.</p>')])), 'and-section--white') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Aftercare</p><h2>After your treatment</h2><p>Simple aftercare protects your skin and your results.</p></div>') +
   html(fq([('Sunscreen every day', '<p>Use a broad-spectrum sunscreen of SPF 30 or more every morning, and reapply when you are outdoors. This matters most after peels, laser, IPL and microneedling.</p>'),
            ('Be gentle with your skin', '<p>Use a mild cleanser and a plain moisturiser for a few days. Do not pick or scratch peeling skin or small scabs.</p>'),
            ('Heat and exercise', '<p>After most treatments, avoid saunas, hot baths, swimming and hard exercise for 24 to 48 hours.</p>'),
            ('Make-up', '<p>Wait 12 to 24 hours before make-up after injectables, microneedling and Morpheus8.</p>'),
            ('When to call us', '<p>Some redness, swelling or tenderness is normal. Call us straight away if you have severe or increasing pain, blistering, signs of infection, or skin that turns pale or dusky after fillers.</p>')])), 'and-section--sand') + \
 cta('Questions about your treatment?', 'Message us on WhatsApp – we are happy to help before and after your visit.')

# ---------------- FAQ ----------------
faq_q = lambda q, a: '<details class="and-faq__item" data-and-faq-item><summary><span>%s</span><span class="and-faq__plus" aria-hidden="true"></span></summary><div class="and-faq__a">%s</div></details>' % (q, a)
faq_items = [
 ('Booking and visits', [
   ('How do I book?', '<p>Message us on <a href="%s">WhatsApp</a> or call <a href="%s">%s</a>. Tell us what you would like help with and we will suggest a time.</p>' % (WA, TEL, PHONE)),
   ('Do I need a consultation first?', '<p>Yes. Every treatment starts with a consultation, so we can check that it is safe and right for you and explain what to expect.</p>'),
   ('Can I have treatment on the same day?', '<p>Often, yes – if you want to and it is safe. For some treatments we need a patch test or a few days of preparation first.</p>'),
   ('Where are you?', '<p>At 129 Yakubu Gowon Crescent, Asokoro, in the same building as Nizamiye Exclusive Clinics. <a href="%s">Get directions</a>.</p>' % MAPS)]),
 ('Treatments', [
   ('Which treatment is right for me?', '<p>It depends on your concern, your skin type and your goals. Send us a message with your concern – and a photo if you like – and we will guide you.</p>'),
   ('Are your treatments safe for dark skin?', '<p>Yes, when the right treatment and settings are chosen. We use technology designed for darker skin, such as the Diolaze XL laser and Morpheus8, and we will tell you when a treatment such as IPL is not the best choice.</p>'),
   ('Who does the treatments?', '<p>Injectables are given by doctors. Facials and device treatments are done by trained therapists, with doctors of Nizamiye Hospital on hand.</p>'),
   ('Do treatments hurt?', '<p>Most are comfortable. For treatments that can sting, such as microneedling, Morpheus8 or injectables, we use numbing cream.</p>')]),
 ('Prices and payment', [
   ('How much do treatments cost?', '<p>Prices depend on the treatment, the area and the number of sessions. We give you a clear price in naira at your consultation. Ask us on WhatsApp for a guide.</p>'),
   ('Do you offer packages?', '<p>Yes, many treatments work best as a course, and we offer packages for courses of sessions. Ask us for details.</p>')])]
faq = section(html('''<div class="and-feature">
<div><p class="nzm-eyebrow">Help centre</p><h2>Questions? <em class="and-em">We have answers</em></h2>
<p class="nzm-lead">Quick answers about booking, treatments and prices.</p>
<label class="and-dir__search and-faq__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search the questions</span><input type="search" placeholder="Search questions, e.g. dark skin" data-and-faq-search></label></div>
<aside class="and-hours"><p class="and-hours__title">Opening hours</p>
%s
<div class="and-hours__em">%s<div><strong>Message us any time</strong><span>We reply on <a href="%s">WhatsApp</a> during opening hours.</span></div></div></aside>
</div>''' % (''.join('<div class="and-hours__row"><span>%s</span><strong>%s</strong></div>' % h for h in HOURS), ic('chat', 'and-hours__ico'), WA)), 'and-section--white') + \
 section(html('<div class="and-faq alignwide">%s<p class="and-dir__none" data-and-faq-none hidden>No question matches your search. Message us on <a href="%s">WhatsApp</a> and we will help.</p></div>' % (''.join('<section class="and-faq__group" data-and-faq-group><h2>%s</h2>%s</section>' % (g, ''.join(faq_q(q, a) for q, a in items)) for g, items in faq_items), WA)), 'and-section--sand') + \
 cta('Still have a question?', 'Our team is happy to help – send us a message on WhatsApp or give us a call.')

# ---------------- Contact ----------------
def cinfo(icon, label, value): return '<li>%s<span><strong>%s</strong>%s</span></li>' % (ic(icon), label, value)
contact = section(html('''<div class="and-contact alignwide">
<div class="and-contact__card"><p class="nzm-tag">Asokoro, Abuja</p><h2>Nizamiye Beauty <em class="and-em">Clinic</em></h2>
<p class="and-contact__lead">The quickest answer comes on WhatsApp. You can also call or visit us.</p>
<ul class="nzm-contact-list">%s</ul>
<div class="and-contact__actions"><a class="nzm-btn" href="%s">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost" href="%s">Call now</a><a class="nzm-btn nzm-btn--ghost" href="%s">Directions</a></div></div>
<div class="and-contact__photo"><img src="%snb-room-3-1600.webp" alt="Treatment room at Nizamiye Beauty Clinic" loading="lazy"><span class="and-contact__badge">%s<span><strong>Open Monday – Saturday</strong>8:00 AM – 8:00 PM</span></span></div>
</div>''' % (''.join([cinfo('pin', 'Address', '<a href="%s">%s</a>' % (MAPS, ADDR)),
   cinfo('chat', 'WhatsApp', '<a href="%s">%s</a>' % (WA, PHONE)),
   cinfo('phone', 'Phone', '<a href="%s">%s</a>' % (TEL, PHONE)),
   cinfo('mail', 'Email', '<a href="mailto:beauty@nizamiye.ng">beauty@nizamiye.ng</a>'),
   cinfo('insta', 'Instagram', '<a href="https://www.instagram.com/nizamiyebeauty/" rel="noopener">@nizamiyebeauty</a>'),
   cinfo('clock', 'Opening hours', 'Monday – Saturday, 8:00 AM – 8:00 PM<br>Sunday closed')]), WA, TEL, MAPS, P, ic('clock'))), 'and-section--white') + \
 html('<div class="nzm-map alignwide"><iframe data-nzm-map loading="lazy" title="Map to Nizamiye Beauty Clinic, Asokoro" src="https://maps.google.com/maps?q=Nizamiye%20Exclusive%20Clinic%20%26%20Beauty%20Center%2C%20129%20Yakubu%20Gowon%20Cres%2C%20Asokoro%2C%20Aso%20900103%2C%20Federal%20Capital%20Territory&amp;z=17&amp;output=embed" allowfullscreen></iframe></div>') + \
 section(html('<div class="and-head"><p class="nzm-eyebrow">Nizamiye Hospital</p><h2>Also part of our family</h2></div>') +
   html('<div class="nb-family alignwide"><a href="https://asokoro.nizamiye.ng/"><strong>Nizamiye Exclusive Clinics</strong><span>Specialist clinics in the same building in Asokoro</span></a><a href="https://nizamiye.ng/"><strong>Nizamiye Hospital</strong><span>Our main hospital in Life Camp, Abuja – open 24/7</span></a></div>'), 'and-section--sand')

pages = {'home': home, 'treatments': treatments, 'about': about, 'your-visit': visit, 'faq': faq, 'contact': contact}
for slug, c in pages.items():
    assert 'Anderson' not in c and 'Port Harcourt' not in c and '8131475461' not in c, slug
    open(os.path.join(OUT, slug + '.html'), 'w').write(c)

for s, d in T.items():
    d = dict(d); d.setdefault('photos', [])
    out = dept_page(d)
    out = out.replace(dp['WA'], WA).replace('tel:+2348056339444', TEL).replace('Call 0805 633 9444', 'Call ' + PHONE)
    out = out.replace(' at Nizamiye Hospital" loading', ' at Nizamiye Beauty Clinic" loading').replace(' team at work"', ' at Nizamiye Beauty Clinic"')
    assert '8056339444' not in out and '0805' not in out, s
    open(os.path.join(OUT, 'tr__' + s + '.html'), 'w').write(out)
import json
json.dump({k: [v['name'], v['tagline'], v['featured']] for k, v in T.items()}, open(os.path.join(OUT, 'treatments.json'), 'w'), indent=1)
print('built', len(pages), 'pages and', len(T), 'treatments')
