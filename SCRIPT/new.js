// ฟังก์ชันในการดึงคุกกี้
function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
  }
  
  // ฟังก์ชันในการลบ Token จาก cookie
  function deleteToken() {
    document.cookie = 'token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
  }
  
  // ฟังก์ชันในการตรวจสอบ Token
  function checkToken() {
    const token = getCookie('token'); // ดึง Token จาก cookie
    console.log("Token:", token); // ใช้สำหรับ debug เพื่อตรวจสอบค่า Token
    console.log("!token:", !token); // ใช้สำหรับ debug เพื่อตรวจสอบว่า Token มีค่าเป็น null หรือไม่
    if (!token) {
      console.log("No Token found");
      // รีไดเรกไปหน้า login หากไม่มี Token
      // window.location.href = '../../LOGIN/login.php'; 
      return;
    }
  
    try {
      // ใช้ jwt-decode เพื่อถอดรหัส Token
      const decoded = jwt_decode(token);
      console.log("Decoded Token:", decoded); // ใช้สำหรับ debug เพื่อตรวจสอบข้อมูลจาก Token
  
      // ตรวจสอบว่า Token หมดอายุหรือไม่
      const currentTime = Math.floor(Date.now() / 1000); // เวลาปัจจุบันในรูปแบบ UNIX timestamp (วินาที)
      if (decoded.exp < currentTime) {
        // หากหมดอายุ, ลบ Token และรีไดเรกไปที่หน้า login
        deleteToken();
        console.log("Token expired");
        window.location.href = '../../LOGIN/login.php'; // รีไดเรกไปหน้า login หากหมดอายุ
      }
    } catch (error) {
      // ถ้ามีข้อผิดพลาดในการ decode Token เช่น Token ไม่ถูกต้อง
      console.error("Error decoding Token:", error); // เปลี่ยนเป็น console.error เพื่อการ log ที่ดีขึ้น
      deleteToken(); // ลบ Token ที่เสียหาย
      // window.location.href = '../../LOGIN/login.php'; // รีไดเรกไปหน้า login
    }
  }
  
  // ฟังก์ชันสำหรับคำนวณ BMI
  function calculateBMI() {
    const weightElement = document.getElementById('weightInput'); // เปลี่ยนจาก 'Weight'
    const heightElement = document.getElementById('heightInput'); // เปลี่ยนจาก 'Height'
    const bmiInput = document.getElementById('bmiOutput');      // เปลี่ยนจาก 'BMI'
  
    if (!weightElement || !heightElement || !bmiInput) {
        console.warn('BMI calculation failed: Missing input elements.');
        return;
    }
  
    const weight = parseFloat(weightElement.value);
    const height = parseFloat(heightElement.value);
  
    if (!isNaN(weight) && !isNaN(height) && weight > 0) { // ปรับเงื่อนไขเล็กน้อยให้ครอบคลุมและใช้ height > 0
        const heightInMeters = height / 100;
        const bmi = weight / (heightInMeters * heightInMeters);
        bmiInput.value = bmi.toFixed(2);
        sessionStorage.setItem('bmi', bmi.toFixed(2)); // บันทึกค่า BMI ลง sessionStorage
    } else {
        bmiInput.value = ''; // ล้างค่า BMI หากข้อมูลไม่ถูกต้อง
        sessionStorage.removeItem('bmi');
    }
  }
  
  
  // Main logic to run when the DOM is fully loaded
  document.addEventListener('DOMContentLoaded', async () => {
    // โหลดค่าจาก sessionStorage สำหรับ input ทั้งหมด
    const allInputs = document.querySelectorAll('input, textarea, select');
    
    allInputs.forEach(input => {
      const key = input.name || input.id;
      if (!key) return;
  
      const storedValue = sessionStorage.getItem(key);
  
      if (storedValue !== null) {
        if (input.type === 'checkbox') {
          const values = JSON.parse(storedValue || '[]');
          input.checked = values.includes(input.value);
        } else if (input.type === 'radio') {
          input.checked = storedValue === input.value;
        } else {
          input.value = storedValue;
        }
      }
    });
  
    // เรียก calculateBMI() หลังจากโหลดค่า heightInput และ weightInput แล้ว
    calculateBMI();
  });
  
  document.getElementById('nextButton').addEventListener('click', function () {
    const data = {};
  
    // ดึงค่าทุก input, select, textarea
    document.querySelectorAll('input, select, textarea').forEach(el => {
      const name = el.name || el.id;
      if (!name) return;
  
      if (el.type === 'checkbox') {
        if (!data[name]) data[name] = [];
        if (el.checked) data[name].push(el.value);
      } else if (el.type === 'radio') {
        if (el.checked) data[name] = el.value;
      } else {
        data[name] = el.value;
      } 
    });
  
    // เก็บ JSON ทั้งหมดลงในคีย์เดียว
    sessionStorage.setItem("json_data_PRE", JSON.stringify(data));
    console.log(data.ward); // Debugging: แสดงค่า wardDropdown ใน console
  
    sessionStorage.setItem("ward", JSON.stringify(data.ward));
    
    //สร้าง preTextData ที่จะส่งไปยังหน้า preview
    const getCheckboxText = (name) => {
      const checked = document.querySelector(`input[name="${name}[]"]:checked`);
      return checked ? checked.value : "";
    };
  
    const getTextValue = (id) => {
      const el = document.getElementById(id);
      return el ? el.value : "";
    };
   
    // Build preTextData with patient information
    let preTextData =
      `--------------------------------------------------------
                            ข้อมูลผู้ป่วย
  --------------------------------------------------------
  NAME:  ${document.getElementById("first_name").value.padEnd(1, ' ')}   LASTNAME:   ${document.getElementById("last_name").value.padEnd(15, ' ')}
  AGE: ${document.getElementById("age").value.padEnd(1, ' ')}    |     HN: ${document.getElementById("hn").value.padEnd(15, ' ')}   |     AN:  ${document.getElementById("an").value.padEnd(1, ' ')}  
  WARD: ${document.getElementById("wardDropdown").value.padEnd(15, ' ')}
  สถานที่ประเมินผู้ป่วย :
    ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "pac" ? "( X ) PAC" : "(  ) PAC"} วันที่: ${getTextValue("pac_date_box") || ''}  ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "or" ? "( X ) OR" : "(  ) OR"}   ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "ward" ? "( X ) WARD" : "(  ) WARD"} 
    ${document.getElementById("otherCheckboxLocation").checked ? `( X ) Other : ${getTextValue("otherBox")}` : "(  ) Other"}
  ประเภทคนไข้ :
    ${getCheckboxText("ประเภทคนไข้") === "elective" ? "( X ) Elective" : "(  ) Elective"}   ${getCheckboxText("ประเภทคนไข้") === "emergency" ? "( X ) Emergency" : "(  ) Emergency"}   ${getCheckboxText("ประเภทคนไข้") === "ods" ? "( X ) ODS" : "(  ) ODS"}   ${getCheckboxText("ประเภทคนไข้") === "smc" ? "( X ) SMC" : "(  ) SMC"}   ${getCheckboxText("ประเภทคนไข้") === "mis" ? "( X ) MIS" : "(  ) MIS"} 
    ${document.getElementById("otherCheckboxService").checked ? `( X ) Other : ${getTextValue("other_ประเภทคนไข้")}` : "(  ) Other"}
  Service :
    ${getCheckboxText("service") === "surgery" ? "( X ) Surgery" : "(  ) Surgery"}   ${getCheckboxText("service") === "orthopedic" ? "( X ) Orthopedic" : "(  ) Orthopedic"}   ${getCheckboxText("service") === "ob-gyn" ? "( X ) OB-GYN" : "(  ) OB-GYN"}   ${getCheckboxText("service") === "eent" ? "( X ) EENT" : "(  ) EENT"}   ${getCheckboxText("service") === "urosx" ? "( X ) UroSx" : "(  ) UroSx"} 
    ${getCheckboxText("service") === "plasticsx" ? "( X ) PlasticSx" : "(  ) PlasticSx"}   ${getCheckboxText("service") === "pedsx" ? "( X ) PedSx" : "(  ) PedSx"}   ${getCheckboxText("service") === "neurosx" ? "( X ) NeuroSx" : "(  ) NeuroSx"}   ${getCheckboxText("service") === "cvt" ? "( X ) CVT" : "(  ) CVT"}   ${getCheckboxText("service") === "outside" ? "( X ) Outside" : "(  ) Outside"} 
    ${document.getElementById("otherCheckBox2").checked ? `( X ) Other : ${getTextValue("other_service")}` : "(  ) Other"}
  Diagnosis : ${getTextValue("diagnosis") || ''}
  แพทย์เจ้าของคนไข้ : ${getTextValue("แพทย์เจ้าของคนไข้") || ''}
  Operation : ${getTextValue("operation") || ''}
  Date of operation : ${getTextValue("surgery_date") || ''}
  --------------------------------------------------------
                      Patient history
  --------------------------------------------------------
  Underlying disease :
    ${getCheckboxText("underlying_disease") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("underlying_disease_Y").checked ? `( X ) Yes : ${getTextValue("underlyingbox")}` : "(  ) Yes"}
  Current medication :
    ${getCheckboxText("current_medication") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("current_medication_Y").checked ? `( X ) Yes : ${getTextValue("currentbox")}` : "(  ) Yes"}
  Other : ${getTextValue("otherBox5") || ''}
  Allergy :
    ${getCheckboxText("allergy") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("allergy_Y").checked ? `( X ) Yes : ${getTextValue("YA")}` : "(  ) Yes"}
  Previous anesthesia :
    ${getCheckboxText("previous_anesthesia") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("previous_anesthesia_Y").checked ? `( X ) Yes : ${getTextValue("YP")}` : "(  ) Yes"}
  complication :
    ${getCheckboxText("complication") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("complication_Y").checked ? `( X ) Yes : ${getTextValue("YCo")}` : "(  ) Yes"}
  ประวัติเมารถเมาเรือ :
    ${document.getElementById("ประวัติเมารถเมาเรือ").checked ? "( X ) No" : "(  ) No"} ${document.getElementById("motion_sickness_Y").checked ? `( X ) Yes : ${getTextValue("motion_sickness_detail")}` : "(  ) Yes"}
  Smoking :
    ${getCheckboxText("smoking") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("smoking_Y").checked ? `( X ) Yes :     Detail : ${getTextValue("YS")}      Stop : ${getTextValue("YS_stop")}` : "(  ) Yes"}
  Alcohol :
    ${getCheckboxText("alcohol") === "no" ? "( X ) No" : "(  ) No"} ${document.getElementById("alcohol_Y").checked ? `( X ) Yes :     Detail : ${getTextValue("YAl")}      Stop : ${getTextValue("YAl_stop")}` : "(  ) Yes"}
  Functional_class :     
    ${getCheckboxText("functional") === "I" ? "( X )  I" : "(  )  I"}     ${getCheckboxText("functional") === "II" ? "( X )  II" : "(  )  II"}     ${getCheckboxText("functional") === "III" ? "( X )  III" : "(  )  III"}     ${getCheckboxText("functional") === "IV" ? "( X )  IV" : "(  )  IV"}     ${getCheckboxText("functional") === "ประเมินไม่ได้" ? "( X )  ประเมินไม่ได้" : "(  )  ประเมินไม่ได้"}
  METs :                 
    ${getCheckboxText("mets") === "≥4" ? "( X ) ≥4" : "(  ) ≥4"} ${getCheckboxText("mets") === "<4" ? "( X ) <4" : "(  ) <4"}
  --------------------------------------------------------
                   Physical examination
  --------------------------------------------------------
  BW : ${document.getElementById("weightInput").value || ''} kg     Ht : ${document.getElementById("heightInput").value || ''} cm     BMI : ${document.getElementById("bmiOutput").value || ''} kg/m²
  GCS   E : ${document.getElementById("asa_e").value || ''}  V : ${document.getElementById("asa_v").value || ''}  M : ${document.getElementById("asa_m").value || ''} 
  BT : ${document.getElementById("bt").value || ''}     BP : ${document.getElementById("bp").value || ''} mmHg     HR : ${document.getElementById("hr").value || ''} bpm     RR : ${document.getElementById("rr").value || ''} bpm     SpO₂ : ${document.getElementById("spo2").value || ''} %
  On O₂ : 
    ${getCheckboxText("on_o2") === "no" ? "( X ) No" : "(  ) No"}     ${document.getElementById("y_on_o2").checked ? `( X ) Yes : ${getTextValue("on_o2_detail")}` : "(  ) Yes"}
  Cardiovascular Pulse:
    ${getCheckboxText("cardiovascular_pulse") === "regular" ? "( X ) Regular" : "(  ) Regular"}     ${document.getElementById("y_cardiovascular_pulse").checked ? `( X ) Irregular = ${getTextValue("abn_heart")}` : "(  ) Irregular"}
  Respiratory :
    ${getCheckboxText("respiratory") === "wnl" ? "( X ) WNL" : "(  ) WNL"}     ${document.getElementById("abn_respiratory").checked ? `( X ) Abn : ${getTextValue("respiratory_datail")}` : "(  ) Abn"}
  Abdomen :
    ${getCheckboxText("abdomen") === "wnl" ? "( X ) WNL" : "(  ) WNL"}     ${document.getElementById("abn_abdomen").checked ? `( X ) Abn : ${getTextValue("abdomen_detail")}` : "(  ) Abn"}
  Extremities : 
    ${getCheckboxText("extremities") === "wnl" ? "( X ) WNL" : "(  ) WNL"}     ${document.getElementById("abn_extremities").checked ? `( X ) Abn : ${getTextValue("extremities_detail")}` : "(  ) Abn"}
  Other system :
    ${getCheckboxText("other_system") === "wnl" ? "( X ) WNL" : "(  ) WNL"}     ${document.getElementById("abn_other_system").checked ? `( X ) Abn : ${getTextValue("other_system_detail")}` : "(  ) Abn"}
  สภาพจิตใจ วิตกกังวล :
    ${getCheckboxText("สภาพจิตใจ") === "no" ? "( X ) No" : "(  ) No"}     ${getCheckboxText("สภาพจิตใจ") === "yes" ? "( X ) Yes" : "(  ) Yes"}
  -------------------------------------------------------- 
                   Airway evaluation 
  --------------------------------------------------------
  Retained ETT form ward : 
    ${document.getElementById("retainedEttNo").checked? "( X ) No" : "(  ) No"}     ${document.getElementById("retainedEttYes").checked ? `( X ) Yes : ${getTextValue("retained_ett_box")}` : "(  ) Yes"}
  Limitation of Head/Neck : 
    ${getCheckboxText("Limitation_Of_Head/neck") === "no" ? "( X ) No" : "(  ) No"}     ${document.getElementById("y_Limitation_Of_Head/neck").checked ? `( X ) Yes : ${getTextValue("head_neck_box")}` : "(  ) Yes"} 
  Mallampati grade : 
    ${getCheckboxText("mallampati_grade") === "1" ? "( X )   1" : "(  )   1"}     ${getCheckboxText("mallampati_grade") === "2" ? "( X )   2" : "(  )   2"}     ${getCheckboxText("mallampati_grade") === "3" ? "( X )   3" : "(  )  3"}     ${getCheckboxText("mallampati_grade") === "4" ? "( X )   4" : "(  )   4"}     ${getCheckboxText("mallampati_grade") === "ประเมินไม่ได้" ? "( X )   ประเมินไม่ได้" : "(  )   ประเมินไม่ได้"}
  Thyromental distance : 
    ${getCheckboxText("thyromental_distance") === ">6" ? "( X ) >6" : "(  ) >6"} cm     ${getCheckboxText("thyromental_distance") === "<6" ? "( X ) <6" : "(  ) <6"} cm     ${getCheckboxText("thyromental_distance") === "ประเมินไม่ได้" ? "( X ) ประเมินไม่ได้" : "(  ) ประเมินไม่ได้"}
  Mouth opening : 
    ${getCheckboxText("mouth_opening") === ">3" ? "( X ) >3" : "(  ) >3"} cm     ${getCheckboxText("mouth_opening") === "<3" ? "( X ) <3" : "(  ) <3"} cm     ${getCheckboxText("mouth_opening") === "ประเมินไม่ได้" ? "( X ) ประเมินไม่ได้" : "(  ) ประเมินไม่ได้"}
  Teeth : 
    ${document.getElementById("teeth").checked ? "( X ) Norml" : "(  ) Norml"}     ${document.getElementById("abn_teeth").checked ? `( X ) Abn : ${getTextValue("abn_teeth_detail")}` : "(  ) Abn"}
  Expected difficult airway : 
    ${getCheckboxText("Expected_difficult_airway") ==="no" ? "( X ) No" : "(  ) No"}        ${document.getElementById("y_Expected_difficult_airway").checked ? `( X ) Yes : ${getTextValue("expected_airway_detail")}` : "(  ) Yes"}
  if Yes plan : 
    ${document.getElementById("if_yes_plan_S").checked ? "( X ) Special blade" :"(  ) Special blade"}     ${document.getElementById("if_yes_plan_V").checked ? "( X ) VDO laryngoscope" :"(  ) VDO laryngoscope"}     ${document.getElementById("if_yes_plan_F").checked ? "( X ) FOB" : "(  ) FOB"}
    ${document.getElementById("if_yes_other").checked ? `( X ) อื่นๆ = ${getTextValue("if_yes_plan_other")}` : "(  ) อื่นๆ"}
  --------------------------------------------------------
                Investigation & Assessment
  --------------------------------------------------------
  Lab_date : ${getTextValue("lab_date") || ''}
  Hb/Hct : ${getTextValue("hb_hct") || ''}      Plt : ${getTextValue("plt") || ''} x10³       INR :  ${getTextValue("inr")|| ''}
  Na : ${getTextValue("na")|| ''}     Cl : ${getTextValue("cl")|| ''}    K : ${getTextValue("k")|| ''}    HCO₃ : ${getTextValue("hco3")|| ''}    BUN : ${getTextValue("bun")|| ''}    Cr : ${getTextValue("cr")|| ''}
  Other : ${getTextValue("other_invest")||''}   
  CXR :        
    ${getCheckboxText("cxr") === "no" ? "( X ) No" : "(  ) No"}     ${document.getElementById("cxr_Y").checked ? `( X ) Yes` : "(  ) Yes"}     ${document.getElementById("cxr_W").checked ? `( X ) WNL` : "(  ) WNL"}     ${document.getElementById("cxr_A").checked ? `( X ) Abn` : "(  ) Abn"} : ${getTextValue("box_cxr")|| ''}
  EKG : 
    ${getCheckboxText("ekg") === "no" ? "( X ) No" : "(  ) No"}     ${document.getElementById("ekg_Y").checked ? `( X ) Yes` : "(  ) Yes"}     ${document.getElementById("ekg_W").checked ? `( X ) WNL` : "(  ) WNL"}     ${document.getElementById("ekg_A").checked ? `( X ) Abn` : "(  ) Abn"} : ${getTextValue("box_ekg")|| ''}
  Other Investigation : ${getTextValue("other_investigation")||''}   
  ASA Clssification :         
    ${getCheckboxText("asa_classification") === "1" ? "( X ) 1" : "(  ) 1"}   ${getCheckboxText("asa_classification") === "2" ? "( X ) 2" : "(  ) 2"}   ${getCheckboxText("asa_classification") === "3" ? "( X ) 3" : "(  ) 3"}   ${getCheckboxText("asa_classification") === "4" ? "( X ) 4" : "(  ) 4"}   ${getCheckboxText("asa_classification") === "5" ? "( X ) 5" : "(  ) 5"}   ${getCheckboxText("asa_classification") === "6" ? "( X ) 6" : "(  ) 6"}   ${getCheckboxText("asa_classification") === "E" ? "( X ) E" : "(  ) E"}
  Plan : 
    ${getCheckboxText("plan") === "ga" ? "( X ) GA" : "(  ) GA"}   ${getCheckboxText("plan") === "ra" ? "( X ) RA" : "(  ) RA"}   ${getCheckboxText("plan") === "pnb" ? "( X ) PNB" : "(  ) PNB"}   ${getCheckboxText("plan") === "tiva" ? "( X ) TIVA" : "(  ) TIVA"}   ${getCheckboxText("plan") === "mac" ? "( X ) MAC" : "(  ) MAC"}
    ${document.getElementById("other_plan").checked ? `( X ) Other : ${getTextValue("other_plan_box")}` : "(  ) Other"}
  Problem list :  ${getTextValue("problem_list_box") || ''}
  Anesthetic concern: 
    ${getCheckboxText("Anesthetic_concerns") === "Pt_Identification" ? "( X ) Pt Identification": "(  ) Pt Identification"}    ${document.getElementById("Anesthetic_concerns_bleeding").checked ? `( X ) Bleeding ` : "(  ) Bleeding"} 
    ${document.getElementById("anes_con_box").value|| ''}
  --------------------------------------------------------
                   Patient preparation
  --------------------------------------------------------
  NPO time : ${document.getElementById("npo_time").value || ''}   NPO date : ${document.getElementById("npo_date").value|| ''}     Antibiotic : ${document.getElementById("antibiotic").checked? "( X ) No" : "(  ) No"}     ${document.getElementById("y_antibiotic").checked ? `( X ) Yes : ${getTextValue("antibiotic_detail")}` : "(  ) Yes"}
  Blood components : ${document.getElementById("n_blood").checked? "( X ) No" : "(  ) No"}     ${document.getElementById("blood_prc").checked ? `( X ) PRC : ${getTextValue("prc_blood_box")}` : "(  ) PRC"} u    ${document.getElementById("blood_ffp").checked ? `( X ) FFP : ${getTextValue("ffp_blood_box")}` : "(  ) FFP"} u     ${document.getElementById("blood_sdp").checked ? `( X ) SDP : ${getTextValue("sdp_blood_box")}` : "(  ) SDP"} u     ${document.getElementById("blood_cryo").checked ? `( X ) Cryo : ${getTextValue("cryo_blood_box")}` : "(  ) Cryo"} u
  Post op ICU : 
  ${document.getElementById("n_post_op_icu").checked? "( X ) No" : "(  ) No"}     ${document.getElementById("y_post_op_icu").checked ? `( X ) Yes at : ${getTextValue("post_op_box")}` : "(  ) Yes at"}
  ${document.getElementById("advice_step").checked ? "( X ) Advice ขั้นตอนการระงับความรู้สึกและการปฏิบัติตัว" : "( ) Advice ขั้นตอนการระงับความรู้สึกและการปฏิบัติตัว"}
  ${document.getElementById("advice_ภาวะแทรกซ้อน").checked ? "( X ) Advice ภาวะแทรกซ้อน/เหตุการณ์ไม่พึงประสงค์" : "(  ) Advice ภาวะแทรกซ้อน/เหตุการณ์ไม่พึงประสงค์"}
  ${document.getElementById("psycho_support").checked ? "( X ) Psycho support" : "(  ) Psycho support"}
  ให้คำแนะนำอื่นๆ : ${getTextValue("ให้คำแนะนำอื่นๆ")|| ''}
  ${document.getElementById("สามารถบอกแนวทางการดูแลตนเอง/ปฏิบัติได้").checked ? "( X ) สามารถบอกแนวทางการดูแลตนเอง/ปฏิบัติได้" :"(  ) สามารถบอกแนวทางการดูแลตนเอง/ปฏิบัติได้" }
  ผู้บันทึก : ${getTextValue("recorder")|| ''}     วันที่ : ${getTextValue("date_recorder")}     เวลา: ${getTextValue("time_recorder")} น.
  --------------------------------------------------------
                   การประเมินผู้ป่วยก่อนเข้าห้องผ่าตัด
  --------------------------------------------------------
  ${document.getElementById("pt_identification").checked ? "( X ) Pt Identification" : "(  ) Pt Identification"}
  อาการแรกรับ : ${document.getElementById("first_symptom").value}
  IV fluid : ${document.getElementById("n_iv").checked ? "( X ) No" : "(  ) No"}     ${document.getElementById("y_iv").checked ? `( X ) Yes : ${getTextValue("iv_detail")}` : "(  ) Yes"}     Rate : ${document.getElementById("rate").value} ml/hr     เหลือ : ${document.getElementById("เหลือ").value} ml     Site : ${document.getElementById("site").value} 
  V/S     BP : ${document.getElementById("bp_v/s").value} mmHg     HR : ${document.getElementById("hr_v/s").value} bpm     RR : ${document.getElementById("rr_v/s").value} bpm     SpO2 : ${document.getElementById("spo2_v/s").value} %
  ผู้บันทึก : ${document.getElementById("save").value}     วันที่ : ${document.getElementById("date").value}     เวลา : ${document.getElementById("time").value} น.
  --------------------------------------------------------
  `;
  sessionStorage.setItem("pre_text", preTextData);
  window.location.href = "Preview_Pre.php";
  });
  
  
  // Function to navigate back to search.php and clear sessionStorage
  function backToPage(event) {
    console.log("Called backToPage from element:", event.target);
  
    // Corrected path: Go up two levels from src/PRE/ to project root, then into HOME/search.php
    window.location.href = '../../HOME/selectform.php'; // ไปที่ search.php จากโฟลเดอร์ src/PRE/
  }