-- =====================================================================
--  ข้อมูลตัวอย่างสำหรับโหมด demo
--  สร้างโดย db/seed/generate_seed.php — ข้อมูลสังเคราะห์ทั้งหมด
--  ไม่มีข้อมูลผู้ป่วยจริงหรือข้อมูลส่วนบุคคลของผู้ใด
--  รหัสผ่านของทุกบัญชี: demo1234
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO `users`
  (`first_name`,`last_name`,`citizen_id`,`userid`,`dob`,`password_hash`,`is_active`,`is_approved`,`is_admin`)
VALUES
  ('สมหญิง','ผู้ดูแลระบบ','1100000000001',9001,'1985-04-12','$2y$10$AKt5hL3xti46blf0gRZR1uik29EOkztAK4JBoLYbTAJca34lHUg2S',1,1,1),
  ('วิสัญญี','พยาบาลหนึ่ง','1100000000002',9002,'1990-09-25','$2y$10$AKt5hL3xti46blf0gRZR1uik29EOkztAK4JBoLYbTAJca34lHUg2S',1,1,0),
  ('ประเมิน','พยาบาลสอง','1100000000003',9003,'1993-02-08','$2y$10$AKt5hL3xti46blf0gRZR1uik29EOkztAK4JBoLYbTAJca34lHUg2S',1,1,0),
  ('รออนุมัติ','ผู้ใช้ใหม่','1100000000004',NULL,'1996-11-30','$2y$10$AKt5hL3xti46blf0gRZR1uik29EOkztAK4JBoLYbTAJca34lHUg2S',1,0,0);

INSERT INTO `data_anes`
  (`hn`,`an`,`name`,`lastname`,`age`,`ward`,
   `flag_type`,`locationid`,`patvisitid`,`patregid`,`visitdate`,
   `pre_text`,`pre_text_wait`,`json_data_PRE`,`pre_approve`,
   `post_text`,`post_text_wait`,`json_data_POST`,`post_approve`,
   `created_at`,`created_by_user_id`)
VALUES
  ('6217368','6264037','วีระศักดิ์','เจริญพร',26,'หอผู้ป่วยศัลยกรรมชาย 1','I',1101,734467,846119,'2026-08-02 09:03:07','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  วีระศักดิ์ LASTNAME:   เจริญพร
AGE: 26    |     HN: 6217368          |     AN: 6264037
WARD: หอผู้ป่วยศัลยกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-02   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Acute appendicitis
แพทย์เจ้าของคนไข้ : พญ.สุนิสา ภักดีวงศ์
Operation : Appendectomy
Date of operation : 2026-08-03
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Metformin 500 mg BID
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 80 kg   Height: 154 cm   BMI: 33.7
BP: 141/87 mmHg   PR: 84 /min   RR: 17 /min   Temp: 36.9 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 7 cm
Mouth opening : 4 cm
Neck movement : Limited
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 10.5 g/dL   Hct: 40 %   WBC: 10.0x10^3   Plt: 242x10^3
BUN: 22   Cr: 0.7   Na: 137   K: 4.8
ASA physical status : ASA III
Plan of anesthesia : MAC
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"OR","patient_type":"Elective","service":"Surgery","diagnosis":"Acute appendicitis","operation":"Appendectomy","surgeon":"พญ.สุนิสา ภักดีวงศ์","date_of_operation":"2026-08-03","underlying":"Diabetes mellitus type 2","medication":"Metformin 500 mg BID","allergy":"ปฏิเสธการแพ้ยา","weight":"80","height":"154","bmi":"33.7","bp":"141\\/87","pr":"84","mallampati":"I","asa":"ASA III","plan":"MAC"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"1","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-02 09:03:07',3),
  ('6210021','6203405','ชัยวัฒน์','ทองคำ',51,'หอผู้ป่วยศัลยกรรมหญิง 2','I',1102,721509,850304,'2026-08-02 07:06:47','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ชัยวัฒน์ LASTNAME:   ทองคำ
AGE: 51    |     HN: 6210021          |     AN: 6203405
WARD: หอผู้ป่วยศัลยกรรมหญิง 2
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-02   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Cholelithiasis with cholecystitis
แพทย์เจ้าของคนไข้ : นพ.วรพล จันทรวงศ์
Operation : Laparoscopic cholecystectomy
Date of operation : 2026-08-03
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Asthma
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 73 kg   Height: 156 cm   BMI: 30.0
BP: 138/87 mmHg   PR: 64 /min   RR: 22 /min   Temp: 37.2 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 9 cm
Mouth opening : 5 cm
Neck movement : Limited
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 10.8 g/dL   Hct: 35 %   WBC: 6.8x10^3   Plt: 193x10^3
BUN: 18   Cr: 0.7   Na: 141   K: 4.7
ASA physical status : ASA III
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Surgery","diagnosis":"Cholelithiasis with cholecystitis","operation":"Laparoscopic cholecystectomy","surgeon":"นพ.วรพล จันทรวงศ์","date_of_operation":"2026-08-03","underlying":"Asthma","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"73","height":"156","bmi":"30.0","bp":"138\\/87","pr":"64","mallampati":"I","asa":"ASA III","plan":"General anesthesia with ETT"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"0","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-08-02 07:06:47',3),
  ('6209963','6259995','ณัฐวุฒิ','พงษ์ไพบูลย์',59,'หอผู้ป่วยอายุรกรรมชาย 1','I',1201,743244,882781,'2026-08-02 04:57:04','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ณัฐวุฒิ LASTNAME:   พงษ์ไพบูลย์
AGE: 59    |     HN: 6209963          |     AN: 6259995
WARD: หอผู้ป่วยอายุรกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-02   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  ( X ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Closed fracture right femur
แพทย์เจ้าของคนไข้ : พญ.สุนิสา ภักดีวงศ์
Operation : ORIF right femur
Date of operation : 2026-08-03
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Asthma
Current medication : Simvastatin 20 mg HS
Allergy : Penicillin — ผื่นคัน
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 85 kg   Height: 179 cm   BMI: 26.5
BP: 140/91 mmHg   PR: 90 /min   RR: 20 /min   Temp: 37.0 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 6 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 12.6 g/dL   Hct: 46 %   WBC: 9.2x10^3   Plt: 323x10^3
BUN: 14   Cr: 1.0   Na: 145   K: 3.4
ASA physical status : ASA II
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"OR","patient_type":"Emergency","service":"Orthopedic","diagnosis":"Closed fracture right femur","operation":"ORIF right femur","surgeon":"พญ.สุนิสา ภักดีวงศ์","date_of_operation":"2026-08-03","underlying":"Asthma","medication":"Simvastatin 20 mg HS","allergy":"Penicillin — ผื่นคัน","weight":"85","height":"179","bmi":"26.5","bp":"140\\/91","pr":"90","mallampati":"II","asa":"ASA II","plan":"General anesthesia"}',NULL,NULL,NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"5","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-02 04:57:04',3),
  ('6267955','6292662','อนุชา','วงศ์สกุล',63,'หอผู้ป่วยอายุรกรรมหญิง 1','I',1202,791510,893984,'2026-08-02 02:59:08','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  อนุชา LASTNAME:   วงศ์สกุล
AGE: 63    |     HN: 6267955          |     AN: 6292662
WARD: หอผู้ป่วยอายุรกรรมหญิง 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-02   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Inguinal hernia, right
แพทย์เจ้าของคนไข้ : นพ.ธนวัฒน์ ศรีสุวรรณ
Operation : Herniorrhaphy
Date of operation : 2026-08-03
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension, Dyslipidemia
Current medication : Amlodipine 5 mg OD
Allergy : Penicillin — ผื่นคัน
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 92 kg   Height: 179 cm   BMI: 28.7
BP: 113/71 mmHg   PR: 85 /min   RR: 20 /min   Temp: 37.0 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 7 cm
Mouth opening : 4 cm
Neck movement : Limited
Loose tooth : Yes
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 12.8 g/dL   Hct: 45 %   WBC: 8.1x10^3   Plt: 371x10^3
BUN: 15   Cr: 0.6   Na: 139   K: 4.8
ASA physical status : ASA III
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Surgery","diagnosis":"Inguinal hernia, right","operation":"Herniorrhaphy","surgeon":"นพ.ธนวัฒน์ ศรีสุวรรณ","date_of_operation":"2026-08-03","underlying":"Hypertension, Dyslipidemia","medication":"Amlodipine 5 mg OD","allergy":"Penicillin — ผื่นคัน","weight":"92","height":"179","bmi":"28.7","bp":"113\\/71","pr":"85","mallampati":"I","asa":"ASA III","plan":"General anesthesia"}',NULL,NULL,NULL,'{"nausea_vomiting":"Yes","sore_throat":"Yes","pain_score":"2","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-08-02 02:59:08',3),
  ('6279116','6257175','จันทร์เพ็ญ','ชูเกียรติ',48,'หอผู้ป่วยวิกฤตศัลยกรรม (SICU)','I',1301,770178,881183,'2026-08-02 00:59:12','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  จันทร์เพ็ญ LASTNAME:   ชูเกียรติ
AGE: 48    |     HN: 6279116          |     AN: 6257175
WARD: หอผู้ป่วยวิกฤตศัลยกรรม (SICU)
สถานที่ประเมินผู้ป่วย :
  ( X ) PAC วันที่: 2026-08-02   (  ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  ( X ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Myoma uteri
แพทย์เจ้าของคนไข้ : พญ.อรอนงค์ ทองแท้
Operation : Total abdominal hysterectomy
Date of operation : 2026-08-03
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 55 kg   Height: 177 cm   BMI: 17.6
BP: 120/74 mmHg   PR: 96 /min   RR: 21 /min   Temp: 36.7 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 8 cm
Mouth opening : 4 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 12.6 g/dL   Hct: 34 %   WBC: 8.5x10^3   Plt: 290x10^3
BUN: 11   Cr: 1.1   Na: 141   K: 3.6
ASA physical status : ASA III
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"PAC","patient_type":"Elective","service":"OB-GYN","diagnosis":"Myoma uteri","operation":"Total abdominal hysterectomy","surgeon":"พญ.อรอนงค์ ทองแท้","date_of_operation":"2026-08-03","underlying":"Diabetes mellitus type 2","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"55","height":"177","bmi":"17.6","bp":"120\\/74","pr":"96","mallampati":"III","asa":"ASA III","plan":"General anesthesia"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"3","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-02 00:59:12',3),
  ('6290759','6277504','วิภาดา','ยิ่งยง',53,'หอผู้ป่วยออร์โธปิดิกส์','I',1401,797505,885925,'2026-08-01 23:08:54','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  วิภาดา LASTNAME:   ยิ่งยง
AGE: 53    |     HN: 6290759          |     AN: 6277504
WARD: หอผู้ป่วยออร์โธปิดิกส์
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  ( X ) EENT  (  ) UroSx
Diagnosis : Chronic tonsillitis
แพทย์เจ้าของคนไข้ : นพ.วรพล จันทรวงศ์
Operation : Tonsillectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Chronic kidney disease stage 3
Current medication : Metformin 500 mg BID
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 80 kg   Height: 164 cm   BMI: 29.7
BP: 141/84 mmHg   PR: 65 /min   RR: 18 /min   Temp: 36.7 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 8 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.2 g/dL   Hct: 42 %   WBC: 7.1x10^3   Plt: 313x10^3
BUN: 18   Cr: 1.1   Na: 136   K: 4.0
ASA physical status : ASA I
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"EENT","diagnosis":"Chronic tonsillitis","operation":"Tonsillectomy","surgeon":"นพ.วรพล จันทรวงศ์","date_of_operation":"2026-08-02","underlying":"Chronic kidney disease stage 3","medication":"Metformin 500 mg BID","allergy":"ปฏิเสธการแพ้ยา","weight":"80","height":"164","bmi":"29.7","bp":"141\\/84","pr":"65","mallampati":"II","asa":"ASA I","plan":"General anesthesia"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"2","major_complication":"None","pain_management":"PCA morphine","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-08-01 23:08:54',3),
  ('6223422',NULL,'พรทิพย์','แสงจันทร์',56,'ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)','O',2101,783633,815165,'2026-08-01 20:59:08','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  พรทิพย์ LASTNAME:   แสงจันทร์
AGE: 56    |     HN: 6223422          |     AN: 
WARD: ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)
สถานที่ประเมินผู้ป่วย :
  ( X ) PAC วันที่: 2026-08-01   (  ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  ( X ) UroSx
Diagnosis : Benign prostatic hyperplasia
แพทย์เจ้าของคนไข้ : นพ.วรพล จันทรวงศ์
Operation : TURP
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  ( X ) No   (  ) Yes : No
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 74 kg   Height: 163 cm   BMI: 27.9
BP: 107/84 mmHg   PR: 81 /min   RR: 18 /min   Temp: 36.7 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 6 cm
Mouth opening : 4 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 14.6 g/dL   Hct: 36 %   WBC: 7.1x10^3   Plt: 188x10^3
BUN: 19   Cr: 1.3   Na: 139   K: 4.8
ASA physical status : ASA III
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"PAC","patient_type":"Elective","service":"UroSx","diagnosis":"Benign prostatic hyperplasia","operation":"TURP","surgeon":"นพ.วรพล จันทรวงศ์","date_of_operation":"2026-08-02","underlying":"No","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"74","height":"163","bmi":"27.9","bp":"107\\/84","pr":"81","mallampati":"III","asa":"ASA III","plan":"General anesthesia with ETT"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"1","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 20:59:08',3),
  ('6220379',NULL,'เอกชัย','ยิ่งยง',62,'คลินิกวิสัญญีและระงับปวด','O',2102,760530,836375,'2026-08-01 19:00:18','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  เอกชัย LASTNAME:   ยิ่งยง
AGE: 62    |     HN: 6220379          |     AN: 
WARD: คลินิกวิสัญญีและระงับปวด
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  ( X ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Osteoarthritis both knees
แพทย์เจ้าของคนไข้ : พญ.กัลยา ประเสริฐศิลป์
Operation : Total knee arthroplasty
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Chronic kidney disease stage 3
Current medication : ไม่มี
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 48 kg   Height: 172 cm   BMI: 16.2
BP: 107/91 mmHg   PR: 87 /min   RR: 17 /min   Temp: 36.3 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 7 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.4 g/dL   Hct: 41 %   WBC: 11.3x10^3   Plt: 348x10^3
BUN: 22   Cr: 0.7   Na: 137   K: 3.7
ASA physical status : ASA I
Plan of anesthesia : MAC
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Orthopedic","diagnosis":"Osteoarthritis both knees","operation":"Total knee arthroplasty","surgeon":"พญ.กัลยา ประเสริฐศิลป์","date_of_operation":"2026-08-02","underlying":"Chronic kidney disease stage 3","medication":"ไม่มี","allergy":"ปฏิเสธการแพ้ยา","weight":"48","height":"172","bmi":"16.2","bp":"107\\/91","pr":"87","mallampati":"III","asa":"ASA I","plan":"MAC"}',NULL,NULL,NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"2","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-08-01 19:00:18',3),
  ('6217495','6239787','เอกชัย','ยิ่งยง',76,'หอผู้ป่วยศัลยกรรมชาย 1','I',1101,755149,818659,'2026-08-01 16:53:48','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  เอกชัย LASTNAME:   ยิ่งยง
AGE: 76    |     HN: 6217495          |     AN: 6239787
WARD: หอผู้ป่วยศัลยกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Thyroid nodule
แพทย์เจ้าของคนไข้ : นพ.ชนินทร์ พัฒนกุล
Operation : Hemithyroidectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 54 kg   Height: 168 cm   BMI: 19.1
BP: 109/72 mmHg   PR: 89 /min   RR: 17 /min   Temp: 36.5 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 6 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 13.7 g/dL   Hct: 38 %   WBC: 8.7x10^3   Plt: 190x10^3
BUN: 18   Cr: 0.8   Na: 141   K: 4.3
ASA physical status : ASA I
Plan of anesthesia : Spinal block
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Surgery","diagnosis":"Thyroid nodule","operation":"Hemithyroidectomy","surgeon":"นพ.ชนินทร์ พัฒนกุล","date_of_operation":"2026-08-02","underlying":"Diabetes mellitus type 2","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"54","height":"168","bmi":"19.1","bp":"109\\/72","pr":"89","mallampati":"II","asa":"ASA I","plan":"Spinal block"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  เอกชัย LASTNAME:   ยิ่งยง
HN: 6217495          AN: 6239787
WARD: หอผู้ป่วยศัลยกรรมชาย 1
Operation : Hemithyroidectomy
Technique : Spinal block
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 1
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : PCA morphine
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"No","sore_throat":"Yes","pain_score":"1","major_complication":"None","pain_management":"PCA morphine","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 16:53:48',2),
  ('6204430','6247086','สมชาย','เกษมสุข',23,'หอผู้ป่วยศัลยกรรมหญิง 2','I',1102,780084,809863,'2026-08-01 14:47:53','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  สมชาย LASTNAME:   เกษมสุข
AGE: 23    |     HN: 6204430          |     AN: 6247086
WARD: หอผู้ป่วยศัลยกรรมหญิง 2
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  ( X ) EENT  (  ) UroSx
Diagnosis : Cataract, right eye
แพทย์เจ้าของคนไข้ : พญ.สุนิสา ภักดีวงศ์
Operation : Phacoemulsification with IOL
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Asthma
Current medication : Metformin 500 mg BID
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 79 kg   Height: 181 cm   BMI: 24.1
BP: 137/77 mmHg   PR: 91 /min   RR: 16 /min   Temp: 37.1 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 6 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : Yes
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 14.6 g/dL   Hct: 46 %   WBC: 7.0x10^3   Plt: 312x10^3
BUN: 13   Cr: 0.9   Na: 142   K: 4.6
ASA physical status : ASA II
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Emergency","service":"EENT","diagnosis":"Cataract, right eye","operation":"Phacoemulsification with IOL","surgeon":"พญ.สุนิสา ภักดีวงศ์","date_of_operation":"2026-08-02","underlying":"Asthma","medication":"Metformin 500 mg BID","allergy":"ปฏิเสธการแพ้ยา","weight":"79","height":"181","bmi":"24.1","bp":"137\\/77","pr":"91","mallampati":"I","asa":"ASA II","plan":"General anesthesia"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  สมชาย LASTNAME:   เกษมสุข
HN: 6204430          AN: 6247086
WARD: หอผู้ป่วยศัลยกรรมหญิง 2
Operation : Phacoemulsification with IOL
Technique : General anesthesia
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : ( X ) Yes   (  ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 5
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : Ondansetron 4 mg IV
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"Yes","sore_throat":"Yes","pain_score":"5","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 14:47:53',2),
  ('6213464','6251686','กมลวรรณ','สถาพร',29,'หอผู้ป่วยอายุรกรรมชาย 1','I',1201,750405,834299,'2026-08-01 12:47:55','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  กมลวรรณ LASTNAME:   สถาพร
AGE: 29    |     HN: 6213464          |     AN: 6251686
WARD: หอผู้ป่วยอายุรกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Acute appendicitis
แพทย์เจ้าของคนไข้ : นพ.วรพล จันทรวงศ์
Operation : Appendectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 72 kg   Height: 174 cm   BMI: 23.8
BP: 114/75 mmHg   PR: 88 /min   RR: 22 /min   Temp: 37.2 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 8 cm
Mouth opening : 3 cm
Neck movement : Limited
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 13.1 g/dL   Hct: 38 %   WBC: 6.0x10^3   Plt: 218x10^3
BUN: 18   Cr: 0.9   Na: 140   K: 3.5
ASA physical status : ASA II
Plan of anesthesia : Spinal block
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Surgery","diagnosis":"Acute appendicitis","operation":"Appendectomy","surgeon":"นพ.วรพล จันทรวงศ์","date_of_operation":"2026-08-02","underlying":"Diabetes mellitus type 2","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"72","height":"174","bmi":"23.8","bp":"114\\/75","pr":"88","mallampati":"I","asa":"ASA II","plan":"Spinal block"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  กมลวรรณ LASTNAME:   สถาพร
HN: 6213464          AN: 6251686
WARD: หอผู้ป่วยอายุรกรรมชาย 1
Operation : Appendectomy
Technique : Spinal block
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 5
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"5","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 12:47:55',2),
  ('6256365','6253899','ศิริพร','อรุณรุ่ง',52,'หอผู้ป่วยอายุรกรรมหญิง 1','I',1202,732247,864403,'2026-08-01 10:53:13','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ศิริพร LASTNAME:   อรุณรุ่ง
AGE: 52    |     HN: 6256365          |     AN: 6253899
WARD: หอผู้ป่วยอายุรกรรมหญิง 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Cholelithiasis with cholecystitis
แพทย์เจ้าของคนไข้ : พญ.อรอนงค์ ทองแท้
Operation : Laparoscopic cholecystectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension
Current medication : Metformin 500 mg BID
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 49 kg   Height: 153 cm   BMI: 20.9
BP: 134/88 mmHg   PR: 82 /min   RR: 17 /min   Temp: 36.8 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 6 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 10.8 g/dL   Hct: 35 %   WBC: 5.4x10^3   Plt: 293x10^3
BUN: 14   Cr: 1.1   Na: 140   K: 3.4
ASA physical status : ASA II
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Emergency","service":"Surgery","diagnosis":"Cholelithiasis with cholecystitis","operation":"Laparoscopic cholecystectomy","surgeon":"พญ.อรอนงค์ ทองแท้","date_of_operation":"2026-08-02","underlying":"Hypertension","medication":"Metformin 500 mg BID","allergy":"ปฏิเสธการแพ้ยา","weight":"49","height":"153","bmi":"20.9","bp":"134\\/88","pr":"82","mallampati":"II","asa":"ASA II","plan":"General anesthesia with ETT"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  ศิริพร LASTNAME:   อรุณรุ่ง
HN: 6256365          AN: 6253899
WARD: หอผู้ป่วยอายุรกรรมหญิง 1
Operation : Laparoscopic cholecystectomy
Technique : General anesthesia with ETT
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 2
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"2","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-08-01 10:53:13',2),
  ('6268197','6205062','จันทร์เพ็ญ','ใจดี',18,'หอผู้ป่วยวิกฤตศัลยกรรม (SICU)','I',1301,779133,850092,'2026-08-01 08:59:41','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  จันทร์เพ็ญ LASTNAME:   ใจดี  
AGE: 18    |     HN: 6268197          |     AN: 6205062
WARD: หอผู้ป่วยวิกฤตศัลยกรรม (SICU)
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  ( X ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Closed fracture right femur
แพทย์เจ้าของคนไข้ : พญ.อรอนงค์ ทองแท้
Operation : ORIF right femur
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension, Dyslipidemia
Current medication : ไม่มี
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 52 kg   Height: 174 cm   BMI: 17.2
BP: 124/88 mmHg   PR: 66 /min   RR: 22 /min   Temp: 36.3 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 6 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 12.1 g/dL   Hct: 40 %   WBC: 11.5x10^3   Plt: 219x10^3
BUN: 15   Cr: 1.1   Na: 135   K: 3.7
ASA physical status : ASA III
Plan of anesthesia : MAC
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Orthopedic","diagnosis":"Closed fracture right femur","operation":"ORIF right femur","surgeon":"พญ.อรอนงค์ ทองแท้","date_of_operation":"2026-08-02","underlying":"Hypertension, Dyslipidemia","medication":"ไม่มี","allergy":"ปฏิเสธการแพ้ยา","weight":"52","height":"174","bmi":"17.2","bp":"124\\/88","pr":"66","mallampati":"III","asa":"ASA III","plan":"MAC"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  จันทร์เพ็ญ LASTNAME:   ใจดี  
HN: 6268197          AN: 6205062
WARD: หอผู้ป่วยวิกฤตศัลยกรรม (SICU)
Operation : ORIF right femur
Technique : MAC
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 5
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : PCA morphine
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"No","sore_throat":"Yes","pain_score":"5","major_complication":"None","pain_management":"PCA morphine","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 08:59:41',3),
  ('6268369','6280817','ปิยะนุช','ใจดี',77,'หอผู้ป่วยออร์โธปิดิกส์','I',1401,779976,864781,'2026-08-01 07:04:11','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ปิยะนุช LASTNAME:   ใจดี  
AGE: 77    |     HN: 6268369          |     AN: 6280817
WARD: หอผู้ป่วยออร์โธปิดิกส์
สถานที่ประเมินผู้ป่วย :
  ( X ) PAC วันที่: 2026-08-01   (  ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Inguinal hernia, right
แพทย์เจ้าของคนไข้ : พญ.กัลยา ประเสริฐศิลป์
Operation : Herniorrhaphy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension, Dyslipidemia
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 52 kg   Height: 152 cm   BMI: 22.5
BP: 129/84 mmHg   PR: 74 /min   RR: 21 /min   Temp: 36.5 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 8 cm
Mouth opening : 4 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.3 g/dL   Hct: 35 %   WBC: 8.4x10^3   Plt: 359x10^3
BUN: 12   Cr: 0.6   Na: 142   K: 3.8
ASA physical status : ASA I
Plan of anesthesia : Spinal block
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"PAC","patient_type":"Elective","service":"Surgery","diagnosis":"Inguinal hernia, right","operation":"Herniorrhaphy","surgeon":"พญ.กัลยา ประเสริฐศิลป์","date_of_operation":"2026-08-02","underlying":"Hypertension, Dyslipidemia","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"52","height":"152","bmi":"22.5","bp":"129\\/84","pr":"74","mallampati":"III","asa":"ASA I","plan":"Spinal block"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  ปิยะนุช LASTNAME:   ใจดี  
HN: 6268369          AN: 6280817
WARD: หอผู้ป่วยออร์โธปิดิกส์
Operation : Herniorrhaphy
Technique : Spinal block
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 4
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : ประเมิน พยาบาลสอง
',NULL,'{"nausea_vomiting":"No","sore_throat":"Yes","pain_score":"4","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-08-01 07:04:11',2),
  ('6258285',NULL,'ภาณุพงศ์','สถาพร',30,'ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)','O',2101,770832,843608,'2026-08-01 04:44:33','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ภาณุพงศ์ LASTNAME:   สถาพร
AGE: 30    |     HN: 6258285          |     AN: 
WARD: ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  ( X ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Myoma uteri
แพทย์เจ้าของคนไข้ : นพ.ธนวัฒน์ ศรีสุวรรณ
Operation : Total abdominal hysterectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Chronic kidney disease stage 3
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 81 kg   Height: 170 cm   BMI: 28.0
BP: 135/65 mmHg   PR: 69 /min   RR: 18 /min   Temp: 37.0 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 7 cm
Mouth opening : 4 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.7 g/dL   Hct: 41 %   WBC: 8.8x10^3   Plt: 315x10^3
BUN: 19   Cr: 1.1   Na: 142   K: 4.3
ASA physical status : ASA III
Plan of anesthesia : MAC
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"OB-GYN","diagnosis":"Myoma uteri","operation":"Total abdominal hysterectomy","surgeon":"นพ.ธนวัฒน์ ศรีสุวรรณ","date_of_operation":"2026-08-02","underlying":"Chronic kidney disease stage 3","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"81","height":"170","bmi":"28.0","bp":"135\\/65","pr":"69","mallampati":"I","asa":"ASA III","plan":"MAC"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  ภาณุพงศ์ LASTNAME:   สถาพร
HN: 6258285          AN: 
WARD: ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)
Operation : Total abdominal hysterectomy
Technique : MAC
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 0
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : ประเมิน พยาบาลสอง
',NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"0","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}','import success','2026-08-01 04:44:33',2),
  ('6204953',NULL,'ภาณุพงศ์','สีทอง',51,'คลินิกวิสัญญีและระงับปวด','O',2102,766137,841918,'2026-08-01 02:51:45','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ภาณุพงศ์ LASTNAME:   สีทอง
AGE: 51    |     HN: 6204953          |     AN: 
WARD: คลินิกวิสัญญีและระงับปวด
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  ( X ) EENT  (  ) UroSx
Diagnosis : Chronic tonsillitis
แพทย์เจ้าของคนไข้ : พญ.กัลยา ประเสริฐศิลป์
Operation : Tonsillectomy
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension, Dyslipidemia
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 45 kg   Height: 149 cm   BMI: 20.3
BP: 134/91 mmHg   PR: 75 /min   RR: 16 /min   Temp: 37.1 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : III
Thyromental distance : 6 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.6 g/dL   Hct: 42 %   WBC: 7.2x10^3   Plt: 311x10^3
BUN: 18   Cr: 1.0   Na: 143   K: 4.6
ASA physical status : ASA II
Plan of anesthesia : MAC
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"OR","patient_type":"Elective","service":"EENT","diagnosis":"Chronic tonsillitis","operation":"Tonsillectomy","surgeon":"พญ.กัลยา ประเสริฐศิลป์","date_of_operation":"2026-08-02","underlying":"Hypertension, Dyslipidemia","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"45","height":"149","bmi":"20.3","bp":"134\\/91","pr":"75","mallampati":"III","asa":"ASA II","plan":"MAC"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  ภาณุพงศ์ LASTNAME:   สีทอง
HN: 6204953          AN: 
WARD: คลินิกวิสัญญีและระงับปวด
Operation : Tonsillectomy
Technique : MAC
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 5
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : ประเมิน พยาบาลสอง
',NULL,'{"nausea_vomiting":"No","sore_throat":"Yes","pain_score":"5","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}','import success','2026-08-01 02:51:45',3),
  ('6242605','6281963','อรุณี','มีสุข',70,'หอผู้ป่วยศัลยกรรมชาย 1','I',1101,704431,854219,'2026-08-01 01:11:31','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  อรุณี LASTNAME:   มีสุข
AGE: 70    |     HN: 6242605          |     AN: 6281963
WARD: หอผู้ป่วยศัลยกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-08-01   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  ( X ) UroSx
Diagnosis : Benign prostatic hyperplasia
แพทย์เจ้าของคนไข้ : นพ.วรพล จันทรวงศ์
Operation : TURP
Date of operation : 2026-08-02
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 51 kg   Height: 165 cm   BMI: 18.7
BP: 110/82 mmHg   PR: 89 /min   RR: 21 /min   Temp: 36.7 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 6 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.9 g/dL   Hct: 36 %   WBC: 6.9x10^3   Plt: 245x10^3
BUN: 12   Cr: 0.9   Na: 135   K: 4.9
ASA physical status : ASA I
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"UroSx","diagnosis":"Benign prostatic hyperplasia","operation":"TURP","surgeon":"นพ.วรพล จันทรวงศ์","date_of_operation":"2026-08-02","underlying":"Hypertension","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"51","height":"165","bmi":"18.7","bp":"110\\/82","pr":"89","mallampati":"I","asa":"ASA I","plan":"General anesthesia with ETT"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  อรุณี LASTNAME:   มีสุข
HN: 6242605          AN: 6281963
WARD: หอผู้ป่วยศัลยกรรมชาย 1
Operation : TURP
Technique : General anesthesia with ETT
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : ( X ) Yes   (  ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 6
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Morphine 3 mg IV prn
Antiemetic : Ondansetron 4 mg IV
Overall condition : ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"6","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}','import success','2026-08-01 01:11:31',3),
  ('6281310','6278104','มาลี','มีสุข',48,'หอผู้ป่วยศัลยกรรมหญิง 2','I',1102,789985,898898,'2026-07-31 22:33:26','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  มาลี LASTNAME:   มีสุข
AGE: 48    |     HN: 6281310          |     AN: 6278104
WARD: หอผู้ป่วยศัลยกรรมหญิง 2
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  ( X ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Osteoarthritis both knees
แพทย์เจ้าของคนไข้ : นพ.ชนินทร์ พัฒนกุล
Operation : Total knee arthroplasty
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 50 kg   Height: 174 cm   BMI: 16.5
BP: 113/70 mmHg   PR: 79 /min   RR: 19 /min   Temp: 36.3 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 7 cm
Mouth opening : 4 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 11.3 g/dL   Hct: 34 %   WBC: 11.6x10^3   Plt: 181x10^3
BUN: 22   Cr: 0.9   Na: 143   K: 4.9
ASA physical status : ASA II
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"WARD","patient_type":"Elective","service":"Orthopedic","diagnosis":"Osteoarthritis both knees","operation":"Total knee arthroplasty","surgeon":"นพ.ชนินทร์ พัฒนกุล","date_of_operation":"2026-08-01","underlying":"Diabetes mellitus type 2","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"50","height":"174","bmi":"16.5","bp":"113\\/70","pr":"79","mallampati":"II","asa":"ASA II","plan":"General anesthesia"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  มาลี LASTNAME:   มีสุข
HN: 6281310          AN: 6278104
WARD: หอผู้ป่วยศัลยกรรมหญิง 2
Operation : Total knee arthroplasty
Technique : General anesthesia
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : ( X ) Yes   (  ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 0
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : PCA morphine
Antiemetic : Ondansetron 4 mg IV
Overall condition : ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ
ผู้เยี่ยม : ประเมิน พยาบาลสอง
',NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"0","major_complication":"None","pain_management":"PCA morphine","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}','import success','2026-07-31 22:33:26',3),
  ('6274806','6202889','เบญจมาศ','ใจดี',75,'หอผู้ป่วยอายุรกรรมชาย 1','I',1201,711729,819170,'2026-07-31 20:36:52','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  เบญจมาศ LASTNAME:   ใจดี  
AGE: 75    |     HN: 6274806          |     AN: 6202889
WARD: หอผู้ป่วยอายุรกรรมชาย 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Thyroid nodule
แพทย์เจ้าของคนไข้ : นพ.ธนวัฒน์ ศรีสุวรรณ
Operation : Hemithyroidectomy
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 82 kg   Height: 181 cm   BMI: 25.0
BP: 119/68 mmHg   PR: 64 /min   RR: 22 /min   Temp: 36.7 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 6 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 14.5 g/dL   Hct: 39 %   WBC: 10.8x10^3   Plt: 242x10^3
BUN: 10   Cr: 1.1   Na: 139   K: 4.5
ASA physical status : ASA II
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
',NULL,'{"assessment_place":"OR","patient_type":"Emergency","service":"Surgery","diagnosis":"Thyroid nodule","operation":"Hemithyroidectomy","surgeon":"นพ.ธนวัฒน์ ศรีสุวรรณ","date_of_operation":"2026-08-01","underlying":"Diabetes mellitus type 2","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"82","height":"181","bmi":"25.0","bp":"119\\/68","pr":"64","mallampati":"I","asa":"ASA II","plan":"General anesthesia"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  เบญจมาศ LASTNAME:   ใจดี  
HN: 6274806          AN: 6202889
WARD: หอผู้ป่วยอายุรกรรมชาย 1
Operation : Hemithyroidectomy
Technique : General anesthesia
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : (  ) Yes   ( X ) No
Sore throat       : ( X ) Yes   (  ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 5
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Paracetamol 1 g IV q 6 hr
Antiemetic : ไม่ได้ให้
Overall condition : ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน
ผู้เยี่ยม : ประเมิน พยาบาลสอง
',NULL,'{"nausea_vomiting":"No","sore_throat":"Yes","pain_score":"5","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}','import success','2026-07-31 20:36:52',2),
  ('6282621','6249574','วีระศักดิ์','แก้วมณี',18,'หอผู้ป่วยอายุรกรรมหญิง 1','I',1202,770739,880190,'2026-07-31 18:57:25','--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  วีระศักดิ์ LASTNAME:   แก้วมณี
AGE: 18    |     HN: 6282621          |     AN: 6249574
WARD: หอผู้ป่วยอายุรกรรมหญิง 1
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  (  ) Orthopedic  (  ) OB-GYN  ( X ) EENT  (  ) UroSx
Diagnosis : Cataract, right eye
แพทย์เจ้าของคนไข้ : นพ.ชนินทร์ พัฒนกุล
Operation : Phacoemulsification with IOL
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  ( X ) No   (  ) Yes : No
Current medication : Amlodipine 5 mg OD
Allergy : Penicillin — ผื่นคัน
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 90 kg   Height: 177 cm   BMI: 28.7
BP: 119/78 mmHg   PR: 69 /min   RR: 21 /min   Temp: 37.2 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 6 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 13.8 g/dL   Hct: 38 %   WBC: 7.6x10^3   Plt: 219x10^3
BUN: 22   Cr: 0.7   Na: 137   K: 4.1
ASA physical status : ASA III
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"assessment_place":"WARD","patient_type":"Emergency","service":"EENT","diagnosis":"Cataract, right eye","operation":"Phacoemulsification with IOL","surgeon":"นพ.ชนินทร์ พัฒนกุล","date_of_operation":"2026-08-01","underlying":"No","medication":"Amlodipine 5 mg OD","allergy":"Penicillin — ผื่นคัน","weight":"90","height":"177","bmi":"28.7","bp":"119\\/78","pr":"69","mallampati":"I","asa":"ASA III","plan":"General anesthesia with ETT"}','import success','--------------------------------------------------------
        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
--------------------------------------------------------
NAME:  วีระศักดิ์ LASTNAME:   แก้วมณี
HN: 6282621          AN: 6249574
WARD: หอผู้ป่วยอายุรกรรมหญิง 1
Operation : Phacoemulsification with IOL
Technique : General anesthesia with ETT
--------------------------------------------------------
                   General concern
--------------------------------------------------------
Nausea / Vomiting : ( X ) Yes   (  ) No
Sore throat       : (  ) Yes   ( X ) No
Headache          : (  ) Yes   ( X ) No
Pain score (0-10) : 2
--------------------------------------------------------
                 Major complications
--------------------------------------------------------
  ( X ) None
  (  ) Reintubation    (  ) Cardiac arrest    (  ) Aspiration
--------------------------------------------------------
               Post anesthetic treatment
--------------------------------------------------------
Pain management : Morphine 3 mg IV prn
Antiemetic : Ondansetron 4 mg IV
Overall condition : ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน
ผู้เยี่ยม : วิสัญญี พยาบาลหนึ่ง
',NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"2","major_complication":"None","pain_management":"Morphine 3 mg IV prn","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}','import success','2026-07-31 18:57:25',2),
  ('6298329','6277171','ชัยวัฒน์','เกษมสุข',27,'หอผู้ป่วยวิกฤตศัลยกรรม (SICU)','I',1301,751701,847039,'2026-07-31 17:13:43',NULL,'--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  ชัยวัฒน์ LASTNAME:   เกษมสุข
AGE: 27    |     HN: 6298329          |     AN: 6277171
WARD: หอผู้ป่วยวิกฤตศัลยกรรม (SICU)
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Acute appendicitis
แพทย์เจ้าของคนไข้ : นพ.ชนินทร์ พัฒนกุล
Operation : Appendectomy
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  ( X ) No   (  ) Yes : No
Current medication : Simvastatin 20 mg HS
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 79 kg   Height: 158 cm   BMI: 31.6
BP: 107/92 mmHg   PR: 64 /min   RR: 21 /min   Temp: 36.3 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 8 cm
Mouth opening : 4 cm
Neck movement : Limited
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 10.8 g/dL   Hct: 40 %   WBC: 7.6x10^3   Plt: 309x10^3
BUN: 8   Cr: 0.7   Na: 144   K: 3.8
ASA physical status : ASA III
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
','{"assessment_place":"OR","patient_type":"Elective","service":"Surgery","diagnosis":"Acute appendicitis","operation":"Appendectomy","surgeon":"นพ.ชนินทร์ พัฒนกุล","date_of_operation":"2026-08-01","underlying":"No","medication":"Simvastatin 20 mg HS","allergy":"ปฏิเสธการแพ้ยา","weight":"79","height":"158","bmi":"31.6","bp":"107\\/92","pr":"64","mallampati":"II","asa":"ASA III","plan":"General anesthesia with ETT"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"0","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-07-31 17:13:43',3),
  ('6229241','6223933','อรุณี','พูนทรัพย์',63,'หอผู้ป่วยออร์โธปิดิกส์','I',1401,706839,868544,'2026-07-31 15:10:08',NULL,'--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  อรุณี LASTNAME:   พูนทรัพย์
AGE: 63    |     HN: 6229241          |     AN: 6223933
WARD: หอผู้ป่วยออร์โธปิดิกส์
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   ( X ) OR   (  ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Cholelithiasis with cholecystitis
แพทย์เจ้าของคนไข้ : นพ.ธนวัฒน์ ศรีสุวรรณ
Operation : Laparoscopic cholecystectomy
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  ( X ) No   (  ) Yes : No
Current medication : Amlodipine 5 mg OD
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : เคย — General anesthesia ไม่มีภาวะแทรกซ้อน
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 88 kg   Height: 168 cm   BMI: 31.2
BP: 118/78 mmHg   PR: 92 /min   RR: 16 /min   Temp: 36.5 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 9 cm
Mouth opening : 4 cm
Neck movement : Limited
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 10.7 g/dL   Hct: 46 %   WBC: 8.8x10^3   Plt: 239x10^3
BUN: 22   Cr: 1.0   Na: 145   K: 3.8
ASA physical status : ASA I
Plan of anesthesia : Spinal block
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Midazolam 2 mg IV
ผู้ประเมิน : ประเมิน พยาบาลสอง
','{"assessment_place":"OR","patient_type":"Elective","service":"Surgery","diagnosis":"Cholelithiasis with cholecystitis","operation":"Laparoscopic cholecystectomy","surgeon":"นพ.ธนวัฒน์ ศรีสุวรรณ","date_of_operation":"2026-08-01","underlying":"No","medication":"Amlodipine 5 mg OD","allergy":"ปฏิเสธการแพ้ยา","weight":"88","height":"168","bmi":"31.2","bp":"118\\/78","pr":"92","mallampati":"I","asa":"ASA I","plan":"Spinal block"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"6","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-07-31 15:10:08',3),
  ('6259430',NULL,'วิภาดา','อรุณรุ่ง',67,'ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)','O',2101,742310,893369,'2026-07-31 12:49:01',NULL,'--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  วิภาดา LASTNAME:   อรุณรุ่ง
AGE: 67    |     HN: 6259430          |     AN: 
WARD: ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)
สถานที่ประเมินผู้ป่วย :
  ( X ) PAC วันที่: 2026-07-31   (  ) OR   (  ) WARD
ประเภทคนไข้ :
  (  ) Elective   ( X ) Emergency   (  ) ODS   (  ) SMC
Service :
  (  ) Surgery  ( X ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Closed fracture right femur
แพทย์เจ้าของคนไข้ : พญ.อรอนงค์ ทองแท้
Operation : ORIF right femur
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Hypertension, Dyslipidemia
Current medication : Simvastatin 20 mg HS
Allergy : Penicillin — ผื่นคัน
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 46 kg   Height: 180 cm   BMI: 14.2
BP: 115/74 mmHg   PR: 97 /min   RR: 18 /min   Temp: 37.1 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : I
Thyromental distance : 8 cm
Mouth opening : 5 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 12.9 g/dL   Hct: 37 %   WBC: 6.3x10^3   Plt: 342x10^3
BUN: 21   Cr: 1.0   Na: 140   K: 5.0
ASA physical status : ASA I
Plan of anesthesia : General anesthesia
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : Omeprazole 40 mg IV
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
','{"assessment_place":"PAC","patient_type":"Emergency","service":"Orthopedic","diagnosis":"Closed fracture right femur","operation":"ORIF right femur","surgeon":"พญ.อรอนงค์ ทองแท้","date_of_operation":"2026-08-01","underlying":"Hypertension, Dyslipidemia","medication":"Simvastatin 20 mg HS","allergy":"Penicillin — ผื่นคัน","weight":"46","height":"180","bmi":"14.2","bp":"115\\/74","pr":"97","mallampati":"I","asa":"ASA I","plan":"General anesthesia"}',NULL,NULL,NULL,'{"nausea_vomiting":"Yes","sore_throat":"No","pain_score":"1","major_complication":"None","pain_management":"PCA morphine","condition":"ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ"}',NULL,'2026-07-31 12:49:01',2),
  ('6259041',NULL,'อรุณี','แก้วมณี',21,'คลินิกวิสัญญีและระงับปวด','O',2102,702900,874069,'2026-07-31 10:47:56',NULL,'--------------------------------------------------------
                          ข้อมูลผู้ป่วย
--------------------------------------------------------
NAME:  อรุณี LASTNAME:   แก้วมณี
AGE: 21    |     HN: 6259041          |     AN: 
WARD: คลินิกวิสัญญีและระงับปวด
สถานที่ประเมินผู้ป่วย :
  (  ) PAC วันที่: 2026-07-31   (  ) OR   ( X ) WARD
ประเภทคนไข้ :
  ( X ) Elective   (  ) Emergency   (  ) ODS   (  ) SMC
Service :
  ( X ) Surgery  (  ) Orthopedic  (  ) OB-GYN  (  ) EENT  (  ) UroSx
Diagnosis : Inguinal hernia, right
แพทย์เจ้าของคนไข้ : พญ.สุนิสา ภักดีวงศ์
Operation : Herniorrhaphy
Date of operation : 2026-08-01
--------------------------------------------------------
                    Patient history
--------------------------------------------------------
Underlying disease :
  (  ) No   ( X ) Yes : Diabetes mellitus type 2
Current medication : ไม่มี
Allergy : ปฏิเสธการแพ้ยา
Previous anesthesia : ไม่เคย
--------------------------------------------------------
                 Physical examination
--------------------------------------------------------
Weight: 62 kg   Height: 164 cm   BMI: 23.1
BP: 105/80 mmHg   PR: 70 /min   RR: 20 /min   Temp: 36.6 C
Heart : Normal S1 S2, no murmur
Lung  : Clear, equal breath sound both lungs
--------------------------------------------------------
                  Airway evaluation
--------------------------------------------------------
Mallampati class : II
Thyromental distance : 8 cm
Mouth opening : 3 cm
Neck movement : Full range
Loose tooth : No
--------------------------------------------------------
              Investigation & Assessment
--------------------------------------------------------
Hb: 15.1 g/dL   Hct: 43 %   WBC: 9.8x10^3   Plt: 186x10^3
BUN: 8   Cr: 0.7   Na: 145   K: 3.9
ASA physical status : ASA II
Plan of anesthesia : General anesthesia with ETT
--------------------------------------------------------
                  Patient preparation
--------------------------------------------------------
NPO : ( X ) Yes
Consent form : ( X ) Signed
Premedication : ไม่ได้ให้
ผู้ประเมิน : วิสัญญี พยาบาลหนึ่ง
','{"assessment_place":"WARD","patient_type":"Elective","service":"Surgery","diagnosis":"Inguinal hernia, right","operation":"Herniorrhaphy","surgeon":"พญ.สุนิสา ภักดีวงศ์","date_of_operation":"2026-08-01","underlying":"Diabetes mellitus type 2","medication":"ไม่มี","allergy":"ปฏิเสธการแพ้ยา","weight":"62","height":"164","bmi":"23.1","bp":"105\\/80","pr":"70","mallampati":"II","asa":"ASA II","plan":"General anesthesia with ETT"}',NULL,NULL,NULL,'{"nausea_vomiting":"No","sore_throat":"No","pain_score":"1","major_complication":"None","pain_management":"Paracetamol 1 g IV q 6 hr","condition":"ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน"}',NULL,'2026-07-31 10:47:56',3);
