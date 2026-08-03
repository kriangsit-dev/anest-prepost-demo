<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRE ANESTHETIC RECORD</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">

  <style>
    body { 
      background-color: #f5f7fa;
      font-family: 'Kanit', sans-serif; 
      font-size: 1rem;
      color: #212529;
      min-height: 100vh;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .container {
      max-width: 960px;
      width: 100%;
      background: white;
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.12);
      min-height: 95vh;
      display: flex;
      flex-direction: column;
      position: relative;
    }
    h1 {
      font-size: 1.75rem;
      font-weight: 700;
      color: #007bff;
      text-align: center;
      margin-bottom: 20px;
    }
    .text-section { flex: 1; display: flex; flex-direction: column; }
    .preformatted {
      background: #fff;
      border: 1px solid #ced4da;
      padding: 25px;
      white-space: pre-wrap;
      word-wrap: break-word;
      border-radius: 8px;
      box-shadow: inset 0 1px 4px rgba(0,0,0,0.08);
      font-family: 'Courier New', monospace;
      font-size: 1rem;
      color: #212529;
      line-height: 1.6;
      overflow-y: auto;
      flex: 1;
    }
    .section-title { font-weight: bold; color: #000; font-size: 1.05rem; margin: 12px 0 4px 0;}
    .top-buttons, .back-button { position: absolute; top: 15px;}
    .top-buttons { right: 20px; display: flex; gap: 10px;}
    .back-button { left: 20px;}

    /* ------ PRINT -------- */
    @media print {
      @page { size: A4; margin: 0.2in; }
      body, html {
        width: 100% !important; height: 100% !important;
        background: white !important; margin: 0 !important;
        overflow: visible !important;
      }
      body {
        font-family: 'Courier New', monospace !important;
        font-size: 11px !important;
        color: #000 !important;
      }
      .container {
        max-width: none !important;
        width: 100% !important;
        min-height: auto !important;
        border-radius: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        background: white !important;
      }
      h1 {
        font-size: 17px !important;
        margin-bottom: 12px !important;
        color: #000 !important;
        text-align: center !important;
        page-break-after: avoid !important;
      }
      .top-buttons, .back-button, .no-print { display: none !important; }
      .preformatted {
        border: none !important; box-shadow: none !important; padding: 0 !important;
        font-size: 11px !important; color: #000 !important; background: white !important;
        font-family: 'Courier New', monospace !important;
        line-height: 1.25 !important;
        overflow: visible !important; height: auto !important; margin: 0 !important;
      }
      .section-title {
        font-size: 12px !important;
        color: #000 !important;
        font-weight: bold !important;
        margin: 6px 0 4px 0 !important;
        page-break-after: avoid !important;
      }
      .content-section { margin-bottom: 10px !important; padding-bottom: 6px !important; }
      .spacing-section { margin: 8px 0 !important; }
    }
    @media (max-width: 768px) {
      .container { min-height: 100vh; padding: 20px 15px;}
      .top-buttons, .back-button { position: static; text-align: center; margin-bottom: 15px; }
      .top-buttons { display: flex; justify-content: center; gap: 10px;}
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="back-button no-print">
      <button type="button" class="btn btn-primary btn-lg" onclick="history.back()">ย้อนกลับ</button>
    </div>
    <div class="top-buttons no-print">
      <!-- <button type="button" class="btn btn-success btn-lg" id="printButton">🖨️ พิมพ์</button> -->
      <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกข้อมูล</button>
    </div>
    <h1>PRE ANESTHETIC RECORD</h1>
    <form id="patientDetailForm" class="text-section">
      <div class="preformatted" id="pre_text_display"></div>
    </form>
  </div>

  <script>
    // แปลงข้อความสำหรับแสดง
    document.addEventListener('DOMContentLoaded', () => {
      const rawText = sessionStorage.getItem("pre_text") || 'ไม่มีข้อมูล PRE';
      const formatted = rawText
        .replace(/={60,}/g, '================================================================')
        .replace(/-{5,}\n\s*(.*?)\s*\n-{5,}/g, (_, title) => {
          return `\n<div class="content-section"><span class="section-title">${title.trim()}</span>\n================================================================`;
        })
        .replace(/\n{2,}/g, '\n<div class="spacing-section"></div>\n')
        .replace(/^\s+|\s+$/g, '')
        .split('\n')
        .map(line => {
          if (line.includes('================================================================')) {
            return line + '</div>';
          }
          return line; 
        })
        .join('\n');
      document.getElementById("pre_text_display").innerHTML = formatted;
    });

    // ปุ่มบันทึก: ส่ง sessionStorage ทั้งหมด + ฟิลด์ที่ต้องการไปยัง Presave_data.php
    document.getElementById("saveButton").addEventListener("click", function () {
      const data = {};
      for (let i = 0; i < sessionStorage.length; i++) {
        const key = sessionStorage.key(i);
        const value = sessionStorage.getItem(key);
        try { data[key] = JSON.parse(value); }
        catch { data[key] = value; }
      }

      // เตรียม payload → data_anes
      const payload = {
        hn: data['hn'] || '',
        an: data['an'] || '', 
        name: data['first_name'] || '',
        lastname: data['last_name'] || '',
        age: data['age'] || '',
        ward: data['wardDropdown'] || data['ward'] || '',
        pre_text: data['pre_text'] || '',
        json_data_PRE: JSON.stringify(data),

        // ⬇⬇⬇ เพิ่ม 5 ฟิลด์ที่ต้องบันทึกลง data_anes ตาม mapping
        pat_type: data['pat_type'] || '',           // → flag_type
        locationid: data['locationid'] || null,     // → locationid
        patvisit_id: data['patvisit_id'] || null,   // → patvisitid
        patregid: data['patregid'] || null,         // → patregid
        visitdatetime: data['visitdatetime'] || ''  // → visitdate (DATETIME)
      };

      fetch("Presave_data.php", { 
        method: "POST",
        headers: { "Content-Type": "application/json" }, 
        body: JSON.stringify(payload)
      })
      .then(async (res) => {
        const text = await res.text();
        try { return JSON.parse(text); }
        catch { throw new SyntaxError("Response ไม่ใช่ JSON ที่ถูกต้อง:\n" + text); }
      })
      .then(result => {
        if (result.status === "success") {
          sessionStorage.clear();
          window.location.href = "../FINAL/final_success.html";
        } else {
          alert("เกิดข้อผิดพลาด: " + result.message);
        }
      })
      .catch(err => {
        console.error("เกิดข้อผิดพลาดขณะส่งข้อมูล:", err);
        alert("ไม่สามารถส่งข้อมูลได้ กรุณาลองใหม่\n\n" + err.message);
      });
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
