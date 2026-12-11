<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back, refresh the page, and try again.');
    }
}

function flash(?string $m = null, string $t = 'success'): string {
    if ($m !== null) {
        $_SESSION['flash'] = [$m, $t];
        return '';
    }
    if (!empty($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icon = match ($t) {
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info' => 'bi-info-circle-fill',
            default => 'bi-check-circle-fill',
        };
        return "<div class='alert alert-" . e($t) . " alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm' role='alert'>"
            . "<i class='bi $icon'></i><div>" . e($m) . "</div>"
            . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
    }
    return '';
}

function redirect(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_admin(): bool {
    return !empty($_SESSION['admin_id']);
}

function is_student(): bool {
    return !empty($_SESSION['student_id']) && ($_SESSION['user_role'] ?? '') === 'student';
}

function format_currency($amount): string {
    return '₹' . number_format((float)$amount, 2);
}

function active_nav(string $needle): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_contains($uri, $needle) ? 'active' : '';
}

function log_activity(
    PDO $pdo,
    string $action,
    string $module,
    string $description,
    ?string $actorType = null,
    ?int $actorId = null,
    ?string $actorName = null
): void {
    if ($actorType === null) {
        if (is_admin()) {
            $actorType = 'Admin';
            $actorId = (int)$_SESSION['admin_id'];
            $actorName = $_SESSION['admin_name'] ?? 'Admin';
        } elseif (is_student()) {
            $actorType = 'Student';
            $actorId = (int)$_SESSION['student_id'];
            $actorName = $_SESSION['student_name'] ?? 'Student';
        } else {
            $actorType = 'System';
        }
    }
    try {
        $st = $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, actor_name, action, module, description) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $st->execute([$actorType, $actorId, $actorName, $action, $module, mb_substr($description, 0, 255)]);
    } catch (Throwable $ex) {
        error_log('Activity log failed: ' . $ex->getMessage());
    }
}

function calculate_grade(float $percentage, float $passingPct = 35.0, bool $allSubjectsPassed = true): array {
    $passed = $allSubjectsPassed && ($percentage >= $passingPct);
    if (!$passed) {
        return ['grade' => 'F', 'status' => 'Fail'];
    }
    $grade = match (true) {
        $percentage >= 90 => 'A+',
        $percentage >= 80 => 'A',
        $percentage >= 70 => 'B+',
        $percentage >= 60 => 'B',
        $percentage >= 50 => 'C',
        default => 'D',
    };
    return ['grade' => $grade, 'status' => 'Pass'];
}

function get_current_session(PDO $pdo): ?array {
    $st = $pdo->query("SELECT * FROM academic_sessions ORDER BY is_current DESC, id DESC LIMIT 1");
    $row = $st->fetch();
    return $row ?: null;
}

function fee_categories(): array {
    return [
        'Tuition Fee',
        'Admission Fee',
        'Examination Fee',
        'Library Fee',
        'Laboratory Fee',
        'Transport / Hostel Fee',
        'Annual Charges',
        'Other',
    ];
}

function status_badge(string $status): string {
    $map = [
        'Present' => 'success',
        'Paid' => 'success',
        'Pass' => 'success',
        'Active' => 'success',
        'Partial' => 'info',
        'Pending' => 'warning',
        'Leave' => 'warning',
        'On Leave' => 'warning',
        'Unpaid' => 'secondary',
        'Graduated' => 'primary',
        'Absent' => 'danger',
        'Overdue' => 'danger',
        'Fail' => 'danger',
        'Inactive' => 'secondary',
        'Urgent' => 'danger',
        'Important' => 'warning',
        'Normal' => 'info',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $cls . '">' . e($status) . '</span>';
}
