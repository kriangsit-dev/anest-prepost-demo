<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>รายละเอียดผู้ป่วย</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
  <style>
    body {
      background-color: #f5f7fa;
      font-family: 'Kanit', sans-serif;
      font-size: 0.9rem;
    }

    .container {
      max-width: 1250px;
      background-color: white;
      padding: 50px 20px;
      border-radius: 10px;
      box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
      margin-top: 40px;
      position: relative;
    }

    h1 {
      font-size: 1.8rem;
      font-weight: 600;
      color: #007bff;
      text-align: center;
      margin-bottom: 25px;
    }

    .text-container {
      display: flex;
      justify-content: space-between;
      gap: 20px;
      flex-wrap: wrap;
    }

    .text-section {
      flex: 1;
      min-width: 48%;
      display: flex;
      flex-direction: column;
      padding: 15px;
      border-radius: 8px;
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
    }

    .text-section .detail-label {
      font-weight: 600;
      font-size: 1.1rem;
      color: #007bff;
      margin-bottom: 10px;
      text-align: center;
    }

    .text-section .detail-content {
      white-space: pre-wrap;
      word-wrap: break-word;
      padding: 10px;
      font-size: 0.95rem;
      color: #333;
      background-color: white;
      border-radius: 6px;
      box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.08);
      max-height: 430px;
      overflow-y: auto;
      flex-grow: 1;
    }

    .top-buttons {
      position: absolute;
      top: 15px;
      right: 20px;
      display: flex;
      gap: 8px;
    }

    .back-button {
      position: absolute;
      top: 15px;
      left: 20px;
    }

    @media (max-width: 768px) {
      .text-container {
        flex-direction: column;
      }

      .top-buttons, .back-button {
        position: static;
        margin-bottom: 15px;
        text-align: center;
      }

      .container {
        padding: 15px 10px;
        margin-top: 20px;
      }

      .text-section {
        min-width: 100%;
      }
    }
  </style>

</head>
<body onload="checkScrollTarget()">

<div class="container">
  <!-- ปุ่มย้อนกลับ -->
  <div class="back-button">
    <button type="button" class="btn btn-primary btn-lg" id="backButton" onclick="history.back()">ย้อนกลับ</button>
  </div>

  <!-- ปุ่มบันทึก -->
  <div class="top-buttons">
    <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกข้อมูล</button>
  </div>

  <h1>รายละเอียดผู้ป่วย</h1>

  <form id="patientDetailForm">
    <div class="text-container">
      <!-- กล่อง PRE -->
      <div class="text-section">
        <span class="detail-label">PRE ANESTHETIC RECORD</span>
        <div class="detail-content" id="pre_text"></div>
      </div>

      <!-- กล่อง POST -->
      <div class="text-section">
        <span class="detail-label">POST ANESTHETIC RECORD</span>
        <div class="detail-content" id="post_text"></div>
      </div>
    </div>
  </form>
</div>

<script>
  // โหลดข้อมูลจาก sessionStorage
  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('pre_text').textContent = sessionStorage.getItem("pre_text") || 'ไม่มีข้อมูล PRE';
    document.getElementById('post_text').textContent = sessionStorage.getItem("post_text") || 'ไม่มีข้อมูล POST';
  });

  // ฟังก์ชันบันทึกข้อมูล
  document.getElementById("saveButton").addEventListener("click", function () {
    const data = {
      hn: sessionStorage.getItem('hn') || '',
      an: sessionStorage.getItem('an') || '',
      name: sessionStorage.getItem('first_name') || '',
      lastname: sessionStorage.getItem('last_name') || '',
      age: sessionStorage.getItem('age') || '',
      ward: sessionStorage.getItem('ward') || '',
      pre_text: sessionStorage.getItem('pre_text') || '',
      post_text: sessionStorage.getItem('post_text') || ''
    };

    // ส่งข้อมูลไปยังเซิร์ฟเวอร์
    fetch("Postsave_data.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
      if (result.status === "success") {
        sessionStorage.clear(); // ล้างข้อมูลใน sessionStorage
        // เปลี่ยนหน้าไปยัง final_success.html
        window.location.href = "../FINAL/final_success.html"; 
      } 
    })
    .catch(error => {
      console.error("Error:", error);
      // ไม่แสดงข้อความแจ้งเตือนใดๆ
    });
  });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // lock scroll down
function checkScrollTarget() {
  const params = new URLSearchParams(window.location.search);
  const targetId = params.get("scroll");
  if (targetId) {
    const el = document.getElementById(targetId);
    if (el) {
      el.scrollIntoView({ behavior: "smooth" });
    }
  }
}
</script>
</body>
</html>
