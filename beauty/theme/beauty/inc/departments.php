<?php
/* Nizamiye Beauty Clinic (Asokoro): treatments as [slug, name, url, image, short description], grouped for menus, sidebar and directory. */
$u = '/wp-content/uploads/2026/12/';
return array(
	'Face' => array(
		array( 'ultherapy', 'Ultherapy', '/treatments/ultherapy/', $u . 'nb-ult-1-800.webp', 'Non-surgical lift for the brow, jawline and neck.' ),
		array( 'morpheus8', 'Morpheus8', '/treatments/morpheus8/', '', 'Radiofrequency microneedling to firm and smooth skin.' ),
		array( 'anti-wrinkle-injections', 'Anti-wrinkle injections', '/treatments/anti-wrinkle-injections/', '', 'Softens frown lines, forehead lines and crow’s feet.' ),
		array( 'dermal-fillers', 'Dermal fillers', '/treatments/dermal-fillers/', '', 'Restores volume to lips, cheeks and folds.' ),
	),
	'Skin' => array(
		array( 'hydra-facial', 'Hydra Beauty Facial', '/treatments/hydra-facial/', $u . 'nb-hydra-1-800.webp', 'Cleanse, exfoliate and hydrate in one session.' ),
		array( 'medical-facials-peels', 'Medical facials & peels', '/treatments/medical-facials-peels/', $u . 'nb-facial-1-800.webp', 'For acne, dark spots and dull, uneven skin.' ),
		array( 'microneedling', 'Microneedling', '/treatments/microneedling/', $u . 'nb-micro-1-800.webp', 'Boosts collagen for scars, pores and texture.' ),
		array( 'mesotherapy', 'Mesotherapy', '/treatments/mesotherapy/', '', 'Vitamin and nutrient injections for skin and hair.' ),
	),
	'Body' => array(
		array( 'evolvex', 'EvolveX body contouring', '/treatments/evolvex/', $u . 'nb-evx-1-800.webp', 'Tones muscle and tightens skin on tummy, arms and thighs.' ),
		array( 'cold-lipolysis', 'Cold Lipolysis', '/treatments/cold-lipolysis/', $u . 'nb-cool-1-800.webp', 'Freezes stubborn fat without surgery.' ),
		array( 'velashape', 'VelaShape', '/treatments/velashape/', $u . 'nb-vela-1-800.webp', 'Smooths cellulite and reshapes the body.' ),
		array( 'pressotherapy', 'Pressotherapy', '/treatments/pressotherapy/', $u . 'nb-press-800.webp', 'Lymphatic drainage for light, less swollen legs.' ),
		array( 'g5-massage', 'G5 massage', '/treatments/g5-massage/', $u . 'nb-g5-800.webp', 'Deep vibration massage for firmer-looking skin.' ),
	),
	'Laser & light' => array(
		array( 'laser-hair-removal', 'Laser hair removal', '/treatments/laser-hair-removal/', $u . 'nb-optimas-800.webp', 'Long-lasting hair reduction, safe for darker skin.' ),
		array( 'lumecca', 'Lumecca IPL', '/treatments/lumecca/', '', 'Light treatment for sun spots, redness and thread veins.' ),
	),
	'Cosmetic surgery' => array(
		array( 'cosmetic-surgery', 'Cosmetic surgery', '/treatments/cosmetic-surgery/', '', 'Face, breast and body surgery at Nizamiye Hospital.' ),
	),
);
