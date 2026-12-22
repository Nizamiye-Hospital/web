# Nizamiye Beauty Clinic – text for each treatment page. Used by build_site.py.
# Written for patients: what it is, who it suits, how a session goes, before and after. No promised results.
P = '/wp-content/uploads/2026/12/'
def ph(*n): return [P + x + '-1600.webp' for x in n]

T = {}

T['ultherapy'] = dict(
  name='Ultherapy', tagline='A non-surgical lift for the brow, jawline and neck', featured='nb-ult-1',
  photos=ph('nb-ult-1', 'nb-ult-2', 'nb-ult-3'),
  lead='Ultherapy uses focused ultrasound to lift and tighten skin on the brow, jawline, chin and neck – with no cuts and no time off work.',
  intro=['The ultrasound energy reaches the deeper layers of the skin, the same layers a surgeon works on in a facelift. Your skin responds by making new collagen, so the lift builds gradually over two to three months.',
         'Our therapist uses an on-screen ultrasound image to see the layers of your skin while treating, so the energy goes exactly where it is needed.'],
  chips=['No surgery, no needles', 'Usually one session', 'Back to your day straight away'],
  treat_title='Who it helps', treat_sub='Ultherapy suits mild to moderate sagging',
  treat=[('Heavy or low brows', 'A subtle lift that opens up the eyes.'), ('Softening jawline', 'Helps redefine the jawline and early jowls.'),
         ('Loose skin under the chin', 'Tightens the area under the chin and along the neck.'), ('Lines on the chest', 'Smooths crepey skin on the décolletage.')],
  services_title='How a session goes',
  services=[('Consultation', 'We look at your skin, discuss what you want and check that Ultherapy is right for you.'),
            ('Treatment', 'A session takes 30 to 90 minutes depending on the areas. You feel warm, tingling pulses; we can give a numbing cream or painkiller beforehand.'),
            ('Results', 'Some lift can show soon after; the full result develops over 2 to 3 months as new collagen forms.')],
  prep=dict(title='Before and after', items=[
    ('Before your session', '<p>Come with clean skin and no make-up on the area. Tell us about any medicines you take, recent injectables or skin conditions.</p>'),
    ('After your session', '<p>The skin may look a little red or feel tender or swollen for a few days. You can wash your face, wear make-up and go back to your normal routine the same day.</p>')]),
  book_title='Is Ultherapy right for you?', book_text='Book a consultation – we will look at your skin and explain your options honestly.')

T['morpheus8'] = dict(
  name='Morpheus8', tagline='Radiofrequency microneedling for firmer, smoother skin', featured='nb-room-3',
  lead='Morpheus8 combines fine needles with radiofrequency heat to firm the skin and improve its texture – on the face and the body.',
  intro=['Tiny gold-coated needles deliver radiofrequency energy below the surface of the skin. This triggers the skin’s own healing, building collagen that tightens and smooths over the following weeks.',
         'Because the energy is delivered under the surface, Morpheus8 can be used on darker skin tones with a careful choice of settings.'],
  chips=['Face and body', 'Suitable for darker skin', 'Usually 1 to 3 sessions'],
  treat_title='What it treats',
  treat=[('Acne scars', 'Softens the depth of pitted and rolling scars.'), ('Large pores and texture', 'Refines rough or uneven skin.'),
         ('Loose skin', 'Firms the lower face, jawline and neck.'), ('Lines and wrinkles', 'Smooths fine lines around the eyes and mouth.'),
         ('Stretch marks', 'Improves the look of stretch marks on the tummy, thighs and arms.')],
  services_title='How a session goes',
  services=[('Numbing', 'A numbing cream is applied for about 45 minutes so the treatment is comfortable.'),
            ('Treatment', 'The handpiece is moved across the area; a face takes about 30 minutes.'),
            ('Recovery', 'Expect redness and small marks for 2 to 4 days. Results build over 3 months.')],
  prep=dict(title='Before and after', items=[
    ('Before your session', '<p>Avoid strong sun and stop retinol or exfoliating acids a few days before. Tell us if you have cold sores, as we may suggest medicine to prevent a flare.</p>'),
    ('After your session', '<p>Keep the skin clean, use a gentle moisturiser and wear sunscreen every day. Avoid make-up for 24 hours and the gym, sauna and swimming for 2 days.</p>')]),
  book_title='Talk to us about Morpheus8', book_text='Message us on WhatsApp – we will answer your questions and book your consultation.')

T['anti-wrinkle-injections'] = dict(
  name='Anti-wrinkle injections', tagline='Soften expression lines – given by a doctor', featured='nb-room-1',
  lead='Anti-wrinkle injections relax the small muscles that cause frown lines, forehead lines and crow’s feet, for a smoother, rested look.',
  intro=['A doctor injects a very small dose of botulinum toxin type A into chosen muscles. The muscles relax, so the skin above them creases less. We aim for a natural result – you should still look like you, with your expressions.',
         'The effect starts after 3 to 5 days, is fully visible after about 2 weeks and usually lasts 3 to 4 months.'],
  chips=['Given by a doctor', 'About 15 minutes', 'No downtime'],
  treat_title='Common areas',
  treat=[('Frown lines', 'The “11” lines between the eyebrows.'), ('Forehead lines', 'Horizontal lines across the forehead.'),
         ('Crow’s feet', 'Lines at the outer corners of the eyes.'), ('Heavy sweating', 'Underarm sweating can also be treated with the same medicine.')],
  services_title='How it works',
  services=[('Medical consultation', 'The doctor checks your health history and medicines and agrees the plan with you.'),
            ('Treatment', 'A few tiny injections with a very fine needle. Most people say it feels like a quick pinch.'),
            ('Review', 'We invite you back after 2 weeks to check the result.')],
  prep=dict(title='Good to know', items=[
    ('Who should not have it', '<p>It is not given during pregnancy or breastfeeding, or to people with certain nerve or muscle conditions. The doctor will check this with you.</p>'),
    ('After your treatment', '<p>Stay upright for 4 hours, do not rub the area and avoid hard exercise for the rest of the day. Small bumps or a little bruising usually settle quickly.</p>')]),
  book_title='Book a doctor consultation', book_text='Message us on WhatsApp to book a time with our doctor.')

T['dermal-fillers'] = dict(
  name='Dermal fillers', tagline='Natural-looking volume for lips, cheeks and folds', featured='nb-room-4',
  lead='Hyaluronic acid fillers restore lost volume, soften deep folds and gently shape the lips, cheeks and chin.',
  intro=['Hyaluronic acid is a substance your skin already contains. Injected by a doctor, it adds volume and hydration where it is needed. Results are immediate and usually last 6 to 18 months, depending on the area and the product.',
         'Hyaluronic acid fillers can be dissolved if needed, which makes them one of the safest options for adding volume.'],
  chips=['Given by a doctor', 'Results you can see straight away', 'Can be dissolved if needed'],
  treat_title='Common areas',
  treat=[('Lips', 'Subtle shape, definition or hydration.'), ('Cheeks', 'Restores lift and fullness to the mid-face.'),
         ('Smile lines', 'Softens the folds from the nose to the mouth.'), ('Chin and jawline', 'Balances the profile and defines the jaw.'),
         ('Under-eye hollows', 'Reduces a tired look, where suitable.')],
  services_title='How it works',
  services=[('Medical consultation', 'The doctor listens to what you would like, checks your health history and explains what is realistic.'),
            ('Treatment', 'Most fillers contain a local anaesthetic, and numbing cream can be used. A session takes 30 to 45 minutes.'),
            ('Review', 'We see you again after 2 weeks to check the result.')],
  prep=dict(title='Good to know', items=[
    ('Before your treatment', '<p>If you can, avoid aspirin, fish oil and alcohol for a day or two before, as they can increase bruising. Do not stop prescribed medicines without asking your doctor.</p>'),
    ('After your treatment', '<p>Swelling and some bruising are normal for a few days. Avoid make-up on the area for 12 hours and hard exercise, saunas and massage for 2 days. Call us at once if you notice severe pain or skin that turns pale or dusky.</p>')]),
  book_title='Book a doctor consultation', book_text='Message us on WhatsApp – we will find a time with our doctor.')

T['hydra-facial'] = dict(
  name='Hydra Beauty Facial', tagline='Cleanse, exfoliate and hydrate in one session', featured='nb-hydra-1',
  photos=ph('nb-hydra-1', 'nb-hydra-2', 'nb-hydra-3'),
  lead='Our Hydra Beauty Facial deep-cleans, gently exfoliates, extracts blackheads and floods the skin with hydrating serums – for a fresh, healthy glow.',
  intro=['The facial uses a multi-step machine with water-based suction, cleansing tips and serums. It is gentle enough for most skin types and needs no recovery time, so it is a favourite before an event.',
         'Your therapist adapts each step to your skin and finishes with a protecting serum and sunscreen.'],
  chips=['About 60 minutes', 'Suitable for most skin types', 'No downtime'],
  treat_title='Good for',
  treat=[('Dull, tired skin', 'Brings back brightness and glow.'), ('Blackheads and congested pores', 'Painless suction clears the pores.'),
         ('Dry or dehydrated skin', 'Hydrating serums leave skin plump and soft.'), ('Oily skin', 'Balances oil and refines the look of pores.'),
         ('Before an event', 'Skin looks its best straight after.')],
  services_title='Step by step',
  services=[('Cleanse and exfoliate', 'Removes make-up, dead skin and surface build-up.'), ('Gentle peel', 'A mild acid solution loosens debris in the pores.'),
            ('Extract', 'Vortex suction clears blackheads – no squeezing.'), ('Hydrate and protect', 'Serums with antioxidants and hyaluronic acid, then sunscreen.')],
  prep=dict(title='Before and after', items=[
    ('Before your facial', '<p>Stop retinol or strong exfoliating products 2 days before. Let us know about any skin conditions, allergies or recent treatments.</p>'),
    ('After your facial', '<p>Skin may be slightly pink for an hour. Avoid heavy make-up for the rest of the day and use sunscreen. A facial every 4 weeks keeps skin at its best.</p>')]),
  book_title='Book your Hydra Beauty Facial', book_text='Message us on WhatsApp and we will find a time that suits you.')

T['medical-facials-peels'] = dict(
  name='Medical facials & peels', tagline='Targeted care for acne, dark spots and uneven skin', featured='nb-facial-1',
  photos=ph('nb-facial-1', 'nb-facial-2', 'nb-facial-3'),
  lead='Medical facials and chemical peels use professional products to treat a specific skin concern – from breakouts to dark marks.',
  intro=['We start by looking closely at your skin and asking about your routine. Then we choose the facial or peel strength that suits your skin type and your concern – and we take extra care with darker skin, which can mark more easily.',
         'Most concerns improve best with a short course of treatments and the right home care, which we will recommend.'],
  chips=['Planned for your skin type', 'Professional-grade products', 'Home care advice included'],
  treat_title='What we treat',
  treat=[('Acne and breakouts', 'Calms active spots and helps prevent new ones.'), ('Dark marks and pigmentation', 'Fades marks left after spots, sun or melasma.'),
         ('Uneven skin tone', 'Evens out patches and brightens.'), ('Fine lines and dullness', 'Smooths texture and restores radiance.'),
         ('Sensitive or reactive skin', 'Soothing facials that calm and repair.')],
  services_title='Our options',
  services=[('Deep-cleansing facial', 'Cleansing, exfoliation, gentle extractions and a calming mask.'), ('Chemical peels', 'Light to medium peels chosen for your skin type and concern.'),
            ('Brightening facials', 'Treatments focused on dark spots and an even tone.'), ('Home care plan', 'Products and a simple routine to keep results going.')],
  prep=dict(title='Before and after', items=[
    ('Before a peel', '<p>Stop retinol, exfoliating acids and waxing on the face for 5 days before. Avoid strong sun. Tell us if you are pregnant or have had cold sores.</p>'),
    ('After a peel', '<p>Skin may feel tight and peel lightly for a few days – do not pick it. Use a gentle cleanser, a plain moisturiser and sunscreen every day.</p>')]),
  book_title='Book a skin consultation', book_text='Tell us about your skin on WhatsApp – we will suggest the right treatment.')

T['microneedling'] = dict(
  name='Microneedling', tagline='Collagen induction for scars, pores and texture', featured='nb-micro-1',
  photos=ph('nb-micro-1', 'nb-micro-2', 'nb-micro-3'),
  lead='Microneedling uses a medical pen with very fine, sterile needles to make tiny channels in the skin, prompting it to repair itself with fresh collagen.',
  intro=['Each treatment uses a new single-use, sterile needle cartridge. The treatment can be combined with serums chosen for your skin.',
         'A course of 3 to 6 sessions, about 4 weeks apart, usually gives the best results.'],
  chips=['Single-use sterile needles', 'Numbing cream for comfort', '1 to 2 days of redness'],
  treat_title='Good for',
  treat=[('Acne scars', 'Softens the look of scarring over a course.'), ('Enlarged pores', 'Refines pores and texture.'),
         ('Fine lines', 'Smooths early lines and crepey skin.'), ('Dull skin', 'Improves tone and radiance.'), ('Stretch marks', 'Can help newer stretch marks look softer.')],
  services_title='How a session goes',
  services=[('Preparation', 'Your skin is cleansed and a numbing cream is applied.'), ('Treatment', 'The pen is moved gently over the area – a face takes about 30 minutes.'),
            ('Soothing', 'A calming serum and mask finish the session.')],
  prep=dict(title='Before and after', items=[
    ('Before your session', '<p>Avoid retinol and exfoliating products for 3 days before, and do not come with active spots or a skin infection.</p>'),
    ('After your session', '<p>Skin looks pink, like mild sunburn, for 1 to 2 days. Avoid make-up for 24 hours, keep out of strong sun and use sunscreen.</p>')]),
  book_title='Book a skin consultation', book_text='Message us on WhatsApp – we will check that microneedling suits your skin.')

T['mesotherapy'] = dict(
  name='Mesotherapy', tagline='Vitamin and nutrient treatments for skin and hair', featured='nb-shelves',
  lead='Mesotherapy delivers small amounts of vitamins, hyaluronic acid and nutrients just under the skin to refresh tired skin or support thinning hair.',
  intro=['Tiny injections, or a microneedling device, place a blend of active ingredients into the middle layer of the skin or the scalp. A course of sessions is usually recommended.',
         'For hair thinning, we first look for the cause – some types of hair loss need a doctor’s assessment and other treatment.'],
  chips=['Face, neck and scalp', 'Course of sessions', 'Little downtime'],
  treat_title='Used for',
  treat=[('Dull, tired skin', 'Hydration and glow.'), ('Fine lines', 'Supports smoother, plumper-looking skin.'), ('Thinning hair', 'Supports the scalp and hair growth, alongside other care.')],
  services_title='How it works',
  services=[('Assessment', 'We check your skin or scalp and agree a plan.'), ('Treatment', 'Fine injections after numbing cream; about 30 minutes.'), ('Course', 'Usually 4 to 6 sessions, 2 to 4 weeks apart.')],
  prep=dict(title='After your session', items=[
    ('Aftercare', '<p>Small bumps or pinpoint marks usually settle within a day. Avoid make-up for 12 hours and do not wash your hair for 24 hours after scalp treatment.</p>')]),
  book_title='Ask us about mesotherapy', book_text='Message us on WhatsApp and we will book you in for an assessment.')

T['evolvex'] = dict(
  name='EvolveX body contouring', tagline='Tone muscle and tighten skin – hands-free', featured='nb-evx-1',
  photos=ph('nb-evx-1', 'nb-evx-2', 'nb-evx-3'),
  lead='EvolveX uses radiofrequency and muscle stimulation applicators to tighten skin, reduce fat and tone muscle on the tummy, arms, thighs and buttocks.',
  intro=['Applicators are strapped to the areas being treated while you lie back and relax. Depending on your plan, the device warms tissue to tighten skin and reduce fat, contracts muscles for tone – or both.',
         'Most people have a course of weekly sessions. EvolveX is not a weight-loss treatment; it works best for people close to their goal weight who want shape and firmness.'],
  chips=['Hands-free, about 30 to 45 minutes', 'Several areas at once', 'No downtime'],
  treat_title='Areas we treat',
  treat=[('Tummy', 'After pregnancy or weight change.'), ('Arms', 'Firmer, toned upper arms.'), ('Thighs', 'Tighter inner and outer thighs.'),
         ('Buttocks', 'Lift and tone.'), ('Flanks', 'Love handles and the waistline.')],
  services_title='Three ways it works',
  services=[('Tite', 'Radiofrequency warmth to tighten loose skin.'), ('Transform', 'Reduces stubborn fat while toning.'), ('Tone', 'Electrical muscle stimulation for firmer muscles.')],
  prep=dict(title='Good to know', items=[
    ('Who it is not for', '<p>It is not suitable during pregnancy, with a pacemaker or metal implants in the area, or over broken skin. We check this at your consultation.</p>'),
    ('After a session', '<p>You can go straight back to your day. Muscles may feel like they had a workout. Drink plenty of water and stay active to support results.</p>')]),
  book_title='Plan your body contouring', book_text='Message us on WhatsApp – we will assess the areas and plan your sessions.')

T['cold-lipolysis'] = dict(
  name='Cold Lipolysis', tagline='Reduce stubborn fat by freezing – no surgery', featured='nb-cool-1',
  photos=ph('nb-cool-1', 'nb-cool-2', 'nb-cool-3'),
  lead='Cold Lipolysis cools fat cells under the skin until they break down, and your body clears them naturally over the following weeks.',
  intro=['A cup-shaped applicator draws in the area and cools it to a controlled temperature. The skin is protected with a gel pad. Results appear gradually, from about 4 weeks, with the full effect after 2 to 3 months.',
         'It targets pockets of fat that do not shift with diet and exercise. It is not a treatment for weight loss or for loose skin.'],
  chips=['About 35 to 75 minutes per area', 'No needles or cuts', 'Back to normal the same day'],
  treat_title='Common areas',
  treat=[('Tummy', 'Upper and lower abdomen.'), ('Flanks', 'Love handles.'), ('Thighs', 'Inner and outer thighs.'),
         ('Under the chin', 'A smaller applicator for the double chin.'), ('Arms and back', 'Bra-line and upper-arm fat.')],
  services_title='How a session goes',
  services=[('Assessment', 'We measure and photograph the area and check that you are a good candidate.'),
            ('Treatment', 'The first minutes feel intensely cold, then the area goes numb. Many people read or nap.'),
            ('Massage', 'The area is massaged for a couple of minutes after the applicator comes off.')],
  prep=dict(title='Good to know', items=[
    ('After your session', '<p>Redness, numbness, tingling or tenderness can last a few days to a few weeks. Rarely, the treated fat grows larger instead of smaller; we discuss this and other risks at consultation.</p>'),
    ('Who it is not for', '<p>People with cold-related conditions such as cryoglobulinaemia or cold agglutinin disease, and during pregnancy.</p>')]),
  book_title='Is Cold Lipolysis right for you?', book_text='Message us on WhatsApp to book an assessment.')

T['velashape'] = dict(
  name='VelaShape', tagline='Smooth cellulite and reshape the body', featured='nb-vela-1',
  photos=ph('nb-vela-1', 'nb-vela-2', 'nb-vela-3'),
  lead='VelaShape combines infrared light, radiofrequency, gentle vacuum and massage rollers to smooth cellulite and improve body contour.',
  intro=['The handpiece warms the tissue while rollers and suction massage the skin. This improves circulation and lymphatic drainage and helps the skin look smoother and firmer.',
         'A course of sessions, usually weekly, gives the best results, followed by occasional maintenance treatments.'],
  chips=['Comfortable, warm massage', 'About 30 to 45 minutes', 'No downtime'],
  treat_title='Good for',
  treat=[('Cellulite', 'On thighs, buttocks and hips.'), ('Body contour', 'A smoother, firmer outline.'), ('Loose skin after pregnancy', 'Helps the tummy look tighter.'), ('Arms', 'Smoother upper arms.')],
  services_title='How it works',
  services=[('Assessment', 'We look at the area and agree how many sessions you need.'), ('Treatment', 'A warm, deep massage – most people find it relaxing.'), ('Maintenance', 'A top-up session every 1 to 3 months keeps results going.')],
  prep=dict(title='After your session', items=[
    ('Aftercare', '<p>The skin may look pink and feel warm for a few hours. Drink plenty of water and stay active to support results.</p>')]),
  book_title='Book your VelaShape course', book_text='Message us on WhatsApp – we will plan your sessions.')

T['pressotherapy'] = dict(
  name='Pressotherapy', tagline='Lymphatic drainage for lighter, less swollen legs', featured='nb-press',
  photos=ph('nb-press'),
  lead='Pressotherapy uses an air-filled suit that inflates and deflates in waves, gently squeezing the legs, tummy and arms to help the body drain excess fluid.',
  intro=['The rhythmic pressure works like a lymphatic massage. Many people find it deeply relaxing, and it pairs well with body contouring treatments such as EvolveX and VelaShape.'],
  chips=['About 30 to 45 minutes', 'Relaxing, no downtime', 'Pairs well with body treatments'],
  treat_title='Good for',
  treat=[('Heavy, tired legs', 'Especially after long days of sitting or standing.'), ('Mild swelling', 'Helps the body move retained fluid.'), ('Cellulite', 'Supports other cellulite treatments.'), ('After body treatments', 'Supports drainage after contouring.')],
  services_title='How it works',
  services=[('Check', 'We ask about your health – pressotherapy is not suitable with blood clots, heart failure or some vein conditions.'), ('Treatment', 'You lie back in the suit while it inflates in sequence.'), ('Course', 'Often 1 to 2 sessions a week for a few weeks.')],
  book_title='Book pressotherapy', book_text='Message us on WhatsApp and we will find a time.')

T['g5-massage'] = dict(
  name='G5 massage', tagline='Deep vibration massage for the body', featured='nb-g5',
  photos=ph('nb-g5'),
  lead='G5 massage uses a vibrating machine with interchangeable heads to give a deep, stimulating massage that boosts circulation and helps the skin look firmer and smoother.',
  intro=['It is often added to a body-contouring plan to support cellulite treatment, or booked on its own to ease muscle tension.'],
  chips=['About 30 minutes', 'Invigorating, no downtime', 'Combines well with other treatments'],
  treat_title='Good for',
  treat=[('Cellulite', 'Supports smoother-looking skin.'), ('Circulation', 'Warms and stimulates the tissue.'), ('Muscle tension', 'Eases tight muscles in the back, legs and shoulders.')],
  services_title='How it works',
  services=[('Treatment', 'The therapist moves the vibrating head over the area with firm pressure.'), ('Course', 'Usually 1 to 2 sessions a week alongside other body treatments.')],
  book_title='Book a G5 massage', book_text='Message us on WhatsApp and we will find a time.')

T['laser-hair-removal'] = dict(
  name='Laser hair removal', tagline='Long-lasting hair reduction, safe for darker skin', featured='nb-optimas',
  photos=ph('nb-optimas'),
  lead='We use the Diolaze XL diode laser on the Optimas platform – a laser designed to treat hair safely on all skin types, including dark skin.',
  intro=['The laser targets the pigment in the hair root and heats it, so the follicle grows less hair over time. Because hair grows in cycles, you need a course of about 6 to 8 sessions, 4 to 8 weeks apart.',
         'The handpiece cools the skin during treatment, which keeps it comfortable and protects darker skin.'],
  chips=['Suitable for dark skin', 'Built-in skin cooling', 'Face and body'],
  treat_title='Popular areas',
  treat=[('Underarms', 'Quick sessions of a few minutes.'), ('Bikini line', 'From a simple line to full bikini.'), ('Legs', 'Half or full legs.'),
         ('Face', 'Upper lip, chin and beard area – also helps ingrown hairs and razor bumps.'), ('Arms, back and chest', 'Larger areas for women and men.')],
  services_title='Your course',
  services=[('Patch test', 'We test a small area first to choose safe settings for your skin.'), ('Sessions', '6 to 8 sessions, 4 to 8 weeks apart.'), ('Maintenance', 'An occasional top-up session may be needed.')],
  prep=dict(title='Before and after', items=[
    ('Before your session', '<p>Shave the area the day before. Do not wax, pluck or use hair-removal cream for 4 weeks before, and avoid sunbathing or self-tan.</p>'),
    ('After your session', '<p>Mild redness and bumps settle within hours. Use sunscreen on treated areas and avoid hot baths, saunas and the gym for 24 hours. Treated hairs shed over 1 to 3 weeks.</p>')]),
  book_title='Start your laser course', book_text='Message us on WhatsApp to book a patch test and consultation.')

T['lumecca'] = dict(
  name='Lumecca IPL', tagline='Light treatment for sun spots, redness and thread veins', featured='nb-device',
  lead='Lumecca is an intense pulsed light (IPL) treatment that fades sun spots, brown marks and redness, for a clearer, more even complexion.',
  intro=['Pulses of light are absorbed by brown pigment and by small red blood vessels. Treated spots darken and flake away over 1 to 2 weeks, and redness fades. For thread veins we can also use Vasculaze, a laser designed for small veins.',
         'IPL is best for lighter skin tones. For darker skin we usually recommend peels or other treatments for pigmentation instead – we will advise you at your consultation.'],
  chips=['About 20 to 30 minutes', '1 to 3 sessions', 'Best for lighter skin tones'],
  treat_title='What it treats',
  treat=[('Sun spots and age spots', 'Brown marks on the face, hands and chest.'), ('Redness and flushing', 'Including redness from rosacea.'), ('Thread veins', 'Small red veins on the face and legs.'), ('Uneven tone', 'A brighter, more even complexion.')],
  services_title='How a session goes',
  services=[('Assessment', 'We check your skin type to make sure IPL is safe for you.'), ('Treatment', 'A cooling gel is applied, then quick pulses of light – it feels like a rubber band snap.'), ('Results', 'Spots darken and fade over 1 to 2 weeks.')],
  prep=dict(title='Before and after', items=[
    ('Before your session', '<p>Avoid sun, sunbeds and self-tan for 4 weeks before. Tell us about any medicines that make your skin sensitive to light.</p>'),
    ('After your session', '<p>Expect redness for a few hours and darker spots that flake away. Wear sunscreen every day and do not pick the skin.</p>')]),
  book_title='Book a skin consultation', book_text='Message us on WhatsApp – we will check which treatment suits your skin.')

T['cosmetic-surgery'] = dict(
  name='Cosmetic surgery', tagline='Face, breast and body surgery at Nizamiye Hospital', featured='nb-room-2',
  lead='When surgery is the right answer, our clinic works with the plastic and cosmetic surgeons of Nizamiye Hospital, with operations in the hospital’s theatres in Life Camp.',
  intro=['Your first consultation can take place here in Asokoro. The surgeon explains what is realistic, the risks and the recovery, and you have time to think before deciding. Surgery, anaesthesia and your hospital stay are at Nizamiye Hospital, with its intensive care and full medical team behind you.',
         'Follow-up visits and non-surgical treatments that support your recovery can be done at our clinic.'],
  chips=['Surgeons of Nizamiye Hospital', 'Operations in hospital theatres', 'Follow-up in Asokoro'],
  treat_title='Procedures', treat_sub='Each procedure starts with a consultation with the surgeon',
  treat=[('Rhinoplasty', 'Reshaping the nose, for appearance or breathing.'), ('Eyelid surgery (blepharoplasty)', 'Removes excess skin and puffiness around the eyes.'),
         ('Facelift and neck lift', 'Lifts sagging skin of the face, jawline and neck.'), ('Brow lift', 'Raises low or heavy brows.'),
         ('Breast surgery', 'Augmentation, lift, reduction and reconstruction.'), ('Tummy tuck (abdominoplasty)', 'Removes loose skin and repairs separated tummy muscles.'),
         ('Liposuction', 'Removes stubborn fat for better body contour.'), ('Brazilian butt lift (BBL)', 'Uses your own fat to shape the buttocks.'),
         ('Arm, thigh and back lift', 'Removes loose skin after weight loss.'), ('Intimate (genital) aesthetics', 'Discussed privately with a specialist doctor.')],
  services_title='Your journey',
  services=[('Consultation', 'Meet the surgeon, discuss your goals, health and options.'), ('Pre-operative checks', 'Tests and an anaesthetic assessment at Nizamiye Hospital.'),
            ('Surgery and stay', 'In the hospital’s theatres, with nursing care afterwards.'), ('Recovery and follow-up', 'Check-ups and supportive treatments in Asokoro.')],
  book_title='Book a surgical consultation', book_text='Message us on WhatsApp – we will arrange your consultation with the surgeon.')
