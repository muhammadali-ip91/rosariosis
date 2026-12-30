<?php
/**
 * Characterization seed for RosarioSIS.
 *
 * This file is intentionally plain PHP with no test-framework dependency.
 * It drops and recreates a dedicated test database, imports the upstream
 * MySQL installer schema, then adds a deterministic academic data set.
 *
 * Safety: the database name must contain "test" unless
 * ROSARIOSIS_ALLOW_NON_TEST_DB=1 is explicitly set.
 */

declare(strict_types=1);

function ct_env(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
}

function ct_app_root(): string
{
    $candidates = [];
    $fromEnv = ct_env('ROSARIOSIS_ROOT');
    if ($fromEnv !== null) {
        $candidates[] = $fromEnv;
    }
    // Current workspace layout: hidden_files/characterization -> hidden_files/runtime/...
    $candidates[] = __DIR__ . '/../runtime/rosariosis-local';
    // Team-repository layout: tests/characterization -> repository root.
    $candidates[] = __DIR__ . '/../..';
    $candidates[] = __DIR__ . '/../../..';

    foreach ($candidates as $candidate) {
        $real = realpath($candidate);
        if ($real !== false
            && is_file($real . '/Warehouse.php')
            && is_file($real . '/rosariosis_mysql.sql')) {
            return $real;
        }
    }

    throw new RuntimeException(
        'RosarioSIS root not found. Set ROSARIOSIS_ROOT to the application directory.'
    );
}

/**
 * Resolve test-database settings without printing secrets.
 *
 * Environment variables take precedence. Otherwise the local application
 * config.inc.php supplies host/user/password/port and only the database
 * name is replaced with the dedicated test database.
 */
function ct_db_config(): array
{
    $config = [
        'host' => ct_env('ROSARIOSIS_TEST_DB_HOST'),
        'port' => ct_env('ROSARIOSIS_TEST_DB_PORT'),
        'user' => ct_env('ROSARIOSIS_TEST_DB_USER'),
        'password' => ct_env('ROSARIOSIS_TEST_DB_PASSWORD'),
        'name' => ct_env('ROSARIOSIS_TEST_DB_NAME', 'rosariosis_test'),
    ];

    if ($config['host'] === null || $config['user'] === null || $config['password'] === null) {
        $appRoot = ct_app_root();
        $configFile = $appRoot . '/config.inc.php';
        if (!is_file($configFile)) {
            throw new RuntimeException(
                'No database settings found. Set ROSARIOSIS_TEST_DB_HOST, ' .
                'ROSARIOSIS_TEST_DB_USER and ROSARIOSIS_TEST_DB_PASSWORD, ' .
                'or provide config.inc.php in ROSARIOSIS_ROOT.'
            );
        }
        $local = (static function () use ($configFile): array {
            include $configFile;
            return [
                'host' => $DatabaseServer ?? null,
                'port' => isset($DatabasePort) ? (string) $DatabasePort : null,
                'user' => $DatabaseUsername ?? null,
                'password' => $DatabasePassword ?? null,
            ];
        })();
        foreach ($local as $key => $value) {
            if ($config[$key] === null) {
                $config[$key] = $value;
            }
        }
    }

    $config['host'] = $config['host'] ?: '127.0.0.1';
    $config['port'] = $config['port'] ?: '3306';
    if (!$config['user'] || $config['password'] === null || $config['password'] === '') {
        throw new RuntimeException('Test database user/password are not configured.');
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $config['name'])) {
        throw new RuntimeException('Invalid test database name.');
    }
    if (stripos((string) $config['name'], 'test') === false
        && ct_env('ROSARIOSIS_ALLOW_NON_TEST_DB') !== '1') {
        throw new RuntimeException(
            'Refusing to reset a database whose name does not contain "test": ' . $config['name']
        );
    }
    return $config;
}

function ct_pdo(array $config, bool $withDatabase = true): PDO
{
    $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';charset=utf8mb4';
    if ($withDatabase) {
        $dsn .= ';dbname=' . $config['name'];
    }
    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/** Remove MySQL DELIMITER declarations the same way the installer must. */
function ct_remove_mysql_delimiter(string $sql): string
{
    $lines = explode("\r", str_replace(["\r\n", "\n"], "\r", $sql));
    $delimiter = ';';
    $out = '';
    foreach ($lines as $line) {
        if (stripos($line, 'DELIMITER') !== false) {
            $delimiter = ';';
            if ($line !== 'DELIMITER ;' && $line !== 'delimiter ;') {
                $parts = explode(' ', trim($line));
                $delimiter = trim($parts[1] ?? ';');
            }
            continue;
        }
        if ($delimiter !== ';') {
            $line = str_replace($delimiter, ';', $line);
        }
        $out .= $line . "\r\n";
    }
    return $out;
}

function ct_insert_rows(PDO $pdo, string $table, array $columns, array $rows): void
{
    if (!$rows) {
        return;
    }
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $columns) . '`) VALUES ('
        . implode(',', array_fill(0, count($columns), '?')) . ')';
    $stmt = $pdo->prepare($sql);
    foreach ($rows as $row) {
        if (count($row) !== count($columns)) {
            throw new RuntimeException("Seed row width mismatch for {$table}.");
        }
        $stmt->execute($row);
    }
}

function ct_seed_counts(PDO $pdo): array
{
    $tables = [
        'schools', 'school_marking_periods', 'school_periods', 'school_gradelevels',
        'attendance_calendars', 'attendance_calendar', 'attendance_codes',
        'staff', 'students', 'student_enrollment', 'course_subjects', 'courses',
        'course_periods', 'course_period_school_periods', 'schedule',
        'schedule_requests', 'attendance_period', 'attendance_day',
        'gradebook_assignment_types', 'gradebook_assignments', 'gradebook_grades',
        'report_card_grade_scales', 'report_card_grades',
        'student_report_card_grades', 'eligibility', 'eligibility_activities',
        'student_eligibility_activities', 'students_join_users',
        'program_user_config',
    ];
    $counts = [];
    foreach ($tables as $table) {
        $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    }
    $objects = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE') AS tables_count,
            (SELECT COUNT(*) FROM information_schema.views
              WHERE table_schema = DATABASE()) AS views_count,
            (SELECT COUNT(*) FROM information_schema.triggers
              WHERE trigger_schema = DATABASE()) AS triggers_count,
            (SELECT COUNT(*) FROM information_schema.routines
              WHERE routine_schema = DATABASE()) AS routines_count"
    )->fetch();
    return ['objects' => array_map('intval', $objects), 'rows' => $counts];
}

/**
 * Reset and seed the dedicated test database.
 *
 * @return array Seed counts after reset, before scenarios run.
 */
function ct_seed(?array $config = null): array
{
    $config = $config ?: ct_db_config();
    $appRoot = ct_app_root();

    $server = ct_pdo($config, false);
    $db = '`' . str_replace('`', '``', $config['name']) . '`';
    $server->exec("DROP DATABASE IF EXISTS {$db}");
    $server->exec(
        "CREATE DATABASE {$db} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci"
    );

    $pdo = ct_pdo($config, true);
    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci');
    $pdo->exec('SET default_storage_engine=InnoDB');

    $schema = file_get_contents($appRoot . '/rosariosis_mysql.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read rosariosis_mysql.sql.');
    }
    $schema = ct_remove_mysql_delimiter($schema);
    // PDO::exec sends the installer script as one multi-statement batch.
    $pdo->exec($schema);

    $pdo->beginTransaction();
    try {
        // Pin configuration that affects calculations.
        $pdo->exec(
            "UPDATE config SET config_value = '0'
             WHERE title = 'ATTENDANCE_FULL_DAY_MINUTES' AND school_id = 1"
        );
        // A passing GP of 1.00 makes the credit-earned boundary observable:
        // D (1.00) earns credit, D- (0.75) and F (0.00) do not.
        $pdo->exec(
            'UPDATE report_card_grade_scales SET gp_passing_value = 1.00 WHERE id = 1'
        );

        // Half-day attendance state is not in the installer seed.
        ct_insert_rows($pdo, 'attendance_codes',
            ['id', 'syear', 'school_id', 'title', 'short_name', 'type', 'state_code',
             'default_code', 'table_name'],
            [[9001, 2026, 1, 'Half Day', 'H', 'teacher', 'H', null, 0]]
        );

        // Second teacher uses category + assignment weighting. The installer
        // teacher (id 2) remains unweighted for the main Algebra scenarios.
        ct_insert_rows($pdo, 'staff',
            ['syear', 'staff_id', 'current_school_id', 'first_name', 'last_name',
             'username', 'profile', 'schools', 'profile_id'],
            [[2026, 9002, 1, 'Wendy', 'Weighted', 'ct_teacher_weighted',
              'teacher', ',1,', 2]]
        );

        $students = [
            [1001, 'Passing', 'Aisha', 'ct_aisha'],
            [1002, 'Borderline', 'Bilal', 'ct_bilal'],
            [1003, 'Failing', 'Chen', 'ct_chen'],
            [1004, 'Incomplete', 'Dana', 'ct_dana'],
            [1005, 'Enrolment', 'Eli', 'ct_eli'],
            [1006, 'Fullattendance', 'Fatima', 'ct_fatima'],
            [1007, 'Halfattendance', 'George', 'ct_george'],
            [1008, 'Conflict', 'Hana', 'ct_hana'],
            [1009, 'Fullsection', 'Ivan', 'ct_ivan'],
            [1010, 'Duplicate', 'Jia', 'ct_jia'],
            [1011, 'Weighted', 'Karl', 'ct_karl'],
            [1012, 'Semester', 'Lina', 'ct_lina'],
        ];
        ct_insert_rows($pdo, 'students',
            ['student_id', 'last_name', 'first_name', 'username'], $students);

        // Eli (1005) deliberately has no enrolment: CT-01 creates it through
        // the real SaveEnrollment() function, then tries an overlapping one.
        $enrolments = [];
        $enrolmentId = 2001;
        foreach ($students as $student) {
            if ($student[0] === 1005) {
                continue;
            }
            $enrolments[] = [$enrolmentId++, 2026, 1, $student[0], 7,
                '2026-06-15', null, 3, 1, 1, 1];
        }
        ct_insert_rows($pdo, 'student_enrollment',
            ['id', 'syear', 'school_id', 'student_id', 'grade_id', 'start_date',
             'end_date', 'enrollment_code', 'next_school', 'calendar_id', 'last_school'],
            $enrolments);

        ct_insert_rows($pdo, 'students_join_users',
            ['student_id', 'staff_id'], [[1001, 3]]);

        ct_insert_rows($pdo, 'course_subjects',
            ['syear', 'school_id', 'subject_id', 'title', 'short_name', 'sort_order'],
            [
                [2026, 1, 3001, 'Mathematics', 'MATH', 1],
                [2026, 1, 3002, 'Science', 'SCI', 2],
                [2026, 1, 3003, 'English', 'ENG', 3],
                [2026, 1, 3004, 'Arts', 'ART', 4],
                [2026, 1, 3005, 'History', 'HIST', 5],
                [2026, 1, 3006, 'Advisory', 'ADV', 6],
            ]);

        ct_insert_rows($pdo, 'courses',
            ['syear', 'course_id', 'subject_id', 'school_id', 'grade_level',
             'title', 'short_name', 'credit_hours'],
            [
                [2026, 4001, 3001, 1, 7, 'Algebra I', 'ALG1', 1.00],
                [2026, 4002, 3002, 1, 7, 'Biology', 'BIO', 1.00],
                [2026, 4003, 3003, 1, 7, 'English 9', 'ENG9', 1.00],
                [2026, 4004, 3004, 1, 7, 'Art Studio', 'ART', 1.00],
                [2026, 4005, 3005, 1, 7, 'World History', 'HIST', 1.00],
                [2026, 4006, 3006, 1, 7, 'Advisory', 'ADV', 0.00],
                [2026, 4007, 3002, 1, 7, 'Weighted Chemistry', 'WCHEM', 1.00],
            ]);

        // Course periods all meet Mon-Fri in Quarter 1 (marking period 4).
        // Installer school periods: 4=Period 1 ... 9=Period 6, 50 minutes.
        $coursePeriods = [
            // id, course, title, short, teacher, school period, seats, grade scale
            [5001, 4001, 'Algebra I - Period 1', 'ALG1-01', 2, 4, 30, 1],
            [5002, 4002, 'Biology - Period 2', 'BIO-02', 2, 5, 30, 1],
            [5003, 4003, 'English 9 - Period 3', 'ENG9-03', 2, 6, 30, 1],
            [5004, 4004, 'Art Studio - Period 4', 'ART-04', 2, 7, 1, 1],
            [5005, 4005, 'World History - Period 1', 'HIST-01', 2, 4, 30, 1],
            [5006, 4006, 'Advisory - Period 5', 'ADV-05', 2, 8, 30, null],
            [5007, 4007, 'Weighted Chemistry - Period 6', 'WCHEM-06', 9002, 9, 30, 1],
            [5008, 4001, 'Algebra I - Period 2 Section B', 'ALG1-02B', 2, 5, 30, 1],
        ];
        $cpRows = [];
        $cpPeriodRows = [];
        foreach ($coursePeriods as $index => $cp) {
            // Art Studio (5004) does not take attendance, so Fatima's
            // attendance day remains the 3 x 50-minute core periods.
            $doesAttendance = $cp[0] === 5004 ? '' : ',0,';
            $cpRows[] = [2026, 1, $cp[0], $cp[1], $cp[2], $cp[3], 'QTR', 4,
                $cp[4], 'CT' . ($index + 1), $cp[6], 0, $doesAttendance, 'Y', 'N', 1, $cp[7], 1.00];
            $cpPeriodRows[] = [5101 + $index, $cp[0], $cp[5], 'MTWHF'];
        }
        ct_insert_rows($pdo, 'course_periods',
            ['syear', 'school_id', 'course_period_id', 'course_id', 'title',
             'short_name', 'mp', 'marking_period_id', 'teacher_id', 'room',
             'total_seats', 'filled_seats', 'does_attendance', 'does_class_rank',
             'gender_restriction', 'calendar_id', 'grade_scale_id', 'credits'],
            $cpRows);
        ct_insert_rows($pdo, 'course_period_school_periods',
            ['course_period_school_periods_id', 'course_period_id', 'period_id', 'days'],
            $cpPeriodRows);

        $schedulePairs = [
            // Algebra roster used by gradebook/eligibility scenarios.
            [1001, 4001, 5001], [1002, 4001, 5001], [1003, 4001, 5001],
            [1004, 4001, 5001], [1006, 4001, 5001], [1007, 4001, 5001],
            [1008, 4001, 5001], [1010, 4001, 5001], [1011, 4001, 5001],
            [1012, 4001, 5001],
            // Aisha/Fatima/George also take Biology + English (attendance/GPA).
            [1001, 4002, 5002], [1006, 4002, 5002], [1007, 4002, 5002],
            [1001, 4003, 5003], [1006, 4003, 5003], [1007, 4003, 5003],
            // Fatima fills the single Art seat; Karl takes Weighted Chemistry;
            // Ivan is only in ungraded Advisory before CT-03.
            [1006, 4004, 5004],
            [1011, 4007, 5007],
            [1009, 4006, 5006],
        ];
        $scheduleRows = [];
        foreach ($schedulePairs as $index => $pair) {
            $scheduleRows[] = [2026, 1, $pair[0], '2026-06-15', null,
                $pair[1], $pair[2], 'QTR', 4, 6001 + $index];
        }
        ct_insert_rows($pdo, 'schedule',
            ['syear', 'school_id', 'student_id', 'start_date', 'end_date',
             'course_id', 'course_period_id', 'mp', 'marking_period_id', 'id'],
            $scheduleRows);

        ct_insert_rows($pdo, 'schedule_requests',
            ['syear', 'school_id', 'request_id', 'student_id', 'subject_id',
             'course_id', 'marking_period_id', 'priority'],
            [
                [2026, 1, 6101, 1005, 3001, 4001, 4, 1],
                [2026, 1, 6102, 1009, 3004, 4004, 4, 1],
            ]);

        // Period attendance for CT-04. Daily rows for these two dates are
        // deliberately absent; UpdateAttendanceDaily() must create them.
        // Codes: 1 Absent(A), 2 Present(P), 3 Tardy(P), 9001 Half Day(H).
        $attendancePeriod = [];
        $fatimaCodes = [
            '2026-09-10' => [4 => 2, 5 => 3, 6 => 2], // 150/150 present
            '2026-09-11' => [4 => 1, 5 => 2, 6 => 3], // 100/150 present
        ];
        $georgeCodes = [
            '2026-09-10' => [4 => 9001, 5 => 2, 6 => 2], // 125/150 present
            '2026-09-11' => [4 => 1, 5 => 1, 6 => 1],    // 0/150 present
        ];
        foreach ([1006 => $fatimaCodes, 1007 => $georgeCodes] as $studentId => $byDate) {
            foreach ($byDate as $date => $byPeriod) {
                foreach ($byPeriod as $periodId => $codeId) {
                    $coursePeriodId = [4 => 5001, 5 => 5002, 6 => 5003][$periodId];
                    $attendancePeriod[] = [$studentId, $date, $periodId, $codeId,
                        $codeId, 'Y', $coursePeriodId, 4];
                }
            }
        }
        ct_insert_rows($pdo, 'attendance_period',
            ['student_id', 'school_date', 'period_id', 'attendance_code',
             'attendance_teacher_code', 'admin', 'course_period_id',
             'marking_period_id'],
            $attendancePeriod);

        // Historical daily attendance for summary/report-card scenarios.
        ct_insert_rows($pdo, 'attendance_day',
            ['student_id', 'school_date', 'minutes_present', 'state_value',
             'syear', 'marking_period_id'],
            [
                [1006, '2026-09-07', 150, '1.0', 2026, 4],
                [1006, '2026-09-08', 100, '0.5', 2026, 4],
                [1006, '2026-09-09', 0, '0.0', 2026, 4],
                [1007, '2026-09-07', 125, '0.5', 2026, 4],
                [1007, '2026-09-08', 0, '0.0', 2026, 4],
                [1007, '2026-09-09', 150, '1.0', 2026, 4],
            ]);

        ct_insert_rows($pdo, 'gradebook_assignment_types',
            ['assignment_type_id', 'staff_id', 'course_id', 'title',
             'final_grade_percent', 'created_mp'],
            [
                [7001, 2, 4001, 'Homework', 0.40000, 4],
                [7002, 2, 4001, 'Tests', 0.60000, 4],
                [7003, 2, 4002, 'Homework', 0.50000, 4],
                [7004, 2, 4002, 'Tests', 0.50000, 4],
                [7005, 2, 4003, 'Coursework', 1.00000, 4],
                [7006, 9002, 4007, 'Labs', 0.30000, 4],
                [7007, 9002, 4007, 'Exams', 0.70000, 4],
                [7008, 2, 4006, 'Participation', 1.00000, 4],
            ]);

        ct_insert_rows($pdo, 'gradebook_assignments',
            ['assignment_id', 'staff_id', 'marking_period_id', 'course_period_id',
             'course_id', 'assignment_type_id', 'title', 'assigned_date',
             'due_date', 'points', 'weight'],
            [
                [8001, 2, 4, 5001, 4001, 7001, 'Algebra Homework 1',
                    '2026-08-20', '2026-08-27', 10, 1],
                [8002, 2, 4, 5001, 4001, 7002, 'Algebra Test 1',
                    '2026-08-27', '2026-09-03', 100, 5],
                [8003, 2, 4, 5001, 4001, 7001, 'Algebra Extra Credit',
                    '2026-09-01', '2026-09-04', 0, 0],
                [8004, 2, 4, 5002, 4002, 7003, 'Biology Homework 1',
                    '2026-08-20', '2026-08-27', 20, 1],
                [8005, 2, 4, 5002, 4002, 7004, 'Biology Test 1',
                    '2026-08-27', '2026-09-03', 100, 5],
                [8006, 2, 4, 5003, 4003, 7005, 'English Essay 1',
                    '2026-08-20', '2026-09-03', 50, 1],
                [8007, 9002, 4, 5007, 4007, 7006, 'Chemistry Lab 1',
                    '2026-08-20', '2026-08-27', 20, 1],
                [8008, 9002, 4, 5007, 4007, 7006, 'Chemistry Lab 2',
                    '2026-08-27', '2026-09-03', 20, 3],
                [8009, 9002, 4, 5007, 4007, 7007, 'Chemistry Exam 1',
                    '2026-08-27', '2026-09-04', 100, 8],
                [8010, 2, 4, 5006, 4006, 7008, 'Advisory Check-in',
                    '2026-08-20', '2026-08-27', 10, 1],
            ]);

        // Negative points are RosarioSIS' excused marker. Dana is excused
        // from both graded Algebra assignments and has only extra credit.
        $grades = [
            // Aisha: (9 + 92 + 5 EC) / 110 = 96.4% PASSING
            [1001, 5001, 8001, 9], [1001, 5001, 8002, 92], [1001, 5001, 8003, 5],
            // Bilal: (5 + 63) / 110 = 61.8% D- BORDERLINE, no credit at GP>=1
            [1002, 5001, 8001, 5], [1002, 5001, 8002, 63],
            // Chen: (2 + 30) / 110 = 29.1% F FAILING; CT-11 raises the test.
            [1003, 5001, 8001, 2], [1003, 5001, 8002, 30],
            // Dana: excused + excused + extra credit = N/A / INCOMPLETE
            [1004, 5001, 8001, -1], [1004, 5001, 8002, -1], [1004, 5001, 8003, 3],
            [1006, 5001, 8001, 8], [1006, 5001, 8002, 80],
            [1007, 5001, 8001, 7], [1007, 5001, 8002, 75],
            [1008, 5001, 8001, 9], [1008, 5001, 8002, 88],
            [1010, 5001, 8001, 8], [1010, 5001, 8002, 84],
            [1011, 5001, 8001, 8], [1011, 5001, 8002, 90],
            [1012, 5001, 8001, 9], [1012, 5001, 8002, 85],
            // Aisha Biology/English for final-grade + GPA/report-card checks.
            [1001, 5002, 8004, 18], [1001, 5002, 8005, 88],
            [1001, 5003, 8006, 45],
            // Karl weighted chemistry: labs 10/20 (w1), 20/20 (w3), exam 90/100.
            [1011, 5007, 8007, 10], [1011, 5007, 8008, 20], [1011, 5007, 8009, 90],
            // Ivan ungraded Advisory.
            [1009, 5006, 8010, 8],
        ];
        ct_insert_rows($pdo, 'gradebook_grades',
            ['student_id', 'course_period_id', 'assignment_id', 'points'], $grades);

        // Teacher gradebook configuration. Teacher 2: unweighted quarters,
        // semester = 40% Q1 + 60% Q2. Weighted teacher: category and
        // assignment weighting both on.
        ct_insert_rows($pdo, 'program_user_config',
            ['user_id', 'program', 'title', 'value'],
            [
                [2, 'Gradebook', 'SEM-4', '40'],
                [2, 'Gradebook', 'SEM-5', '60'],
                [2, 'Gradebook', 'FY-2', '50'],
                [2, 'Gradebook', 'FY-3', '50'],
                [9002, 'Gradebook', 'WEIGHT', 'Y'],
                [9002, 'Gradebook', 'WEIGHT_ASSIGNMENTS', 'Y'],
            ]);

        // Pre-existing saved final grades. CT-07 recalculates and overwrites
        // the Q1 rows from gradebook points; the Q2 rows (Lina numeric,
        // Karl N/A) then drive the CT-13 semester calculation.
        ct_insert_rows($pdo, 'student_report_card_grades',
            ['syear', 'school_id', 'student_id', 'course_period_id',
             'report_card_grade_id', 'grade_percent', 'marking_period_id',
             'grade_letter', 'weighted_gp', 'unweighted_gp', 'gp_scale',
             'credit_attempted', 'credit_earned', 'course_title', 'id',
             'class_rank', 'credit_hours'],
            [
                [2026, 1, 1012, 5001, 6, 80.0, 4, 'B-', 2.75, null, 4.00,
                    1, 1, 'Algebra I', 10001, 'Y', 1.00],
                [2026, 1, 1012, 5001, 3, 90.0, 5, 'A-', 3.75, null, 4.00,
                    1, 1, 'Algebra I', 10002, 'Y', 1.00],
                [2026, 1, 1011, 5001, 8, 70.0, 4, 'C-', 1.75, null, 4.00,
                    1, 1, 'Algebra I', 10003, 'Y', 1.00],
                [2026, 1, 1011, 5001, 15, null, 5, 'N/A', null, null, 4.00,
                    1, 0, 'Algebra I', 10004, 'Y', 1.00],
            ]);

        // Eligibility activity memberships + one stale historical record.
        // Current-week records are created by the real EnterEligibility page.
        ct_insert_rows($pdo, 'student_eligibility_activities',
            ['syear', 'student_id', 'activity_id'],
            [[2026, 1001, 2], [2026, 1002, 1]]);
        ct_insert_rows($pdo, 'eligibility',
            ['student_id', 'syear', 'school_date', 'period_id',
             'eligibility_code', 'course_period_id'],
            [[1001, 2026, '2026-09-07', 4, 'PASSING', 5001]]);

        // Disposable test-account passwords. The runner supplies a random
        // password through the environment; standalone seeding generates one
        // and discards it. No password is written to any deliverable.
        $testPassword = ct_env('CT_TEST_PASSWORD') ?: bin2hex(random_bytes(24));
        $hash = password_hash($testPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('UPDATE staff SET password = ? WHERE staff_id IN (1,2,3,9002)');
        $stmt->execute([$hash]);
        $stmt = $pdo->prepare(
            'UPDATE students SET password = ? WHERE student_id IN (1,1001,1002,1003,1004,1005,1006,1007,1008,1009,1010,1011,1012)'
        );
        $stmt->execute([$hash]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ct_seed_counts($pdo);
}

if (PHP_SAPI === 'cli'
    && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $counts = ct_seed();
        echo json_encode(['seeded' => true, 'counts' => $counts],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    } catch (Throwable $e) {
        fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}
