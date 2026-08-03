// --- Robust fetch with retry/backoff (handles 5xx like 502) ---
async function fetchWithRetry(url, opts={}, { retries=2, baseDelay=300 } = {}) {
  let attempt = 0, lastErr = null;
  while (attempt <= retries) {
    try {
      const res = await fetch(url, opts);
      if (!res.ok) {
        const err = new Error(`HTTP ${res.status}`);
        err.status = res.status;
        throw err;
      }
      return await res.json();
    } catch (e) {
      lastErr = e;
      // Only retry on network errors or 5xx
      const status = e && e.status;
      if (attempt === retries || (status && status < 500)) break;
      const delay = baseDelay * Math.pow(2, attempt) + Math.floor(Math.random()*100);
      await new Promise(r => setTimeout(r, delay));
      attempt++;
    }
  }
  throw lastErr || new Error('Network error');
}

// ===== CONFIG LOADER =====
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

// === Global cache for filtered lab results ===
const cachedLabResults = {
  CBC: [],
  PLT: [],
  Cr: []
};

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

// === ฟังก์ชันล้าง dropdown ทั้งหมด ===
function clearAllDropdowns(message = '...รอโหลดข้อมูล...') {
  const dropdownIds = [
    'CBC_date', 'PLT_date', 'Cr_date', 'inr_date', 'na_date',
    'k_date', 'cl_date', 'hco3_date', 'bun_date'
  ];
  dropdownIds.forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.innerHTML = '';
      const noOpt = document.createElement('option');
      noOpt.text = message;
      noOpt.disabled = true;
      noOpt.selected = true;
      el.appendChild(noOpt);
    }
  });
}

// === ฟังก์ชันหลัก โหลด lab dropdown ===
async function loadDropdownOnly(hn) {
  // ล้าง cache ก่อนโหลดข้อมูลใหม่
  cachedLabResults.CBC = [];
  cachedLabResults.PLT = [];
  cachedLabResults.Cr = [];

  // ล้าง dropdown ก่อน โดยบอกสถานะรอโหลดข้อมูล
  clearAllDropdowns('...รอโหลดข้อมูล...');

  try {
    const cfg = await loadConfigIfNeeded();
    const apiUrlLab = cfg.API_URL_LAB || '/api/lab.php';
    const payload = { data: { hn: hn } };

    const labRes = await fetch(apiUrlLab, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const labJson = await labRes.json();
    const labData = labJson.data;
    if (!labData) {
      throw new Error('ไม่มีข้อมูล lab');
    }

    // แยกข้อมูลแต่ละกลุ่มออกมา
    const hbHctData = extractHbHctFromCBC(labData.CBC);
    const pltData = extractPltFromCBC(labData.CBC);
    const crData = extractCrData(labData.Cr);

    // เก็บผลแลปที่กรองไว้ใน cache
    cachedLabResults.CBC = hbHctData;
    cachedLabResults.PLT = pltData;
    cachedLabResults.Cr = crData;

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
      if (labKey === 'CBC') entries = cachedLabResults.CBC;
      else if (labKey === 'PLT') entries = cachedLabResults.PLT;
      else if (labKey === 'Cr') entries = cachedLabResults.Cr;
      else entries = labData[labKey];

      const selectId = labKey + '_date';
      const inputId = labMapping[labKey];
      const selectEl = document.getElementById(selectId);
      const inputEl = document.getElementById(inputId);
      if (!selectEl || !inputEl) return; // ถ้าไม่มี element ก็ข้าม

      selectEl.innerHTML = '';

      if (!entries || entries.length === 0) {
        const noOpt = document.createElement('option');
        noOpt.text = 'ไม่มีข้อมูล';
        noOpt.disabled = true;
        noOpt.selected = true;
        selectEl.appendChild(noOpt);
        return;
      }

      // เรียงจากใหม่ → เก่า
      entries.sort((a, b) => new Date(b.resultdatetime) - new Date(a.resultdatetime));

      entries.forEach((item, index) => {
        const date = item.resultdatetime.split('T')[0];
        const time = item.resultdatetime.split('T')[1].split('.')[0];
        const opt = document.createElement('option');
        opt.value = `${index}`; // ใช้ index อ้างอิง cachedLabResults
        if (labKey === 'CBC') {
          opt.text = `${date} ${time} (${item.displayText})`;
        } else {
          opt.text = `${date} ${time} (${item.valuecode}${item.unitresult ? ' ' + item.unitresult : ''})`;
        }
        selectEl.appendChild(opt);
      });

      // ถ้ามีค่าใน input อยู่แล้ว ให้ตั้งค่า dropdown ให้ตรงค่า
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

      // listener กดดีเลือ dropdown
      selectEl.addEventListener('change', e => {
        const selectedIndex = e.target.value;
        const selectedData = cachedLabResults[labKey]?.[selectedIndex];
        console.log(`User selected from ${labKey}:`, selectedData);
        // สามารถใช้งาน selectedData ต่อได้ตามต้องการ
      });
    });

  } catch (err) {
    console.error('Failed to load dropdown from API:', err);
    // กรณี error ล้าง dropdown และแสดงข้อความ ไม่มีข้อมูล
    clearAllDropdowns('ไม่มีข้อมูล');
  }
}

// === คำนวณ BMI ===
function calculateBMI() {
  const weightElement = document.getElementById('weightInput');
  const heightElement = document.getElementById('heightInput');
  const bmiInput = document.getElementById('bmiOutput');

  if (!weightElement || !heightElement || !bmiInput) {
    console.warn('BMI calculation failed: Missing input elements.');
    return;
  }

  const weight = parseFloat(weightElement.value);
  const height = parseFloat(heightElement.value);

  if (!isNaN(weight) && !isNaN(height) && weight > 0 && height > 0) {
    const heightInMeters = height / 100;
    const bmi = weight / (heightInMeters * heightInMeters);
    const bmiFixed = bmi.toFixed(2);
    bmiInput.value = bmiFixed;
    sessionStorage.setItem('bmi', bmiFixed);
  } else {
    bmiInput.value = '';
    sessionStorage.removeItem('bmi');
  }
}

// ฟังก์ชันย้อนกลับหน้า
function backToPage(event) {
  window.location.href = '../../HOME/table.php';
}

function getIdFromURL() {
  const params = new URLSearchParams(window.location.search);
  return params.get('id');
}

function fillPreForm(data) {
  console.log("fillPreForm ถูกเรียกด้วย:", data);
  for (const key in data) {
    const value = data[key];
    const elements = document.getElementsByName(key);
    if (!elements || elements.length === 0) {
      console.warn(`ไม่พบ element ที่มี name = "${key}" (ค่าคือ "${value}")`);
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

// กรองเฉพาะ key ที่ตรงกับ name ในฟอร์มเท่านั้น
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

// รายชื่อฟิลด์ lab สำหรับโหลด dropdown วันที่แลป
const labFields = ['CBC', 'PLT', 'Cr', 'INR', 'Na', 'K', 'Cl', 'HCO3', 'BUN'];

// ฟังก์ชันนี้เรียก fill form และโหลด lab dropdown ได้เมื่อพร้อมแล้ว
function tryFillWhenReady() {
  if (wardLoaded && formLoaded && formData) {
    fillPreForm(formData);

    // โหลด dropdown แลปสำหรับแต่ละฟิลด์โดยใช้ HN
    const hnToLoad = formData.hn || sessionStorage.getItem('hn') || '';
    if (hnToLoad) {
      loadDropdownOnly(hnToLoad);
    }

    // คำนวณ BMI กรณีข้อมูลเพียงพอ
    const weightEl = document.getElementById("weightInput");
    const heightEl = document.getElementById("heightInput");
    const bmiEl = document.getElementById("bmiOutput");

    if (weightEl && heightEl && bmiEl) {
      calculateBMI();
    } else {
      console.warn("BMI calculation skipped: Missing input elements in DOM.");
    }
  }
}

// === ChatGPT patch: pat type setter & auto-detect flags ===
window.__ANEST_AUTO_DETECT_RELOAD = false;
function setPatTypeAndButton(patId){
  try {
    patId = String(patId || '10');
    window.currentPatTypeId = patId;
    var btn = document.getElementById('patTypeBtn');
    if (btn) btn.textContent = (patId === '20') ? 'IPD' : 'OPD';
  } catch(_e){}
}

// === ChatGPT patch: ward helpers ===
(function() {
  try {
    if (!window.__ANEST_WARD_HELPERS__) {
      window.__ANEST_WARD_HELPERS__ = true;
      window.__ANEST_normWardName = function(s) {
        return String(s || '').replace(/\s+/g,' ').replace(/\u00a0/g,' ').trim();
      };
      window.__ANEST_preselectWard = async function(items) {
        try {
          if (!Array.isArray(items) || !items.length) return;
          var ddl = document.getElementById('wardDropdown');
          if (!ddl) return;
          var selOpt = ddl.options[ddl.selectedIndex] || null;
          var shownText = selOpt ? selOpt.text : '';
          var shownVal  = selOpt ? String(selOpt.value) : '';
          var targetId  = String(sessionStorage.getItem('locationid') || '').trim();
          var targetName = window.__ANEST_normWardName(sessionStorage.getItem('ward') || '');
          var match = null;
          if (targetId) match = items.find(function(x){return String(x.id)===targetId;}) || null;
          if (!match && shownVal && items.some(function(x){return String(x.id)===shownVal;})) {
            match = items.find(function(x){return String(x.id)===shownVal;}) || null;
          }
          if (!match && shownText) {
            var n = window.__ANEST_normWardName(shownText);
            match = items.find(function(x){return window.__ANEST_normWardName(x.name)===n;}) || null;
          }
          if (!match && targetName) {
            match = items.find(function(x){return window.__ANEST_normWardName(x.name)===targetName;}) || null;
          }
          if (match) {
            ddl.value = String(match.id);
            window.__WARD_LAST_ITEMS = items;
            if (window.$) window.$('#wardDropdown').trigger('change.select2');
            sessionStorage.setItem('locationid', String(match.id));
            sessionStorage.setItem('ward', window.__ANEST_normWardName(match.name));
          }
        } catch(_e) { console.warn('preselect ward failed', _e); }
      };
    }
  } catch(_e) {}
})();

// ===== UNIFIED WARD LOADER (Updated to match script_pre.js) =====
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
      templateSelection: function(option){
        if (option && option.newTag) return option.text;
        try {
          var t = (option && option.text) ? String(option.text) : '';
          var tmp = document.createElement('span');
          tmp.innerHTML = (typeof formatWard==='function') ? formatWard(option) : t;
          var label = tmp.querySelector ? (tmp.querySelector('.label') ? tmp.querySelector('.label').textContent : '') : '';
          if (label) return label;
          var m = t.match(/(.*?)(?:\s+)?\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}$/);
          return (m ? m[1] : t).trim();
        } catch(_) { return (option && option.text) || ''; }
      }
    });
  }

  // Read CONFIG
  let cfg = null;
  try { cfg = await loadConfigIfNeeded(); } catch (e) {}

  // Use CONFIG endpoints (should point to PHP proxy paths like /api/*.php)
  const EP_VISIT_LOC     = (cfg && cfg.API_URL_PAT)   || '/api/pat.php';
  const EP_WARD_BY_LOCID = (cfg && cfg.API_URL_LOCATION) || '/api/location.php';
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
      if (typeof itemMap !== 'undefined' && itemMap[id]) {
        const meta = itemMap[id];
        if (meta.pat_type    != null) opt.setAttribute('data-pat-type', meta.pat_type);
        if (meta.patvisit_id != null) opt.setAttribute('data-patvisit-id', meta.patvisit_id);
        if (meta.patregid    != null) opt.setAttribute('data-patreg-id', meta.patregid);
      }
      if (date) opt.setAttribute('data-date', date);
      $ddl.append(opt);
    });
    window.__WARD_LAST_ITEMS = items;
    $ddl.trigger("change.select2");
    try { if (window.updateDoctorFromWardChange) window.updateDoctorFromWardChange(); } catch(e) {}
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
    showMsg("(กำลังโหลดวอร์ด...)");

    try {
      const direct = await fetchWardsByPatType(currentPatTypeId);
      if (direct.length) { 
        var _items = direct.map(x => ({...x, date:''})); 
        fillDdl(_items); 
        await (window.__ANEST_preselectWard ? window.__ANEST_preselectWard(_items) : Promise.resolve()); 
        return; 
      }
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
            var metaPack = { id: key, name, date: dateText, pat_type: (meta && (meta.pat_type || meta.pattypeid || meta.pattype)) || null, patvisit_id: meta && (meta.patvisit_id || meta.visitid) || null, patregid: meta && (meta.patregid || meta.regid) || null };
            wardMap.set(key, metaPack);
            try { itemMap[key] = metaPack; } catch(e) {}
          }
        });
      }

      const items = [...wardMap.values()].sort((a, b) => a.name.localeCompare(b.name, 'th'));
      if (!items.length) { showMsg("(ไม่พบวอร์ดของประเภททีเลือก)"); return; }
      fillDdl(items);
      try { if (window.updateDoctorFromWardChange) window.updateDoctorFromWardChange(); } catch(e) {}
      await (window.__ANEST_preselectWard ? window.__ANEST_preselectWard(items) : Promise.resolve());
      await (typeof maybeDetectAndReload==="function" ? maybeDetectAndReload() : Promise.resolve());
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
      await loadWards();
    });
  }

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

  // Make loadWards globally available
  window.loadWards = loadWards;

  // === เริ่มต้นโหลดข้อมูล ward ===
  wardLoaded = true;
  
  // โหลดข้อมูลฟอร์มตาม id ใน URL
  const id = getIdFromURL();
  if (id) {
    fetch(`../../HOME/get_pre_data.php?id=${id}`)
      .then(res => res.json())
      .then(result => {
        if (result.status === "success" && result.data) {
          const raw = result.data;
          
          // Debug: แสดงข้อมูลดิบที่ได้จาก API
          console.log("Raw data from API:", raw);
          console.log("flag_type value:", raw.flag_type);
          
          // รวม json_data_PRE + ข้อมูลชั้นนอก
          const merged = {
            ...(raw.json_data_PRE || {}),
            ...raw
          };
          const sanitized = sanitizeFormData(merged);
          console.log("ข้อมูลหลัง merge + sanitize:", sanitized);
          
          // ตรวจสอบและตั้งค่าประเภทผู้ป่วยจาก flag_type
          if (raw.flag_type) {
            const flagType = String(raw.flag_type).toUpperCase().trim();
            console.log("Processing flag_type:", flagType);
            
            if (flagType === 'I') {
              currentPatTypeId = '20'; // IPD
              const patBtn = document.getElementById("patTypeBtn");
              if (patBtn) {
                patBtn.textContent = 'IPD';
                console.log("ตั้งค่าปุ่มเป็น IPD");
              }
            } else if (flagType === 'O') {
              currentPatTypeId = '10'; // OPD  
              const patBtn = document.getElementById("patTypeBtn");
              if (patBtn) {
                patBtn.textContent = 'OPD';
                console.log("ตั้งค่าปุ่มเป็น OPD");
              }
            } else {
              console.log("flag_type ไม่ตรงกับ I หรือ O:", flagType);
            }
          } else {
            console.log("ไม่พบ flag_type ในข้อมูล");
            // ลองหาจากชื่ออื่นที่อาจจะใช้
            const alternativeKeys = ['flag_type', 'patient_type', 'pat_type', 'type'];
            for (const key of alternativeKeys) {
              if (raw[key]) {
                console.log(`Found alternative key '${key}':`, raw[key]);
                break;
              }
            }
          }
          
          sessionStorage.setItem("record_id", raw.id);
          sessionStorage.setItem("hn", sanitized.hn || '');
          sessionStorage.setItem("an", sanitized.an || '');
          sessionStorage.setItem("flag_type", raw.flag_type || ''); // เก็บ flag_type ด้วย
          formData = sanitized;
          formLoaded = true;
          tryFillWhenReady();
        } else {
          console.log("API response error:", result);
          alert(result.message || "ไม่พบข้อมูลสำหรับ ID นี้");
          formLoaded = true;
          tryFillWhenReady();
        }
      })
      .catch(err => {
        console.error("โหลดข้อมูลจากฐานไม่สำเร็จ:", err);
        formLoaded = true;
        tryFillWhenReady();
      });
  } else {
    formLoaded = true;
    tryFillWhenReady();
  }

  // --- restore BMI ถ้ามีใน sessionStorage (กรณี reload page หรือ back)
  const bmi = sessionStorage.getItem("bmi");
  const bmiInput = document.getElementById("bmiOutput");
  if (bmi && bmiInput) {
    bmiInput.value = bmi;
  }

  // --- ผู้ event น้ำหนัก/ส่วนสูงทุกครั้งที่เปลี่ยน
  document.getElementById("weightInput")?.addEventListener("input", calculateBMI);
  document.getElementById("heightInput")?.addEventListener("input", calculateBMI);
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

  // เก็บ JSON ทั้งหมดลงในคีย์เดียว
  sessionStorage.setItem("json_data_PRE", JSON.stringify(data));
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
Rate: ${document.getElementById("rate").value || ''}ml/hr เหลือ: ${document.getElementById("เหลือ").value || ''}ml Site: ${getTextValue("site") || ''}
V/S BP: ${document.getElementById("bp_v/s").value || ''}mmHg HR: ${document.getElementById("hr_v/s").value || ''}bpm RR: ${document.getElementById("rr_v/s").value || ''}bpm SpO2: ${document.getElementById("spo2_v/s").value || ''}%
ผู้บันทึก: ${document.getElementById("save").value || ''} วันที่: ${document.getElementById("date").value || ''} เวลา: ${document.getElementById("time").value || ''}น.
`;

sessionStorage.setItem("pre_text", preTextData);
window.location.href = "Preview_edit.php";
});

// Update showWMsg function to match the new pattern
function showWMsg(message) {
  if (window.$) {
    const $ddl = $("#wardDropdown");
    $ddl.empty().append(`<option value="">${message}</option>`).trigger("change.select2");
  } else {
    const dropdown = document.getElementById("wardDropdown");
    if (dropdown) {
      dropdown.innerHTML = '';
      const option = document.createElement("option");
      option.text = message;
      option.value = '';
      option.disabled = true;
      option.selected = true;
      dropdown.appendChild(option);
      // Update Select2 if available
      try {
        if (typeof jQuery !== 'undefined' && $.fn.select2) {
          $(dropdown).select2({
            placeholder: message,
            allowClear: true,
            width: 'resolve'
          });
          $(dropdown).trigger('change');
        }
      } catch (e) {
        console.warn('Select2 update failed:', e);
      }
    }
  }
}

// Function to toggle the display of an input element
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
const otherConbox = document.getElementById('other_conbox');

// Event Listener for the main checkbox: "Possible nerve injury"
if (possibleNerveInjuryCheckbox) {
  possibleNerveInjuryCheckbox.addEventListener('change', function() {
      if (this.checked) {
          toggleInput('possiblebox', true);
          toggleInput('n_possiblebox', false);
      } else {
          toggleInput('possiblebox', false);
          toggleInput('n_possiblebox', true);
          toggleInput('other_conbox', false);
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

// onclick script for button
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
      label.innerHTML = label.innerHTML.replace('( X )', '(  )').replace('(  )', '(  )');
    }
  });

  // แสดง input ที่ถูกเลือก
  const target = clicked.getAttribute('data-target');
  if (clicked.checked && target) {
    const el = document.getElementById(target);
    if (el) el.style.display = 'block';
  }

  // เปลี่ยน label ของ checkbox ที่ถูกคลิกให้เป็น ( X )
  const label = document.querySelector(`label[for="${clicked.id}"]`);
  if (label) {
    label.innerHTML = label.innerHTML.replace('(  )', '( X )').replace('( X )', '( X )');
  }

  console.log("คุณเลือก:", clicked.value || label.textContent.trim());
}

// multicheck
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

document.addEventListener('DOMContentLoaded', () => {
    // เพิ่ม Event Listener เพื่อบันทึกข้อมูลลง sessionStorage เมื่อมีการเปลี่ยนแปลง
    const formInputs = document.querySelectorAll('.patient-record-section input, .patient-record-section textarea');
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


/* =========================
 * WARD ↔ OPD/IPD (append-safe)
 * วางต่อท้ายไฟล์เดิมได้เลย
 * ========================= */
(function () {
  if (window.__WARD_PATTYPE_GLUE__) return;
  window.__WARD_PATTYPE_GLUE__ = true;

  // ---------- Utils ----------
  // fetch JSON แบบกัน timeout และ parse error
  window.safeFetchJson ??= async function safeFetchJson(url, opts = {}, timeoutMs = 12000) {
    const ctrl = new AbortController();
    const t = setTimeout(() => ctrl.abort(), timeoutMs);
    try {
      const res = await fetch(url, { ...opts, signal: ctrl.signal });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const ct = res.headers.get('content-type') || '';
      if (!/json/i.test(ct)) throw new Error('Upstream ตอบไม่ใช่ JSON');
      return await res.json();
    } finally {
      clearTimeout(t);
    }
  };

  // set ปุ่ม OPD/IPD จาก flag ('I'|'O'|'IPD'|'OPD'|'20'|'10')
  window.setPatTypeFromFlag ??= function setPatTypeFromFlag(flagOrLabel) {
    const btn = document.getElementById('patTypeBtn');
    if (!btn) return;

    const s = String(flagOrLabel || '').toUpperCase().trim();
    const isIPD = (s === 'I' || s === 'IPD' || s === '20');
    const label = isIPD ? 'IPD' : 'OPD';

    // รองรับทั้งปุ่มที่มี/ไม่มี span ภายใน
    const span = btn.querySelector('#patTypeText');
    if (span) { span.textContent = label; }
    else { btn.textContent = label; }

    btn.dataset.pattypid = isIPD ? '20' : '10';
    try { sessionStorage.setItem('pat_type', label); } catch {}
  };

  // เติม options ให้ <select id="wardDropdown"> พร้อม data-flag-type
  window.renderWardOptions ??= function renderWardOptions(list) {
    const sel = document.getElementById('wardDropdown');
    if (!sel) return;

    sel.innerHTML = '<option value=\"\">-- เลือกหรือค้นหา WARD --</option>';

    (list || []).forEach(w => {
      const opt = document.createElement('option');

      // รองรับหลายฟิลด์ตามที่ระบบคุณส่งมา
      const id = w.locationid ?? w.id ?? w.loc_id ?? '';
      const title = (w.ward ?? w.name ?? w.ward_name ?? '').trim();
      const visit = (w.visitdate ?? w.visit_time ?? '').toString().trim();
      const flag = (w.flag_type ??
                    (String(w.pat_type || '').toUpperCase() === 'IPD' ? 'I' : 'O'));

      opt.value = String(id);
      opt.textContent = (visit ? `${title} ${visit}` : title).trim();
      opt.dataset.flagType = (flag === 'I' ? 'I' : 'O');   // normalize
      opt.dataset.pattypid = (flag === 'I') ? '20' : '10';
      sel.appendChild(opt);
    });

    // ถ้ามี select2 ให้ sync UI
    if (window.jQuery && window.$ && $.fn.select2 && $(sel).data('select2')) {
      $(sel).trigger('change.select2');
    }
  };

  // รอให้ <select> มี option พร้อมใช้งาน
  function waitForWardOptions(timeoutMs = 8000) {
    const start = Date.now();
    return new Promise((resolve, reject) => {
      (function loop() {
        const sel = document.getElementById('wardDropdown');
        if (sel && sel.options && sel.options.length > 1) return resolve(sel);
        if (Date.now() - start > timeoutMs) return reject(new Error('waitForWardOptions timeout'));
        setTimeout(loop, 80);
      })();
    });
  }

  // เลือก option โดย locationid และทริกเกอร์ change (รวม select2)
  async function selectWardByLocationId(locationid) {
    if (locationid == null || locationid === '') return;
    const sel = await waitForWardOptions().catch(() => null);
    if (!sel) return;

    const opt = [...sel.options].find(o => o.value == String(locationid));
    if (opt) {
      sel.value = opt.value;
      if (window.jQuery && window.$ && $.fn.select2 && $(sel).data('select2')) {
        $(sel).trigger('change.select2');
      } else {
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
  }

  // ฟังก์ชันหลัก: รับ row จากฐาน แล้วอัปเดต UI ให้ตรง
  window.applyDbRowToUI ??= async function applyDbRowToUI(row) {
    if (!row) return;

    // 1) ปุ่มตาม flag จากฐาน
    const dbFlag = row.flag_type || row.pat_type || '';
    if (dbFlag) setPatTypeFromFlag(dbFlag);

    // 2) เลือกวอร์ดตาม locationid
    await selectWardByLocationId(row.locationid);

    // 3) เผื่อ option ไม่มี data-flag-type ย้ำด้วย flag จากฐานอีกครั้ง
    if (dbFlag) setPatTypeFromFlag(dbFlag);

    // 4) เก็บเมตา
    try {
      sessionStorage.setItem('locationid', row.locationid ?? '');
      sessionStorage.setItem('flag_type', String(dbFlag).toUpperCase());
    } catch {}
  };

  // ผูก change ของ ward → สลับปุ่มอัตโนมัติ
  function bindWardChangeOnce() {
    const sel = document.getElementById('wardDropdown');
    if (!sel || sel.__BOUND_FLAGTYPE__) return;
    sel.__BOUND_FLAGTYPE__ = true;

    sel.addEventListener('change', (e) => {
      const opt = e.target.selectedOptions?.[0];
      if (!opt) return;
      const flag = opt.dataset.flagType; // 'I' | 'O'
      if (flag) setPatTypeFromFlag(flag);

      try {
        sessionStorage.setItem('locationid', opt.value || '');
        sessionStorage.setItem('ward_text', opt.textContent || '');
        sessionStorage.setItem('flag_type', flag || '');
      } catch {}
    });
  }

  // ตัวช่วยโหลดรายการวอร์ดจาก API (ใช้ CONFIG ถ้ามี)
  window.loadWardsFromApi ??= async function loadWardsFromApi() {
    try {
      const url =
        (window.CONFIG?.BACKEND_LOCATION_URL) ||
        (window.CONFIG?.API_URL_LOCATION) ||
        '/api/locationwithpattype'; // ปรับเป็น proxy ของคุณ
      const data = await safeFetchJson(url);
      renderWardOptions(Array.isArray(data?.data) ? data.data : (data || []));
    } catch (err) {
      console.error('โหลด WARD ล้มเหลว:', err);
    }
  };

  // init เมื่อ DOM พร้อม
  function init() {
    bindWardChangeOnce();

    // ถ้าใช้ select2 ให้เซ็ต width = style (กันกว้างเพี้ยน)
    if (window.jQuery && window.$ && $.fn.select2) {
      const $sel = $('#wardDropdown');
      if ($sel.length && !$sel.data('select2')) {
        try { $sel.select2({ width: 'style' }); } catch {}
      }
    }

    // กรณีหน้าเพิ่งเปิดและมีค่า sessionStorage (จากครั้งก่อน)
    const ssFlag = sessionStorage.getItem('flag_type');
    const ssLoc  = sessionStorage.getItem('locationid');
    if (ssFlag) setPatTypeFromFlag(ssFlag);

    // ถ้ามี locationid ใน session ให้เลือกให้ด้วยเมื่อ options พร้อม
    if (ssLoc) { selectWardByLocationId(ssLoc); }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
/* ===== Prefer pat_type (IPD/OPD) over flag_type (I/O) ===== */
(function () {
  // normalize → 'IPD' | 'OPD'  (รับ I/O, 10/20, ipd/opd ได้หมด)
  function toPatType(v) {
    const s = String(v ?? '').trim().toUpperCase();
    if (s === 'IPD' || s === '20' || s === 'I') return 'IPD';
    return 'OPD'; // default
  }

  // 1) ตั้งค่าปุ่มจาก "pat_type เป็นหลัก"
  window.setPatTypeFromFlag = function setPatTypeFromFlag(typeOrFlag) {
    const btn = document.getElementById('patTypeBtn');
    if (!btn) return;

    const patType = toPatType(typeOrFlag); // << ใช้ pat_type ก่อน/แปลงจาก flag ได้
    // ปุ่มของคุณไม่มี <span id="patTypeText"> แล้ว จึงเขียนตรงๆ
    btn.textContent = patType;
    btn.dataset.pattypid = (patType === 'IPD') ? '20' : '10';
    try { sessionStorage.setItem('pat_type', patType); } catch {}
  };

  // 2) เรนเดอร์ option ของวอร์ดให้ตั้ง dataset.patType เป็นหลัก (และพก flagType ไว้เผื่อ)
  window.renderWardOptions = function renderWardOptions(list) {
    const sel = document.getElementById('wardDropdown');
    if (!sel) return;

    sel.innerHTML = '<option value="">-- เลือกหรือค้นหา WARD --</option>';

    (list || []).forEach(w => {
      const opt = document.createElement('option');
      const id    = w.locationid ?? w.id ?? w.loc_id ?? '';
      const title = (w.ward ?? w.name ?? w.ward_name ?? '').trim();
      const visit = (w.visitdate ?? w.visit_time ?? '').toString().trim();
      const patT  = toPatType(w.pat_type ?? w.flag_type); // << อิง pat_type ก่อน

      opt.value = String(id);
      opt.textContent = (visit ? `${title} ${visit}` : title).trim();
      opt.dataset.patType   = patT;                           // 'IPD' | 'OPD'
      opt.dataset.flagType  = (patT === 'IPD' ? 'I' : 'O');   // เผื่อโค้ดส่วนอื่นยังใช้
      opt.dataset.pattypid  = (patT === 'IPD') ? '20' : '10';
      sel.appendChild(opt);
    });

    // ถ้าใช้ select2 ให้ sync
    if (window.jQuery && $.fn.select2 && $(sel).data('select2')) {
      $(sel).trigger('change.select2');
    }
  };

  // 3) change ของ WARD → อ่านจาก dataset.patType เป็นหลัก
  (function bindWardChange() {
    const sel = document.getElementById('wardDropdown');
    if (!sel || sel.__BOUND_PATTYPE__) return;
    sel.__BOUND_PATTYPE__ = true;

    sel.addEventListener('change', (e) => {
      const opt = e.target.selectedOptions?.[0];
      if (!opt) return;

      const patT = opt.dataset.patType || opt.dataset.flagType; // pat_type ก่อน
      window.setPatTypeFromFlag(patT);

      try {
        sessionStorage.setItem('locationid', opt.value || '');
        sessionStorage.setItem('ward_text', opt.textContent || '');
        sessionStorage.setItem('pat_type', toPatType(patT));
      } catch {}
    });
  })();

  // 4) apply จากฐาน: ใช้ row.pat_type ก่อน, ถ้าไม่มีค่อย fallback ไป flag_type
  window.applyDbRowToUI = async function applyDbRowToUI(row) {
    if (!row) return;

    const patT = row.pat_type || row.flag_type;  // << pat_type ก่อน
    if (patT) window.setPatTypeFromFlag(patT);

    // เลือก WARD ตาม locationid (รอ options พร้อม)
    async function waitOptions(ms=8000){
      const st=Date.now();
      return new Promise((res,rej)=>{(function loop(){
        const sel=document.getElementById('wardDropdown');
        if (sel && sel.options && sel.options.length>1) return res(sel);
        if (Date.now()-st>ms) return rej(new Error('timeout'));
        setTimeout(loop,80);
      })();});
    }
    const sel = await waitOptions().catch(()=>null);
    if (sel && row.locationid!=null) {
      const opt = [...sel.options].find(o=>o.value==String(row.locationid));
      if (opt) {
        sel.value = opt.value;
        if (window.jQuery && $.fn.select2 && $(sel).data('select2')) {
          $(sel).trigger('change.select2');
        } else {
          sel.dispatchEvent(new Event('change', { bubbles:true }));
        }
      }
    }

    // ย้ำอีกครั้งด้วย pat_type จากฐาน (กัน option ไม่มี data)
    if (patT) window.setPatTypeFromFlag(patT);

    try {
      sessionStorage.setItem('locationid', row.locationid ?? '');
      sessionStorage.setItem('pat_type', toPatType(patT));
    } catch {}
  };

  // 5) เผื่อคุณมีปุ่มเมนูให้เลือกเอง (OPD/IPD) → ให้เซ็ตตาม pat_type ด้วย
  document.getElementById('patTypeMenu')?.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-pattypid]');
    if (!a) return;
    e.preventDefault();
    const patT = (a.dataset.pattypid === '20') ? 'IPD' : 'OPD';
    window.setPatTypeFromFlag(patT);
  });
})();


/* ===== Hard Init for IPD/OPD button ===== */
(function(){
  function toLabel(v){
    const s = String(v ?? '').trim().toUpperCase();
    if (s==='I' || s==='IPD' || s==='20') return 'IPD';
    if (s==='O' || s==='OPD' || s==='10') return 'OPD';
    return '';
  }
  window.setPatTypeFromFlag = window.setPatTypeFromFlag || function(v){
    const btn = document.getElementById('patTypeBtn');
    if (!btn) return;
    const label = toLabel(v) || 'OPD';
    const span = btn.querySelector('#patTypeText');
    if (span) span.textContent = label; else btn.textContent = label;
    btn.dataset.pattypid = (label==='IPD')?'20':'10';
    try{ sessionStorage.setItem('pat_type', label);}catch{}
  };

  // 1) Hook fillPreForm (called in your logs) to set button immediately
  if (!window.__HOOKED_FILL_PREFORM__) {
    window.__HOOKED_FILL_PREFORM__ = true;
    const _fill = window.fillPreForm;
    window.fillPreForm = function(data){
      // call original first
      const r = (typeof _fill==='function') ? _fill.apply(this, arguments) : undefined;
      try {
        const label = toLabel(data?.flag_type) || toLabel(data?.pat_type);
        if (label) window.setPatTypeFromFlag(label);
      } catch {}
      return r;
    };
  }

  // 2) Also hook hydrateFromDbRow if it exists
  if (!window.__HOOKED_HYDRATE__) {
    window.__HOOKED_HYDRATE__ = true;
    const _hyd = window.hydrateFromDbRow;
    window.hydrateFromDbRow = function(row){
      const r = (typeof _hyd==='function') ? _hyd.apply(this, arguments) : undefined;
      try {
        const label = toLabel(row?.flag_type) || toLabel(row?.pat_type);
        if (label) window.setPatTypeFromFlag(label);
      } catch {}
      return r;
    };
  }

  // 3) Fallback after DOM ready: try session/selected option
  function forceOnce(){
    const btn = document.getElementById('patTypeBtn');
    const span = btn?.querySelector('#patTypeText');
    if (!btn || !span) return;
    if (span.textContent && span.textContent.trim().length) return; // already set

    // try from selected ward option
    const sel = document.getElementById('wardDropdown');
    let label = '';
    if (sel && sel.selectedOptions && sel.selectedOptions[0]) {
      const opt = sel.selectedOptions[0];
      const f = opt.dataset.flagType;
      label = toLabel(f);
    }
    // session fallback
  }

  if (document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded', ()=>setTimeout(forceOnce, 0), {once:true});
  } else {
    setTimeout(forceOnce, 0);
  }
})();
/* ==== Hook console.log: use 'Found alternative key pat_type' to set the button ==== */
(function () {
  // แปลงค่าให้เป็น 'IPD' | 'OPD'
  function toLabel(v) {
    const s = String(v ?? '').trim().toUpperCase();
    if (s === 'I' || s === 'IPD' || s === '20') return 'IPD';
    if (s === 'O' || s === 'OPD' || s === '10') return 'OPD';
    return '';
  }

  // ตั้งปุ่ม (ไม่เขียน sessionStorage)
  window.setPatTypeFromFlag = function (v) {
    const btn = document.getElementById('patTypeBtn');
    if (!btn) return;
    const label = toLabel(v) || 'OPD';
    const span = btn.querySelector('#patTypeText');
    if (span) span.textContent = label; else btn.textContent = label;
    btn.dataset.pattypid = (label === 'IPD') ? '20' : '10';
  };

  if (!window.__HOOK_PATTYPE_LOG__) {
    window.__HOOK_PATTYPE_LOG__ = true;
    const _log = console.log.bind(console);
    console.log = function (...args) {
      try {
        const msg = (args[0] || '').toString();
        if (msg.includes("Found alternative key 'pat_type'")) {
          let val = '';
          for (let i = 1; i < args.length; i++) {
            const a = args[i];
            if (typeof a === 'string') { val = a; break; }
            if (a && typeof a === 'object' && ('pat_type' in a)) { val = a.pat_type; break; }
          }
          if (toLabel(val)) { window.setPatTypeFromFlag(val); }
        }
      } catch {}
      return _log(...args);
    };
  }
})();
/* === Patch: stop writing flag_type to sessionStorage === */
(function () {
  // ฟังก์ชันช่วยแปลงค่าเป็น 'IPD' / 'OPD'
  function toLabel(v) {
    const s = String(v ?? '').trim().toUpperCase();
    if (s === 'I' || s === 'IPD' || s === '20') return 'IPD';
    if (s === 'O' || s === 'OPD' || s === '10') return 'OPD';
    return 'OPD'; // default
  }

  // override setter: ไม่บันทึก flag_type ลง sessionStorage แล้ว
  window.setPatTypeFromFlag = function (v) {
    const btn = document.getElementById('patTypeBtn');
    if (!btn) return;

    const label = toLabel(v);
    const span = btn.querySelector('#patTypeText');
    if (span) span.textContent = label;
    else btn.textContent = label;

    btn.dataset.pattypid = (label === 'IPD') ? '20' : '10';
    // ❌ ไม่เขียน sessionStorage.setItem('flag_type', ...)
  };

  // patch applyDbRowToUI ให้เรียก setter ใหม่โดยไม่บันทึก flag_type
  const _apply = window.applyDbRowToUI;
  window.applyDbRowToUI = async function (row) {
    if (typeof _apply === 'function') {
      try { await _apply(row); } catch {}
    }
    if (!row) return;
    const f = row.flag_type || row.pat_type;
    if (f) window.setPatTypeFromFlag(f);
  };

  // patch event ของ dropdown ให้ไม่เขียน flag_type
  const sel = document.getElementById('wardDropdown');
  if (sel && !sel.__NOFLAGPATCH__) {
    sel.__NOFLAGPATCH__ = true;
    sel.addEventListener('change', (e) => {
      const opt = e.target.selectedOptions?.[0];
      if (!opt) return;
      const f = opt.dataset.flagType || opt.dataset.patType;
      if (f) window.setPatTypeFromFlag(f);
    });
  }
})();
/* ===== WARD preview & auto-sync without re-click IPD/OPD ===== */
(function () {
  // ใช้ element เดิมที่โชว์ชื่อวอร์ด (แก้ให้ตรง id ของคุณ)
  function updateWardPreview(text) {
    const el = document.getElementById('wardFill') || document.getElementById('ward_text');
    if (!el) return;
    if ('value' in el) el.value = text || '';
    else el.textContent = text || '';
  }

  // เมื่อ "เลือกจริง" → อัปเดตพรีวิว + ปุ่ม IPD/OPD อัตโนมัติ
  $('#wardDropdown').on('select2:select', function (e) {
    const text = e.params?.data?.text || '';
    updateWardPreview(text);

    const el = e.params?.data?.element; // <option>
    const f = el?.dataset?.flagType || el?.dataset?.patType || '';
    if (f) window.setPatTypeFromFlag?.(f); // ไม่แตะ sessionStorage
  });

  // ขณะเปิดดรอปดาวน์: พรีวิวชื่อรายการที่ "กำลังไฮไลต์/ชี้" แม้ยังไม่เลือก
  $('#wardDropdown').on('select2:open', function () {
    // 1) เมาส์ชี้ผลลัพธ์
    const $results = $('.select2-results__options');
    $results.off('.wardpreview');
    $results.on('mouseenter.wardpreview mousemove.wardpreview', '.select2-results__option[aria-selected]', function () {
      const text = $(this).text().trim();
      updateWardPreview(text);
    });
  });

  // 2) ใช้คีย์ลูกศรเลื่อนรายการ (ไฮไลต์เปลี่ยน) → พรีวิวทันที
  $('#wardDropdown').on('select2:highlight', function (e) {
    const text = e.params?.data?.text || '';
    updateWardPreview(text);
  });

  // 3) เปิดหน้ามาครั้งแรก ถ้ามีค่าเลือกอยู่แล้วให้พรีวิวด้วย
  $(function () {
    const $sel = $('#wardDropdown');
    const txt = $sel.find('option:selected').text().trim();
    if (txt) updateWardPreview(txt);
  });
})();