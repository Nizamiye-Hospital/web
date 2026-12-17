<?php
/* Anderson's Hospital departments: [slug, name, url, image, short description]. Only departments listed by the hospital. */
$u = '/wp-content/uploads/2026/12/';
return array(
	'Surgery' => array(
		array( 'general-surgery', 'General Surgery', '/general-surgery/', '', 'Planned and emergency surgery with modern techniques.' ),
		array( 'neurosurgery', 'Neurosurgery', '/neurosurgery/', '', 'Surgical care of the brain, spine and nerves.' ),
		array( 'orthopaedics-traumatology', 'Orthopaedic Surgery', '/orthopaedics-traumatology/', '', 'Bones, joints, injuries and fractures.' ),
		array( 'urology', 'Urology', '/urology/', '', 'Kidneys, urinary tract and men’s health.' ),
		array( 'anaesthesiology', 'Anaesthesiology', '/anaesthesiology/', '', 'Safe anaesthesia and pain control.' ),
	),
	'Medicine' => array(
		array( 'internal-medicine', 'Internal Medicine', '/internal-medicine/', '', 'Diagnosis and care of adult illnesses.' ),
		array( 'cardiology', 'Cardiology', '/cardiology/', $u . 'and-cardiology-echocardiography.webp', 'Heart care, echo, stress tests and angiography.' ),
		array( 'nephrology', 'Nephrology & Dialysis', '/nephrology/', $u . 'and-dialysis-unit.webp', 'Kidney care and dialysis.' ),
		array( 'neurology', 'Neurology', '/neurology/', '', 'Brain and nervous system conditions.' ),
	),
	'Women & Children' => array(
		array( 'obstetrics-gynaecology', 'Obstetrics & Gynaecology', '/obstetrics-gynaecology/', $u . 'and-delivery-room.webp', 'Pregnancy, birth and women’s health.' ),
		array( 'pediatrics', 'Paediatrics', '/pediatrics/', '', 'Care for babies, children and teens.' ),
	),
	'Specialist Clinics' => array(
		array( 'ophthalmology-eye-clinic', 'Ophthalmology – Eye Clinic', '/ophthalmology-eye-clinic/', '', 'Eye examinations, treatment and surgery.' ),
		array( 'ent', 'ENT (Ear, Nose & Throat)', '/ent/', '', 'Ear, nose, throat, head and neck.' ),
		array( 'dentistry', 'Dentistry', '/dentistry/', $u . 'and-dental-treatment.webp', 'Dental care for the whole family.' ),
	),
	'Units & Diagnostics' => array(
		array( 'emergency-services', 'Emergency', '/emergency-services/', $u . 'and-emergency-entrance.webp', 'Emergency care and ambulance, 24/7.' ),
		array( 'cath-lab-2', 'Angiography (Cath Lab)', '/cath-lab-2/', $u . 'and-angio-suite.webp', 'Heart and vessel imaging and treatment.' ),
		array( 'radiology', 'Radiology', '/units/radiology/', '', 'Imaging and diagnostic radiology.' ),
		array( 'labor-delivery-rooms', 'Labour & Delivery Rooms', '/labor-delivery-rooms/', $u . 'and-delivery-room-2.webp', 'Comfortable, safe childbirth.' ),
		array( 'laboratory', 'Laboratory', '/laboratory/', '', 'Accurate laboratory testing.' ),
		array( 'operating-theatres', 'Operating Theatres', '/operating-theatres/', '', 'Modern operating theatres.' ),
		array( 'pharmacy', 'Pharmacy', '/pharmacy/', '', 'In-hospital pharmacy.' ),
	),
);
