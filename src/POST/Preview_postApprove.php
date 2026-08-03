<?php
include __DIR__ . '/../../LOGIN/db.php';

$id = $_GET['id'] ?? null;
$post_text = 'ไม่มีข้อมูล POST';

if ($id) {
    $stmt = $pdo->prepare(
        "SELECT post_text FROM data_anes WHERE id = :id AND post_text IS NOT NULL AND post_text != ''"
    );
    $stmt->execute([':id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        $post_text = $data['post_text'];
        echo "<script>
            sessionStorage.setItem('post_text', " . json_encode($data['post_text']) . ");
            sessionStorage.setItem('record_id', " . json_encode($id) . ");
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>POST ANESTHETIC RECORD</title>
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
      align-items: flex-start; /* แก้ไข: ให้เนื้อหาเริ่มจากด้านบน */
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
      margin: 20px auto; /* แก้ไข: จัดกึ่งกลางคอนเทนเนอร์ */
      box-sizing: border-box;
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
    .section-title { font-weight: bold; color: #000; font-size: 1.05rem; margin: 12px 0 4px 0; }
    .content-section { margin-bottom: 10px !important; padding-bottom: 6px !important; }
    .spacing-section { margin: 8px 0 !important; }
    
    /* แก้ไขการแสดงผลสำหรับปุ่มด้านบน */
    .header-buttons {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    .top-buttons {
      display: flex;
      gap: 10px;
    }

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
      .header-buttons, .no-print { display: none !important; }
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

    /* Responsive สำหรับจอเล็กลง (tablet + mobile) */
    @media (max-width: 768px) {
      .container {
        min-height: 100vh;
        padding: 15px 10px;
      }

      h1 {
        font-size: 1.5rem;
      }

      .preformatted {
        font-size: 0.875rem;
        padding: 15px;
      }

      .section-title {
        font-size: 1rem;
      }

      .header-buttons {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
      }

      .top-buttons {
        flex-direction: column;
        gap: 10px;
        width: 100%;
      }

      .back-button .btn,
      .top-buttons .btn {
        width: 100%;
        font-size: 0.95rem;
        padding: 0.6rem 1rem;
      }
    }

    /* Responsive สำหรับมือถือจอเล็กมาก */
    @media (max-width: 480px) {
      .container {
        padding: 10px 15px;
        margin: 10px;
        min-height: auto;
      }
      h1 {
        font-size: 1.25rem;
      }
      .preformatted {
        padding: 10px;
        font-size: 0.8rem;
      }
      .back-button .btn,
      .top-buttons .btn {
        font-size: 0.85rem;
        padding: 0.5rem 0.75rem;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header-buttons no-print">
      <div class="back-button">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.location.href='../../HOME/table_Post_approve.php'">ย้อนกลับ</button>
      </div>
      <div class="top-buttons">
        <button type="button" class="btn btn-success btn-lg" id="printButton">🖨️ พิมพ์</button>
        <button type="button" class="btn btn-primary btn-lg" id="saveButton">บันทึกส่งPPK11</button>
      </div>
    </div>
    <h1>POST ANESTHETIC RECORD</h1>
    <form id="patientDetailForm" class="text-section">
      <div class="preformatted" id="post_text_display"></div>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const rawText = sessionStorage.getItem("post_text") || 'ไม่มีข้อมูล POST';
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
      document.getElementById("post_text_display").innerHTML = formatted;
    });

    document.getElementById("printButton").addEventListener("click", function() {
      if (confirm("พร้อมพิมพ์เอกสารหรือไม่?")) {
        window.print();
      }
    });

    document.getElementById("saveButton").addEventListener("click", function () {
      const post_text = sessionStorage.getItem('post_text') || '';
      const record_id = sessionStorage.getItem('record_id') || '';
      if (!record_id) {
        alert("ไม่พบ ID ข้อมูล");
        return;
      }
      const apiURL = window.CONFIG.API_URL_PRE; // แก้ไข: API URL อาจต้องเป็นของ POST
      fetch(apiURL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ data: post_text })
      })
      .then(response => {
        if (!response.ok) throw new Error("HTTP error " + response.status);
        return response.json();
      })
      .then(result => {
        if (result.Message && result.Message.includes("success")) {
          return fetch("update_status.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: record_id })
          });
        } else {
          throw new Error("API ไม่ตอบกลับ success");
        }
      })
      .then(res => res.json())
      .then(updateRes => {
        if (updateRes.status === "success") {
          sessionStorage.clear();
          window.location.href = "../FINAL/final_success_approve.html";
        } else {
          alert("บันทึก API สำเร็จแต่ไม่สามารถอัปเดตสถานะ: " + updateRes.message);
        }
      })
      .catch(error => {
        console.error("Error:", error);
        alert("เกิดข้อผิดพลาด: " + error.message);
      });
    });
  </script>
  <script src="../PRE/config.js.php"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>