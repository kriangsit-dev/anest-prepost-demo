<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $citizen_id = trim($_POST['citizen_id'] ?? '');
    $dob        = $_POST['dob'] ?? '';
    $password   = trim($_POST['password'] ?? ''); // Trim password as well
    $password2  = trim($_POST['password2'] ?? '');

    if ($first_name === '' || $last_name === '' || $citizen_id === '' || $dob === '' || $password === '' || $password2 === '') {
        $errors[] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } elseif (!preg_match('/^\d{13}$/', $citizen_id)) {
        $errors[] = 'เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก';
    } elseif ($password !== $password2) {
        $errors[] = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
    } elseif (strlen($password) < 4) {
        $errors[] = 'รหัสผ่านต้องมีความยาวอย่างน้อย 4 ตัวอักษร';
    }
    else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE citizen_id = ?');
        $stmt->execute([$citizen_id]);
        if ($stmt->fetch()) {
            $errors[] = 'เลขบัตรประชาชนนี้ถูกใช้ไปแล้ว';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (first_name, last_name, citizen_id, dob, password_hash, is_active, is_approved) VALUES (?, ?, ?, ?, ?, 1, 0)'
            );
            if ($insert->execute([$first_name, $last_name, $citizen_id, $dob, $hash])) {
                $_SESSION['registration_success'] = 'สมัครสมาชิกสำเร็จแล้ว กรุณารอผู้ดูแลระบบอนุมัติบัญชีของคุณ';
                header('Location: login.php');
                exit();
            } else {
                $errors[] = 'เกิดข้อผิดพลาด ขณะบันทึกข้อมูล';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>สมัครสมาชิก - ระบบ Anestesia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #28a745; /* Green for primary actions */
            --secondary-color: #6c757d;
            --success-color: #218838; /* Darker green for button hover */
            --light-bg: #f0f8f0; /* Very light green background */
            --dark-bg: #343a40;
            --card-bg: #ffffff;
            --text-color: #343a40;
            --header-color: #1e7e34; /* Darker green for header */
            --border-radius-sm: 0.5rem;
            --border-radius-md: 0.75rem;
            --box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.1); /* Slightly stronger shadow */
        }

        body {
            font-family: 'Kanit', sans-serif;
            background: linear-gradient(135deg, var(--light-bg) 0%, #d4edda 100%); /* Green gradient */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: var(--text-color);
            /* overflow: hidden; Prevent scrollbar if content is small */
        }

        .card-container {
            padding: 2rem;
            width: 100%;
            max-width: 480px; /* Adjusted max-width for a slightly larger card */
        }

        .card {
            border: none;
            border-radius: var(--border-radius-md);
            box-shadow: var(--box-shadow);
            background-color: var(--card-bg);
            padding: 3rem; /* More generous padding */
            animation: fadeIn 0.8s ease-out; /* Add fade-in animation */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-header-custom {
            background-color: transparent;
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 2rem; /* More space below header */
            text-align: center;
        }

        .card-title {
            color: var(--primary-color);
            font-weight: 700; /* Bolder title */
            margin-bottom: 0.5rem;
            font-size: 2.2rem; /* Larger title */
        }

        .card-subtitle {
            color: var(--secondary-color);
            font-size: 1.05rem;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-bg);
            margin-bottom: .6rem; /* Slightly more space */
        }

        .form-control {
            border-radius: var(--border-radius-sm);
            border: 1px solid #ced4da;
            padding: 0.8rem 1.1rem; /* Slightly more padding */
            font-size: 1rem;
            transition: border-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25); /* Green focus shadow */
        }

        .input-group .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .input-group .btn {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            border-left: 1px solid #ced4da; /* Keep a subtle border */
            color: var(--secondary-color);
            background-color: #e9ecef;
            border-color: #ced4da;
            transition: background-color 0.2s ease-in-out;
            padding: 0.8rem 1rem; /* Match input padding */
        }

        .input-group .btn:hover {
            background-color: #dee2e6;
        }

        .btn-success {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.85rem 1.5rem; /* More prominent button */
            font-size: 1.15rem;
            font-weight: 600;
            border-radius: var(--border-radius-sm);
            transition: background-color 0.2s ease-in-out, border-color 0.2s ease-in-out, transform 0.2s ease-in-out;
        }

        .btn-success:hover {
            background-color: var(--success-color);
            border-color: var(--success-color);
            transform: translateY(-3px); /* More noticeable lift on hover */
        }

        .alert-danger {
            background-color: #ffe0e6;
            color: #d8000c;
            border-color: #ffb3bf;
            border-radius: var(--border-radius-sm);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem; /* More space below alert */
            font-size: 0.95rem;
        }

        .alert-danger p {
            margin-bottom: 0.5rem; /* Space between multiple errors */
        }

        .alert-danger p:last-child {
            margin-bottom: 0;
        }

        .text-center.small {
  color: var(--text-color);
            margin-top: 1.5rem; /* More space above login link */
            font-size: 0.95rem;
        }

        .text-center.small a {
  color: var(--primary-color) !important;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600; /* Bolder link */
            transition: color 0.2s ease-in-out;
        }

        .text-center.small a:hover {
            color: var(--success-color); /* Darker green on hover */
            text-decoration: underline;
        }
    
@media (prefers-color-scheme: dark) {
  :root {
    --light-bg: #1e293b;
    --card-bg: #0f172a;
    --text-color: #f1f5f9;
    --primary-color: #4ade80;
    --secondary-color: #94a3b8;
    --success-color: #22c55e;
    --header-color: #86efac;
    --box-shadow: 0 0.75rem 1.5rem rgba(255, 255, 255, 0.05);
  }

  body {
    background: linear-gradient(135deg, var(--light-bg) 0%, #0f172a 100%);
    color: var(--text-color);
  }

  .form-label,
  .card-subtitle {
    color: var(--secondary-color);
  }

  .form-control {
    background-color: #1e293b;
    color: var(--text-color);
    border-color: #475569;
  }

  .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.25rem rgba(74, 222, 128, 0.25);
  }

  .btn-outline-secondary {
    background-color: #1e293b;
    color: #cbd5e1;
    border-color: #64748b;
  }

  .btn-outline-secondary:hover {
    background-color: #334155;
  }

  .btn-success {
    background-color: var(--primary-color);
    color: #0f172a;
  }

  .btn-success:hover {
    background-color: var(--success-color);
  }

  .alert-danger {
    background-color: #7f1d1d;
    color: #fecaca;
    border-color: #ef4444;
  }
}


@media (prefers-color-scheme: dark) {
  :root {
    --light-bg: #1e293b;
    --card-bg: #0f172a;
    --text-color: #f1f5f9;
    --primary-color: #4ade80;
    --secondary-color: #94a3b8;
    --success-color: #22c55e;
    --header-color: #86efac;
    --box-shadow: 0 0.75rem 1.5rem rgba(255, 255, 255, 0.05);
  }

  body {
    background: linear-gradient(135deg, var(--light-bg) 0%, #0f172a 100%);
    color: var(--text-color);
  }

  .form-label,
  .card-subtitle {
    color: var(--secondary-color);
  }

  .form-control {
    background-color: #1e293b;
    color: var(--text-color);
    border-color: #475569;
  }

  .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.25rem rgba(74, 222, 128, 0.25);
  }

  .btn-outline-secondary {
    background-color: #1e293b;
    color: #cbd5e1;
    border-color: #64748b;
  }

  .btn-outline-secondary:hover {
    background-color: #334155;
  }

  .btn-success {
    background-color: var(--primary-color);
    color: #0f172a;
  }

  .btn-success:hover {
    background-color: var(--success-color);
  }

  .alert-danger {
    background-color: #7f1d1d;
    color: #fecaca;
    border-color: #ef4444;
  }
}


@media (prefers-color-scheme: dark) {
  .input-group .btn {
    background-color: #1e293b !important;
    border-color: #475569 !important;
    color: #cbd5e1 !important;
  }

  .input-group .btn:hover {
    background-color: #334155 !important;
  }
}
</style>

    <script>
        function enforceNumeric(el) {
            el.value = el.value.replace(/\D/g, '');
        }

        function togglePassword(button, passwordId) {
            const input = document.getElementById(passwordId);
            const eyeIcon = button.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.remove('bi-eye-slash');
                eyeIcon.classList.add('bi-eye');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('bi-eye');
                eyeIcon.classList.add('bi-eye-slash');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const dobInput = document.getElementById('dob');
            if (dobInput) {
                const today = new Date();
                const year = today.getFullYear();
                const month = (today.getMonth() + 1).toString().padStart(2, '0');
                const day = today.getDate().toString().padStart(2, '0');
                dobInput.max = `${year}-${month}-${day}`;
            }
        });
    </script>
</head>
<body>
<div class="container card-container">
    <div class="row justify-content-center">
        <div class="col-12"> <div class="card">
                <div class="card-header-custom">
                    <h3 class="card-title">สมัครสมาชิก</h3>
                    <p class="card-subtitle">สร้างบัญชีผู้ใช้งานใหม่ของคุณ</p>
                </div>

                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <div class="mb-3">
                        <label for="first_name" class="form-label">ชื่อจริง</label>
                        <input type="text" id="first_name" name="first_name" class="form-control" value="<?= htmlspecialchars($first_name ?? '') ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="last_name" class="form-label">นามสกุล</label>
                        <input type="text" id="last_name" name="last_name" class="form-control" value="<?= htmlspecialchars($last_name ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="citizen_id" class="form-label">เลขบัตรประชาชน 13 หลัก</label>
                        <input
                          type="text"
                          id="citizen_id"
                          name="citizen_id"
                          class="form-control"
                          maxlength="13"
                          inputmode="numeric"
                          pattern="\d{13}"
                          oninput="enforceNumeric(this)"
                          value="<?= htmlspecialchars($citizen_id ?? '') ?>"
                          required>
                    </div>
                    <div class="mb-3">
                        <label for="dob" class="form-label">วันเกิด</label>
                        <input type="date" id="dob" name="dob" class="form-control" value="<?= htmlspecialchars($dob ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">รหัสผ่าน</label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control" required minlength="6">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this, 'password')" aria-label="แสดงหรือซ่อนรหัสผ่าน">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password2" class="form-label">ยืนยันรหัสผ่าน</label>
                        <div class="input-group">
                            <input type="password" id="password2" name="password2" class="form-control" required minlength="6">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this, 'password2')" aria-label="แสดงหรือซ่อนรหัสผ่าน">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 mb-3">
                        <i class="bi bi-person-plus-fill me-2"></i>สมัครสมาชิก
                    </button>
                </form>

                <p class="text-center small">
                    มีบัญชีอยู่แล้วใช่ไหม? <a href="login.php">เข้าสู่ระบบที่นี่</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>