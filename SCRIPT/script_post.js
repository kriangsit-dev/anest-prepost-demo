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

// ==== LOCK HEADER FIELDS (อ่านได้ แต่แก้ไม่ได้) ====
function lockHeaderFields() {
  // อินพุตข้อความให้ใช้ readOnly เพื่อให้ยังอ่านค่าได้/ส่งต่อได้
  ['first_name','last_name','age','hn','an'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.readOnly = true;               // กันพิมพ์
    el.setAttribute('tabindex','-1'); // กันโฟกัสด้วยคีย์บอร์ด
    el.classList.add('locked-field'); // ใส่โทนสีเทา
  });

  // WARD (select2) ให้ disable ทั้ง select และ UI ของ select2
  const ward = document.getElementById('wardDropdown');
  if (ward) {
    ward.disabled = true;
    try { $(ward).prop('disabled', true).trigger('change.select2'); } catch (_) {}
  }
}

// สไตล์ให้ดูเป็นช่องถูกล็อค
(function injectLockStyle(){
  const css = `
    .locked-field { background: #f5f5f5; cursor: not-allowed; }
    .select2-container--default.select2-container--disabled
      .select2-selection--single {
        background: #f5f5f5; cursor: not-allowed;
      }
  `;
  const s = document.createElement('style');
  s.appendChild(document.createTextNode(css));
  document.head.appendChild(s);
})();

function tryFillWhenReady() {
  if (wardLoaded && formLoaded && formData) {
    fillPreForm(formData);
    lockHeaderFields();   // ← ล็อคหลังกรอก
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

  fetch(`../../HOME/get_post_data.php?id=${id}`)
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
  sessionStorage.setItem("json_data_POST", JSON.stringify(data));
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


  let postTextData =`
NAME:  ${document.getElementById("first_name").value.padEnd(1, ' ')} ${document.getElementById("last_name").value.padEnd(15, ' ')} AGE: ${document.getElementById("age").value.padEnd(1, ' ')} HN: ${document.getElementById("hn").value.padEnd(15, ' ')} AN:  ${document.getElementById("an").value.padEnd(1, ' ')}  
WARD: ${document.getElementById("wardDropdown").value.padEnd(15, ' ')}
                     เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก
Anesthetic technique : 
${getCheckboxText("anesthetic_technique") === "mask" ? "( X ) Mask" : "(  ) Mask"}  ${getCheckboxText("anesthetic_technique") === "ga" ? "( X ) GA" : "(  ) GA"}  ${getCheckboxText("anesthetic_technique") === "sb" ? "( X ) SB" : "(  ) SB"}  ${getCheckboxText("anesthetic_technique") === "tiva" ? "( X ) TIVA" : "(  ) TIVA"}  ${getCheckboxText("anesthetic_technique") === "IV_sedation" ? "( X ) IV sedation" : "(  ) IV sedation"}  ${getCheckboxText("anesthetic_technique") === "bb" ? "( X ) BB" : "(  ) BB"}  ${getCheckboxText("anesthetic_technique") === "combined_ga" ? "( X ) Combined GA" : "(  ) Combined GA"}
${document.getElementById("other_anesthetic_technique").checked ? `( X ) Other : ${getTextValue("other_patient")}` : "(  ) Other"}
Intraopearative evnent : 
${document.getElementById("no_intra").checked ? "( X ) No" : "(  ) No"}  ${document.getElementById("y_intra").checked ? `( X ) Yes : ${getTextValue("y_intra_box")}` : "(  ) Yes ระบุ :"}
PACU event :
${document.getElementById("no_pavu").checked ? "( X ) No" : "(  ) No"}  ${document.getElementById("y_pavu").checked ? `( X ) Yes : ${getTextValue("y_pacu_box")}` : "(  ) Yes ระบุ : "}
Pain Score : 
${getCheckboxText("pain_score") === "0" ? "( X )  0" : "(  )  0"} ${getCheckboxText("pain_score") === "1" ? "( X )  1" : "(  )  1"}  ${getCheckboxText("pain_score") === "2" ? "( X )  2" : "(  )  2"}  ${getCheckboxText("pain_score") === "3" ? "( X )  3" : "(  )  3"}  ${getCheckboxText("pain_score") === "4" ? "( X )  4" : "(  )  4"}  ${getCheckboxText("pain_score") === "5" ? "( X )  5" : "(  )  5"}  ${getCheckboxText("pain_score") === "6" ? "( X )  6" : "(  )  6"}  ${getCheckboxText("pain_score") === "7" ? "( X )  7" : "(  )  7"}  ${getCheckboxText("pain_score") === "8" ? "( X )  8" : "(  )  8"}  ${getCheckboxText("pain_score") === "9" ? "( X )  9" : "(  )  9"}  ${getCheckboxText("pain_score") === "10" ? "( X )  10" : "(  )  10"}
Pain control : 
${document.getElementById("no_pain_control").checked ? "( X ) No" : "(  ) No"}  ${document.getElementById("y_pain_control").checked ? `( X ) Yes = ${getTextValue("pain_control_box")}` : "(  ) Yes"}
        Post anesthesia incidence / complication
                 General concern
${document.getElementById("no_general").checked ? "( X ) No complication" : "(  ) No complication"}  
${document.getElementById("sore_throat").checked ? "( X ) Sore throat  *(ผู้ป่วย complain)" : "(  ) Sore throat  *(ผู้ป่วย complain)"}  
${document.getElementById("hoarseness").checked ? "( X ) Hoarseness" : "(  ) Hoarseness"}  
${document.getElementById("dental_injury").checked ? `( X ) Dental injury ระบุรายละเอียด : ${getTextValue("dental_detail")}` : "(  ) Dental injury ระบุรายละเอียด :"} 
${document.getElementById("ponv").checked ? "( X ) PONV  *(ได้ antiemetic drug >2 dose)" : "(  ) PONV  *(ได้ antiemetic drug >2 dose)"}  
${document.getElementById("severe_pain").checked ? "( X ) Severe pain (Pain score >7)" : "(  ) Severe pain (Pain score >7)"}  
${document.getElementById("awareness").checked ? "( X ) Awareness" : "(  ) Awareness"}  
${document.getElementById("other_general").checked ? `( X ) Other : ${getTextValue("general_other_detail")}` : "(  ) Other" } 
      Concern Related to regional anesthesia
${document.getElementById("no_complicat_c").checked ? "( X ) No complication" : "(  ) No complication"}  
${document.getElementById("n/v").checked ? "( X ) N/V *(ได้ antiemetic drug >2 dose)" : "(  ) N/V *(ได้ antiemetic drug >2 dose)"}  
${document.getElementById("pdph").checked ? "( X ) PDPH" : "(  ) PDPH"}  
${document.getElementById("pruritus").checked ? "( X ) Pruritus" : "(  ) Pruritus"}  
${document.getElementById("urinary_retention").checked ? "( X ) Urinary retention" : "(  ) Urinary retention"}  
${document.getElementById("residual_motor/sensory_block_time").checked ? `( X ) Residual motor/sensory block time = ${document.getElementById("residual_box").value}` : "(  ) Residual motor/sensory block time"}  
${document.getElementById("infection").checked ? "( X ) Infection" : "(  ) Infection"}  
${document.getElementById("hematoma/bruise").checked ? "( X ) Hematoma/bruise" : "(  ) Hematoma/bruise"}  
${document.getElementById("infection2").checked ? "( X ) Infection" : "(  ) Infection"}  
${document.getElementById("possible_nerve_injury").checked ? 
  `( X ) Possible nerve injury = ${document.getElementById("n_possible_nerve_injury").checked ? "( X ) No" : "(  ) No"} ${document.getElementById("#y_possible_nerve_injury").checked ? `( X ) Yes ระบุ = ${document.getElementById("possible_nerve_injury_box").value}` : "(  ) Yes ระบุ"}` : "(  ) Possible nerve injury"}  
${document.getElementById("#other_concern").checked ? `( X ) Other = ${document.getElementById("other_con").value}` : "(  ) Other"}
                Major complications
${document.getElementById("no_complicat_m").checked ? "( X ) No complication" : "(  ) No complication"}  
${document.getElementById("active_massive").checked ? `( X ) Active bleeding/massive bleeding : ${document.getElementById("active_massive_box").value}` : "(  ) Active bleeding / massive bleeding"}  
${document.getElementById("hypoxia").checked ? "( X ) Hypoxia  *(Possitive pressure ventilation)" : "(  ) Hypoxia  *(Possitive pressure ventilation)"}  
${document.getElementById("re_intubation").checked ? `( X ) Re-intubation within 24 hours = ${document.getElementById("re_intubation_box").value}` : "(  ) Re-intubation within 24 hours"}  
${document.getElementById("pulmonary_edema").checked ? `( X ) Pulmonary edema = ${document.getElementById("pulmonary_box").value}` : "(  ) Pulmonary edema"}  
${document.getElementById("perioperative_mi").checked ? `( X ) Perioperative MI = ${document.getElementById("perioperative_mi_box").value}` : "(  ) Perioperative MI"}  
${document.getElementById("perioperative_stroke").checked ? `( X ) Perioperative stroke = ${document.getElementById("perioperative_stroke_box").value}` : "(  ) Perioperative stroke"}  
${document.getElementById("unplanned_admit_icu").checked ? `( X ) Unplanned admit ICU = ${document.getElementById("unplanned_admit_icu_box").value}` : "(  ) Unplanned admit ICU"}  
${document.getElementById("cardiac_arrest").checked ? `( X ) Cardiac arrest = ${document.getElementById("cardiac_arrest_box").value}` : "(  ) Cardiac arrest"}  
${document.getElementById("death_within_24_hours").checked ? `( X ) Death within 24 hours = ${document.getElementById("death_within_24_hours_box").value}` : "(  ) Death within 24 hours"}
                Post anesthetic treatment
การรักษาเพิ่มเติม Notify วิสัญญีแพทย์ : ${document.getElementById("n_notify").checked ? "( X ) No" : "(  ) No"} ${document.getElementById("y_notify").checked ? `( X ) Yes ระบุ : ${getTextValue("y_notify_box")}` : "(  ) Yes ระบุ"}
กิจกรรมพยาบาล/การให้คำแนะนำ : 
${document.getElementById("early_ambulation").checked ? "( X ) แนะนำเรื่อง Early ambulation" : "(  ) แนะนำเรื่อง Early ambulation"}
${document.getElementById("breathhing_exercise").checked ? "( X ) แนะนำผู้ป่วยเรื่อง Breathing exercise" : "(  ) แนะนำผู้ป่วยเรื่อง Breathing exercise"}
${document.getElementById("pain_relief_side_effects").checked ? "( X ) แนะนำผู้ป่วยเรื่อง Pain relief & side effects" : "(  ) แนะนำผู้ป่วยเรื่อง Pain relief & side effects"}
${document.getElementById("post_psycho_support").checked ? "( X ) Psycho support" : "(  ) Psycho support"}
${document.getElementById("แนะนำการปฏิบัติตัวและการให้ข้อมูลหลังให้ยาระงับความรู้สึกแก่ผู่ป่วยและญาติ").checked ? "( X ) แนะนำการปฏิบัติตัวและการให้ข้อมูลหลังให้ยาระงับความรู้สึกแก่ผู่ป่วยและญาติ" : "(  ) แนะนำการปฏิบัติตัวและการให้ข้อมูลหลังให้ยาระงับความรู้สึกแก่ผู่ป่วยและญาติ"}
${document.getElementById("ผู้ป่วย/ญาติรับทราบข้อมูล/เข้าใจบอกการปฏิบัติตัวดูแลตนเองหลังให้ยาระงับความรู้สึกได้").checked ? "( X ) ผู้ป่วย/ญาติรับทราบข้อมูล/เข้าใจบอกการปฏิบัติตัวดูแลตนเองหลังให้ยาระงับความรู้สึกได้" : "(  ) ผู้ป่วย/ญาติรับทราบข้อมูล/เข้าใจบอกการปฏิบัติตัวดูแลตนเองหลังให้ยาระงับความรู้สึกได้"}
${document.getElementById("other_post_anes").checked ? `( X ) Other = ${document.getElementById("other_providing_advice_box").value}` : "(  ) Other"}
ข้อเสนอแนะเพื่อการพัฒนาจากผู้ป่วย : ${getTextValue("comment_from_patient")|| ''}
ผู้เยี่ยม : 
${document.getElementById("anesthesiologist").checked ? "( X ) วิสัญญีแพทย์" : "(  ) วิสัญญีแพทย์"} ${document.getElementById("anesthesia_nurse").checked ? "( X ) วิสัญญีพยาบาล" : "(  ) วิสัญญีพยาบาล"} ${document.getElementById("visit_name").value} วันที่เยี่ยม :${document.getElementById("post_date").value}  เวลา : ${document.getElementById("post_time").value} น.
`; 
// เก็บข้อมูล post_text ใน sessionStorage
sessionStorage.setItem('post_text', postTextData);
// เปลี่ยนหน้าไปยังหน้า view_detail.php
window.location.href = "Preview_Post.php";  // เปลี่ยน URL ให้ตรงกับหน้า view_detail ของคุณ
});





function backToPage(event) {
  console.log("Called backToPage from element:", event.target);

  // Corrected path: Go up two levels from src/PRE/ to project root, then into HOME/search.php
  window.location.href = '../../HOME/table_Post.php'; // ไปที่ search.php จากโฟลเดอร์ src/PRE/
}
    function getQueryParam(param) {
      const urlParams = new URLSearchParams(window.location.search);
      return urlParams.get(param);
  }
    function getQueryParam(param) {
      return new URLSearchParams(window.location.search).get(param) || '';
    }
    
    window.onload = function () {
      const patientData = sessionStorage.getItem('patientData');
      if (patientData) {
        const data = JSON.parse(patientData);
        document.getElementById('first_name').value = data.first_name || '';
        document.getElementById('last_name').value = data.last_name || '';
        document.getElementById('age').value = data.age || '';
        document.getElementById('hn').value = data.hn || '';
        document.getElementById('an').value = data.an || '';
        document.getElementById('ward').value = data.ward || '';
        document.getElementById('sheet').value = data.sheet || '';
        document.getElementById('address').value = data.address || '';
        document.getElementById('visitdatetime').value = data.visitdatetime || '';
      }
      // ล็อคช่องหัวตารางหลังตั้งค่า
      lockHeaderFields();
    };
    function toggleInput(id, show = true) {
      const element = document.getElementById(id);
      if (element) {
        if (show) {
          element.style.display = 'flex'; // ใช้ flexbox สำหรับ inline-input
        } else {
          element.style.display = 'none';
          const input = element.querySelector('input[type="text"], input[type="date"]');
          if (input) {
            input.value = ''; // Clear input when toggling off
          }
        }
      }
    }
    function toggleDate(id) {
      const element = document.getElementById(id);
      const checkbox = document.getElementById('pacCheckbox');
      if (element) {
        element.style.display = checkbox.checked ? 'flex' : 'none'; // ใช้ flexbox
        const input = element.querySelector('input[type="date"]');
        if (!checkbox.checked && input) {
          input.value = '';
        }
      }
    }
    function uncheckOther(idToUncheck) {
      const checkbox = document.getElementById(idToUncheck);
      if (checkbox) {
        checkbox.checked = false;
        const relatedInputId = idToUncheck.replace('yes', '').replace('no', '') + 'Other';
        const relatedInput = document.getElementById(relatedInputId);
        if (relatedInput) {
          relatedInput.style.display = 'none';
          const inputField = relatedInput.querySelector('input[type="text"], input[type="date"]');
          if (inputField) {
            inputField.value = '';
          }
        }
      }
    }
    function uncheckMultiple(idsToUncheck) {
      idsToUncheck.forEach(id => {
        const element = document.getElementById(id);
        if (element) {
          if (element.type === 'checkbox') {
            element.checked = false;
          } else { // Assume it's an input container (inline-input)
            element.style.display = 'none';
            const inputField = element.querySelector('input[type="text"], input[type="date"]');
            if (inputField) {
              inputField.value = '';
            }
          }
        }
      });
    }
    function toggleSmokingAlcohol(checkedId, uncheckedId, inputNames) {
      const checkedCheckbox = document.getElementById(checkedId);
      const uncheckedCheckbox = document.getElementById(uncheckedId);
      const inputContainer = document.getElementById(checkedId.replace('No', 'Yes').replace('alcoholNo', 'alcoholYes').replace('smokingNo', 'smokingYes'));
      if (checkedCheckbox.checked) {
        if (uncheckedCheckbox) {
          uncheckedCheckbox.checked = false;
        }
        if (inputContainer && checkedId.includes('yes')) {
          inputContainer.style.display = 'flex'; // ใช้ flexbox
        } else if (inputContainer && checkedId.includes('no')) {
          inputContainer.style.display = 'none';
          inputNames.forEach(name => {
            const input = document.querySelector(`input[name="${name}"]`);
            if (input) input.value = '';
          });
        }
      } else {
        if (inputContainer) {
          inputContainer.style.display = 'none';
          inputNames.forEach(name => {
            const input = document.querySelector(`input[name="${name}"]`);
            if (input) input.value = '';
          });
        }
      }
    }
    function calculateBMI() {
      const weightInput = document.querySelector('input[name="bw"]');
      const heightInput = document.querySelector('input[name="height"]');
      const bmiInput = document.querySelector('input[name="bmi"]');
      const weight = parseFloat(weightInput.value);
      const height = parseFloat(heightInput.value);
      if (isNaN(weight) || isNaN(height) || height === 0) {
        bmiInput.value = '';
        return;
      }
      const heightInMeters = height / 100;
      const bmi = weight / (heightInMeters * heightInMeters);
      bmiInput.value = bmi.toFixed(2);
    }
    // Initialize state for checkboxes and inputs on page load
    document.addEventListener('DOMContentLoaded', (event) => {
      // Logic for PAC checkbox
      const pacCheckbox = document.getElementById('pacCheckbox');
      if (pacCheckbox && pacCheckbox.checked) {
        document.getElementById('pacDateContainer').style.display = 'flex';
      }
      // Logic for Other Location checkbox
      const otherLocationCheckbox = document.getElementById('otherCheckboxLocation');
      if (otherLocationCheckbox && otherLocationCheckbox.checked) {
        document.getElementById('otherLocationInput').style.display = 'flex';
      }
      // Other Service Type checkbox
      const otherServiceCheckbox = document.getElementById('otherCheckboxService');
      if (otherServiceCheckbox && otherServiceCheckbox.checked) {
        document.getElementById('otherServiceInput').style.display = 'flex';
      }
      // Other Service checkbox (under Service section)
      const otherService2Checkbox = document.getElementById('otherCheckBox2');
      if (otherService2Checkbox && otherService2Checkbox.checked) {
        document.getElementById('otherServiceInput2').style.display = 'flex';
      }
      // Underlying disease
      const yesUnderlying = document.getElementById('yesUnderlying');
      if (yesUnderlying && yesUnderlying.checked) {
        document.getElementById('underlyingDiseaseOther').style.display = 'flex';
      }
      // Current medication
      const yesMedication = document.getElementById('yesMedication');
      if (yesMedication && yesMedication.checked) {
        document.getElementById('currentMedicationOther').style.display = 'flex';
      }
      // Allergy
      const yesAllergy = document.getElementById('yesAllergy');
      if (yesAllergy && yesAllergy.checked) {
        document.getElementById('allergyOther').style.display = 'flex';
      }
      // Previous anesthesia
      const yesPreviousAnesthesia = document.getElementById('yesPreviousAnesthesia');
      if (yesPreviousAnesthesia && yesPreviousAnesthesia.checked) {
        document.getElementById('previousAnesthesiaOther').style.display = 'flex';
      }
      // Complication
      const yesComplication = document.getElementById('yesComplication');
      if (yesComplication && yesComplication.checked) {
        document.getElementById('complicationOther').style.display = 'flex';
      }
      // Motion Sickness
      const yesMotionSickness = document.getElementById('yesMotionSickness');
      if (yesMotionSickness && yesMotionSickness.checked) {
        document.getElementById('motionSicknessOther').style.display = 'flex';
      }
      // Smoking
      const yesSmoking = document.getElementById('yesSmoking');
      if (yesSmoking && yesSmoking.checked) {
        document.getElementById('smokingYes').style.display = 'flex';
      }
      // Alcohol
      const yesAlcohol = document.getElementById('yesAlcohol');
      if (yesAlcohol && yesAlcohol.checked) {
        document.getElementById('alcoholYes').style.display = 'flex';
      }
      // CXR
      const cxrAbnormalCheckbox = document.getElementById('cxrAbnormalCheckbox');
      if (cxrAbnormalCheckbox && cxrAbnormalCheckbox.checked) {
        document.getElementById('cxrAbnormalInput').style.display = 'flex';
      }
      // EKG
      const ekgAbnormalCheckbox = document.getElementById('ekgAbnormalCheckbox');
      if (ekgAbnormalCheckbox && ekgAbnormalCheckbox.checked) {
        document.getElementById('ekgAbnormalInput').style.display = 'flex';
      }
      // Other Plan
      const otherPlanCheckbox = document.getElementById('otherPlanCheckbox');
      if (otherPlanCheckbox && otherPlanCheckbox.checked) {
        document.getElementById('otherPlanInput').style.display = 'flex';
      }
      // Bleeding Concern
      const bleedingConcernCheckbox = document.getElementById('bleedingConcernCheckbox');
      if (bleedingConcernCheckbox && bleedingConcernCheckbox.checked) {
        document.getElementById('bleedingConcernInput').style.display = 'flex';
      }
      // Airway Abnormal
      const airwayAbnormalCheckbox = document.getElementById('airwayAbnormalCheckbox');
      if (airwayAbnormalCheckbox && airwayAbnormalCheckbox.checked) {
        document.getElementById('airwayAbnormalInput').style.display = 'flex';
      }
      // Heart Abnormal
      const heartAbnormalCheckbox = document.getElementById('heartAbnormalCheckbox');
      if (heartAbnormalCheckbox && heartAbnormalCheckbox.checked) {
        document.getElementById('heartAbnormalInput').style.display = 'flex';
      }
      // Lungs Abnormal
      const lungsAbnormalCheckbox = document.getElementById('lungsAbnormalCheckbox');
      if (lungsAbnormalCheckbox && lungsAbnormalCheckbox.checked) {
        document.getElementById('lungsAbnormalInput').style.display = 'flex';
      }
      // Abdomen Abnormal
      const abdomenAbnormalCheckbox = document.getElementById('abdomenAbnormalCheckbox');
      if (abdomenAbnormalCheckbox && abdomenAbnormalCheckbox.checked) {
        document.getElementById('abdomenAbnormalInput').style.display = 'flex';
      }
      // Extremities Abnormal
      const extremitiesAbnormalCheckbox = document.getElementById('extremitiesAbnormalCheckbox');
      if (extremitiesAbnormalCheckbox && extremitiesAbnormalCheckbox.checked) {
        document.getElementById('extremitiesAbnormalInput').style.display = 'flex';
      }
      // Neuro Abnormal
      const neuroAbnormalCheckbox = document.getElementById('neuroAbnormalCheckbox');
      if (neuroAbnormalCheckbox && neuroAbnormalCheckbox.checked) {
        document.getElementById('neuroAbnormalInput').style.display = 'flex';
      }
      // Other Tech
      const otherTechCheckbox = document.getElementById('otherTechCheckbox');
      if (otherTechCheckbox && otherTechCheckbox.checked) {
        document.getElementById('otherTechInput').style.display = 'flex';
      }
      // Teeth Abnormal
      const teethAbnormalCheckbox = document.getElementById('teethAbnormalCheckbox');
      if (teethAbnormalCheckbox && teethAbnormalCheckbox.checked) {
        document.getElementById('teethAbnormalInput').style.display = 'flex';
      }
      // Expected Airway Details
      const expectedAirwayYes = document.getElementById('expectedAirwayYes');
      if (expectedAirwayYes && expectedAirwayYes.checked) {
        document.getElementById('expectedAirwayDetails').style.display = 'flex';
      }
    });
    // onclick funtion
    function onlyOne(clicked) {
    const group = clicked.dataset.group;
    const checkboxes = document.querySelectorAll(`input[data-group="${group}"]`);

    checkboxes.forEach(cb => {
        if (cb !== clicked) cb.checked = false;
    });
    // ซ่อนทุก target ในกลุ่มก่อน
    checkboxes.forEach(cb => {
        const targetId = cb.dataset.target;
        if (targetId) {
            document.getElementById(targetId).style.display = 'none';
        }
    });
    // ถ้ามี target และถูกเลือก ให้แสดง
    if (clicked.checked && clicked.dataset.target) {
        document.getElementById(clicked.dataset.target).style.display = 'block';
    }
}
function multicheck(checkbox) {
    const targetSelector = checkbox.getAttribute("data-target");
    if (!targetSelector) return;
    const target = document.querySelector(targetSelector);
    if (!target) return;
    const group = checkbox.getAttribute("data-group");
    if (!group) return;
    // ยกเลิกช่อง NO หากมีการเลือกอื่น
    const noBox = document.querySelector(`input[name="${group}"][value="no"]`);
    if (noBox && noBox.checked) {
        noBox.checked = false;
    }
    // ตรวจสอบว่าควรแสดง input หรือไม่
    const related = document.querySelectorAll(`input[name="${group}"][data-target="${targetSelector}"]`);
    const anyChecked = Array.from(related).some(cb => cb.checked);
    target.style.display = anyChecked ? "block" : "none";
    if (!anyChecked) {
        const inputs = target.querySelectorAll("input, textarea");
        inputs.forEach(input => input.value = "");
    }
}
function clearGroup(checkbox) {
    if (!checkbox.checked) return;
    const group = checkbox.getAttribute("data-group");
    if (!group) return;
    const checkboxes = document.querySelectorAll(`input[name="${group}"]`);
    checkboxes.forEach(cb => {
        if (cb !== checkbox) cb.checked = false;
    });
    // ซ่อน input ที่เกี่ยวข้อง
    const targets = document.querySelectorAll(`input[name="${group}"][data-target]`);
    targets.forEach(cb => {
        const targetSelector = cb.getAttribute("data-target");
        const target = document.querySelector(targetSelector);
        if (target) {
            target.style.display = "none";
            const inputs = target.querySelectorAll("input, textarea");
            inputs.forEach(input => input.value = "");
        }
    });
}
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
  if (!checkbox.checked) return; // ถ้าไม่ได้ติ๊กไว้ ไม่ต้องทำอะไร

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
            el.querySelectorAll('input, textarea, select').forEach(input => {
              if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = false;
              } else {
                input.value = '';
              }
            });
          }
        });
      }
    }
  });

  // แสดง target ของ checkbox ที่ถูกเลือก (ถ้ามี)
  const showTargets = checkbox.dataset.target;
  if (showTargets) {
    showTargets.split(',').forEach(id => {
      const el = document.getElementById(id.trim());
      if (el) {
        el.style.display = 'block';
      }
    });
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