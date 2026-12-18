<?php
// src/feature/login/endpoint/reset_password.php
// Step 1: cek username ada di DB → redirect ke step 2
// Step 2: update password baru

require_once __DIR__ . '/../../../../src/db/lms.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../../front-end/reset_password.php');
    exit;
}

$step = (int)($_POST['step'] ?? 1);
$back = '../../../../front-end/reset_password.php';

// ── STEP 1: cek username ──────────────────────────────────
if ($step === 1) {
    $username = trim($_POST['username'] ?? '');

    if ($username === '') {
        header("Location: $back?step=1&error=Username+tidak+boleh+kosong");
        exit;
    }

    // Cari di ketiga tabel (driver, maintainer, central_office) menggunakan Prepared Statement yang aman
    $tables = ['driver', 'maintainer', 'central_office'];
    $found  = false;

    foreach ($tables as $table) {
        $stmt = $db->prepare("SELECT id FROM `$table` WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result(); // Menggunakan store_result agar aman di semua server PHP

        if ($stmt->num_rows > 0) {
            $found = true;
            $stmt->close();
            break;
        }
        $stmt->close();
    }

    if (!$found) {
        header("Location: $back?step=1&error=Jika+akun+terdaftar,+instruksi+telah+diproses");
        exit;
    }

    // Username ada → lanjut ke step 2
    header("Location: $back?step=2&username=" . urlencode($username));
    exit;
}

// ── STEP 2: update password ───────────────────────────────
if ($step === 2) {
    $username         = trim($_POST['username']         ?? '');
    $new_password     = $_POST['new_password']          ?? '';
    $confirm_password = $_POST['confirm_password']     ?? '';

    if ($new_password !== $confirm_password) {
        header("Location: $back?step=2&username=" . urlencode($username) . "&error=Password+tidak+cocok");
        exit;
    }

    if (strlen($new_password) < 6) {
        header("Location: $back?step=2&username=" . urlencode($username) . "&error=Password+minimal+6+karakter");
        exit;
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $tables = ['driver', 'maintainer', 'central_office'];
    $updated = false;

    foreach ($tables as $table) {
        $stmt = $db->prepare("SELECT id FROM `$table` WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();

            // Update password dengan Prepared Statement & Hash
            $update_stmt = $db->prepare("UPDATE `$table` SET password = ? WHERE username = ?");
            $update_stmt->bind_param("ss", $hashed_password, $username);
            $update_stmt->execute();
            $update_stmt->close();

            $updated = true;
            break;
        }
        $stmt->close();
    }

    if ($updated) {
        header("Location: $back?success=1");
    } else {
        header("Location: $back?step=1&error=Jika+akun+terdaftar,+instruksi+telah+diproses");
    }
    exit;
}

// Fallback
header("Location: $back");
exit;
