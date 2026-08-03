<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>POST ANESTHETIC RECORD</title> 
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
    <!-- ปุ่มย้อนกลับ -->
    <div class="back-button">
      <button type="button" class="btn btn-primary btn-lg" onclick="history.back()">ย้อนกลับ</button>
    </div>

    <!-- ปุ่มบันทึก -->
    <div class="top-buttons">
      <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกข้อมูล</button>
    </div>

    <h1>POST ANESTHETIC RECORD</h1>

    <form id="patientDetailForm" class="text-section">
      <div class="preformatted" id="post_text_display"></div>
    </form>
  </div>

  <script>
    function getQueryParam(name) {
      const url = new URL(window.location.href);
      return url.searchParams.get(name);
    }

    function escapeHTML(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    }

    function formatPostText(raw) {
      const safe = escapeHTML(raw);
      return safe.replace(/-{5,}\n\s*(.*?)\s*\n-{5,}/g, (_, title) => {
        return `\n<span class="section-title">${escapeHTML(title.trim())}</span>\n--------------------------------------------------------`;
      });
    }

    document.addEventListener('DOMContentLoaded', () => {
      const rawText = sessionStorage.getItem("post_text") || 'ไม่มีข้อมูล POST';
      document.getElementById("post_text_display").innerHTML = formatPostText(rawText);
    });

    document.getElementById("saveButton").addEventListener("click", function () {
      let recordId = sessionStorage.getItem("record_id");
      if (!recordId) {
        recordId = getQueryParam('id');
      }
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
        ward: data['wardDropdown'] || data['ward'] || '',
        post_text: data['post_text'] || '',
        json_data_POST: JSON.stringify(data)
      }; 

      console.log("📦 payload:", payload);

      fetch("Postsave_data.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify(payload)
      })
      .then(async (res) => {
        const text = await res.text();
        console.log("🔍 RAW Response:", text);
        try {
          return JSON.parse(text);
        } catch (e) {
          throw new SyntaxError("Response ไม่ใช่ JSON ที่ถูกต้อง:\n" + text);
        }
      })
      .then(result => {
        if (result.status === "success") {
          sessionStorage.clear();
          window.location.href = "../FINAL/final_success_Post.html";
        } else {
          alert("เกิดข้อผิดพลาด: " + (result.message || 'ไม่ทราบสาเหตุ'));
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
