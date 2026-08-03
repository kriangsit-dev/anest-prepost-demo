async function loadConfigIfNeeded(timeoutMs = 6000) {
  if (window.CONFIG) return window.CONFIG;

  const candidates = [
    '/config.js.php',
    '/src/PRE/config.js.php',
    './config.js.php',
  ];

  let lastErr = null; 
  for (const path of candidates) {
    try {
      const s = document.createElement('script');
      s.src = path + '?v=' + Date.now();
      const loaded = new Promise((resolve, reject) => {
        s.onload = () => resolve(window.CONFIG || null);
        s.onerror = () => reject(new Error('Failed to load ' + path));
      });
      document.head.appendChild(s);
      const cfg = await Promise.race([loaded, new Promise((_, rej) => setTimeout(() => rej(new Error('CONFIG load timeout: ' + path)), timeoutMs))]);
      if (cfg) return cfg;
    } catch (e) {
      lastErr = e;
    }
  }
  throw lastErr || new Error('CONFIG not found');
}

// ===== Utils: NBSP / "\uXXXX" sanitizer =====
function deSlashU(input) {
  const NBSP = String.fromCharCode(160);
  return String(input ?? '')
    // \u00A0 patterns with any number of backslashes (\\u00A0, \\\\u00A0, …) -> NBSP
    .replace(/\\+u00a0/gi, NBSP)
    // HTML entity -> NBSP
    .replace(/&nbsp;/gi, NBSP)
    // normalize any lingering NBSP escape into real NBSP
    .replace(/\u00a0/gi, NBSP);
}

// ===== 1) TOKEN UTILS =====
function getCookie(name) {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  if (parts.length === 2) return parts.pop().split(';').shift();
  return null;
}

function deleteToken() {
  document.cookie = 'token=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
}

function checkToken() {
  const token = getCookie('token');
  if (!token) {
    console.log("No Token found");
    return;
  }
  try {
    const decoded = jwt_decode(token);
    const currentTime = Math.floor(Date.now() / 1000);
    if (decoded.exp < currentTime) {
      deleteToken();
      window.location.href = '../../LOGIN/login.php';
    }
  } catch (error) {
    console.error("Error decoding Token:", error);
    deleteToken();
  }
}

// ===== Standard fetch helper (adds headers) =====
async function postJSON(url, payload) {
  const token = getCookie('token') || '';
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
    },
    credentials: 'same-origin',
    body: JSON.stringify(payload || {}),
  });
  return res;
}

// ===== 2) BMI CALCULATOR =====
function calculateBMI() {
  const weightElement = document.getElementById('weightInput');
  const heightElement = document.getElementById('heightInput');
  const bmiInput = document.getElementById('bmiOutput');

  console.log('[BMI Debug] weight:', weightElement, 'height:', heightElement, 'bmi:', bmiInput);

  if (!weightElement || !heightElement || !bmiInput) {
    console.warn('BMI calculation failed: Missing input elements.');
    return;
  }

  const weight = parseFloat(weightElement.value);
  const height = parseFloat(heightElement.value);

  if (!isNaN(weight) && !isNaN(height) && weight > 0 && height > 0) {
    const heightInMeters = height / 100;
    const bmi = weight / (heightInMeters * heightInMeters);
    bmiInput.value = bmi.toFixed(2);
    sessionStorage.setItem('bmi', bmi.toFixed(2));
  } else {
    bmiInput.value = '';
    sessionStorage.removeItem('bmi');
  }
}

// ===== 3) WHEN DOM READY (restore states) =====
document.addEventListener('DOMContentLoaded', function () {
  // 3.1 restore generic inputs
  const allInputs = document.querySelectorAll('input,textarea,select');
  allInputs.forEach(input => {
    const key = input.name || input.id;
    if (!key) return;
    const storedValue = sessionStorage.getItem(key);
    if (storedValue !== null) {
      if (input.type === 'checkbox') {
        try {
          const values = JSON.parse(storedValue || '[]');
          input.checked = values.includes(input.value);
        } catch(_) {}
      } else if (input.type === 'radio') {
        input.checked = storedValue === input.value;
      } else {
        input.value = storedValue;
      }
    }
  });

  // 3.2 restore patient info
  if(document.getElementById('first_name')) document.getElementById('first_name').value = sessionStorage.getItem("first_name") || '';
  if(document.getElementById('last_name'))  document.getElementById('last_name').value  = sessionStorage.getItem("last_name") || '';
  if(document.getElementById('age'))        document.getElementById('age').value        = sessionStorage.getItem("age") || '';
  if(document.getElementById('hn'))         document.getElementById('hn').value         = sessionStorage.getItem("hn") || '';
  if(document.getElementById('an'))         document.getElementById('an').value         = sessionStorage.getItem("an") || '';

  // 3.3 restore BMI
  const bmi = sessionStorage.getItem("bmi");
  const bmiInput = document.getElementById("bmiOutput");
  if (bmi && bmiInput) {
    bmiInput.value = bmi;
  }

  // 3.4 bind BMI
  const wEl = document.getElementById("weightInput");
  const hEl = document.getElementById("heightInput");
  if (wEl) wEl.addEventListener('input', calculateBMI);
  if (hEl) hEl.addEventListener('input', calculateBMI);

  // 3.5 initial BMI compute
  calculateBMI();
});

// ===== 4) NEXT BUTTON =====
document.getElementById('nextButton')?.addEventListener('click', function () {
  const data = {};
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

  // Save ward selection (using display text before date)
  try {
    const wardLocationId = String(document.getElementById('wardDropdown')?.value || '').trim();
    const selectedOption = document.querySelector('#wardDropdown option:checked');
    const wardTextShown  = selectedOption ? selectedOption.text : '';
    // remove trailing date (DD/MM/YYYY HH:mm) if present
    const m = wardTextShown.match(/(.*?)(?:\s+)?(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})?$/);
    const pureWardName = (m ? m[1] : wardTextShown).trim();

    const locMeta = (window.__WARD_LOC_META || []);
    const selectedMeta = locMeta.find(m => String(m.locationid) === wardLocationId) || {};

    sessionStorage.setItem('ward', pureWardName);
    if (wardLocationId) sessionStorage.setItem('locationid', wardLocationId);
    if (selectedMeta) {
      if (selectedMeta.pat_type   != null) sessionStorage.setItem('pat_type', String(selectedMeta.pat_type));
      if (selectedMeta.patvisit_id!= null) sessionStorage.setItem('patvisit_id', String(selectedMeta.patvisit_id));
      if (selectedMeta.patregid   != null) sessionStorage.setItem('patregid', String(selectedMeta.patregid));
      if (selectedMeta.visitdatetime != null) sessionStorage.setItem('visitdatetime', String(selectedMeta.visitdatetime));
      if (selectedMeta.startdatetime != null && !selectedMeta.visitdatetime)
        sessionStorage.setItem('visitdatetime', String(selectedMeta.startdatetime));
    }
  } catch (e) {
    console.warn('Save ward meta failed:', e);
  }

  sessionStorage.setItem("json_data_PRE", JSON.stringify(data));

  // Build preTextData (unchanged)
  const getCheckboxText = (name) => {
    const checked = document.querySelector(`input[name="${name}[]"]:checked`);
    return checked ? checked.value : "";
  };
  const getTextValue = (id) => {
    const el = document.getElementById(id);
    return el ? el.value : "";
  };

  let preTextData = `
NAME: ${document.getElementById("first_name").value || ''} ${document.getElementById("last_name").value || ''}  AGE: ${document.getElementById("age").value || ''}  HN: ${document.getElementById("hn").value || ''}  AN: ${document.getElementById("an").value || ''}   
WARD: ${sessionStorage.getItem('ward') || document.getElementById("wardDropdown").value || ''}
สถานที่ประเมิน: ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "pac" ? "[X]PAC" : "[ ]PAC"} ${getTextValue("pac_date_box") || ''} ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "or" ? "[X]OR" : "[ ]OR"} ${getCheckboxText("สถานที่ประเมินผู้ป่วย") === "ward" ? "[X]WARD" : "[ ]WARD"} ${document.getElementById("otherCheckboxLocation").checked ? `[X]Other:${getTextValue("otherBox") || ''}` : "[ ]Other"}
ประเภทคนไข้: ${getCheckboxText("ประเภทคนไข้") === "elective" ? "[X]Elective" : "[ ]Elective"} ${getCheckboxText("ประเภทคนไข้") === "emergency" ? "[X]Emergency" : "[ ]Emergency"} ${getCheckboxText("ประเภทคนไข้") === "ods" ? "[X]ODS" : "[ ]ODS"} ${getCheckboxText("ประเภทคนไข้") === "smc" ? "[X]SMC" : "[ ]SMC"} ${getCheckboxText("ประเภทคนไข้") === "mis" ? "[X]MIS" : "[ ]MIS"} ${document.getElementById("otherCheckboxService").checked ? `[X]Other:${getTextValue("other_ประเภทคนไข้") || ''}` : "[ ]Other"}
Service: ${getCheckboxText("service") === "surgery" ? "[X]Surgery" : "[ ]Surgery"} ${getCheckboxText("service") === "orthopedic" ? "[X]Orthopedic" : "[ ]Orthopedic"} ${getCheckboxText("service") === "ob-gyn" ? "[X]OB-GYN" : "[ ]OB-GYN"} ${getCheckboxText("service") === "eent" ? "[X]EENT" : "[ ]EENT"} ${getCheckboxText("service") === "urosx" ? "[X]UroSx" : "[ ]UroSx"} ${getCheckboxText("service") === "plasticsx" ? "[X]PlasticSx" : "[ ]PlasticSx"} 
${getCheckboxText("service") === "pedsx" ? "[X]PedSx" : "[ ]PedSx"} ${getCheckboxText("service") === "neurosx" ? "[X]NeuroSx" : "[ ]NeuroSx"} ${getCheckboxText("service") === "cvt" ? "[X]CVT" : "[ ]CVT"} ${getCheckboxText("service") === "outside" ? "[X]Outside" : "[ ]Outside"} ${document.getElementById("otherCheckBox2").checked ? `[X]Other:${getTextValue("other_service") || ''}` : "[ ]Other"}
Diagnosis: ${getTextValue("diagnosis") || ''} แพทย์เจ้าของคนไข้: ${getTextValue("แพทย์เจ้าของคนไข้") || ''} 
Operation: ${getTextValue("operation") || ''} Date: ${getTextValue("surgery_date") || ''}
                       PATIENT HISTORY
Underlying disease: ${getCheckboxText("underlying_disease") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("underlying_disease_Y").checked ? `[X]Yes:${getTextValue("underlyingbox") || ''}` : "[ ]Yes"}  
Current medication: ${getCheckboxText("current_medication") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("current_medication_Y").checked ? `[X]Yes:${getTextValue("currentbox") || ''}` : "[ ]Yes"} 
Other: ${getTextValue("otherBox5") || ''}
Allergy: ${getCheckboxText("allergy") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("allergy_Y").checked ? `[X]Yes:${getTextValue("YA") || ''}` : "[ ]Yes"} 
Previous anesthesia: ${getCheckboxText("previous_anesthesia") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("previous_anesthesia_Y").checked ? `[X]Yes:${getTextValue("YP") || ''}` : "[ ]Yes"} 
Complication: ${getCheckboxText("complication") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("complication_Y").checked ? `[X]Yes:${getTextValue("YCo") || ''}` : "[ ]Yes"}
ประวัติเมารถเมาเรือ: ${document.getElementById("ประวัติเมารถเมาเรือ").checked ? "[X]No" : "[ ]No"} ${document.getElementById("motion_sickness_Y").checked ? `[X]Yes:${getTextValue("motion_sickness_detail") || ''}` : "[ ]Yes"}   
Smoking: ${getCheckboxText("smoking") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("smoking_Y").checked ? `[X]Yes:${getTextValue("YS") || ''} Stop:${getTextValue("YS_stop") || ''}` : "[ ]Yes"}   
Alcohol: ${getCheckboxText("alcohol") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("alcohol_Y").checked ? `[X]Yes:${getTextValue("YAl") || ''} Stop:${getTextValue("YAl_stop") || ''}` : "[ ]Yes"}
Functional class: ${getCheckboxText("functional") === "I" ? "[X]I" : "[ ]I"} ${getCheckboxText("functional") === "II" ? "[X]II" : "[ ]II"} ${getCheckboxText("functional") === "III" ? "[X]III" : "[ ]III"} ${getCheckboxText("functional") === "IV" ? "[X]IV" : "[ ]IV"} ${getCheckboxText("functional") === "ประเมินไม่ได้" ? "[X]ประเมินไม่ได้" : "[ ]ประเมินไม่ได้"}   METs: ${getCheckboxText("mets") === "≥4" ? "[X]≥4" : "[ ]≥4"} ${getCheckboxText("mets") === "<4" ? "[X]<4" : "[ ]<4"}
                    PHYSICAL EXAMINATION
BW: ${document.getElementById("weightInput").value || ''}kg Ht: ${document.getElementById("heightInput").value || ''}cm BMI: ${document.getElementById("bmiOutput").value || ''}kg/m² GCS E: ${document.getElementById("asa_e").value || ''} V: ${document.getElementById("asa_v").value || ''} M: ${document.getElementById("asa_m").value || ''}
BT: ${document.getElementById("bt").value || ''}°C BP: ${document.getElementById("bp").value || ''}mmHg HR: ${document.getElementById("hr").value || ''}bpm RR: ${document.getElementById("rr").value || ''}bpm SpO₂: ${document.getElementById("spo2").value || ''}%
On O₂: ${getCheckboxText("on_o2") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("y_on_o2").checked ? `[X]Yes:${getTextValue("on_o2_detail") || ''}` : "[ ]Yes"}
Cardiovascular Pulse: ${getCheckboxText("cardiovascular_pulse") === "regular" ? "[X]Regular" : "[ ]Regular"} ${document.getElementById("y_cardiovascular_pulse").checked ? `[X]Irregular:${getTextValue("abn_heart") || ''}` : "[ ]Irregular"}
Respiratory: ${getCheckboxText("respiratory") === "wnl" ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("abn_respiratory").checked ? `[X]Abn:${getTextValue("respiratory_datail") || ''}` : "[ ]Abn"}   
Abdomen: ${getCheckboxText("abdomen") === "wnl" ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("abn_abdomen").checked ? `[X]Abn:${getTextValue("abdomen_detail") || ''}` : "[ ]Abn"}
Extremities: ${getCheckboxText("extremities") === "wnl" ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("abn_extremities").checked ? `[X]Abn:${getTextValue("extremities_detail") || ''}` : "[ ]Abn"}   
Other system: ${getCheckboxText("other_system") === "wnl" ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("abn_other_system").checked ? `[X]Abn:${getTextValue("other_system_detail") || ''}` : "[ ]Abn"}
สภาพจิตใจ วิตกกังวล: ${getCheckboxText("สภาพจิตใจ") === "no" ? "[X]No" : "[ ]No"} ${getCheckboxText("สภาพจิตใจ") === "yes" ? "[X]Yes" : "[ ]Yes"}
                      AIRWAY EVALUATION
Retained ETT: ${document.getElementById("retainedEttNo").checked ? "[X]No" : "[ ]No"} ${document.getElementById("retainedEttYes").checked ? `[X]Yes:${getTextValue("retained_ett_box") || ''}` : "[ ]Yes"}
limitation of Head/Neck: ${getCheckboxText("Limitation_Of_Head/neck") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("y_Limitation_Of_Head/neck").checked ? `[X]Yes:${getTextValue("head_neck_box") || ''}` : "[ ]Yes"}
Mallampati: ${getCheckboxText("mallampati_grade") === "1" ? "[X]1" : "[ ]1"} ${getCheckboxText("mallampati_grade") === "2" ? "[X]2" : "[ ]2"} ${getCheckboxText("mallampati_grade") === "3" ? "[X]3" : "[ ]3"} ${getCheckboxText("mallampati_grade") === "4" ? "[X]4" : "[ ]4"} ${getCheckboxText("mallampati_grade") === "ประเมินไม่ได้" ? "[X]ประเมินไม่ได้" : "[ ]ประเมินไม่ได้"}   
Thyromental distance: ${getCheckboxText("thyromental_distance") === ">6" ? "[X]>6cm" : "[ ]>6cm"} ${getCheckboxText("thyromental_distance") === "<6" ? "[X]<6cm" : "[ ]<6cm"} ${getCheckboxText("thyromental_distance") === "ประเมินไม่ได้" ? "[X]ประเมินไม่ได้" : "[ ]ประเมินไม่ได้"}
Mouth opening: ${getCheckboxText("mouth_opening") === ">3" ? "[X]>3cm" : "[ ]>3cm"} ${getCheckboxText("mouth_opening") === "<3" ? "[X]<3cm" : "[ ]<3cm"} ${getCheckboxText("mouth_opening") === "ประเมินไม่ได้" ? "[X]ประเมินไม่ได้" : "[ ]ประเมินไม่ได้"}   
Teeth: ${document.getElementById("teeth").checked ? "[X]Normal" : "[ ]Normal"} ${document.getElementById("abn_teeth").checked ? `[X]Abn:${getTextValue("abn_teeth_detail") || ''}` : "[ ]Abn"}
Expected Difficult airway: ${getCheckboxText("Expected_difficult_airway") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("y_Expected_difficult_airway").checked ? `[X]Yes:${getTextValue("expected_airway_detail") || ''}` : "[ ]Yes"}
If Yes Plan: ${document.getElementById("if_yes_plan_S").checked ? "[X]Special blade" : "[ ]Special blade"} ${document.getElementById("if_yes_plan_V").checked ? "[X]VDO" : "[ ]VDO"} ${document.getElementById("if_yes_plan_F").checked ? "[X]FOB" : "[ ]FOB"} ${document.getElementById("if_yes_other").checked ? `[X]อื่นๆ:${getTextValue("if_yes_plan_other") || ''}` : "[ ]อื่นๆ"}
                INVESTIGATION & ASSESSMENT
Lab date: ${getTextValue("lab_date") || ''} Hb/Hct: ${getTextValue("hb_hct") || ''} Plt: ${getTextValue("plt") || ''}x10³ INR: ${getTextValue("inr") || ''} Na: ${getTextValue("na") || ''} Cl: ${getTextValue("cl") || ''} K: ${getTextValue("k") || ''} HCO₃: ${getTextValue("hco3") || ''} BUN: ${getTextValue("bun") || ''} Cr: ${getTextValue("cr") || ''} Other: ${getTextValue("other_invest") || ''}
CXR: ${getCheckboxText("cxr") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("cxr_Y").checked ? "[X]Yes" : "[ ]Yes"} ${document.getElementById("cxr_W").checked ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("cxr_A").checked ? `[X]Abn:${getTextValue("box_cxr") || ''}` : "[ ]Abn"}   
EKG: ${getCheckboxText("ekg") === "no" ? "[X]No" : "[ ]No"} ${document.getElementById("ekg_Y").checked ? "[X]Yes" : "[ ]Yes"} ${document.getElementById("ekg_W").checked ? "[X]WNL" : "[ ]WNL"} ${document.getElementById("ekg_A").checked ? `[X]Abn:${getTextValue("box_ekg") || ''}` : "[ ]Abn"}
Other Investigation: ${getTextValue("other_investigation") || ''}
ASA Classification: ${getCheckboxText("asa_classification") === "1" ? "[X]1" : "[ ]1"} ${getCheckboxText("asa_classification") === "2" ? "[X]2" : "[ ]2"} ${getCheckboxText("asa_classification") === "3" ? "[X]3" : "[ ]3"} ${getCheckboxText("asa_classification") === "4" ? "[X]4" : "[ ]4"} ${getCheckboxText("asa_classification") === "5" ? "[X]5" : "[ ]5"} ${getCheckboxText("asa_classification") === "6" ? "[X]6" : "[ ]6"} ${getCheckboxText("asa_classification") === "E" ? "[X]E" : "[ ]E"} 
Plan: ${getCheckboxText("plan") === "ga" ? "[X]GA" : "[ ]GA"} ${getCheckboxText("plan") === "ra" ? "[X]RA" : "[ ]RA"} ${getCheckboxText("plan") === "pnb" ? "[X]PNB" : "[ ]PNB"} ${getCheckboxText("plan") === "tiva" ? "[X]TIVA" : "[ ]TIVA"} ${getCheckboxText("plan") === "mac" ? "[X]MAC" : "[ ]MAC"} ${document.getElementById("other_plan").checked ? `[X]Other:${getTextValue("other_plan_box") || ''}` : "[ ]Other"}
Problem list: ${getTextValue("problem_list_box") || ''}
Anesthetic concern: ${getCheckboxText("Anesthetic_concerns") === "Pt_Identification" ? "[X]Pt ID" : "[ ]Pt ID"} ${document.getElementById("Anesthetic_concerns_bleeding").checked ? "[X]Bleeding" : "[ ]Bleeding"} ${document.getElementById("anes_con_box").value || ''}
                     PATIENT PREPARATION
NPO time: ${document.getElementById("npo_time").value || ''} NPO date: ${document.getElementById("npo_date").value || ''} Antibiotic: ${document.getElementById("antibiotic").checked ? "[X]No" : "[ ]No"} ${document.getElementById("y_antibiotic").checked ? `[X]Yes:${getTextValue("antibiotic_detail") || ''}` : "[ ]Yes"}
Blood components: ${document.getElementById("n_blood").checked ? "[X]No" : "[ ]No"} ${document.getElementById("blood_prc").checked ? `[X]PRC:${getTextValue("prc_blood_box") || ''}u` : "[ ]PRC"} ${document.getElementById("blood_ffp").checked ? `[X]FFP:${getTextValue("ffp_blood_box") || ''}u` : "[ ]FFP"} ${document.getElementById("blood_sdp").checked ? `[X]SDP:${getTextValue("sdp_blood_box") || ''}u` : "[ ]SDP"} ${document.getElementById("blood_cryo").checked ? `[X]Cryo:${getTextValue("cryo_blood_box") || ''}u` : "[ ]Cryo"} 
Post op ICU: ${document.getElementById("n_post_op_icu").checked ? "[X]No" : "[ ]No"} ${document.getElementById("y_post_op_icu").checked ? `[X]Yes:${getTextValue("post_op_box") || ''}` : "[ ]Yes"}
${document.getElementById("advice_step").checked ? "[X]" : "[ ]"}Advice ขั้นตอนการระงับความรู้สึกและการปฏิบัติตัว   ${document.getElementById("advice_ภาวะแทรกซ้อน").checked ? "[X]" : "[ ]"}Advice ภาวะแทรกซ้อน/เหตุการณ์ไม่พึงประสงค์
${document.getElementById("psycho_support").checked ? "[X]" : "[ ]"}Psycho support 
ให้คำแนะนำอื่นๆ: ${getTextValue("ให้คำแนะนำอื่นๆ") || ''}
${document.getElementById("สามารถบอกแนวทางการดูแลตนเอง/ปฏิบัติได้").checked ? "[X]" : "[ ]"}สามารถบอกแนวทางการดูแลตนเอง/ปฏิบัติได้
ผู้บันทึก: ${getTextValue("recorder") || ''} วันที่: ${getTextValue("date_recorder") || ''} เวลา: ${getTextValue("time_recorder") || ''}น.
                    การประเมินผู้ป่วยก่อนเข้าห้องผ่าตัด
${document.getElementById("pt_identification").checked ? "[X]" : "[ ]"}Pt Identification 
อาการแรกรับ: ${document.getElementById("first_symptom").value || ''}
IV fluid: ${document.getElementById("n_iv").checked ? "[X]No" : "[ ]No"} ${document.getElementById("y_iv").checked ? `[X]Yes:${getTextValue("iv_detail") || ''}` : "[ ]Yes"} 
Rate: ${document.getElementById("rate").value || ''}ml/hr เหลือ: ${document.getElementById("เหลือ").value || ''}ml Site: ${document.getElementById("site").value || ''}
V/S BP: ${document.getElementById("bp_v/s").value || ''}mmHg HR: ${document.getElementById("hr_v/s").value || ''}bpm RR: ${document.getElementById("rr_v/s").value || ''}bpm SpO2: ${document.getElementById("spo2_v/s").value || ''}%
ผู้บันทึก: ${document.getElementById("save").value || ''} วันที่: ${document.getElementById("date").value || ''} เวลา: ${document.getElementById("time").value || ''}น.
`;

  sessionStorage.setItem("pre_text", preTextData);
  window.location.href = "Preview_Pre.php";
});

// Back btn
function backToPage(event) {
  console.log("Called backToPage from element:", event.target);
  window.location.href = '../../HOME/search.php';
}

// Toggle input (common)
function toggleInput(targets, show) {
  if (!targets) return;
  const targetIds = targets.split(',');
  targetIds.forEach(id => {
    const el = document.getElementById(id.trim());
    if (el) {
      el.style.display = show ? 'block' : 'none';
      if (!show) {
        const inputs = el.querySelectorAll('input, textarea');
        inputs.forEach(input => {
          if (input.type === 'checkbox' || input.type === 'radio') input.checked = false;
          else input.value = '';
        });
      }
    }
  });
}

// Helpers to bind checkboxes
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

// Expected difficult airway radios
(function (){
  const expectedAirwayNo = document.getElementById('expectedAirwayNo');
  const expectedAirwayYes = document.getElementById('expectedAirwayYes');
  const expectedAirwayDetails = document.getElementById('expectedAirwayDetails');
  if (expectedAirwayNo && expectedAirwayYes && expectedAirwayDetails) {
    expectedAirwayNo.addEventListener('change', function() {
        if (this.checked) { expectedAirwayDetails.style.display = 'none'; expectedAirwayDetails.value = ''; }
    });
    expectedAirwayYes.addEventListener('change', function() {
        if (this.checked) { expectedAirwayDetails.style.display = 'flex'; }
        else { expectedAirwayDetails.style.display = 'none'; expectedAirwayDetails.value = ''; }
    });
  }
})();

// onlyOne (mutually exclusive checkboxes by data-group)
function onlyOne(clicked) {
  const group = clicked.getAttribute('data-group');
  const checkboxes = document.querySelectorAll(`input[data-group="${group}"]`);

  checkboxes.forEach(cb => {
    if (cb !== clicked) cb.checked = false;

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

    const label = document.querySelector(`label[for="${cb.id}"]`);
    if (label) {
      label.innerHTML = label.innerHTML.replace('( X )', '(  )').replace('(  )', '(  )');
    }
  });

  const target = clicked.getAttribute('data-target');
  if (clicked.checked && target) {
    const el = document.getElementById(target);
    if (el) el.style.display = 'block';
  }

  const label = document.querySelector(`label[for="${clicked.id}"]`);
  if (label) {
    label.innerHTML = label.innerHTML.replace('(  )', '( X )').replace('( X )', '( X )');
  }

  console.log("คุณเลือก:", clicked.value || label?.textContent?.trim());
}

// multicheck
function multicheck(checkbox) {
  const group = checkbox.dataset.group;
  const noCheckbox = document.querySelector(`input[data-group="${group}"][value="no"]`);
  if (noCheckbox && noCheckbox.checked) noCheckbox.checked = false;

  const targets = checkbox.dataset.target;
  if (targets) {
    targets.split(',').forEach(id => {
      const el = document.getElementById(id.trim());
      if (el) {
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

// clearGroup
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

// toggleInput (short)
function toggleInputShort(targetId, show) {
  const el = document.getElementById(targetId);
  if (el) el.style.display = show ? 'block' : 'none';
}

// Save form inputs to sessionStorage
document.addEventListener('DOMContentLoaded', () => {
  const formInputs = document.querySelectorAll('.patient-record-section input, .patient-record-section textarea');
  formInputs.forEach(input => {
    input.addEventListener('change', () => {
      if (input.id) sessionStorage.setItem(input.id, input.value);
    });
  });
});

function savePreDataToSessionStorage() {
  const preForm = document.getElementById('preAnesForm');
  if (!preForm) return;
  const formElements = preForm.querySelectorAll('input, textarea, select');
  formElements.forEach(element => {
      if (element.id) {
          if (element.type === 'checkbox' || element.type === 'radio') {
              sessionStorage.setItem(element.id, element.checked);
          } else {
              sessionStorage.setItem(element.id, element.value);
          }
      }
  });
  console.log("Pre-Anes data saved to sessionStorage.");
}

// ===== 5) WARD LOADER =====
document.addEventListener("DOMContentLoaded", async () => {
  // Select2 init with templates to right-align date
  if (window.$ && $(".select2").length) {
    // One-time style
    if (!document.getElementById('ward-select2-style')) {
      const style = document.createElement('style');
      style.id = 'ward-select2-style';
      style.textContent = `
        .select2-results__option .ward-item,
        .select2-selection__rendered .ward-item { display:flex; align-items:center; gap:8px; width:100%; }
        .select2-results__option .ward-item .label,
        .select2-selection__rendered .ward-item .label { flex:1 1 auto; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .select2-results__option .ward-item .date,
        .select2-selection__rendered .ward-item .date { flex:0 0 auto; font-size:.875em; opacity:.75; text-align:right; }
      `;
      document.head.appendChild(style);
    }
    const formatWard = (data) => {
      if (!data.id) return data.text;
      const el = data.element;
      const dateAttr = el ? el.getAttribute('data-date') : '';
      const fullText = deSlashU(data.text || '');
      const m = fullText.match(/(.*?)(?:\s+)?(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})$/);
      const name = m ? m[1].trim() : fullText;
      const dateText = dateAttr || (m ? m[2] : '');
      const $container = $(`<span class="ward-item"><span class="label"></span><span class="date"></span></span>`);
      $container.find('.label').text(name);
      $container.find('.date').text(dateText);
      return $container;
    };
    $("#wardDropdown").select2({
      placeholder: "-- เลือกหรือค้นหา WARD --",
      allowClear: true,
      width: "resolve",
      tags: true, // อนุญาตให้พิมพ์ข้อความใหม่ได้
      createTag: function(params) {
        const term = $.trim(params.term);
        if (term === '') {
          return null;
        }
        return {
          id: term,
          text: term,
          newTag: true
        };
      },
      escapeMarkup: m => m,
      templateResult: function(option) {
        if (option.newTag) {
          return `<span style="font-style: italic; color: #28a745;">พิมพ์: ${option.text}</span>`;
        }
        return formatWard(option);
      },
      templateSelection: function(option) {
        if (option.newTag) {
          return option.text;
        }
        return formatWard(option);
      }
    });
  }

  // Read CONFIG
  let cfg = null;
  try { cfg = await loadConfigIfNeeded(); } catch (e) {}

  // Use CONFIG endpoints (should point to PHP proxy paths like /api/*.php)
  const EP_VISIT_LOC     = (cfg && cfg.API_URL_PAT)   || '/api/pat.php';
  const EP_WARD_BY_LOCID = (cfg && cfg.API_URL_LOCATION) || '/api/location.php';

// === Simple ward cache for script_pre.js ===
const __WARD_CACHE__ = { "10": null, "20": null }; // OPD=10, IPD=20
function __normalizeWardList(list) {
  return (list || []).map(x => ({
    id:   x.id ?? x.locationid ?? x.code ?? x.value,
    name: (x.detailtext || x.wardname || x.locationname || x.name || x.text || '').trim(),
    date: x.visitdate || x.visit_time || x.datetime || x.startdatetime || ''
  })).filter(x => x.id && x.name);
}
  const EP_WARD_BY_TYPE  = ''; // optional

  let currentPatTypeId = "10"; // default OPD (adjust if needed)

  const patBtn  = document.getElementById("patTypeBtn");
  const patMenu = document.getElementById("patTypeMenu");

  // UI helpers
  const showMsg = (text) => {
    if (!window.$) return;
    const $ddl = $("#wardDropdown");
    $ddl.empty().append(`<option value="">${deSlashU(text)}</option>`).trigger("change.select2");
  };
  const resetDdl = () => {
    if (!window.$) return;
    const $ddl = $("#wardDropdown");
    $ddl.empty().append('<option value="">-- เลือกหรือค้นหา WARD --</option>').trigger("change.select2");
  };
    let itemMap = {};
const fillDdl = (items) => {
    if (!window.$) return;
    const $ddl = $("#wardDropdown");
    resetDdl();
    items.forEach(({ id, name, date }) => {
      const fullText = date ? `${deSlashU(name)} ${date}` : deSlashU(name);
      const opt = new Option(fullText, id, false, false);
      if (date) opt.setAttribute('data-date', date);
      if (typeof itemMap !== 'undefined' && itemMap[id]) {
        var meta = itemMap[id];
        if (meta.pat_type   != null) opt.setAttribute('data-pat-type', meta.pat_type);
        if (meta.patvisit_id!= null) opt.setAttribute('data-patvisit-id', meta.patvisit_id);
        if (meta.patregid   != null) opt.setAttribute('data-patreg-id', meta.patregid);
      }
      $ddl.append(opt);
    });
    $ddl.trigger("change.select2");
    // sanitize any lingering escapes
    $ddl.find('option').each(function(){ this.text = deSlashU(this.text); });
    $ddl.trigger('change.select2');
  };

  // --- API helpers ---
  async function fetchLocationMeta(hn, pattypid) {
    const body = { data: { hn: String(hn).trim(), pattypeid: String(pattypid), pattypid: String(pattypid) } };
    const res = await postJSON(EP_VISIT_LOC, body);
    if (!res.ok) {
      const errText = await res.text().catch(() => "");
      console.error("Visit API error:", res.status, errText);
      throw new Error(`Visit API ${res.status}`);
    }
    const json = await res.json();
    const rows = Array.isArray(json?.data) ? json.data : [];

    const latestByLoc = new Map();
    rows.forEach(r => {
      const id = r.locationid ?? r.id ?? r.localtionid;
      const dt = r.startdatetime || r.visitdatetime || r.startdate || r.datetime || null;
      if (!id) return;
      const prev = latestByLoc.get(id);
      if (!prev || (dt && new Date(dt) > new Date(prev.startdatetime || prev.visitdatetime || 0))) {
        latestByLoc.set(id, {
          locationid: id,
          startdatetime: dt,
          visitdatetime: r.visitdatetime || dt || null,
          pat_type: r.pat_type ?? r.pattypeid ?? r.pattype ?? null,
          patvisit_id: r.patvisit_id ?? r.visitid ?? null,
          patregid: r.patregid ?? r.regid ?? null,
        });
      }
    });
    return [...latestByLoc.values()];
  }

  async function fetchWardsByLocationId(locationId, pattypid) {
    const payload = { data: {
      localtionid: Number(locationId),
      pattypeid:   Number(pattypid),
      pattypid:    Number(pattypid)
    }};
    const res = await postJSON(EP_WARD_BY_LOCID, payload);
    if (!res.ok) {
      const errText = await res.text().catch(() => "");
      console.error("Ward API error:", res.status, errText);
      throw new Error(`Ward API ${res.status}`);
    }
    const json = await res.json();
    return (json?.localtion || json?.location || []);
  }

  async function fetchWardsByPatType(pattypid) {
    if (!EP_WARD_BY_TYPE) return [];
    const res = await postJSON(EP_WARD_BY_TYPE, { data: { pattypid: Number(pattypid), pattypeid: Number(pattypid) } });
    if (!res.ok) return [];
    const json = await res.json();
    const list = json?.localtion || json?.location || json?.data || [];
    return list.map(x => ({
      id:   x.id ?? x.locationid ?? x.code ?? x.value,
      name: x.detailtext || x.wardname || x.locationname || x.name || x.text
    })).filter(x => x.id && x.name);
  }

  // Main loader: include date/time on the right
  async function loadWards() {
  // Use cache first if available
  try {
    const cached = __WARD_CACHE__[String(currentPatTypeId)];
    if (Array.isArray(cached) && cached.length) {
      fillDdl(cached);
      await (window.__ANEST_preselectWard ? window.__ANEST_preselectWard(cached) : Promise.resolve());
      return;
    }
  } catch (e) {}

    showMsg("(กำลังโหลดวอร์ด...)");

    try {
      const direct = await fetchWardsByPatType(currentPatTypeId);
      if (direct.length) { fillDdl(direct.map(x => ({...x, date:''}))); return; }
    } catch (e) { console.warn("Ward-by-type ใช้ไม่ได้:", e); }

    const hn = (document.getElementById("hn")?.value || "").trim();
    if (!hn) { showMsg("(กรุณากรอก HN ก่อน)"); return; }

    try {
      const locMeta = await fetchLocationMeta(hn, currentPatTypeId);
      window.__WARD_LOC_META = locMeta;
      if (!locMeta.length) { showMsg("(ไม่พบ location ของประเภทนี้)"); return; }

      const wardMap = new Map(); // key: locationid -> {id,name,date}

      for (const meta of locMeta) {
        const { locationid, startdatetime } = meta;
        const wards = await fetchWardsByLocationId(locationid, currentPatTypeId);

        wards.forEach(w => {
          const pureName =
            w.detailtext ||
            w.wardname ||
            w.locationname ||
            w.name ||
            w.text ||
            (w.id ? `WARD ${w.id}` : "");

          let dateText = '';
          if (startdatetime) {
            const d = new Date(startdatetime);
            const dd = String(d.getDate()).padStart(2, "0");
            const mm = String(d.getMonth() + 1).padStart(2, "0");
            const yyyy = d.getFullYear();
            const hh = String(d.getHours()).padStart(2, "0");
            const min = String(d.getMinutes()).padStart(2, "0");
            dateText = `${dd}/${mm}/${yyyy} ${hh}:${min}`;
          }

          const key = String(locationid);
          const name = deSlashU(pureName);
          if (name && key && !wardMap.has(key)) {
            var metaPack = { id: key, name, date: dateText, pat_type: (meta && (meta.pat_type || meta.pattypeid || meta.pattype)) || null, patvisit_id: meta && meta.patvisit_id || null, patregid: meta && meta.patregid || null };
            wardMap.set(key, metaPack);
            try { itemMap[key] = metaPack; } catch (e) {}
          }
        });
      }

      const items = [...wardMap.values()].sort((a, b) => a.name.localeCompare(b.name, 'th'));
      if (!items.length) { showMsg("(ไม่พบวอร์ดของประเภทที่เลือก)"); return; }
      fillDdl(items);
      try { if (window.updateDoctorFromWardChange) window.updateDoctorFromWardChange(); } catch (e) {}
    
      try { __WARD_CACHE__[String(currentPatTypeId)] = items; } catch (e) {}
} catch (err) {
      console.error("โหลดวอร์ดผิดพลาด:", err);
      showMsg("(เกิดข้อผิดพลาดในการดึงข้อมูล)");
    }
  }

  // Menu OPD/IPD
  if (patMenu) {
    patMenu.addEventListener("click", async (e) => {
      const a = e.target.closest(".dropdown-item");
      if (!a) return;
      e.preventDefault();
      currentPatTypeId = String(a.dataset.pattypid);
      if (patBtn) patBtn.textContent = a.textContent.trim();
      const cached = __WARD_CACHE__[String(currentPatTypeId)];
      if (Array.isArray(cached) && cached.length) {
        fillDdl(cached);
      } else {
        await loadWards();
      }
    }); }

  // When HN changes
  const hnEl = document.getElementById("hn");
  if (hnEl) {
    ["change", "blur"].forEach(evt => hnEl.addEventListener(evt, () => { if (hnEl.value.trim()) loadWards(); }));
    if (hnEl.value.trim()) {
    setTimeout(() => {
      loadWards().catch(e => console.error("โหลด ward ล้มเหลว:", e));
    }, 0);
  }
  }
});

// ===== 6) Diagnosis Suggest =====
document.addEventListener("DOMContentLoaded", function () {
  const input = document.getElementById('diagnosis');
  const suggestionBox = document.getElementById('diagnosis-suggestions');

  if (!input || !suggestionBox) return;

  input.addEventListener('keyup', function () {
    const query = input.value.trim();
    if (query.length === 0) {
      suggestionBox.innerHTML = '';
      return;
    }

    fetch('diagnosis_suggest.php?q=' + encodeURIComponent(query))
      .then(res => res.json())
      .then(data => {
        suggestionBox.innerHTML = '';
        data.forEach(item => {
          const option = document.createElement('div');
          option.className = 'list-group-item list-group-item-action';
          option.textContent = item;
          option.onclick = () => {
            input.value = item;
            suggestionBox.innerHTML = '';
          };
          suggestionBox.appendChild(option);
        });
      });
  });
});

// ===== 7) LAB HELPERS =====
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

function extractPltFromCBC(cbcData) {
  if (!cbcData || !Array.isArray(cbcData)) return [];
  return cbcData.filter(item =>
    item.subitemid === 33510114 ||
    item.subitemid === '33510114' ||
    (item.unitresult && item.unitresult.includes('10^3/uL'))
  );
}

function extractCrData(crData) {
  if (!crData || !Array.isArray(crData)) return [];
  return crData.filter(item =>
    (item.unitresult && (item.unitresult === 'mg/dL' || item.unitresult === 'mg/dl' || String(item.unitresult).toLowerCase().includes('mg/dl')))
  );
}

// LAB main
async function fetchLabSeparateByItem(hn) {
  try {
    const cfg = await loadConfigIfNeeded();
    const apiUrlLab = cfg.API_URL_LAB || '/api/lab.php';
    if (!apiUrlLab) {
      console.error('CONFIG.API_URL_LAB is missing');
      alert('ไม่พบค่า API_URL_LAB จาก CONFIG');
      return;
    }

    const labRes = await postJSON(apiUrlLab, { data: { hn: hn } });
    if (!labRes.ok) throw new Error(`LAB API HTTP ${labRes.status}`);

    const labJson = await labRes.json();
    const labData = labJson.data;
    console.log('🧪 Lab Data:', labData);
    if (!labData) { alert("ไม่มีข้อมูล Lab จาก API"); return; }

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
        inputEl.value = '';
        return;
      }

      entries.sort((a, b) => new Date(b.resultdatetime) - new Date(a.resultdatetime));

      entries.forEach(item => {
        const date = item.resultdatetime.split('T')[0];
        const time = item.resultdatetime.split('T')[1].split('.')[0];
        const opt = document.createElement('option');
        if (labKey === 'CBC') {
          opt.value = item.combinedValue;
          opt.text = `${date} ${time} (${item.displayText})`;
        } else if (labKey === 'PLT') {
          opt.value = item.valuecode;
          opt.text = `${date} ${time} (${item.valuecode} ${item.unitresult})`;
        } else if (labKey === 'Cr') {
          opt.value = item.valuecode;
          opt.text = `${date} ${time} (${item.valuecode} ${item.unitresult})`;
        } else {
          opt.value = item.valuecode;
          opt.text = `${date} ${time} (${item.valuecode})`;
        }
        selectEl.appendChild(opt);
      });

      selectEl.selectedIndex = 0;
      inputEl.value = selectEl.value;
      selectEl.addEventListener('change', e => { inputEl.value = e.target.value; });
    });

  } catch (err) {
    console.error('❌ error loading lab:', err);
    alert('เกิดข้อผิดพลาดขณะโหลดข้อมูลแลป');
  }
}

// Trigger LAB fetch on load
document.addEventListener('DOMContentLoaded', () => {
  const hn = sessionStorage.getItem('hn') || document.getElementById('hn')?.value || '';
  if (hn) fetchLabSeparateByItem(hn);
});

// ===== Re-restore at end (safety) =====
document.addEventListener('DOMContentLoaded', () => {
  const allInputs = document.querySelectorAll('input, textarea, select');
  allInputs.forEach(input => {
    const key = input.name || input.id;
    if (!key) return;
    const storedValue = sessionStorage.getItem(key);
    if (storedValue !== null) {
      if (input.type === 'checkbox') {
        try {
          const values = JSON.parse(storedValue || '[]');
          input.checked = values.includes(input.value);
        } catch(_) {}
      } else if (input.type === 'radio') {
        input.checked = storedValue === input.value;
      } else {
        input.value = storedValue;
      }
    }
  });
});

// ===== Unified Ward Module (applied at end) =====
(async function(){
  // ensure select2 placeholder consistency
  function ensureSelect2() {
    if (window.$ && window.$('#wardDropdown').length) {
      try {
        window.$('#wardDropdown').select2({
          placeholder: '-- เลือกหรือค้นหา WARD --',
          allowClear: true,
          width: 'resolve'
        });
      } catch (_) {}
    }
  }

  function showMsg(text) {
    if (window.$) {
      const $ddl = window.$('#wardDropdown');
      $ddl.empty().append(`<option value="">${text}</option>`).trigger('change.select2');
    } else {
      const ddl = document.getElementById('wardDropdown');
      if (ddl) { ddl.innerHTML = ''; ddl.append(new Option(text, '', true, true)); }
    }
  }
  function resetDdl() {
    if (window.$) {
      const $ddl = window.$('#wardDropdown');
      $ddl.empty().append('<option value="">-- เลือกหรือค้นหา WARD --</option>').trigger('change.select2');
    } else {
      const ddl = document.getElementById('wardDropdown');
      if (ddl) { ddl.innerHTML = ''; ddl.append(new Option('-- เลือกหรือค้นหา WARD --', '')); }
    }
  }
  function fillDdl(items) {
    resetDdl();
    const ddl = document.getElementById('wardDropdown');
    if (!ddl) return;
    items.forEach(({id,name,date}) => {
      const fullText = date ? `${name} ${date}` : name;
      const opt = new Option(fullText, id, false, false);
      if (date) opt.setAttribute('data-date', date);
      ddl.append(opt);
    });
    if (window.$) window.$('#wardDropdown').trigger('change.select2');
  }

  async function postJSONLocal(url, payload) {
    const token = getCookie ? (getCookie('token') || '') : '';
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json; charset=utf-8',
        'Accept': 'application/json',
        ...(token ? { 'Authorization': `Bearer ${token}` } : {})
      },
      credentials: 'same-origin',
      body: JSON.stringify(payload || {})
    });
  }

  async function fetchLocationMetaU(hn, pattypid, cfg) {
    const EP_VISIT_LOC = (cfg && cfg.API_URL_PAT) || '/api/pat.php';
    const res = await postJSONLocal(EP_VISIT_LOC, { data: { hn: String(hn), pattypeid: String(pattypid), pattypid: String(pattypid) } });
    if (!res.ok) throw new Error('Visit API ' + res.status);
    const json = await res.json();
    const rows = Array.isArray(json?.data) ? json.data : [];
    const map = new Map();
    rows.forEach(r => {
      const id = r.locationid ?? r.id ?? r.localtionid;
      const dt = r.startdatetime || r.visitdatetime || r.startdate || r.datetime || null;
      const patT = r.pat_type ?? r.pattypeid ?? String(pattypid);
      if (!id) return;
      const cur = map.get(id);
      if (!cur || (dt && new Date(dt) > new Date(cur.startdatetime || 0))) {
        map.set(id, { locationid: id, startdatetime: dt, pat_type: patT });
      }
    });
    return [...map.values()];
  }

  async function fetchWardNameByLocU(locationId, pattypid, cfg) {
    const url = (cfg && (cfg.API_URL_WARD_BY_LOCID || cfg.API_URL_LOCATION)) || '/api/location.php';
    const res = await postJSONLocal(url, { data: { localtionid: Number(locationId), pattypeid: Number(pattypid), pattypid: Number(pattypid) } });
    if (!res.ok) throw new Error('Ward API ' + res.status);
    const json = await res.json();
    const list = json?.localtion || json?.location || json?.data || [];
    const x = list[0] || {};
    const name = x.detailtext || x.wardname || x.locationname || x.name || x.text || (x.id ? 'WARD ' + x.id : '');
    return name || null;
  }

  async function buildWardItemsU(hn, pattypid) {
    const cfg = await loadConfigIfNeeded().catch(() => ({}));
    const locs = await fetchLocationMetaU(hn, pattypid, cfg);
    const items = [];
    for (const m of locs) {
      const name = await fetchWardNameByLocU(m.locationid, pattypid, cfg).catch(()=>null);
      if (!name) continue;
      const date = m.startdatetime ? (()=>{
        try {
          const d = new Date(m.startdatetime);
          const dd = String(d.getDate()).padStart(2,'0');
          const mm = String(d.getMonth()+1).padStart(2,'0');
          const yy = String(d.getFullYear());
          const hh = String(d.getHours()).padStart(2,'0');
          const mi = String(d.getMinutes()).padStart(2,'0');
          return `— ${dd}/${mm}/${yy} ${hh}:${mi}`;
        } catch(_) { return ''; }
      })() : '';
      items.push({ id: String(m.locationid), name: name, date });
    }
    // dedupe by id, keep latest (they're already latest per location)
    const seen = new Set();
    return items.filter(it => (seen.has(it.id) ? false : seen.add(it.id)));
  }

  // Override loadWards to use the same logic
  window.loadWards = async function() {
    ensureSelect2();
    const hnEl = document.getElementById('hn');
    const hn = (hnEl && hnEl.value || '').trim();
    if (!hn) { showMsg('(กรุณากรอก HN ก่อน)'); return; }
    const patId = (typeof currentPatTypeId !== 'undefined') ? currentPatTypeId : '10';
    showMsg('(กำลังโหลดวอร์ด...)');
    try {
      const items = await buildWardItemsU(hn, patId);
      if (!items.length) { showMsg('(ไม่พบข้อมูล ward ของ HN นี้ในประเภทที่เลือก)'); return; }
      fillDdl(items);
      try { if (window.updateDoctorFromWardChange) window.updateDoctorFromWardChange(); } catch (e) {}
    
      try { __WARD_CACHE__[String(currentPatTypeId)] = items; } catch (e) {}
} catch (e) {
      console.error('โหลด WARD ล้มเหลว:', e);
      showMsg('(เกิดข้อผิดพลาดในการดึงข้อมูล)');
    }
  };
})();


/* ========================= HARDENED PATCH START (proxy-only) =========================
 * - Force using internal PHP proxies (/api/*.php)
 * - Attach Bearer token from cookie on every request
 * - Strict ward filtering: locationid == id & IPD/OPD must match
 * - Safe Thai error messages
 */
(function () {
  'use strict';

  // Map ENV-config keys to local names
  const KEYMAP = {
    PAT: 'API_URL_PAT',
    LOCATION: 'API_URL_LOCATION',
    LAB: 'API_URL_LAB',
    VITAL: 'API_URL_VITAL',
    PRE: 'API_URL_PRE',
    USER: 'API_URL_USER',
  };

  const EP = {
    PAT: '/api/pat.php',
    LOCATION: '/api/location.php',
    LAB: '/api/lab.php',
    VITAL: '/api/vital.php',
    PRE: '/api/pre.php',
    USER: '/api/user.php',
  };

  // If window.CONFIG exists and contains internal paths, apply them
  try {
    if (window.CONFIG && typeof window.CONFIG === 'object') {
      for (const k of Object.keys(KEYMAP)) {
        const key = KEYMAP[k];
        const v = String(window.CONFIG[key] || '').trim();
        if (v && v[0] === '/') EP[k] = v;
      }
    }
  } catch {}

  function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return '';
  }

  function ensureTokenOrThrow() {
    const token = getCookie('token');
    if (!token) {
      const err = new Error('กรุณาเข้าสู่ระบบอีกครั้ง (ไม่พบ token)');
      err.code = 401;
      throw err;
    }
    return token;
  }

  async function fetchJson(url, { method = 'GET', headers = {}, body = undefined, signal } = {}) {
    const token = ensureTokenOrThrow();
    const res = await fetch(url, {
      method,
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'Authorization': 'Bearer ' + token,
        ...(body ? { 'Content-Type': 'application/json; charset=UTF-8' } : {}),
        ...headers,
      },
      body: body ? JSON.stringify(body) : undefined,
      cache: 'no-store',
      credentials: 'same-origin',
      signal,
    });
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } 
    catch {
      const e = new Error('Upstream ตอบไม่ใช่ JSON');
      e.http = res.status; e.payload = text; throw e;
    }
    if (!res.ok) {
      const e = new Error(data?.message || ('HTTP ' + res.status));
      e.http = res.status; e.payload = data; throw e;
    }
    return data;
  }

  function normalizeType(obj) {
    const raw = (obj && (obj.T ?? obj.type ?? obj.pat_type)) ? String(obj.T ?? obj.type ?? obj.pat_type).trim().toUpperCase() : '';
    if (raw === 'IPD' || raw === 'OPD') return raw;
    if (raw === 'I') return 'IPD';
    if (raw === 'O') return 'OPD';
    return raw || '';
  }
  function normalizeId(obj) {
    return String(obj?.id ?? obj?.locationid ?? obj?.code ?? '').trim();
  }
  function toPatType(patId) {
    // Default mapping used in your UI: '10' => OPD, others => IPD
    return String(patId) === '10' ? 'OPD' : 'IPD';
  }

  // Build ward dropdown items with strict matching
  async function buildWardItemsU(hn, patTypeId) {
    const wantType = toPatType(patTypeId);
    // 1) visits
    const vUrl = new URL(EP.PAT, location.origin);
    vUrl.searchParams.set('hn', String(hn).trim());
    vUrl.searchParams.set('pat_type', wantType);
    const vData = await fetchJson(vUrl.toString());
    const visits = Array.isArray(vData) ? vData : (Array.isArray(vData?.data) ? vData.data : []);

    // 2) locations
    const lUrl = new URL(EP.LOCATION, location.origin);
    lUrl.searchParams.set('type', wantType);
    const lData = await fetchJson(lUrl.toString());
    const locations = Array.isArray(lData) ? lData : (Array.isArray(lData?.data) ? lData.data : []);

    const locById = new Map();
    for (const loc of locations) {
      const id = normalizeId(loc);
      if (id) locById.set(id, loc);
    }

    const items = [];
    for (const v of visits) {
      const lid = normalizeId(v);
      if (!lid) continue;
      const loc = locById.get(lid);
      if (!loc) continue;
      if (normalizeType(loc) !== wantType) continue;

      const id = normalizeId(loc);
      const text = loc.name ?? loc.display ?? id;
      items.push({ id, text, locationid: id, T: wantType, raw: { visit: v, loc } });
    }
    return items;
  }

  // Override loadWards using the same UX hooks present in your original file
  window.loadWards = async function () {
    try { if (typeof ensureSelect2 === 'function') ensureSelect2(); } catch {}

    const hnEl = document.getElementById('hn');
    const hn = (hnEl && hnEl.value || '').trim();
    if (!hn) { if (typeof showWMsg === 'function') showWMsg('กรุณากรอก HN ก่อน'); else alert('กรุณากรอก HN ก่อน'); return; }

    const patId = (typeof currentPatTypeId !== 'undefined' && currentPatTypeId != null) ? currentPatTypeId : '10';
    if (typeof showWMsg === 'function') showWMsg('(กำลังโหลดวอร์ด...)');

    try {
      const items = await buildWardItemsU(hn, patId);
      if (!items.length) { if (typeof showWMsg === 'function') showWMsg('ไม่พบข้อมูล ward ของ HN นี้ในประเภทที่เลือก'); return; }
      if (typeof fillDdl === 'function') fillDdl(items);
      try { if (window.updateDoctorFromWardChange) window.updateDoctorFromWardChange(); } catch (e) {}
    
      try { __WARD_CACHE__[String(currentPatTypeId)] = items; } catch (e) {}
} catch (e) {
      console.error('โหลด WARD ล้มเหลว:', e);
      if (typeof showWMsg === 'function') showWMsg('เกิดข้อผิดพลาดในการดึงข้อมูล');
    }
  };

  // Expose for debugging if needed
  window.__HARDENED_PRE_PATCH__ = Object.freeze({ EP, fetchJson, getCookie, normalizeId, normalizeType, buildWardItemsU });

})();
// ========================= HARDENED PATCH END =========================

// ===================== Doctor Owner (owner-doctor) =====================
// ตั้งค่า endpoint (ถ้ามี config.js.php โหลดไว้แล้ว ให้ดึงจาก window.CONFIG ได้ด้วย)
// ใช้ค่าจาก config.js.php โดยตรง
const DOCTOR_API_URL = window.CONFIG?.API_URL_DOCTOR || '/api/doctor.php';

// ถ้า API /doctor ต้องการ x-www-form-urlencoded ให้สลับเป็น true
const DOCTOR_USE_FORM_URLENC = false;

// id ของ select แพทย์
const DOCTOR_SELECT_ID = 'แพทย์เจ้าของคนไข้';
const WARD_SELECT_ID = 'wardDropdown';
const PATTYPE_BTN_ID = 'patTypeBtn'; // ปุ่ม OPD/IPD ด้านบน (ไว้ fallback ถ้าไม่มีข้อมูล)

const doctorDebug = true;
const dlog  = (...a) => doctorDebug && console.log('[doctor]', ...a);
const dwarn = (...a) => doctorDebug && console.warn('[doctor]', ...a);
const derr  = (...a) => doctorDebug && console.error('[doctor]', ...a);

/** แปลงรูปแบบ pat_type จากระบบให้เข้ากับ /api/doctor
 *  ตัวอย่าง:
 *   - "OPD" -> "O"
 *   - "IPD" -> "I"
 *   - "10"  -> "O" (บางที่ใช้ pattypeid=10)
 *   - "20"  -> "I"
 *   - "O"/"I" -> คงเดิม
 */
function normalizePatTypeToOI(patTypeLike) {
  if (!patTypeLike) return null;
  const s = String(patTypeLike).toUpperCase().trim();
  if (s === 'OPD' || s === '10') return 'O';
  if (s === 'IPD' || s === '20') return 'I';
  if (s === 'O' || s === 'I') return s;
  return null;
}

/** อ่าน context ปัจจุบันจาก sessionStorage / WARD option / ปุ่ม OPD-IPD */
function resolveCurrentVisitContext() {
  // 1) ลองจาก sessionStorage ก่อน
  let pat_type   = sessionStorage.getItem('pat_type') || sessionStorage.getItem('patType') || null;
  let patvisitid = sessionStorage.getItem('patvisit_id') || sessionStorage.getItem('patvisitid') || null;
  let patregid   = sessionStorage.getItem('patregid') || sessionStorage.getItem('pat_reg_id') || null;

  // 2) ถ้าไม่มี ดู option ของ WARD ที่เลือก
  const wardSel = document.getElementById(WARD_SELECT_ID);
  if (wardSel && wardSel.value) {
    const opt = wardSel.options[wardSel.selectedIndex];
    if (opt) {
      pat_type   = pat_type   || opt.getAttribute('data-pat-type')     || opt.dataset.patType     || null;
      patvisitid = patvisitid || opt.getAttribute('data-patvisit-id')  || opt.dataset.patvisitId  || null;
      patregid   = patregid   || opt.getAttribute('data-patreg-id')    || opt.dataset.patregId    || null;
    }
  }

  // 3) Fallback เดาจากปุ่ม OPD/IPD ถ้า pat_type ยังว่าง
  if (!pat_type) {
    const btn = document.getElementById(PATTYPE_BTN_ID);
    if (btn) {
      const label = (btn.textContent || '').toUpperCase();
      if (label.includes('OPD')) pat_type = 'OPD';
      if (label.includes('IPD')) pat_type = 'IPD';
    }
  }

  // คืนค่าแบบพร้อมใช้กับ /api/doctor
  const pattypeOI = normalizePatTypeToOI(pat_type);
  return {
    pattype: pattypeOI,                          // 'O' หรือ 'I'
    patvisitid: patvisitid ? String(patvisitid).trim() : null,
    patregid:   patregid   ? String(patregid).trim()   : null,
    source: 'resolved'
  };
}

/** เรียก /api/doctor เพื่อนำชื่อแพทย์ */
async function fetchDoctorName(ctx) {
  if (!ctx || !ctx.pattype || !(ctx.patvisitid || ctx.patregid)) {
    throw new Error('visit context ไม่ครบ pattype/patvisitid/patregid');
  }

  const payload = { data: {
    pattype: ctx.pattype,           // 'O' หรือ 'I'
    // API แพทย์รับได้ทั้งกรณีมี patvisitid หรือ patregid (จากภาพตัวอย่างใช้ทั้งคู่)
    patvisitid: ctx.patvisitid ? Number(ctx.patvisitid) : undefined,
    patregid:   ctx.patregid   ? Number(ctx.patregid)   : undefined,
  }};

  const headers = { 'Accept': 'application/json' };
  let body, contentType;

  if (DOCTOR_USE_FORM_URLENC) {
    // x-www-form-urlencoded
    const form = new URLSearchParams();
    form.set('data', JSON.stringify(payload.data));
    body = form.toString();
    contentType = 'application/x-www-form-urlencoded;charset=UTF-8';
  } else {
    // JSON RAW
    body = JSON.stringify(payload);
    contentType = 'application/json;charset=UTF-8';
  }

  const res = await fetch(DOCTOR_API_URL, {
    method: 'POST',
    headers: { ...headers, 'Content-Type': contentType },
    body
  });

  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`);
  }

  // โครงสร้างที่คุณโชว์: { "message":"ok", "doctorname":"พญ...." }
  const j = await res.json();
  dlog('doctor api response', j);
  if (j && (j.doctorname || (j.data && j.data.doctorname))) {
    return j.doctorname || j.data.doctorname;
  }
  // กันกรณี backend ส่ง array หรือ key แปลก ๆ
  if (Array.isArray(j) && j.length && j[0].doctorname) {
    return j[0].doctorname;
  }
  return null;
}

/** อัปเดต select #แพทย์เจ้าของคนไข้ ด้วยชื่อเดียวที่ได้จาก API */
function renderDoctorSelect(doctorName) {
  const sel = document.getElementById(DOCTOR_SELECT_ID);
  if (!sel) return;

  // เคลียร์ทั้งหมดก่อน
  while (sel.firstChild) sel.removeChild(sel.firstChild);

  if (doctorName) {
    const opt = document.createElement('option');
    opt.value = doctorName;
    opt.textContent = doctorName;
    sel.appendChild(opt);
    sel.value = doctorName;
  } else {
    const opt = document.createElement('option');
    opt.value = '';
    opt.textContent = '-- ไม่พบแพทย์ --';
    sel.appendChild(opt);
    sel.value = '';
  }

  // ถ้าใช้ select2 อยู่ ให้ trigger ให้รีเฟรช
  if (typeof window.$ === 'function' && typeof window.$(sel).trigger === 'function') {
    window.$(sel).trigger('change.select2');
  }
}

/** แสดงสถานะกำลังโหลดใน select */
function showDoctorLoading() {
  const sel = document.getElementById(DOCTOR_SELECT_ID);
  if (!sel) return;
  while (sel.firstChild) sel.removeChild(sel.firstChild);
  const opt = document.createElement('option');
  opt.value = '';
  opt.textContent = '-- กำลังโหลดแพทย์... --';
  sel.appendChild(opt);
  sel.value = '';
  if (typeof window.$ === 'function' && typeof window.$(sel).trigger === 'function') {
    window.$(sel).trigger('change.select2');
  }
}

/** ฟังก์ชันหลัก: อ่าน context ปัจจุบัน -> ดึงชื่อแพทย์ -> ใส่ select */
async function updateDoctorFromCurrentContext() {
  try {
    showDoctorLoading();
    const ctx = resolveCurrentVisitContext();
    dlog('resolved ctx', ctx);
    const name = await fetchDoctorName(ctx);
    renderDoctorSelect(name);
  } catch (e) {
    derr('โหลดแพทย์ล้มเหลว:', e);
    renderDoctorSelect(null);
  }
}

// ===== ผูก event =====
document.addEventListener('DOMContentLoaded', () => {
  // เวลาเปลี่ยน WARD ให้เปลี่ยนแพทย์อัตโนมัติ
  const wardSel = document.getElementById(WARD_SELECT_ID);
  if (wardSel) {
    wardSel.addEventListener('change', () => {
      // เก็บ context สำคัญลง sessionStorage ไว้ใช้ซ้ำ (ถ้าคุณเติม data-* ให้ option แล้ว)
      const opt = wardSel.options[wardSel.selectedIndex];
      if (opt) {
        const pt   = opt.dataset.patType || opt.getAttribute('data-pat-type');
        const pvid = opt.dataset.patvisitId || opt.getAttribute('data-patvisit-id');
        const prid = opt.dataset.patregId   || opt.getAttribute('data-patreg-id');
        if (pt)   sessionStorage.setItem('pat_type', pt);
        if (pvid) sessionStorage.setItem('patvisit_id', pvid);
        if (prid) sessionStorage.setItem('patregid', prid);
      }
      updateDoctorFromCurrentContext();
    });
  }

  // กรณีหน้านี้มีการเติม WARD dropdown แบบ async จาก API:
  // ให้ส่วนที่เติมเสร็จแล้วเรียก window.updateDoctorFromCurrentContext()
});

// เผย method ไว้ให้โค้ดส่วนที่โหลด WARD เรียกใช้หลัง populate เสร็จ
window.updateDoctorFromCurrentContext = updateDoctorFromCurrentContext;


/* ==========================================================================
 * DOCTOR OWNER MODULE (auto-fetch doctor by current WARD selection)
 * - Uses window.CONFIG.API_URL_DOCTOR (proxied path e.g. /api/doctor.php)
 * - Reads visit context (pat_type, patvisit_id, patregid) from #wardDropdown option data-*
 * - Updates <select id="แพทย์เจ้าของคนไข้">
 * - Exposes window.updateDoctorFromWardChange() for async WARD populate flows
 * ========================================================================== */
(function DoctorOwnerModule() {
  'use strict';
  var DOCTOR_SELECT_ID = 'แพทย์เจ้าของคนไข้';
  var WARD_SELECT_ID   = 'wardDropdown';

  // Endpoint from CONFIG (fallback to internal proxy path)
  var DOCTOR_API_URL = (window.CONFIG && window.CONFIG.API_URL_DOCTOR) || '/api/doctor.php';

  // If your PHP proxy expects x-www-form-urlencoded (recommended), keep this true
  var DOCTOR_USE_FORM_URLENC = true;

  function normPatTypeToOI(v) {
    if (v == null) return null;
    var s = String(v).trim().toUpperCase();
    if (s === 'OPD' || s === '10') return 'O';
    if (s === 'IPD' || s === '20') return 'I';
    if (s === 'O' || s === 'I') return s;
    return null;
  }

  function getVisitContextFromWard() {
    var sel = document.getElementById(WARD_SELECT_ID);
    if (!sel || !sel.value) return null;
    var opt = sel.options[sel.selectedIndex];
    if (!opt) return null;

    var pat_type_raw = opt.dataset.patType || opt.getAttribute('data-pat-type');
    var patvisit_id  = opt.dataset.patvisitId || opt.getAttribute('data-patvisit-id');
    var patregid     = opt.dataset.patregId   || opt.getAttribute('data-patreg-id');

    var pattype = normPatTypeToOI(pat_type_raw);
    if (!pattype || !(patvisit_id || patregid)) return null;

    return {
      pattype: pattype,
      patvisitid: patvisit_id ? Number(patvisit_id) : undefined,
      patregid:   patregid    ? Number(patregid)    : undefined
    };
  }

  function renderDoctorLoading() {
    var sel = document.getElementById(DOCTOR_SELECT_ID);
    if (!sel) return;
    sel.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = '';
    opt.textContent = '-- กำลังโหลดแพทย์... --';
    sel.appendChild(opt);
    if (typeof window.$ === 'function') window.$(sel).trigger('change.select2');
  }

  function renderDoctor(name) {
    var sel = document.getElementById(DOCTOR_SELECT_ID);
    if (!sel) return;
    sel.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = name || '';
    opt.textContent = name || '-- ไม่พบแพทย์ --';
    sel.appendChild(opt);
    if (typeof window.$ === 'function') window.$(sel).trigger('change.select2');
  }

  function postForDoctor(url, ctx) {
    var headers = { 'Accept': 'application/json' };
    var body;
    if (DOCTOR_USE_FORM_URLENC) {
      var form = new URLSearchParams();
      form.set('data', JSON.stringify(ctx)); // PHP: $_POST['data']
      body = form.toString();
      headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
    } else {
      body = JSON.stringify({ data: ctx });
      headers['Content-Type'] = 'application/json;charset=UTF-8';
    }
    return fetch(url, {
      method: 'POST',
      headers: headers,
      credentials: 'same-origin',
      body: body
    });
  }

  async function updateDoctorFromWardChange() { console.log('[doctor] update triggered');
    var ctx = getVisitContextFromWard();
    if (!ctx) { renderDoctor(null); return; }

    renderDoctorLoading();
    try {
      var res = await postForDoctor(DOCTOR_API_URL, ctx);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var j = await res.json();
      // accept {doctorname}, {data:{doctorname}}, or array[0].doctorname
      var name = (j && j.doctorname) ||
                 (j && j.data && j.data.doctorname) ||
                 (Array.isArray(j) && j.length && j[0].doctorname) || null;
      renderDoctor(name || null);
    } catch (e) {
      console.error('[doctor] load failed:', e);
      renderDoctor(null);
    }
  }

  function bindWardToDoctor() {
    var ward = document.getElementById(WARD_SELECT_ID);
    if (!ward) return;
    ward.addEventListener('change', updateDoctorFromWardChange);
    if (window.$) { try { window.$('#wardDropdown').on('select2:select', function(){ updateDoctorFromWardChange(); }); } catch(e){} }

    // If there is already a value selected (e.g., server-rendered default), fetch doctor once.
    if (ward.value) {
      try { updateDoctorFromWardChange(); } catch (e) {}
    }
  }

  // Expose for async populate flows
  window.updateDoctorFromWardChange = updateDoctorFromWardChange;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindWardToDoctor);
  } else {
    bindWardToDoctor();
  }
})();


/* ==========================================================================
 * DOCTOR OWNER MODULE (auto-fetch doctor by current WARD selection)
 * - Uses window.CONFIG.API_URL_DOCTOR (proxied path e.g. /api/doctor.php)
 * - Reads visit context (pat_type, patvisit_id, patregid) from #wardDropdown option data-*
 * - Updates <select id="แพทย์เจ้าของคนไข้">
 * - Exposes window.updateDoctorFromWardChange() for async WARD populate flows
 * ========================================================================== */
(function DoctorOwnerModule() {
  'use strict';
  var DOCTOR_SELECT_ID = 'แพทย์เจ้าของคนไข้';
  var WARD_SELECT_ID   = 'wardDropdown';

  var DOCTOR_API_URL = (window.CONFIG && window.CONFIG.API_URL_DOCTOR) || '/api/doctor.php';
  var DOCTOR_USE_FORM_URLENC = true;

  function normPatTypeToOI(v) {
    if (v == null) return null;
    var s = String(v).trim().toUpperCase();
    if (s === 'OPD' || s === '10') return 'O';
    if (s === 'IPD' || s === '20') return 'I';
    if (s === 'O' || s === 'I') return s;
    return null;
  }

  function getVisitContextFromWard() {
    var sel = document.getElementById(WARD_SELECT_ID);
    if (!sel || !sel.value) return null;
    var opt = sel.options[sel.selectedIndex];
    if (!opt) return null;

    var pat_type_raw = opt.dataset.patType || opt.getAttribute('data-pat-type');
    var patvisit_id  = opt.dataset.patvisitId || opt.getAttribute('data-patvisit-id');
    var patregid     = opt.dataset.patregId   || opt.getAttribute('data-patreg-id');

    var pattype = normPatTypeToOI(pat_type_raw);
    if (!pattype || !(patvisit_id || patregid)) return null;

    return {
      pattype: pattype,
      patvisitid: patvisit_id ? Number(patvisit_id) : undefined,
      patregid:   patregid    ? Number(patregid)    : undefined
    };
  }

  function renderDoctorLoading() {
    var sel = document.getElementById(DOCTOR_SELECT_ID);
    if (!sel) return;
    sel.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = '';
    opt.textContent = '-- กำลังโหลดแพทย์... --';
    sel.appendChild(opt);
    if (typeof window.$ === 'function') window.$(sel).trigger('change.select2');
  }

  function renderDoctor(name) {
    var sel = document.getElementById(DOCTOR_SELECT_ID);
    if (!sel) return;
    sel.innerHTML = '';
    var opt = document.createElement('option');
    opt.value = name || '';
    opt.textContent = name || '-- ไม่พบแพทย์ --';
    sel.appendChild(opt);
    if (typeof window.$ === 'function') window.$(sel).trigger('change.select2');
  }

  function postForDoctor(url, ctx) {
    var headers = { 'Accept': 'application/json' };
    var body;
    if (DOCTOR_USE_FORM_URLENC) {
      var form = new URLSearchParams();
      form.set('data', JSON.stringify(ctx)); // PHP: $_POST['data']
      body = form.toString();
      headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
    } else {
      body = JSON.stringify({ data: ctx });
      headers['Content-Type'] = 'application/json;charset=UTF-8';
    }
    return fetch(url, {
      method: 'POST',
      headers: headers,
      credentials: 'same-origin',
      body: body
    });
  }

  async function updateDoctorFromWardChange() { console.log('[doctor] update triggered');
    var ctx = getVisitContextFromWard();
    window._doctorDebug = { ctx: ctx, url: DOCTOR_API_URL };
    if (!ctx) { renderDoctor(null); return; }

    renderDoctorLoading();
    try {
      var res = await postForDoctor(DOCTOR_API_URL, ctx);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var j = await res.json();
      var name =
        (j && (j.doctorname || j.doctor_name || j.doc_name || j.name || j.doctor)) ||
        (j && j.data && (j.data.doctorname || j.data.doctor_name || j.data.name)) ||
        (Array.isArray(j) && j.length && (j[0].doctorname || j[0].name)) ||
        null;
      renderDoctor(name || null);
    } catch (e) {
      console.error('[doctor] load failed:', e);
      renderDoctor(null);
    }
  }

  function bindWardToDoctor() {
    var ward = document.getElementById(WARD_SELECT_ID);
    if (!ward) return;
    ward.addEventListener('change', updateDoctorFromWardChange);
    if (window.$) { try { window.$('#wardDropdown').on('select2:select', function(){ updateDoctorFromWardChange(); }); } catch(e){} }
    if (ward.value) { try { updateDoctorFromWardChange(); } catch (e) {} }
  }

  window.updateDoctorFromWardChange = updateDoctorFromWardChange;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindWardToDoctor);
  } else {
    bindWardToDoctor();
  }
})();