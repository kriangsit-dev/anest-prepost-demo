<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>PRE ANESTHETIC RECORD</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">

  <style>
    body {
      background-color: #f5f7fa;
      font-family: 'Kanit', sans-serif;
      font-size: 1rem;
      color: #212529;
      height: 100vh;
      overflow: hidden;
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 0;
    }

    .container {
      max-width: 960px;
      width: 100%;
      background-color: white;
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
      height: 95vh;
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

    .text-section {
      flex: 1;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .preformatted {
      background-color: #ffffff;
      border: 1px solid #ced4da;
      padding: 25px;
      white-space: pre-wrap;
      word-wrap: break-word;
      border-radius: 8px;
      box-shadow: inset 0 1px 4px rgba(0, 0, 0, 0.08);
      font-family: 'Courier New', monospace;
      font-size: 1rem;
      color: #212529;
      line-height: 1.6;
      overflow-y: auto;
      flex: 1;
    }

    .section-title {
      display: block;
      font-weight: bold;
      color: #000;
      font-size: 1.05rem;
      margin: 12px 0 4px 0;
    }

    .top-buttons, .back-button {
      position: absolute;
      top: 15px;
    }

    .top-buttons {
      right: 20px;
    }

    .back-button {
      left: 20px;
    }

    @media (max-width: 768px) {
      .container {
        height: 100vh;
        padding: 20px 15px;
      }

      .top-buttons, .back-button {
        position: static;
        text-align: center;
        margin-bottom: 15px;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="back-button">
      <button type="button" class="btn btn-primary btn-lg" onclick="history.back()">ย้อนกลับ</button>
    </div>

    <div class="top-buttons">
      <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกข้อมูล</button>
    </div>

    <h1>PRE ANESTHETIC RECORD</h1>

    <form id="patientDetailForm" class="text-section">
      <div class="preformatted" id="pre_text_display"></div>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const rawText = sessionStorage.getItem("pre_text") || 'ไม่มีข้อมูล PRE';

      const formatted = rawText.replace(/-{5,}\n\s*(.*?)\s*\n-{5,}/g, (_, title) => {
      const idAttr = title.includes("การประเมินผู้ป่วยก่อนเข้าห้องผ่าตัด") ? ' id="scrollTarget"' : '';
      return `\n<span class="section-title"${idAttr}>${title.trim()}</span>\n--------------------------------------------------------`;
    });


      document.getElementById("pre_text_display").innerHTML = formatted;
    });

    document.getElementById("saveButton").addEventListener("click", function () {
      const recordId = sessionStorage.getItem("record_id"); // ✅ ใช้ sessionStorage แทน getIdFromURL
      if (!recordId) {
        alert("ไม่พบ ID สำหรับการอัปเดตข้อมูล");
        return;
      }

      const data = {};
      for (let i = 0; i < sessionStorage.length; i++) {
        const key = sessionStorage.key(i);
        const value = sessionStorage.getItem(key);
        try {
          data[key] = JSON.parse(value);
        } catch {
          data[key] = value;
        }
      }

      const payload = {
        id: recordId,
        hn: data['hn'] || '',
        an: data['an'] || '',
        name: data['first_name'] || '',
        lastname: data['last_name'] || '',
        age: parseInt(data['age']) || null,
        ward: data['ward'] || '', 
        pre_text: data['pre_text'] || '',
        pre_text_wait: data['pre_text'] || '',
        json_data_PRE: JSON.stringify(data)
      };

      console.log("📦 payload ที่จะส่ง:", payload);

      fetch("EditPT_Presave_data.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
      })
      .then(async (res) => {
        const text = await res.text();
        console.log("🔍 Response จากเซิร์ฟเวอร์:", text);
        try {
          const json = JSON.parse(text);
          return json;
        } catch (e) {
          throw new SyntaxError("Response ไม่ใช่ JSON ที่ถูกต้อง:\n" + text);
        }
      })
      .then(result => {
        if (result.status === "success") {
          // ✅ ล้าง sessionStorage แล้วไปหน้าสำเร็จ
          sessionStorage.clear();
          window.location.href = "../FINAL/final_success_editPre_PT.html";
        } else {
          alert("เกิดข้อผิดพลาด: " + result.message);
        }
      })
      .catch(err => {
        console.error("เกิดข้อผิดพลาดขณะส่งข้อมูล:", err);
        alert("ไม่สามารถส่งข้อมูลได้ กรุณาลองใหม่\n\n" + err.message);
      });
    });

    setTimeout(() => {
      const target = document.getElementById("scrollTarget");
      if (target) {
        target.scrollIntoView({ behavior: "smooth", block: "start" });
      }
    }, 300);
  </script>


  

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
