<?php
header('Content-Type: text/html; charset=UTF-8');

$courses = [
    'web_dev' => [
        'label' => 'Web Development',
        'rate' => 500,
    ],
    'data_analytics' => [
        'label' => 'Data Analytics',
        'rate' => 700,
    ],
    'ai' => [
        'label' => 'Artificial Intelligence',
        'rate' => 900,
    ],
    'cybersecurity' => [
        'label' => 'Cybersecurity',
        'rate' => 800,
    ],
];

$values = [
    'applicant_code' => '',
    'full_name' => '',
    'email' => '',
    'course' => '',
    'days' => '',
];

$errors = [];
$isValid = false;
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$totalFee = 0;
$rate = 0;
$daysInt = 0;

if ($isPost) {
    foreach (array_keys($values) as $key) {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) {
            $errors[$key] = 'ชนิดข้อมูลไม่ถูกต้อง';
        } else {
            $values[$key] = trim($raw);
        }
    }

    // 1. รหัสผู้สมัคร: TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก เช่น TR001
    if (!isset($errors['applicant_code'])) {
        if ($values['applicant_code'] === '') {
            $errors['applicant_code'] = 'กรุณากรอกรหัสผู้สมัคร';
        } elseif (preg_match('/\ATR[0-9]{3}\z/', $values['applicant_code']) !== 1) {
            $errors['applicant_code'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
        }
    }

    // 2. ชื่อ-นามสกุล: ไม่ว่าง, UTF-8 ถูกต้อง และไม่เกิน 100 จุดรหัส Unicode
    if (!isset($errors['full_name'])) {
        $fullName = $values['full_name'];
        if ($fullName === '') {
            $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif (preg_match('//u', $fullName) !== 1) {
            $errors['full_name'] = 'ชื่อ-นามสกุลต้องเป็นข้อความ UTF-8 ที่ถูกต้อง';
        } else {
            if (function_exists('mb_strlen')) {
                $length = mb_strlen($fullName, 'UTF-8');
            } else {
                $length = preg_match_all('/./us', $fullName);
            }
            if ($length === false || $length > 100) {
                $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 ตัวอักษร';
            }
        }
    }

    // 3. อีเมล: ไม่ว่างและมีรูปแบบถูกต้อง
    if (!isset($errors['email'])) {
        if ($values['email'] === '') {
            $errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
    }

    // 4. หลักสูตร: Allowlist
    if (!isset($errors['course'])) {
        if ($values['course'] === '' || !array_key_exists($values['course'], $courses)) {
            $errors['course'] = 'กรุณาเลือกหลักสูตรจากรายการที่กำหนด';
        }
    }

    // 5. จำนวนวัน: จำนวนเต็ม 1-3 วัน
    if (!isset($errors['days'])) {
        if ($values['days'] === '') {
            $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
        } elseif (preg_match('/\A[1-3]\z/', $values['days']) !== 1) {
            $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
        }
    }

    $isValid = count($errors) === 0;

    if ($isValid) {
        $daysInt = (int) $values['days'];
        $rate = $courses[$values['course']]['rate'];
        $totalFee = $rate * $daysInt;
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ระบบลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <link rel="stylesheet" href="assets/style.css?v=3">
</head>
<body>
<main>
    <header class="hero">
        <span class="hero-badge">IT25305 • Assignment Week 06</span>
        <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>
        <p>ตรวจสอบข้อมูลฝั่ง Server คำนวณค่าลงทะเบียนอัตโนมัติ และป้องกัน XSS ด้วย Output Escaping</p>
    </header>

    <div class="content">
        <section class="rate-strip" aria-label="อัตราค่าลงทะเบียนรายหลักสูตร">
            <?php foreach ($courses as $key => $item) { ?>
                <div class="rate-card<?php echo $values['course'] === $key ? ' is-active' : ''; ?>">
                    <span class="course-name"><?php echo e($item['label']); ?></span>
                    <span class="course-price"><?php echo e(number_format($item['rate'])); ?> บาท / วัน</span>
                </div>
            <?php } ?>
        </section>

        <?php if ($isPost && !$isValid) { ?>
            <div class="banner-error" role="alert">
                <strong>⚠ กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</strong>
                <span>ข้อมูลเดิมยังคงอยู่ในแบบฟอร์ม</span>
            </div>
        <?php } ?>

        <?php if ($isValid) { ?>
            <section class="notice" aria-live="polite">
                <div class="notice-head">
                    <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
                    <span class="notice-tag">พร้อมชำระเงิน</span>
                </div>
                <div class="summary-grid">
                    <div class="summary-item">
                        <span class="summary-label">รหัสผู้สมัคร</span>
                        <span class="summary-value"><?php echo e($values['applicant_code']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">อีเมล</span>
                        <span class="summary-value"><?php echo e($values['email']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">ชื่อ-นามสกุล</span>
                        <span class="summary-value"><?php echo e($values['full_name']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">หลักสูตรและระยะเวลา</span>
                        <span class="summary-value">
                            <?php echo e($courses[$values['course']]['label']); ?> (<?php echo e((string) $daysInt); ?> วัน)
                        </span>
                    </div>
                    <div class="summary-total">
                        <div class="summary-total-meta">
                            <span class="summary-label">ค่าลงทะเบียนทั้งหมด</span>
                            <span class="summary-formula">
                                <?php echo e(number_format($rate)); ?> บาท × <?php echo e((string) $daysInt); ?> วัน
                            </span>
                        </div>
                        <span class="summary-value"><?php echo e(number_format($totalFee, 2)); ?> บาท</span>
                    </div>
                </div>
            </section>
        <?php } ?>

        <form action="index.php" method="post" novalidate>
            <div class="form-grid">
                <div class="field<?php echo isset($errors['applicant_code']) ? ' has-error' : ''; ?>">
                    <label for="applicant_code">รหัสผู้สมัคร</label>
                    <input type="text"
                           id="applicant_code"
                           name="applicant_code"
                           value="<?php echo e($values['applicant_code']); ?>"
                           placeholder="เช่น TR001">
                    <?php if (isset($errors['applicant_code'])) { ?>
                        <p class="error"><?php echo e($errors['applicant_code']); ?></p>
                    <?php } ?>
                </div>

                <div class="field<?php echo isset($errors['email']) ? ' has-error' : ''; ?>">
                    <label for="email">อีเมล</label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="<?php echo e($values['email']); ?>"
                           placeholder="เช่น somchai@example.com">
                    <?php if (isset($errors['email'])) { ?>
                        <p class="error"><?php echo e($errors['email']); ?></p>
                    <?php } ?>
                </div>

                <div class="field<?php echo isset($errors['full_name']) ? ' has-error' : ''; ?>">
                    <label for="full_name">ชื่อ-นามสกุล</label>
                    <input type="text"
                           id="full_name"
                           name="full_name"
                           value="<?php echo e($values['full_name']); ?>"
                           placeholder="เช่น สมชาย ใจดี">
                    <?php if (isset($errors['full_name'])) { ?>
                        <p class="error"><?php echo e($errors['full_name']); ?></p>
                    <?php } ?>
                </div>

                <div class="field<?php echo isset($errors['course']) ? ' has-error' : ''; ?>">
                    <label for="course">หลักสูตรอบรม</label>
                    <select id="course" name="course">
                        <option value="">-- เลือกหลักสูตร --</option>
                        <?php foreach ($courses as $key => $item) { ?>
                            <option value="<?php echo e($key); ?>" <?php if ($values['course'] === $key) { echo 'selected'; } ?>>
                                <?php echo e($item['label']); ?> (<?php echo e((string) $item['rate']); ?> บาท/วัน)
                            </option>
                        <?php } ?>
                    </select>
                    <?php if (isset($errors['course'])) { ?>
                        <p class="error"><?php echo e($errors['course']); ?></p>
                    <?php } ?>
                </div>

                <div class="field field-full<?php echo isset($errors['days']) ? ' has-error' : ''; ?>">
                    <label for="days">จำนวนวันที่อบรม</label>
                    <input type="text"
                           id="days"
                           name="days"
                           inputmode="numeric"
                           value="<?php echo e($values['days']); ?>"
                           placeholder="1-3 วัน">
                    <?php if (isset($errors['days'])) { ?>
                        <p class="error"><?php echo e($errors['days']); ?></p>
                    <?php } ?>
                </div>
            </div>

            <div class="actions">
                <span class="hint">รับเฉพาะจำนวนเต็ม 1–3 วัน • คำนวณยอดสุทธิฝั่ง Server</span>
                <button type="submit">ลงทะเบียน</button>
            </div>
        </form>

        <footer class="site-footer">
            พัฒนาและปรับแต่งหน้าเว็บด้วยความช่วยเหลือจาก <strong>Gemini</strong>
        </footer>
    </div>
</main>
</body>
</html>
