function backToPage(event) {
  console.log("Called backToPage from element:", event.target);
  window.location.href = '../../HOME/table_PrePT.php';
}

function getIdFromURL() {
  const params = new URLSearchParams(window.location.search);
  return params.get('id');
}

function fillPreForm(data) {
  console.log("🧩 fillPreForm ถูกเรียกด้วย:", data);
  for (const key in data) {
    const value = data[key];
    const elements = document.getElementsByName(key);

    if (!elements || elements.length === 0) {
      console.warn(`⚠ ไม่พบ element ที่มี name = "${key}" (ค่าคือ "${value}")`);
      continue;
    }

    elements.forEach
      ? elements.forEach(el => applyValue(el, value))
      : applyValue(elements[0], value);
  }
}

function applyValue(el, value) {
  const tag = el.tagName.toLowerCase();

  if (el.type === 'checkbox') {
    if (Array.isArray(value)) {
      el.checked = value.includes(el.value);
    } else {
      el.checked = el.value === value;
    }
  } else if (el.type === 'radio') {
    const radios = document.querySelectorAll(`input[name="${el.name}"]`);
    radios.forEach(radio => {
      if (radio.value === value) radio.checked = true;
    });
  } else {
    el.value = value;

    if (tag === 'select') {
      const matchedOption = Array.from(el.options).find(opt => opt.value === value);
      if (!matchedOption && value) {
        const newOption = new Option(value, value, true, true);
        el.add(newOption);
      }
      $(el).trigger("change");
    }
  }

  if (el.dataset.target) {
    const target = document.getElementById(el.dataset.target);
    if (target) {
      target.style.display = el.checked ? 'block' : 'none';
    }
  }
} 

// ✅ กรองเฉพาะ key ที่ตรงกับ name ในฟอร์มเท่านั้น
function sanitizeFormData(data) {
  const formFields = Array.from(document.querySelectorAll('[name]')).map(el => el.name);
  const sanitized = {};

  for (const key in data) {
    if (formFields.includes(key)) {
      sanitized[key] = data[key];
    }
  }

  return sanitized;
}

let wardLoaded = false;
let formLoaded = false;
let formData = null;

function tryFillWhenReady() {
  if (wardLoaded && formLoaded && formData) {
    fillPreForm(formData);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const apiURL = window.CONFIG.API_URL_LOCATION;

  fetch(apiURL)
    .then(response => response.json())
    .then(data => {
      const dropdown = document.getElementById("wardDropdown");
      const locations = data.localtion || [];

      locations.forEach(loc => {
        const option = document.createElement("option");
        option.value = loc.detailtext;
        option.textContent = loc.detailtext;
        dropdown.appendChild(option); 
      });

      $('.select2').select2({
        placeholder: "-- เลือกหรือค้นหา WARD --",
        allowClear: true,
        width: 'resolve'
      });

      wardLoaded = true;
      tryFillWhenReady();
    })
    .catch(err => {
      console.error("โหลดข้อมูล WARD ไม่สำเร็จ:", err);
    });

  const id = getIdFromURL();
  if (!id) return;

  fetch(`../../HOME/get_pre_data.php?id=${id}`)
    .then(res => res.json())
    .then(result => {
      if (result.status === "success" && result.data) {
        const raw = result.data;

        // ✅ รวม json_data_PRE + ชั้นนอก (เช่น id, ward)
        const merged = {
          ...(raw.json_data_PRE || {}),
          ...raw
        };

        const sanitized = sanitizeFormData(merged);

        console.log("🎯 ข้อมูลหลัง merge + sanitize:", sanitized);
        sessionStorage.setItem("record_id", raw.id);

        formData = sanitized;
        formLoaded = true;
        tryFillWhenReady();
      } else {
        alert(result.message || "ไม่พบข้อมูลสำหรับ ID นี้");
      }
    })
    .catch(err => {
      console.error("โหลดข้อมูลจากฐานไม่สำเร็จ:", err);
    });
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

  sessionStorage.setItem("hn", data.hn || '');
  sessionStorage.setItem("an", data.an || '');
  sessionStorage.setItem("first_name", data.name || '');
  sessionStorage.setItem("last_name", data.lastname || '');
  sessionStorage.setItem("age", data.age || '');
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
  let preTextData =`
--------------------------------------------------------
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
BW : ${document.getElementById("weightInput").value || ''} kg     Ht : ${document.getElementById("heightInput").value || ''} cm     BMI : ${document.getElementById("BMI").value || ''} kg/m²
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
window.location.href = "Preview_edit_pt.php";
});


 

// scroll ไปที่ id="target" เมื่อโหลดเสร็จ
function checkScrollTarget() {
  const el = document.getElementById("target");
  if (el) {
    el.scrollIntoView({ behavior: "smooth" });
  }
}

window.addEventListener("load", checkScrollTarget);





// ฟังก์ชันสำหรับ checkbox

//FUNCTION CHECKBOX 
function calculateBMI() {
  const weightElement = document.getElementById('Weight');
  const heightElement = document.getElementById('Height');
  const bmiInput = document.getElementById('BMI');
  const bmiResultText = document.getElementById('bmiResultText');

  if (!weightElement || !heightElement || !bmiInput) {
      console.warn('BMI calculation failed: Missing input elements.');
      return;
  }

  const weight = parseFloat(weightElement.value);
  const height = parseFloat(heightElement.value);

  if (isNaN(weight) || isNaN(height) || weight <= 0 || height <= 0 || height > 300) {
      bmiInput.value = 'ข้อมูลไม่ครบ';
      if (bmiResultText) bmiResultText.textContent = '';
      return;
  }

  const bmi = weight / Math.pow(height / 100, 2);
  bmiInput.value = bmi.toFixed(2);

  if (bmiResultText) {
      let status = '';
      if (bmi < 18.5) status = 'น้ำหนักน้อย';
      else if (bmi < 23) status = 'น้ำหนักปกติ';
      else if (bmi < 25) status = 'น้ำหนักเกิน';
      else if (bmi < 30) status = 'โรคอ้วนระดับ 1';
      else status = 'โรคอ้วนระดับ 2';

      bmiResultText.textContent = `(${status})`;
  }
}

// Main logic to run when the DOM is fully loaded
document.addEventListener('DOMContentLoaded', async () => {
  // Attach event listeners for Weight and Height inputs to recalc BMI automatically
  const weightInput = document.getElementById('Weight');
  const heightInput = document.getElementById('Height');

  if (weightInput) {
      weightInput.addEventListener('input', calculateBMI);
  }
  if (heightInput) {
      heightInput.addEventListener('input', calculateBMI);
  }
});

// Function to toggle the display of an input element (เลือกใช้ตัวนี้)
function toggleInput(targets, show) {
if (!targets) return;
const targetIds = targets.split(',');

targetIds.forEach(id => {
  const el = document.getElementById(id.trim());
  if (el) {
    el.style.display = show ? 'block' : 'none'; // ใช้ 'block' หรือ 'flex' ตาม CSS ของคุณ
    if (!show) {
      const inputs = el.querySelectorAll('input, textarea');
      inputs.forEach(input => {
        if (input.type === 'checkbox' || input.type === 'radio') {
          input.checked = false;
        } else {
          input.value = '';
        }
      });
    }
  }
});
}

// References to all relevant checkboxes
const possibleNerveInjuryCheckbox = document.getElementById('possible_nerve_injury');
const yesPossibleNerveInjuryCheckbox = document.getElementById('y_possible_nerve_injury');
const noPossibleNerveInjuryCheckbox = document.getElementById('n_possible_nerve_injury');
const otherConbox = document.getElementById('other_conbox'); // Text box for additional details

// Event Listener for the main checkbox: "Possible nerve injury"
if (possibleNerveInjuryCheckbox) {
  possibleNerveInjuryCheckbox.addEventListener('change', function() {
      if (this.checked) {
          toggleInput('possiblebox', true);  // Show "Yes" box
          toggleInput('n_possiblebox', false); // Hide "No" box (and clear its content)
      } else {
          toggleInput('possiblebox', false); // Hide "Yes" box (and clear its content)
          toggleInput('n_possiblebox', true);  // Show "No" box
          toggleInput('other_conbox', false); // Hide additional text box (and clear its content)
      }
  });
}

// Event Listener for "Yes" checkbox (y_possible_nerve_injury)
if (yesPossibleNerveInjuryCheckbox) {
  yesPossibleNerveInjuryCheckbox.addEventListener('change', function() {
      const shouldShowOtherConbox = this.checked && possibleNerveInjuryCheckbox.checked;
      toggleInput('other_conbox', shouldShowOtherConbox);
  });
}

// Event Listener for "No" checkbox (n_possible_nerve_injury)
if (noPossibleNerveInjuryCheckbox) {
  noPossibleNerveInjuryCheckbox.addEventListener('change', function() {
      if (this.checked) {
          toggleInput('possiblebox', false);
          toggleInput('other_conbox', false);
      }
  });
}

// Helper function to set up event listeners for pairs of normal/abnormal checkboxes and their associated input fields
function setupCheckboxToggle(normalCheckboxId, abnormalCheckboxId, abnormalInputId) {
  const normalCb = document.getElementById(normalCheckboxId);
  const abnormalCb = document.getElementById(abnormalCheckboxId);
  const abnormalInput = document.getElementById(abnormalInputId);

  if (normalCb && abnormalCb && abnormalInput) {
      normalCb.addEventListener('change', function() {
          if (this.checked) {
              abnormalCb.checked = false;
              abnormalInput.style.display = 'none';
              abnormalInput.value = '';
          }
      });

      abnormalCb.addEventListener('change', function() {
          if (this.checked) {
              normalCb.checked = false;
              abnormalInput.style.display = 'flex';
          } else {
              abnormalInput.style.display = 'none';
              abnormalInput.value = '';
          }
      });
  }
}

// Apply setupCheckboxToggle to each relevant section
setupCheckboxToggle('abdomenNormalCheckbox', 'abdomenAbnormalCheckbox', 'abdomenAbnormalInput');
setupCheckboxToggle('extremitiesNormalCheckbox', 'extremitiesAbnormalCheckbox', 'extremitiesAbnormalInput');
setupCheckboxToggle('otherNormalCheckbox', 'otherAbnormalCheckbox', 'otherAbnormalInput');
setupCheckboxToggle('teethNormalCheckbox', 'teethAbnormalCheckbox', 'teethAbnormalInput');

// Specific setup for Expected Airway Difficulty (using radio buttons)
const expectedAirwayNo = document.getElementById('expectedAirwayNo');
const expectedAirwayYes = document.getElementById('expectedAirwayYes');
const expectedAirwayDetails = document.getElementById('expectedAirwayDetails');

if (expectedAirwayNo && expectedAirwayYes && expectedAirwayDetails) {
  expectedAirwayNo.addEventListener('change', function() {
      if (this.checked) {
          expectedAirwayDetails.style.display = 'none';
          expectedAirwayDetails.value = '';
      }
  });
  expectedAirwayYes.addEventListener('change', function() {
      if (this.checked) {
          expectedAirwayDetails.style.display = 'flex';
      } else {
          expectedAirwayDetails.style.display = 'none';
          expectedAirwayDetails.value = '';
      }
  });
}

// onclick script for button (เลือกใช้เวอร์ชันล่าสุดและแก้ไขแล้ว)
// onlyOne
function onlyOne(clicked) {
  const group = clicked.getAttribute('data-group');
  const checkboxes = document.querySelectorAll(`input[data-group="${group}"]`);

  checkboxes.forEach(cb => {
    if (cb !== clicked) cb.checked = false;

    // ซ่อน input อื่นๆ และล้างค่า
    const target = cb.getAttribute('data-target');
    if (target) {
      const el = document.getElementById(target);
      if (el) {
        el.style.display = 'none';
        el.querySelectorAll('input, textarea').forEach(input => {
          if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
          else input.value = '';
        });
      }
    }

    // เปลี่ยนข้อความ label เป็น (  ) สำหรับทุก checkbox
    const label = document.querySelector(`label[for="${cb.id}"]`);
    if (label) {
      label.innerHTML = label.innerHTML.replace('( X )', '(  )').replace('(  )', '(  )'); // คืนค่าเป็น (  )
    }
  });

  // แสดง input ที่ถูกเลือก
  const target = clicked.getAttribute('data-target');
  if (clicked.checked && target) {
    const el = document.getElementById(target);
    if (el) el.style.display = 'block';
  }

  // ✅ เปลี่ยน label ของ checkbox ที่ถูกคลิกให้เป็น ( X )
  const label = document.querySelector(`label[for="${clicked.id}"]`);
  if (label) {
    label.innerHTML = label.innerHTML.replace('(  )', '( X )').replace('( X )', '( X )');
  }

  // ✅ แสดงผลใน console
  console.log("คุณเลือก:", clicked.value || label.textContent.trim());
}




// multicheck
function multicheck(checkbox) {
  const group = checkbox.dataset.group;
  const target = checkbox.dataset.target;
  const noCheckbox = document.querySelector(`input[data-group="${group}"][value="no"]`);

  if (noCheckbox && noCheckbox.checked) noCheckbox.checked = false;

  if (target) {
    target.split(',').forEach(id => {
      const el = document.getElementById(id.trim());
      if (el) {
        el.style.display = checkbox.checked ? 'block' : 'none';
        if (!checkbox.checked) {
          el.querySelectorAll('input, textarea').forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
            else input.value = '';
          });
        }
      }
    });
  }
}

function multicheck(checkbox) {
  // ดึงค่า target จาก data-target attribute
  const targetId = checkbox.getAttribute("data-target");
  const targetElement = document.getElementById(targetId);

  if (checkbox.checked) {
    targetElement.style.display = "inline-block";
  } else {
    targetElement.style.display = "none";
    // เคลียร์ค่าข้อมูลในช่อง input ถ้าต้องการ
    const input = targetElement.querySelector("input");
    if (input) input.value = "";
  }
}
function multicheck(checkbox) {
  const group = checkbox.dataset.group;

  // ถ้าเลือก Yes/WNL/Abn → ต้องยกเลิก No
  const noCheckbox = document.querySelector(`input[data-group="${group}"][value="no"]`);
  if (noCheckbox && noCheckbox.checked) {
    noCheckbox.checked = false;
  }

  const targets = checkbox.dataset.target;
  if (targets) {
    targets.split(',').forEach(id => {
      const el = document.getElementById(id.trim());
      if (el) {
        // ถ้าติ๊ก -> แสดง, ถ้าเอาออก -> ซ่อนและล้างค่า
        if (checkbox.checked) {
          el.style.display = 'block';
        } else {
          el.style.display = 'none';
          el.querySelectorAll('input, textarea').forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
            else input.value = '';
          });
        }
      }
    });
  }
}

//clearGroup
function clearGroup(checkbox) {
  if (checkbox.checked) {
    const group = checkbox.dataset.group;
    const checkboxes = document.querySelectorAll(`input[data-group="${group}"]`);

    checkboxes.forEach(cb => {
      if (cb !== checkbox) {
        cb.checked = false;
        const targets = cb.dataset.target;
        if (targets) {
          targets.split(',').forEach(id => {
            const el = document.getElementById(id.trim());
            if (el) {
              el.style.display = 'none';
              el.querySelectorAll('input, textarea').forEach(input => {
                if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
                else input.value = '';
              });
            }
          });
        }
      }
    });
  }
}
function clearGroup(checkbox) {
  if (checkbox.checked) {
    const group = checkbox.dataset.group;
    const checkboxes = document.querySelectorAll(`input[data-group="${group}"]`);

    checkboxes.forEach(cb => {
      if (cb !== checkbox) {
        cb.checked = false;

        const targets = cb.dataset.target;
        if (targets) {
          targets.split(',').forEach(id => {
            const el = document.getElementById(id.trim());
            if (el) {
              el.style.display = 'none';
              el.querySelectorAll('input, textarea').forEach(input => {
                if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
                else input.value = '';
              });
            }
          });
        }
      }
    });
  // ซ่อน target ของ checkbox นี้ (ถ้ามี)
    const targets = checkbox.dataset.target;
    if (targets) {
      targets.split(',').forEach(id => {
        const el = document.getElementById(id.trim());
        if (el) {
          el.style.display = 'none';
          el.querySelectorAll('input, textarea').forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
            else input.value = '';
          });
        }
      });
    }
  }
}
//toggleInput
function toggleInput(targets, show) {
  targets.split(',').forEach(id => {
    const el = document.getElementById(id.trim());
    if (el) {
      el.style.display = show ? 'block' : 'none';
      if (!show) {
        el.querySelectorAll('input, textarea').forEach(input => {
          if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
          else input.value = '';
        });
      }
    }
  });
}
function toggleInput(targetId, show) {
  const el = document.getElementById(targetId);
  if (el) el.style.display = show ? 'block' : 'none';
}
  document.addEventListener('DOMContentLoaded', () => {
    // ... โค้ดสำหรับดึงข้อมูลจาก sessionStorage มากรอกในฟอร์ม Pre (ที่มีอยู่แล้ว) ...

    // เพิ่ม Event Listener เพื่อบันทึกข้อมูลลง sessionStorage เมื่อมีการเปลี่ยนแปลง
    const formInputs = document.querySelectorAll('.patient-record-section input, .patient-record-section textarea'); // เลือกทั้ง input และ textarea
    formInputs.forEach(input => {
      input.addEventListener('change', () => {
        sessionStorage.setItem(input.id, input.value);
      });
    });
  });

// เพิ่มฟังก์ชันนี้เพื่อบันทึกข้อมูลทั้งหมดลง sessionStorage
function savePreDataToSessionStorage() {
  const preForm = document.getElementById('preAnesForm');
  if (!preForm) return;

  // เลือกทุก input, textarea, select ภายในฟอร์ม Pre
  const formElements = preForm.querySelectorAll('input, textarea, select');

  formElements.forEach(element => {
      if (element.id) { // ตรวจสอบว่ามี ID เพื่อใช้เป็น key
          if (element.type === 'checkbox' || element.type === 'radio') {
              sessionStorage.setItem(element.id, element.checked);
          } else {
              sessionStorage.setItem(element.id, element.value);
          }
      }
  });
  console.log("Pre-Anes data saved to sessionStorage.");
}


    

// ดึง ward json
document.addEventListener("DOMContentLoaded", () => {
  const apiURL = window.CONFIG.API_URL;
  // 🔒 ล็อค input นอก #target
  const editableSection = document.getElementById('target');
  const allInputs = document.querySelectorAll('input, textarea, select');

  allInputs.forEach(input => {
    if (!editableSection.contains(input)) {
      input.disabled = true;
      input.classList.add('locked-field');
    }
  });
 // ✅ ใช้ค่าจาก config ที่ฝังมาจาก .env

  fetch(apiURL)
    .then(response => response.json())
    .then(data => {
      const dropdown = document.getElementById("wardDropdown");
      const locations = data.localtion || [];

      locations.forEach(loc => {
        const option = document.createElement("option");
        option.value = loc.detailtext;
        option.textContent = loc.detailtext;
        dropdown.appendChild(option);
      });

      $('.select2').select2({
        placeholder: "-- เลือกหรือค้นหา WARD --",
        allowClear: true,
        width: 'resolve'
      });
    })
    .catch(err => {
      console.error("โหลดข้อมูลจาก API ไม่สำเร็จ:", err);
    });
});

    

document.addEventListener('DOMContentLoaded', () => {
  const allInputs = document.querySelectorAll('input, textarea, select');
  
  allInputs.forEach(input => {
    const key = input.name || input.id;
    if (!key) return;

    // ดึงค่าจาก sessionStorage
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
});

//LAB
function extractHbHctFromCBC(cbcData) {
  if (!cbcData || !Array.isArray(cbcData)) return [];

  const hbData = cbcData.filter(item =>
    item.subitemid === 33510108 ||
    item.subitemid === '33510108' ||
    (item.unitresult && item.unitresult.includes('g/dL'))
  );

  const hctData = cbcData.filter(item =>
    item.subitemid === 33510109 ||
    item.subitemid === '33510109' ||
    (item.unitresult && item.unitresult === '%' && parseFloat(item.valuecode) > 20)
  );

  const combinedData = [];
  hbData.forEach(hbItem => {
    const matchingHct = hctData.find(hctItem =>
      hctItem.resultdatetime === hbItem.resultdatetime &&
      hctItem.lab_no === hbItem.lab_no
    );

    if (matchingHct) {
      combinedData.push({
        ...hbItem,
        combinedValue: `${hbItem.valuecode}/${matchingHct.valuecode}%`,
        hbValue: hbItem.valuecode,
        hctValue: `${matchingHct.valuecode}%`,
        displayText: `Hb ${hbItem.valuecode} g/dL, Hct ${matchingHct.valuecode}%`
      });
    }
  });

  return combinedData;
}

// === Utility: แยก PLT จาก CBC ===
function extractPltFromCBC(cbcData) {
  if (!cbcData || !Array.isArray(cbcData)) return [];
  return cbcData.filter(item =>
    item.subitemid === 33510114 ||
    item.subitemid === '33510114' ||
    (item.unitresult && item.unitresult.includes('10^3/uL'))
  );
}

// === Utility: แยก Cr เฉพาะ mg/dL ===
function extractCrData(crData) {
  if (!crData || !Array.isArray(crData)) return [];
  return crData.filter(item =>
    item.unitresult === 'mg/dL' ||
    item.unitresult === 'mg/dl' ||
    (item.unitresult && item.unitresult.toLowerCase().includes('mg/dl'))
  );
}

// === ฟังก์ชันหลัก ===
async function loadDropdownOnly(hn) {
  const apiUrlLab = window.CONFIG.API_URL_LAB;
  const payload = { data: { hn: hn } };

  try {
    const labRes = await fetch(apiUrlLab, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const labJson = await labRes.json();
    const labData = labJson.data;
    if (!labData) return;

    const hbHctData = extractHbHctFromCBC(labData.CBC);
    const pltData = extractPltFromCBC(labData.CBC);
    const crData = extractCrData(labData.Cr);

    const labMapping = {
      CBC: 'hb_hct',
      PLT: 'plt',
      INR: 'inr',
      Na: 'na',
      K: 'k',
      Cl: 'cl',
      HCO3: 'hco3',
      BUN: 'bun',
      Cr: 'cr'
    };

    Object.keys(labMapping).forEach(labKey => {
      let entries;
      if (labKey === 'CBC') entries = hbHctData;
      else if (labKey === 'PLT') entries = pltData;
      else if (labKey === 'Cr') entries = crData;
      else entries = labData[labKey];

      const selectId = labKey + '_date';
      const inputId = labMapping[labKey];
      const selectEl = document.getElementById(selectId);
      const inputEl = document.getElementById(inputId);
      if (!selectEl || !inputEl) return;

      selectEl.innerHTML = '';

      if (!entries || entries.length === 0) {
        const noOpt = document.createElement('option');
        noOpt.text = 'ไม่มีข้อมูล';
        noOpt.disabled = true;
        noOpt.selected = true;
        selectEl.appendChild(noOpt);
        return;
      }

      // เรียงข้อมูลใหม่ → เก่า
      entries.sort((a, b) => new Date(b.resultdatetime) - new Date(a.resultdatetime));

      entries.forEach(item => {
        const date = item.resultdatetime.split('T')[0];
        const time = item.resultdatetime.split('T')[1].split('.')[0];
        const opt = document.createElement('option');
        opt.value = item.resultdatetime + '|' + (item.lab_no || '');
        if (labKey === 'CBC') {
          opt.text = `${date} ${time} (${item.displayText})`;
        } else {
          opt.text = `${date} ${time} (${item.valuecode}${item.unitresult ? ' ' + item.unitresult : ''})`;
        }
        selectEl.appendChild(opt);
      });

      // ✅ หากมีค่าใน input อยู่แล้ว ให้ select dropdown ให้ตรง
      if (inputEl.value) {
        const targetValue = inputEl.value.trim();
        const matchedOption = Array.from(selectEl.options).find(opt => {
          if (labKey === 'CBC') {
            const matchText = opt.text.match(/\(Hb (.*?) g\/dL, Hct (.*?)%\)/);
            if (matchText) {
              const composed = `${matchText[1]}/${matchText[2]}%`;
              return composed === targetValue;
            }
            return false;
          } else {
            return opt.text.includes(targetValue);
          }
        });
        if (matchedOption) {
          selectEl.value = matchedOption.value;
        }
      }

      // ⛔ ยังไม่กรอก input ทันที รอให้ user กดเลือก dropdown
      selectEl.addEventListener('change', async e => {
        const selected = e.target.value.split('|');
        const selectedDatetime = selected[0];
        const selectedLabNo = selected[1] || null;

        try {
          const labRes = await fetch(apiUrlLab, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
          });

          const labJson = await labRes.json();
          const labData = labJson.data;

          let entries;
          if (labKey === 'CBC') {
            const cbc = extractHbHctFromCBC(labData.CBC);
            entries = cbc.filter(item =>
              item.resultdatetime === selectedDatetime && item.lab_no === selectedLabNo
            );
            if (entries[0]) inputEl.value = entries[0].combinedValue;
          } else {
            if (labKey === 'PLT') entries = extractPltFromCBC(labData.CBC);
            else if (labKey === 'Cr') entries = extractCrData(labData.Cr);
            else entries = labData[labKey];
            const match = entries.find(item => item.resultdatetime === selectedDatetime);
            if (match) inputEl.value = match.valuecode;
          }
        } catch (err) {
          console.error('❌ Failed to reload lab on selection:', err);
        }
      });
    });

  } catch (err) {
    console.error('❌ Failed to load dropdown from API:', err);
  }
}

// === เรียกฟังก์ชันเมื่อโหลดหน้าเสร็จ ===
document.addEventListener('DOMContentLoaded', () => {
  const hn = sessionStorage.getItem('hn') || '4808622';
  loadDropdownOnly(hn);
});

