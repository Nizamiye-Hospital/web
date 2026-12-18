# Designed content for department pages (main column of the department template). Output: data/pages/<slug>.html
# Text comes from each department's existing page; this file only gives it a layout.
import os, importlib.util
spec = importlib.util.spec_from_file_location('bp', os.path.join(os.path.dirname(__file__), 'build_pages.py'))
src = open(spec.origin).read().split('\nfor slug, c in (')[0]
ns = {'__file__': spec.origin}; exec(src, ns)
html, I, WA, OUT = (ns[k] for k in ('html', 'I', 'WA', 'OUT'))
I.update({
 'star': '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
 'monitor': '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M6.5 10h3l1.5-2.5 2 5 1.5-2.5h3"/>',
 'layers': '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
 'user': '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
 'team': '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5"/>',
 'check': '<path d="M5 12l5 5L20 7"/>',
 'clip': '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
 'sun': '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
 'bag': '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/>',
 'chat': '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
 'phone': '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
})
def svg(n): return '<svg viewBox="0 0 24 24" aria-hidden="true">%s</svg>' % I[n]
def ico(n, cls='nzm-dp__ico'): return '<span class="%s">%s</span>' % (cls, svg(n))
def h(title, sub=''): return '<div class="nzm-dp__head"><h2>%s</h2>%s</div>' % (title, ('<p>%s</p>' % sub) if sub else '')

def gallery(g, name):
    g = [x for x in g if x][:3]
    if not g: return ''
    if len(g) < 3:
        return '<div class="nzm-dp__gallery nzm-dp__gallery--one"><img src="%s" alt="%s at Nizamiye Hospital" loading="lazy"></div>' % (g[0], name)
    return '<div class="nzm-dp__gallery"><img class="nzm-dp__g1" src="%s" alt="%s at Nizamiye Hospital" loading="lazy"><img src="%s" alt="%s team at work" loading="lazy"><img src="%s" alt="%s at Nizamiye Hospital" loading="lazy"></div>' % (g[0], name, g[1], name, g[2], name)

def sec(title, sub, body): return html(h(title, sub) + body)

def dept_page(d):
    intro = d['intro'] if isinstance(d['intro'], list) else [d['intro']]
    out = html('<div class="nzm-dp__intro">\n%s\n<p class="nzm-dp__lead">%s</p>\n%s\n<ul class="nzm-dp__chips">%s</ul>\n</div>' % (
        gallery(d.get('photos', []), d['name']), d['lead'], ''.join('<p>%s</p>' % x for x in intro),
        ''.join('<li>%s%s</li>' % (ico('check', 'nzm-dp__chipico'), c) for c in d['chips'])))
    for b in d.get('blocks_top', []): out += sec(*b)
    items = d.get('treat')
    if items:
        out += sec(d.get('treat_title', 'What we treat'), d.get('treat_sub', ''), '<div class="nzm-dp__treat" data-nzm-more>%s</div>%s' % (
            ''.join('<div class="nzm-dp__tcard"%s><span class="nzm-dp__num">%02d</span><div><strong>%s</strong><span>%s</span></div></div>' % (' data-extra' if i >= 6 else '', i + 1, t, x) for i, (t, x) in enumerate(items)),
            ('<p class="nzm-dp__morewrap"><button type="button" class="nzm-btn nzm-btn--ghost" data-nzm-more-btn>Show all %d</button></p>' % len(items)) if len(items) > 6 else ''))
    if d.get('why'):
        out += sec(d.get('why_title', 'Why choose us'), d.get('why_sub', ''), '<div class="nzm-dp__why">%s</div>' % ''.join('<div class="nzm-dp__wcard">%s<h3>%s</h3><p>%s</p></div>' % (ico(i), t, x) for i, t, x in d['why']))
    if d.get('services'):
        out += sec(d.get('services_title', 'Our services'), d.get('services_sub', ''), '<ul class="nzm-dp__services">%s</ul>' % ''.join('<li>%s<div><strong>%s</strong>%s</div></li>' % (ico('check', 'nzm-dp__sico'), t, ('<span>%s</span>' % x) if x else '') for t, x in d['services']))
    for b in d.get('blocks', []): out += sec(*b)
    if d.get('prep'):
        out += sec(d['prep']['title'], d['prep'].get('sub', ''), '<div class="nzm-fq nzm-dp__prep">%s</div>' % ''.join(
            '<details class="nzm-fq__item"%s><summary><span>%s</span><span class="nzm-fq__plus" aria-hidden="true"></span></summary><div class="nzm-fq__a">%s</div></details>' % (' open' if k == 0 else '', t, body) for k, (t, body) in enumerate(d['prep']['items'])))
    out += html('<div class="nzm-dp__book"><div><h2>%s</h2><p>%s</p></div><p class="nzm-dp__bookbtns"><a class="nzm-btn nzm-btn--wa" href="%s">%sWhatsApp us</a><a class="nzm-btn nzm-btn--ghost-light" href="tel:+2348056339444">Call 0805 633 9444</a></p></div>' % (d['book_title'], d['book_text'], WA, svg('chat')))
    if d.get('outro'): out += html('<p class="nzm-dp__outro">%s</p>' % d['outro'])
    if d.get('reviews'): out += html(h('What our patients say')) + '<!-- wp:shortcode -->\n[trustindex no-registration=google]\n<!-- /wp:shortcode -->\n\n'
    return out

def checklist(items): return '<ul class="nzm-dp__check">%s</ul>' % ''.join('<li>%s<span>%s</span></li>' % (ico('check', 'nzm-dp__cico'), x) for x in items)
U = '/wp-content/uploads/2025/11/'
depts = {
 'general-surgery': dict(
  name='General Surgery',
  photos=[U + 'General-Surgery-1-1030x687.avif', U + 'General-Surgery-2-1030x687.avif', U + 'General-Surgery-3-1030x687.avif'],
  lead='Our general surgeons provide expert care across a wide range of conditions – from minor procedures to complex surgeries – with precision, safety and compassion.',
  intro='From appendix and gallbladder removal to breast surgery, gallstones and ulcer management, our board-certified surgeons and skilled team give every patient the highest standard of surgical care.',
  chips=['Minimally invasive (laparoscopic) surgery', 'Cancer surgery', 'Trauma and emergency surgery'],
  treat_sub='Common procedures performed by our general surgery team',
  treat=[('Appendectomy', 'Removal of the appendix, often due to appendicitis.'),
         ('Cholecystectomy', 'Removal of the gallbladder, usually for gallstones or gallbladder disease.'),
         ('Hernia repair', 'Repair of inguinal, umbilical, hiatal and incisional hernias.'),
         ('Breast surgery', 'Including mastectomy for breast cancer, lumpectomy, and breast reduction or augmentation.'),
         ('Laparoscopic surgery', 'Minimally invasive surgery with smaller incisions and faster recovery.'),
         ('Colon and rectal surgery', 'For conditions such as colon cancer, diverticulitis and inflammatory bowel disease.'),
         ('Gastrointestinal surgery', 'Procedures on the stomach, small intestine and oesophagus, such as for ulcers or acid reflux.'),
         ('Thyroid and parathyroid surgery', 'Treatment of thyroid and parathyroid gland disorders.'),
         ('Skin and soft tissue surgery', 'Including skin cancer excisions, cyst removal and wound care.'),
         ('Endocrine surgery', 'Treating disorders of endocrine glands such as the adrenal glands or pancreas.'),
         ('Trauma surgery', 'Immediate surgery for traumatic injuries, often in emergencies.'),
         ('Hepatobiliary surgery', 'Surgery of the liver, bile ducts and gallbladder, including tumour resections and gallstone removal.'),
         ('Proctology', 'Treatment of conditions affecting the rectum and anus, such as haemorrhoids.')],
  why=[('star', 'Expertise', 'Surgeons skilled in diagnosing and treating a wide range of conditions, from common issues to complex cases.'),
       ('monitor', 'Modern technology', 'Advanced surgical equipment and techniques for effective, up-to-date care.'),
       ('layers', 'Complete care', 'A whole-person approach that covers treatment, prevention and education.'),
       ('user', 'Patient-centred', 'We take time to understand your concerns and tailor your surgical plan to you.'),
       ('team', 'Teamwork', 'Our surgeons work with other Nizamiye specialists for complete care.')],
  services=[('General surgical care', 'Diagnosis and treatment of surgical conditions, tailored to you.'),
            ('Cancer surgery', 'Early detection, diagnosis and surgical treatment of various cancers.'),
            ('Cosmetic surgical procedures', 'Aesthetic surgery to support your well-being.'),
            ('Advanced surgical therapies', 'Modern treatments for a variety of surgical concerns.'),
            ('Pediatric surgical care', 'Surgery for conditions unique to babies, children and teenagers.'),
            ('Day-case surgery', 'Many minor procedures are done and you go home the same day.')],
  prep=dict(title='Preparing for your surgery', sub='What happens before your operation, and how to get ready', items=[
    ('Your pre-operative assessment', '<p>Before surgery you will have a pre-operative assessment, often with a doctor. It is a hospital visit where tests may be done – such as a chest X-ray, blood and urine samples, and heart and lung tests.</p><p>On the day, you will be taken to a preparation area. A drip (IV line) is placed if you don’t already have one, and a sedative may be given through it to help you relax.</p>'),
    ('If you are having a day-case procedure', checklist(['Ask your surgeon or anaesthetist about sedation or monitored anaesthesia – how it is given and what it costs.', 'Complete a pre-procedure form.', 'Our nurse or anaesthesia technician will help you change and place your drip.', 'Rest for 2 hours in the recovery area after the procedure.', 'Don’t eat or drink for at least 4 hours afterwards unless your doctor says otherwise, and don’t drive or work that day.', 'Know who to contact for help at home, and stay with a relative on the day of your procedure.'])),
    ('If you need general or regional anaesthesia', '<p>If your procedure is part of a package that needs general or regional anaesthesia, book a free anaesthesia consultation – ideally at least one day before surgery.</p>'),
    ('How to prepare at home', checklist(['Fast from midnight for a morning operation, or 6 hours before an afternoon one – otherwise your surgery may be cancelled. Food or drink in the stomach can cause vomiting under anaesthesia.', 'Bathe the night before, and shave the operation area if your doctor recommends it.', 'Stop smoking and avoid alcohol for 24 hours before your procedure.', 'Ask your doctor about your medicines – especially for diabetes, blood pressure and the heart.', 'Remove jewellery and valuables and leave them with a relative.', 'Avoid nail polish, false nails and high heels.', 'Arrive early on the day (around 8:00–8:30 am) – our reception team will help you with admission.']))]),
  book_title='No appointment needed',
  book_text='Visit us at your convenience – our surgeons see patients without an appointment. You can also message us to plan your visit.',
  outro='Choosing Nizamiye Hospital’s General Surgery Department means choosing excellence, compassion and dedication to your health.',
  reviews=True,
 ),
}
exec(open(os.path.join(os.path.dirname(__file__), 'dept_data.py')).read())
for slug, d in depts.items():
    open(os.path.join(OUT, slug.replace('/', '__') + '.html'), 'w').write(dept_page(d))
print('built', ', '.join(depts))
