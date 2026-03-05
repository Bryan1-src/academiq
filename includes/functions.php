<?php

function computeGrade(float $pct): string {
    if ($pct >= 80) return 'A';
    if ($pct >= 70) return 'B';
    if ($pct >= 60) return 'C';
    if ($pct >= 50) return 'D';
    return 'F';
}

function gradeColor(string $grade): string {
    return match($grade) {
        'A'     => '#2dd4a0',
        'B'     => '#4f8ef7',
        'C'     => '#f5a623',
        'D'     => '#f5a623',
        default => '#f25c5c',
    };
}

function gradeBadge(string $grade): string {
    $cls = match($grade) {
        'A' => 'badge-a', 'B' => 'badge-b',
        'C' => 'badge-c', 'D' => 'badge-d',
        default => 'badge-f',
    };
    return "<span class=\"badge $cls\">$grade</span>";
}

function attendanceBadge(float $pct): string {
    $cls = $pct >= 80 ? 'badge-green' : ($pct >= 60 ? 'badge-amber' : 'badge-red');
    $label = $pct >= 80 ? 'Good' : ($pct >= 60 ? 'Fair' : 'Poor');
    return "<span class=\"badge $cls\">$label ($pct%)</span>";
}

function getStudentTermMarks(PDO $db, int $studentId, int $termId): array {
    // Get the student's class to filter subjects
    $classStmt = $db->prepare("SELECT class_id FROM students WHERE id = ?");
    $classStmt->execute([$studentId]);
    $classId = $classStmt->fetchColumn();
    
    if (!$classId) {
        return [];
    }
    
    // Only get subjects that are assigned to this student's class
    $stmt = $db->prepare("
        SELECT vm.*, s.name AS subject_name, s.code AS subject_code
        FROM v_marks vm
        JOIN subjects s ON s.id = vm.subject_id
        JOIN class_subjects cs ON cs.subject_id = s.id AND cs.class_id = ?
        WHERE vm.student_id = ? AND vm.term_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$classId, $studentId, $termId]);
    return $stmt->fetchAll();
}

function getClassSubjects(PDO $db, int $classId): array {
    $stmt = $db->prepare("
        SELECT s.*, u.full_name AS teacher_name
        FROM subjects s
        JOIN class_subjects cs ON cs.subject_id = s.id
        LEFT JOIN teachers t ON t.id = s.teacher_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE cs.class_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$classId]);
    return $stmt->fetchAll();
}

function getAllSubjectsForClass(PDO $db, int $classId): array {
    // Get all subjects with a flag indicating if assigned to this class
    $stmt = $db->prepare("
        SELECT s.*, 
               CASE WHEN cs.class_id IS NOT NULL THEN 1 ELSE 0 END AS is_assigned
        FROM subjects s
        LEFT JOIN class_subjects cs ON cs.subject_id = s.id AND cs.class_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$classId]);
    return $stmt->fetchAll();
}

function getStudentAttendance(PDO $db, int $studentId, int $termId): ?array {
    $stmt = $db->prepare("
        SELECT *, ROUND(days_present / total_days * 100, 1) AS percentage
        FROM attendance
        WHERE student_id = ? AND term_id = ?
    ");
    $stmt->execute([$studentId, $termId]);
    return $stmt->fetch() ?: null;
}

function getStudentRemarks(PDO $db, int $studentId, int $termId): array {
    // Get the student's class to filter subjects
    $classStmt = $db->prepare("SELECT class_id FROM students WHERE id = ?");
    $classStmt->execute([$studentId]);
    $classId = $classStmt->fetchColumn();
    
    if (!$classId) {
        return [];
    }
    
    // Only get remarks for subjects assigned to this student's class
    $stmt = $db->prepare("
        SELECT r.*, s.name AS subject_name, u.full_name AS teacher_name
        FROM remarks r
        JOIN subjects s ON s.id = r.subject_id
        JOIN teachers t ON t.id = r.teacher_id
        JOIN users u ON u.id = t.user_id
        JOIN class_subjects cs ON cs.subject_id = s.id AND cs.class_id = ?
        WHERE r.student_id = ? AND r.term_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$classId, $studentId, $termId]);
    return $stmt->fetchAll();
}

function getActiveTerm(PDO $db): ?array {
    $stmt = $db->query("SELECT * FROM terms WHERE is_active = 1 LIMIT 1");
    return $stmt->fetch() ?: null;
}

function getAllTerms(PDO $db): array {
    $stmt = $db->query("SELECT * FROM terms ORDER BY academic_year, term_number");
    return $stmt->fetchAll();
}

function getTermById(PDO $db, int $id): ?array {
    $stmt = $db->prepare("SELECT * FROM terms WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getAllClasses(PDO $db): array {
    return $db->query("SELECT * FROM classes ORDER BY name")->fetchAll();
}

function getAllSubjects(PDO $db): array {
    $stmt = $db->query("
        SELECT s.*, u.full_name AS teacher_name
        FROM subjects s
        LEFT JOIN teachers t ON t.id = s.teacher_id
        LEFT JOIN users u ON u.id = t.user_id
        ORDER BY s.name
    ");
    return $stmt->fetchAll();
}

function alertHtml(string $type, string $msg): string {
    $cls = match($type) {
        'success' => 'alert-success',
        'error'   => 'alert-error',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    $icon = match($type) {
        'success' => '<i class="fas fa-check-circle"></i>',
        'error'   => '<i class="fas fa-times-circle"></i>',
        'warning' => '<i class="fas fa-exclamation-triangle"></i>',
        default   => '<i class="fas fa-info-circle"></i>',
    };
    return "<div class=\"alert $cls\">$icon $msg</div>";
}

function paginate(int $total, int $perPage, int $page): array {
    $totalPages = (int)ceil($total / $perPage);
    $page       = max(1, min($page, $totalPages ?: 1));
    $offset     = ($page - 1) * $perPage;
    return ['total' => $total, 'perPage' => $perPage, 'page' => $page,
            'totalPages' => $totalPages, 'offset' => $offset];
}
