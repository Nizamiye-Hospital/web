<?php
/* Department list used by menus, grids and sidebars. [slug, name, url, icon, short description] */
$u = '/wp-content/uploads/2025/11/';
return array(
		'Surgical' => array(
			array( 'general-surgery', 'General Surgery', '/general-surgery/', $u . 'General-Surgery.avif', 'Elective and emergency surgery with modern techniques.' ),
			array( 'cardiovascular-surgery', 'Cardiovascular Surgery', '/cardiovascular-surgery/', $u . 'Cardiovascular-Surgery.avif', 'Surgery of the heart and major blood vessels.' ),
			array( 'neurosurgery', 'Neurosurgery', '/neurosurgery/', $u . 'Neurosurgey.avif', 'Surgical care of the brain, spine and nerves.' ),
			array( 'orthopaedics-traumatology', 'Orthopaedics & Traumatology', '/orthopaedics-traumatology/', $u . 'Orthopaedic-Surgery.avif', 'Bones, joints, injuries and fractures.' ),
			array( 'urology', 'Urology', '/urology/', $u . 'Urology.avif', 'Kidneys, urinary tract and male health.' ),
			array( 'pediatric-surgery', 'Pediatric Surgery', '/surgical-departments/pediatric-surgery/', $u . 'pediatric-surgery.avif', 'Surgical care for babies and children.' ),
			array( 'anaesthesiology', 'Anaesthesiology', '/anaesthesiology/', $u . 'anaesthesiology.avif', 'Safe anaesthesia and pain management.' ),
		),
		'Internal Medicine' => array(
			array( 'internal-medicine', 'Internal Medicine', '/internal-medicine/', $u . 'internal-medicine.avif', 'Diagnosis and care of adult illnesses.' ),
			array( 'cardiology', 'Cardiology', '/cardiology/', $u . 'Cardiology.avif', 'Heart care, diagnostics and interventions.' ),
			array( 'gastroenterology', 'Gastroenterology & Hepatology', '/gastroenterology/', $u . 'Gastroenterology.avif', 'Digestive system and liver care.' ),
			array( 'nephrology', 'Nephrology', '/nephrology/', '/wp-content/uploads/2025/12/Nephrology.avif', 'Kidney care and dialysis.' ),
			array( 'neurology', 'Neurology', '/neurology/', $u . 'Neurology.avif', 'Brain and nervous system conditions.' ),
			array( 'pulmonology', 'Pulmonology', '/pulmonology/', $u . 'pulmonology.avif', 'Lungs and breathing disorders.' ),
			array( 'hematology-oncology', 'Hematology & Oncology', '/internal-branches/hematology-oncology/', $u . 'hematology.avif', 'Blood disorders and cancer care.' ),
			array( 'oncology', 'Oncology', '/internal-branches/oncology/', $u . 'oncology.avif', 'Comprehensive cancer treatment.' ),
		),
		'Women & Children' => array(
			array( 'obstetrics-gynaecology', 'Obstetrics & Gynaecology', '/obstetrics-gynaecology/', $u . 'Obstetrics-Gynaecology.avif', 'Pregnancy, birth and women’s health.' ),
			array( 'pediatrics', 'Pediatrics', '/pediatrics/', $u . 'Pediatrics.avif', 'Health care for infants, children and teens.' ),
		),
		'Specialist Clinics' => array(
			array( 'ent', 'ENT (Ear, Nose & Throat)', '/ent/', $u . 'ent_neck_surgery.avif', 'Ear, nose, throat, head and neck.' ),
			array( 'ophthalmology-eye-clinic', 'Ophthalmology – Eye Clinic', '/ophthalmology-eye-clinic/', $u . 'Eye-Department.avif', 'Eye examinations, treatment and surgery.' ),
			array( 'dentistry', 'Dentistry', '/dentistry/', $u . 'dental.avif', 'Dental care for the whole family.' ),
			array( 'dermatology', 'Dermatology', '/dermatology/', $u . 'dermatology.avif', 'Skin, hair and nail conditions.' ),
			array( 'dietitian-services', 'Dietitian Services', '/internal-branches/dietitian-services/', $u . 'dietitian.avif', 'Nutrition advice and diet planning.' ),
		),
		'Diagnostics & Units' => array(
			array( 'radiology', 'Radiology', '/units/radiology/', $u . 'Radiology.avif', 'Imaging and diagnostic radiology.' ),
			array( 'laboratory', 'Laboratory', '/laboratory/', '', 'Accurate laboratory testing.' ),
			array( 'cath-lab-2', 'Cath Lab', '/cath-lab-2/', '', 'Heart and vessel imaging and treatment, 24/7.' ),
			array( 'operating-theatres', 'Operating Theatres', '/operating-theatres/', '', 'Modern operating theatres.' ),
			array( 'emergency-services', 'Emergency Services', '/emergency-services/', '', 'Emergency care, 24/7.' ),
			array( 'labor-delivery-rooms', 'Labor & Delivery Rooms', '/labor-delivery-rooms/', '', 'Comfortable, safe childbirth.' ),
			array( 'pharmacy', 'Pharmacy', '/pharmacy/', '', 'In-hospital pharmacy services.' ),
			array( 'physiotherapy', 'Physiotherapy', '/physiotherapy/', '', 'Rehabilitation and physiotherapy.' ),
			array( 'checkup', 'Check-up Unit', '/checkup/', '', 'Health check-up packages.' ),
		),
	);
