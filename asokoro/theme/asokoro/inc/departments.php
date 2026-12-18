<?php
/* Nizamiye Exclusive Clinics (Asokoro): [slug, name, url, image, short description]. Clinics listed on the Asokoro site, plus Physiotherapy. */
$u = '/wp-content/uploads/2026/12/';
return array(
	'Medical Clinics' => array(
		array( 'internal-medicine', 'Internal Medicine', '/internal-medicine/', '', 'Diagnosis and care of adult illnesses.' ),
		array( 'cardiology', 'Cardiology', '/cardiology/', '', 'Heart care, echo and check-ups.' ),
		array( 'dermatology', 'Dermatology', '/dermatology/', '', 'Skin, hair and nail conditions.' ),
	),
	'Women & Children' => array(
		array( 'obstetrics-gynaecology', 'Obstetrics & Gynaecology', '/obstetrics-gynaecology/', $u . 'aso-gynecology-1600.webp', 'Pregnancy care and women’s health.' ),
		array( 'pediatrics', 'Pediatrics', '/pediatrics/', $u . 'aso-pediatrics-clinic-1600.webp', 'Care for babies, children and teens.' ),
	),
	'Eye, ENT & Dental' => array(
		array( 'ophthalmology-eye-clinic', 'Ophthalmology – Eye Clinic', '/ophthalmology-eye-clinic/', $u . 'aso-eye-clinic-1600.webp', 'Eye examinations and treatment.' ),
		array( 'ent', 'ENT (Ear, Nose & Throat)', '/ent/', $u . 'aso-e-n-t-clinic-1600.webp', 'Ear, nose, throat, head and neck.' ),
		array( 'dental-clinic', 'Dental Clinic', '/dental-clinic/', $u . 'aso-dental-clinic-1600.webp', 'Dental care for the whole family.' ),
	),
	'Wellness' => array(
		array( 'physiotherapy', 'Physiotherapy', '/physiotherapy/', $u . 'aso-physio-1-1600.webp', 'Rehabilitation, pain relief and movement.' ),
		array( 'dietitian-services', 'Dietitian Services', '/internal-branches/dietitian-services/', $u . 'aso-dietician-1600.webp', 'Nutrition advice and diet plans.' ),
	),
	'Diagnostics & Services' => array(
		array( 'radiology', 'Radiology', '/units/radiology/', '', 'Imaging for accurate diagnosis.' ),
		array( 'pharmacy', 'Pharmacy', '/pharmacy/', $u . 'aso-pharmacy-1600.webp', 'In-clinic pharmacy.' ),
		array( 'checkup', 'Check-up', '/checkup/', '', 'Health check-up packages.' ),
	),
);
