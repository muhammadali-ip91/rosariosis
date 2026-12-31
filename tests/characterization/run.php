<?php
/**
 * One-command characterization runner for RosarioSIS.
 *
 * Normal mode resets the dedicated test database, seeds it, runs CT-01 to
 * CT-14 against the real application code, and compares normalized output
 * with golden.json. It never writes golden.json. It then runs the SCR
 * audit-trail scenarios CT-15 to CT-22 (scr_scenarios.php) and reports
 * that gate separately; the SCR scenarios never touch golden.json.
 *
 * Baseline capture mode (--capture-golden) is the only mode that writes
 * golden.json. Use it only on untouched code, or after classifying every
 * difference as intended change / defect fixed / regression.
 *
 * Page-script logic (Schedule, Percent, EnterEligibility) is driven in a
 * subprocess with a controlled session/request against a symlink overlay
 * whose config.inc.php points at the test database. The application tree
 * itself is not modified.
 */

declare(strict_types=1);

require_once __DIR__ . '/seed.php';

/* -------------------------------------------------------------------------
 * Normalisation helpers
 * ---------------------------------------------------------------------- */

function ct_normalize($value)
{
    if (is_array($value)) {
        $out = [];
        foreach ($value as $key => $item) {
            $out[$key] = ct_normalize($item);
        }
        return $out;
    }
    if (is_string($value)) {
        $trimmed = trim($value);
        if (preg_match('/^-?\d+$/', $trimmed)) {
            return (int) $trimmed;
        }
        if (preg_match('/^-?\d+\.\d+$/', $trimmed)) {
            $number = round((float) $trimmed, 4);
            // JSON round-trips 1.0 as 1; canonicalise integral values so
            // strict comparison is stable across capture/normal modes.
            return floor($number) === $number ? (int) $number : $number;
        }
        return $trimmed;
    }
    if (is_float($value)) {
        $number = round($value, 4);
        return floor($number) === $number ? (int) $number : $number;
    }
    return $value;
}

function ct_html_text(string $html): string
{
    // Insert separators between tags so table cells do not concatenate.
    $html = preg_replace('/></', '> <', $html);
    $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string) $text);
}

function ct_phrases_present(string $text, array $phrases): array
{
    $out = [];
    foreach ($phrases as $phrase) {
        $out[$phrase] = mb_strpos($text, $phrase) !== false;
    }
    return $out;
}

/* -------------------------------------------------------------------------
 * Worker subprocess: bootstraps RosarioSIS against the test overlay and
 * performs one action. Input/output are JSON; HTML is reduced to text.
 * ---------------------------------------------------------------------- */

function ct_worker(): int
{
    // Warehouse.php and page scripts are written for global scope. Declare
    // the globals they assign/read so including them here behaves like a
    // normal web request instead of trapping config/state in local scope.
    global $DatabaseType, $DatabaseServer, $DatabasePort, $DatabaseUsername,
        $DatabasePassword, $DatabaseName, $wkhtmltopdfPath, $DefaultSyear,
        $RosarioNotifyAddress, $RosarioErrorsAddress, $RosarioLocales,
        $TrustedProxies, $RosarioPath, $LocalePath, $_ROSARIO,
        $RosarioModules, $RosarioPlugins, $RosarioCoreModules,
        $RosarioCorePlugins, $RosarioActions, $error, $warning, $note, $THIS_RET,
        $student_days_absent, $cal_days, $sum, $calendars_RET, $current_RET,
        $extra, $student_id;

    $payload = json_decode((string) stream_get_contents(STDIN), true);
    if (!is_array($payload)) {
        fwrite(STDERR, "Invalid worker payload\n");
        return 2;
    }
    $overlay = getenv('CT_OVERLAY');
    $sessionPath = getenv('CT_SESSION_PATH');
    if (!$overlay || !is_dir($overlay)) {
        fwrite(STDERR, "CT_OVERLAY is not set\n");
        return 2;
    }

    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    chdir($overlay);

    $_SERVER['SCRIPT_NAME'] = 'Modules.php';
    $_SERVER['PHP_SELF'] = 'Modules.php';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['HTTP_HOST'] = '127.0.0.1';
    $_SERVER['QUERY_STRING'] = http_build_query($payload['request'] ?? []);

    $session = array_merge([
        'DefaultSyear' => '2026',
        'token' => 'characterization-token',
        'locale' => 'en_US.utf8',
        'UserSyear' => '2026',
        'UserSchool' => '1',
        'UserMP' => '4',
        'STAFF_ID' => '1',
    ], $payload['session'] ?? []);
    foreach (['STUDENT_ID', 'student_id', 'staff_id', 'UserCoursePeriod'] as $key) {
        if (array_key_exists($key, $payload['session'] ?? [])
            && ($payload['session'][$key] === null || $payload['session'][$key] === '')) {
            unset($session[$key]);
        }
    }

    if ($sessionPath) {
        if (!is_dir($sessionPath)) {
            mkdir($sessionPath, 0777, true);
        }
        session_save_path($sessionPath);
    }
    session_name('RosarioSIS');
    session_id('ct' . preg_replace('/[^A-Za-z0-9]/', '', (string) ($payload['id'] ?? 'worker')));
    session_start();
    $_SESSION = $session;
    session_write_close();

    $_REQUEST = $payload['request'] ?? [];
    $_REQUEST['token'] = 'characterization-token';
    $_GET = $_REQUEST;
    $_POST = $_REQUEST;

    $GLOBALS['error'] = [];
    $GLOBALS['warning'] = [];
    $GLOBALS['note'] = [];

    ob_start();
    include $overlay . '/Warehouse.php';
    ob_end_clean();

    $action = (string) ($payload['action'] ?? '');
    $params = $payload['params'] ?? [];
    $result = null;
    $html = '';

    switch ($action) {
        case 'save_enrollment':
            require_once 'modules/Students/includes/SaveEnrollment.fnc.php';
            $GLOBALS['error'] = [];
            SaveEnrollment();
            $result = [
                'errors' => array_values((array) $GLOBALS['error']),
                'remaining_request_keys' => array_keys(
                    (array) ($_REQUEST['values']['student_enrollment'] ?? [])
                ),
            ];
            break;

        case 'calc_seats':
            require_once 'modules/Scheduling/includes/calcSeats0.fnc.php';
            $period = DBGet(
                "SELECT COURSE_PERIOD_ID,MARKING_PERIOD_ID,CALENDAR_ID,TOTAL_SEATS
                 FROM course_periods
                 WHERE COURSE_PERIOD_ID='" . (int) $params['course_period_id'] . "'"
            );
            $result = [
                'filled_seats' => calcSeats0($period[1], (string) $params['date']),
                'total_seats' => $period[1]['TOTAL_SEATS'],
            ];
            break;

        case 'schedule_page':
            ob_start();
            include 'modules/Scheduling/Schedule.php';
            $html = (string) ob_get_clean();
            $text = ct_html_text($html);
            $result = [
                'warnings' => ct_phrases_present($text, [
                    'This section is already full.',
                    'This student is already scheduled into this course.',
                    'There is already a course scheduled in that period.',
                    'There is a conflict.',
                ]),
            ];
            break;

        case 'attendance_daily':
            require_once 'modules/Attendance/includes/UpdateAttendanceDaily.fnc.php';
            foreach ($params['calls'] as $call) {
                UpdateAttendanceDaily((int) $call[0], (string) $call[1]);
            }
            $result = ['calls' => count($params['calls'])];
            break;

        case 'percent_page':
            ob_start();
            include 'modules/Attendance/Percent.php';
            $html = (string) ob_get_clean();
            $text = ct_html_text($html);
            preg_match_all('/\d+(?:\.\d+)?%/', $text, $matches);
            $summaryPos = mb_strpos($text, 'grade level was found');
            $result = [
                'rendered_average_daily_attendance' =>
                    mb_strpos($text, 'Average Daily Attendance') !== false,
                'percentages' => $matches[0],
                'summary_excerpt' => $summaryPos === false
                    ? mb_substr($text, 0, 600)
                    : mb_substr($text, $summaryPos, 600),
            ];
            break;

        case 'final_grades_qtr':
            require_once 'modules/Grades/includes/FinalGrades.inc.php';
            $calculated = FinalGradesQtrOrProCalculate(
                (int) $params['course_period_id'],
                (int) $params['marking_period_id']
            );
            $saved = null;
            if (!empty($params['save']) && $calculated) {
                $saved = FinalGradesSave(
                    (int) $params['course_period_id'],
                    (int) $params['marking_period_id'],
                    $calculated
                );
            }
            $result = ['calculated' => $calculated, 'saved' => $saved];
            break;

        case 'final_grades_sem':
            require_once 'modules/Grades/includes/FinalGrades.inc.php';
            $GLOBALS['warning'] = [];
            $calculated = FinalGradesSemOrFYCalculate(
                (int) $params['course_period_id'],
                (int) $params['marking_period_id'],
                'continue'
            );
            $saved = null;
            if (!empty($params['save']) && $calculated) {
                $saved = FinalGradesSave(
                    (int) $params['course_period_id'],
                    (int) $params['marking_period_id'],
                    $calculated
                );
            }
            $result = [
                'calculated' => $calculated,
                'saved' => $saved,
                'warnings' => array_values((array) $GLOBALS['warning']),
            ];
            break;

        case 'class_metrics':
            require_once 'modules/Grades/includes/Grades.fnc.php';
            $cpId = (int) $params['course_period_id'];
            $mpId = (int) $params['marking_period_id'];
            $studentId = (int) $params['student_id'];
            $gpaRow = GetGpaOrTotalRow($studentId, [$mpId => ''], 0, 'gpa');
            $result = [
                'class_average_percent' => GetClassAveragePercent($cpId, $mpId),
                'class_average' => ct_html_text((string) GetClassAverage($cpId, $mpId, 0)),
                'class_rank' => GetClassRank($studentId, $cpId, $mpId, true),
                'gpa_row' => ct_html_text((string) ($gpaRow[$mpId] ?? '')),
            ];
            break;

        case 'report_absences':
            require_once 'modules/Grades/includes/ReportCards.fnc.php';
            $stList = implode(',', array_map('intval', $params['student_ids']));
            $out = [];
            foreach ($params['student_ids'] as $studentId) {
                $out[(string) $studentId] = [
                    'mp' => GetMPAbsences($stList, (string) $params['marking_period_id'], (string) $studentId),
                    'ytd' => GetYTDAbsences($stList, (string) $params['marking_period_id'], (string) $studentId),
                ];
            }
            $result = $out;
            break;

        case 'eligibility_page':
            ob_start();
            include 'modules/Eligibility/EnterEligibility.php';
            $html = (string) ob_get_clean();
            $text = ct_html_text($html);
            $result = [
                'rendered' => mb_strpos($text, 'Eligibility') !== false,
                'entry_window_error' =>
                    mb_strpos($text, 'You can only enter eligibility') !== false,
            ];
            break;

        case 'role_access':
            $out = [];
            foreach ($params['modnames'] as $modname) {
                $_REQUEST['modname'] = $modname;
                $out[$modname] = [
                    'can_use' => AllowUse($modname),
                    'can_edit' => AllowEdit($modname),
                ];
            }
            $result = [
                'profile' => User('PROFILE'),
                'profile_id' => User('PROFILE_ID'),
                'access' => $out,
            ];
            break;

        case 'login_verify':
            $password = getenv('CT_TEST_PASSWORD') ?: '';
            $staffHash = DBGetOne(
                "SELECT PASSWORD FROM staff WHERE USERNAME='admin' AND SYEAR='2026'"
            );
            $studentHash = DBGetOne(
                "SELECT PASSWORD FROM students WHERE USERNAME='ct_aisha'"
            );
            $result = [
                'admin_password_verifies' => $password !== ''
                    && password_verify($password, (string) $staffHash),
                'student_password_verifies' => $password !== ''
                    && password_verify($password, (string) $studentHash),
            ];
            break;

        default:
            fwrite(STDERR, "Unknown worker action: {$action}\n");
            return 2;
    }

    echo json_encode(['ok' => true, 'result' => ct_normalize($result)],
        JSON_UNESCAPED_SLASHES) . PHP_EOL;
    return 0;
}

if (in_array('--worker', $argv ?? [], true)) {
    try {
        exit(ct_worker());
    } catch (Throwable $e) {
        fwrite(STDERR, 'Worker failed: ' . $e->getMessage()
            . ' at ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
        exit(1);
    }
}

/* -------------------------------------------------------------------------
 * Runner infrastructure
 * ---------------------------------------------------------------------- */

function ct_make_overlay(string $appRoot, array $dbConfig): string
{
    $overlay = sys_get_temp_dir() . '/ct_rosariosis_' . bin2hex(random_bytes(6));
    if (!mkdir($overlay, 0777, true) && !is_dir($overlay)) {
        throw new RuntimeException('Unable to create overlay directory.');
    }
    foreach (scandir($appRoot) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..' || $entry === '.git'
            || $entry === 'config.inc.php') {
            continue;
        }
        if (!symlink($appRoot . '/' . $entry, $overlay . '/' . $entry)) {
            throw new RuntimeException('Unable to symlink application entry: ' . $entry);
        }
    }
    $config = "<?php\n"
        . '$DatabaseType = ' . var_export('mysql', true) . ";\n"
        . '$DatabaseServer = ' . var_export($dbConfig['host'], true) . ";\n"
        . '$DatabasePort = ' . var_export((int) $dbConfig['port'], true) . ";\n"
        . '$DatabaseUsername = ' . var_export($dbConfig['user'], true) . ";\n"
        . '$DatabasePassword = ' . var_export($dbConfig['password'], true) . ";\n"
        . '$DatabaseName = ' . var_export($dbConfig['name'], true) . ";\n"
        . '$wkhtmltopdfPath = ' . var_export('', true) . ";\n"
        . '$DefaultSyear = ' . var_export('2026', true) . ";\n"
        . '$RosarioNotifyAddress = ' . var_export('', true) . ";\n"
        . '$RosarioErrorsAddress = ' . var_export('', true) . ";\n"
        . '$RosarioLocales = ' . var_export(['en_US.utf8'], true) . ";\n"
        . '$TrustedProxies = ' . var_export('', true) . ";\n";
    file_put_contents($overlay . '/config.inc.php', $config);
    mkdir($overlay . '/sessions', 0777, true);
    return $overlay;
}

function ct_remove_overlay(string $overlay): void
{
    if (!is_dir($overlay) || strpos(basename($overlay), 'ct_rosariosis_') !== 0) {
        return;
    }
    foreach (scandir($overlay) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $overlay . '/' . $entry;
        if (is_link($path) || is_file($path)) {
            unlink($path);
        } elseif (is_dir($path)) {
            foreach (scandir($path) ?: [] as $child) {
                if ($child !== '.' && $child !== '..') {
                    unlink($path . '/' . $child);
                }
            }
            rmdir($path);
        }
    }
    rmdir($overlay);
}

final class CtRunner
{
    public PDO $pdo;
    public string $overlay;
    private int $workerSeq = 0;

    public function __construct(PDO $pdo, string $overlay)
    {
        $this->pdo = $pdo;
        $this->overlay = $overlay;
    }

    public function worker(string $action, array $params = [], array $session = [], array $request = []): array
    {
        $this->workerSeq++;
        $payload = [
            'id' => $action . $this->workerSeq,
            'action' => $action,
            'params' => $params,
            'session' => $session,
            'request' => $request,
        ];
        $env = getenv();
        $env['CT_OVERLAY'] = $this->overlay;
        $env['CT_SESSION_PATH'] = $this->overlay . '/sessions';
        $process = proc_open(
            [PHP_BINARY, '-d', 'display_errors=0', __FILE__, '--worker'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            $env
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start worker subprocess.');
        }
        fwrite($pipes[0], json_encode($payload));
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $decoded = json_decode(trim((string) $stdout), true);
        if ($exit !== 0 || !is_array($decoded) || empty($decoded['ok'])) {
            throw new RuntimeException(
                "Worker {$action} failed (exit {$exit}): " . trim((string) $stderr)
                . ' stdout=' . trim((string) $stdout)
            );
        }
        return $decoded['result'];
    }

    public function rows(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return ct_normalize($stmt->fetchAll());
    }

    public function one(string $sql, array $params = []): ?array
    {
        $rows = $this->rows($sql, $params);
        return $rows[0] ?? null;
    }

    public function value(string $sql, array $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return ct_normalize($stmt->fetchColumn());
    }

    public function exec(string $sql, array $params = []): void
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }
}

function ct_admin_session(array $extra = []): array
{
    return array_merge(['STAFF_ID' => '1', 'STUDENT_ID' => null], $extra);
}

function ct_teacher_session(array $extra = []): array
{
    return array_merge(['STAFF_ID' => '2', 'STUDENT_ID' => null], $extra);
}

function ct_schedule_request(int $studentId, int $courseId, int $coursePeriodId, bool $confirm = false): array
{
    $request = [
        'modname' => 'Scheduling/Schedule.php',
        'modfunc' => 'choose_course',
        'student_id' => (string) $studentId,
        'course_id' => (string) $courseId,
        'course_period_id' => (string) $coursePeriodId,
        'day_date' => '10',
        'month_date' => '09',
        'year_date' => '2026',
    ];
    if ($confirm) {
        $request['delete_ok'] = '1';
    }
    return $request;
}

function ct_final_grade_subset(array $calculated, array $studentIds): array
{
    $out = [];
    foreach ($studentIds as $studentId) {
        $row = $calculated[(string) $studentId][1] ?? $calculated[$studentId][1] ?? null;
        $out[(string) $studentId] = $row === null ? null : [
            'grade_percent' => $row['GRADE_PERCENT'] ?? null,
            'grade_letter' => $row['GRADE_LETTER'] ?? null,
            'report_card_grade_id' => $row['REPORT_CARD_GRADE_ID'] ?? null,
        ];
    }
    return ct_normalize($out);
}

function ct_eligibility_codes(CtRunner $r, int $coursePeriodId, array $studentIds): array
{
    $out = [];
    foreach ($studentIds as $studentId) {
        // The page stamps rows with the run date; capture the code only and
        // normalise the date away (documented volatile field).
        $out[(string) $studentId] = $r->value(
            'SELECT eligibility_code FROM eligibility
             WHERE course_period_id = ? AND student_id = ?
             ORDER BY school_date DESC, created_at DESC LIMIT 1',
            [$coursePeriodId, $studentId]
        );
    }
    return $out;
}

/* -------------------------------------------------------------------------
 * Scenarios CT-01 .. CT-14 (aligned with Characterization_Test_Plan.md)
 * They run in order against one seeded database; later scenarios may use
 * state created by earlier ones, exactly as a user journey would.
 * ---------------------------------------------------------------------- */

function ct_scenarios(): array
{
    return [
        'CT-01' => [
            'title' => 'Enrol student; overlapping enrolment refused',
            'kind' => 'real function: SaveEnrollment()',
            'run' => function (CtRunner $r): array {
                $session = ct_admin_session(['student_id' => '1005']);
                $values = ['values' => ['student_enrollment' => ['new' => [
                    'SCHOOL_ID' => '1', 'GRADE_ID' => '7',
                    'START_DATE' => '2026-06-15', 'ENROLLMENT_CODE' => '3',
                    'NEXT_SCHOOL' => '1', 'CALENDAR_ID' => '1', 'LAST_SCHOOL' => '1',
                ]]]];
                $first = $r->worker('save_enrollment', [], $session, $values);
                $afterFirst = $r->rows(
                    'SELECT syear, school_id, grade_id, start_date, end_date, calendar_id
                     FROM student_enrollment WHERE student_id = 1005 ORDER BY start_date'
                );
                $overlap = ['values' => ['student_enrollment' => ['new' => [
                    'SCHOOL_ID' => '1', 'GRADE_ID' => '7',
                    'START_DATE' => '2026-09-01', 'ENROLLMENT_CODE' => '3',
                    'NEXT_SCHOOL' => '1', 'CALENDAR_ID' => '1', 'LAST_SCHOOL' => '1',
                ]]]];
                $second = $r->worker('save_enrollment', [], $session, $overlap);
                return [
                    'first_errors' => $first['errors'],
                    'enrolment_after_first' => $afterFirst,
                    'overlap_errors' => $second['errors'],
                    'enrolment_count_after_overlap' => $r->value(
                        'SELECT COUNT(*) FROM student_enrollment WHERE student_id = 1005'
                    ),
                ];
            },
        ],

        'CT-02' => [
            'title' => 'Schedule enrolled student into course section; seat count moves',
            'kind' => 'real page script: Scheduling/Schedule.php + calcSeats0()',
            'run' => function (CtRunner $r): array {
                $before = $r->worker('calc_seats',
                    ['course_period_id' => 5001, 'date' => '2026-09-10'],
                    ct_admin_session());
                $page = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1005']),
                    ct_schedule_request(1005, 4001, 5001));
                $after = $r->worker('calc_seats',
                    ['course_period_id' => 5001, 'date' => '2026-09-10'],
                    ct_admin_session());
                return [
                    'seats_before' => $before,
                    'page_warnings' => $page['warnings'],
                    'schedule_row' => $r->one(
                        'SELECT course_id, course_period_id, mp, marking_period_id, start_date, end_date
                         FROM schedule WHERE student_id = 1005 AND course_period_id = 5001'
                    ),
                    'seats_after' => $after,
                ];
            },
        ],

        'CT-03' => [
            'title' => 'Scheduling conflict/full/duplicate warnings and confirmation behaviour',
            'kind' => 'real page script: Scheduling/Schedule.php (Prompt confirm path)',
            'run' => function (CtRunner $r): array {
                $out = [];
                // Hana already has Algebra Period 1; History is also Period 1.
                $out['period_conflict_no_confirm'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1008']),
                    ct_schedule_request(1008, 4005, 5005, false))['warnings'];
                $out['period_conflict_inserted_without_confirm'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1008 AND course_period_id = 5005'
                );
                $out['period_conflict_confirm'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1008']),
                    ct_schedule_request(1008, 4005, 5005, true))['warnings'];
                $out['period_conflict_inserted_with_confirm'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1008 AND course_period_id = 5005'
                );
                // Same course, different section: duplicate-course warning.
                $out['duplicate_course_no_confirm'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1008']),
                    ct_schedule_request(1008, 4001, 5008, false))['warnings'];
                $out['duplicate_course_inserted'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1008 AND course_period_id = 5008'
                );
                // Jia tries the exact same course period again: refused.
                $out['exact_duplicate'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1010']),
                    ct_schedule_request(1010, 4001, 5001, true))['warnings'];
                $out['exact_duplicate_rows'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1010 AND course_period_id = 5001'
                );
                // Ivan tries the full Art section (1 seat, Fatima in it).
                $out['full_section_no_confirm'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1009']),
                    ct_schedule_request(1009, 4004, 5004, false))['warnings'];
                $out['full_section_inserted_without_confirm'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1009 AND course_period_id = 5004'
                );
                $out['full_section_confirm'] = $r->worker('schedule_page', [],
                    ct_admin_session(['student_id' => '1009']),
                    ct_schedule_request(1009, 4004, 5004, true))['warnings'];
                $out['full_section_inserted_with_confirm'] = $r->value(
                    'SELECT COUNT(*) FROM schedule WHERE student_id = 1009 AND course_period_id = 5004'
                );
                return $out;
            },
        ],

        'CT-04' => [
            'title' => 'Mixed present/absent/tardy/half-day attendance -> daily state',
            'kind' => 'real function: UpdateAttendanceDaily()',
            'run' => function (CtRunner $r): array {
                $r->worker('attendance_daily', ['calls' => [
                    [1006, '2026-09-10'], [1006, '2026-09-11'],
                    [1007, '2026-09-10'], [1007, '2026-09-11'],
                ]], ct_admin_session());
                return [
                    'daily_rows' => $r->rows(
                        'SELECT student_id, school_date, minutes_present, state_value, marking_period_id
                         FROM attendance_day
                         WHERE student_id IN (1006, 1007)
                           AND school_date IN (\'2026-09-10\', \'2026-09-11\')
                         ORDER BY student_id, school_date'
                    ),
                ];
            },
        ],

        'CT-05' => [
            'title' => 'Average daily attendance summary over a pinned window',
            'kind' => 'real page script: Attendance/Percent.php + DB state check',
            'run' => function (CtRunner $r): array {
                $page = $r->worker('percent_page', [], ct_admin_session(), [
                    'modname' => 'Attendance/Percent.php',
                    'day_start' => '07', 'month_start' => '09', 'year_start' => '2026',
                    'day_end' => '11', 'month_end' => '09', 'year_end' => '2026',
                ]);
                return [
                    'page' => $page,
                    'seeded_student_state_totals' => $r->rows(
                        'SELECT student_id, COUNT(*) AS days_recorded,
                                SUM(state_value) AS present_days,
                                SUM(1 - state_value) AS absent_days
                         FROM attendance_day
                         WHERE student_id IN (1006, 1007)
                           AND school_date BETWEEN \'2026-09-07\' AND \'2026-09-11\'
                         GROUP BY student_id ORDER BY student_id'
                    ),
                ];
            },
        ],

        'CT-06' => [
            'title' => 'Gradebook totals: unweighted, weighted, excused/extra-credit, ungraded',
            'kind' => 'real function: FinalGradesQtrOrProCalculate()',
            'run' => function (CtRunner $r): array {
                $algebra = $r->worker('final_grades_qtr',
                    ['course_period_id' => 5001, 'marking_period_id' => 4, 'save' => false],
                    ct_admin_session());
                $chemistry = $r->worker('final_grades_qtr',
                    ['course_period_id' => 5007, 'marking_period_id' => 4, 'save' => false],
                    ct_admin_session());
                $advisory = $r->worker('final_grades_qtr',
                    ['course_period_id' => 5006, 'marking_period_id' => 4, 'save' => false],
                    ct_admin_session());
                return [
                    'algebra_unweighted' => ct_final_grade_subset(
                        $algebra['calculated'], [1001, 1002, 1003, 1004]),
                    'chemistry_category_and_assignment_weighted' =>
                        ct_final_grade_subset($chemistry['calculated'], [1011]),
                    'advisory_ungraded_course_period' => $advisory['calculated'],
                ];
            },
        ],

        'CT-07' => [
            'title' => 'Final grades saved across courses; GPA/class average/rank; credit boundary',
            'kind' => 'real functions: FinalGradesQtrOrProCalculate(), FinalGradesSave(), GetClassAveragePercent(), GetClassRank(), GetGpaOrTotalRow()',
            'run' => function (CtRunner $r): array {
                foreach ([5001, 5002, 5003] as $cpId) {
                    $r->worker('final_grades_qtr',
                        ['course_period_id' => $cpId, 'marking_period_id' => 4, 'save' => true],
                        ct_admin_session());
                }
                $metrics = $r->worker('class_metrics',
                    ['course_period_id' => 5001, 'marking_period_id' => 4, 'student_id' => 1001],
                    ct_admin_session());
                return [
                    'aisha_saved_final_grades' => $r->rows(
                        'SELECT course_period_id, course_title, grade_percent, grade_letter,
                                weighted_gp, gp_scale, credit_attempted, credit_earned
                         FROM student_report_card_grades
                         WHERE student_id = 1001 AND marking_period_id = 4
                         ORDER BY course_period_id'
                    ),
                    'credit_boundary_saved' => $r->rows(
                        'SELECT student_id, grade_percent, grade_letter, weighted_gp,
                                credit_attempted, credit_earned
                         FROM student_report_card_grades
                         WHERE course_period_id = 5001 AND marking_period_id = 4
                           AND student_id IN (1001, 1002, 1003, 1004)
                         ORDER BY student_id'
                    ),
                    'algebra_class_metrics_for_aisha' => $metrics,
                ];
            },
        ],

        'CT-08' => [
            'title' => 'Report-card data rows and absence lines for a student',
            'kind' => 'DB state + real functions: GetMPAbsences(), GetYTDAbsences() (full PDF generation not exercised)',
            'run' => function (CtRunner $r): array {
                $absences = $r->worker('report_absences',
                    ['student_ids' => [1006, 1007], 'marking_period_id' => 4],
                    ct_admin_session());
                return [
                    'aisha_report_card_rows_q1' => $r->rows(
                        'SELECT course_title, grade_percent, grade_letter, weighted_gp,
                                credit_attempted, credit_earned, class_rank
                         FROM student_report_card_grades
                         WHERE student_id = 1001 AND marking_period_id = 4
                         ORDER BY course_period_id'
                    ),
                    'absence_lines' => $absences,
                ];
            },
        ],

        'CT-09' => [
            'title' => 'Eligibility from gradebook: passing student',
            'kind' => 'real page script: Eligibility/EnterEligibility.php?modfunc=gradebook',
            'run' => function (CtRunner $r): array {
                $page = $r->worker('eligibility_page', [],
                    ct_teacher_session(['UserCoursePeriod' => '5001']),
                    ['modname' => 'Eligibility/EnterEligibility.php',
                     'modfunc' => 'gradebook', 'period' => '5001']);
                return [
                    'page' => $page,
                    'codes' => ct_eligibility_codes($r, 5001, [1001]),
                    'activity_memberships' => $r->rows(
                        'SELECT sea.student_id, ea.title
                         FROM student_eligibility_activities sea
                         JOIN eligibility_activities ea ON ea.id = sea.activity_id
                         ORDER BY sea.student_id'
                    ),
                ];
            },
        ],

        'CT-10' => [
            'title' => 'Eligibility boundaries: borderline, failing, incomplete',
            'kind' => 'DB state after real EnterEligibility gradebook run in CT-09',
            'run' => function (CtRunner $r): array {
                return [
                    'codes' => ct_eligibility_codes($r, 5001, [1002, 1003, 1004]),
                ];
            },
        ],

        'CT-11' => [
            'title' => 'Grade change flips eligibility from failing to passing',
            'kind' => 'real page script: Eligibility/EnterEligibility.php?modfunc=gradebook after grade update',
            'run' => function (CtRunner $r): array {
                $before = ct_eligibility_codes($r, 5001, [1003]);
                // Chen's Algebra test: 30 -> 95 (total 32/110 -> 97/110).
                $r->exec(
                    'UPDATE gradebook_grades SET points = 95
                     WHERE student_id = 1003 AND course_period_id = 5001 AND assignment_id = 8002'
                );
                $page = $r->worker('eligibility_page', [],
                    ct_teacher_session(['UserCoursePeriod' => '5001']),
                    ['modname' => 'Eligibility/EnterEligibility.php',
                     'modfunc' => 'gradebook', 'period' => '5001']);
                $algebra = $r->worker('final_grades_qtr',
                    ['course_period_id' => 5001, 'marking_period_id' => 4, 'save' => false],
                    ct_admin_session());
                return [
                    'code_before' => $before,
                    'page' => $page,
                    'code_after' => ct_eligibility_codes($r, 5001, [1003]),
                    'recalculated_final_grade' => ct_final_grade_subset(
                        $algebra['calculated'], [1003]),
                ];
            },
        ],

        'CT-12' => [
            'title' => 'Full/half-day absences flow into report-card absence count',
            'kind' => 'real functions: GetMPAbsences(), GetYTDAbsences() over attendance_day state',
            'run' => function (CtRunner $r): array {
                $absences = $r->worker('report_absences',
                    ['student_ids' => [1006, 1007], 'marking_period_id' => 4],
                    ct_admin_session());
                return [
                    'daily_state_values' => $r->rows(
                        'SELECT student_id, school_date, state_value
                         FROM attendance_day
                         WHERE student_id IN (1006, 1007)
                           AND school_date BETWEEN \'2026-09-07\' AND \'2026-09-11\'
                         ORDER BY student_id, school_date'
                    ),
                    'absence_lines' => $absences,
                    'eligibility_codes_unchanged_by_attendance_alone' =>
                        ct_eligibility_codes($r, 5001, [1006, 1007]),
                ];
            },
        ],

        'CT-13' => [
            'title' => 'Marking-period scoping: semester grade from weighted quarters, N/A quarter skipped',
            'kind' => 'real function: FinalGradesSemOrFYCalculate() + FinalGradesSave()',
            'run' => function (CtRunner $r): array {
                $semester = $r->worker('final_grades_sem',
                    ['course_period_id' => 5001, 'marking_period_id' => 2, 'save' => true],
                    ct_admin_session());
                return [
                    'calculated_semester' => ct_final_grade_subset(
                        $semester['calculated'], [1011, 1012]),
                    'warnings' => $semester['warnings'],
                    'saved_semester_rows' => $r->rows(
                        'SELECT student_id, grade_percent, grade_letter, weighted_gp,
                                credit_attempted, credit_earned
                         FROM student_report_card_grades
                         WHERE course_period_id = 5001 AND marking_period_id = 2
                           AND student_id IN (1011, 1012)
                         ORDER BY student_id'
                    ),
                    'quarter_rows_still_scoped' => $r->rows(
                        'SELECT student_id, marking_period_id, grade_percent, grade_letter
                         FROM student_report_card_grades
                         WHERE course_period_id = 5001 AND student_id IN (1011, 1012)
                           AND marking_period_id IN (4, 5)
                         ORDER BY student_id, marking_period_id'
                    ),
                ];
            },
        ],

        'CT-14' => [
            'title' => 'Role visibility/access and test-account login verification',
            'kind' => 'real functions: AllowUse(), AllowEdit(), User(); password_verify() against seeded hashes',
            'run' => function (CtRunner $r): array {
                $modnames = [
                    'Students/Student.php',
                    'Scheduling/Schedule.php',
                    'Attendance/TakeAttendance.php',
                    'Grades/InputFinalGrades.php',
                    'Grades/ReportCards.php',
                    'Eligibility/EnterEligibility.php',
                    'Eligibility/Student.php',
                ];
                $roles = [
                    'admin' => ct_admin_session(),
                    'teacher' => ct_teacher_session(),
                    'parent' => ['STAFF_ID' => '3', 'STUDENT_ID' => null,
                                 'student_id' => '1001'],
                    'student' => ['STAFF_ID' => null, 'STUDENT_ID' => '1001',
                                  'student_id' => '1001'],
                ];
                $out = [];
                foreach ($roles as $role => $session) {
                    $out[$role] = $r->worker('role_access',
                        ['modnames' => $modnames], $session,
                        ['modname' => 'Students/Student.php']);
                }
                $out['login'] = $r->worker('login_verify', [], ct_admin_session());
                return $out;
            },
        ],
    ];
}

/* -------------------------------------------------------------------------
 * Main
 * ---------------------------------------------------------------------- */

function ct_diff_paths($expected, $actual, string $path = ''): array
{
    if (is_array($expected) && is_array($actual)) {
        $diffs = [];
        foreach (array_keys($expected + $actual) as $key) {
            $child = $path === '' ? (string) $key : $path . '.' . $key;
            if (!array_key_exists($key, $expected)) {
                $diffs[] = $child . ' (unexpected)';
            } elseif (!array_key_exists($key, $actual)) {
                $diffs[] = $child . ' (missing)';
            } else {
                $diffs = array_merge($diffs,
                    ct_diff_paths($expected[$key], $actual[$key], $child));
            }
        }
        return $diffs;
    }
    return $expected === $actual ? [] : [$path];
}

function ct_main(array $argv): int
{
    if (in_array('--help', $argv, true) || in_array('-h', $argv, true)) {
        echo "Usage: php run.php [--capture-golden]\n";
        echo "  (no flag)         Reset+seed test DB, run CT-01..CT-14 vs golden.json, then SCR CT-15..CT-22\n";
        echo "  --capture-golden  Same, but write golden.json (baseline capture only)\n";
        return 0;
    }
    $capture = in_array('--capture-golden', $argv, true);
    $started = microtime(true);

    // Disposable password for seeded test accounts; never printed/stored.
    putenv('CT_TEST_PASSWORD=' . bin2hex(random_bytes(24)));

    $appRoot = ct_app_root();
    $dbConfig = ct_db_config();
    $seedCounts = ct_seed($dbConfig);
    $overlay = ct_make_overlay($appRoot, $dbConfig);

    try {
        $runner = new CtRunner(ct_pdo($dbConfig, true), $overlay);
        $results = [];
        foreach (ct_scenarios() as $id => $scenario) {
            $results[$id] = [
                'title' => $scenario['title'],
                'kind' => $scenario['kind'],
                'output' => ct_normalize(($scenario['run'])($runner)),
            ];
        }
    } finally {
        ct_remove_overlay($overlay);
    }

    $runtime = round(microtime(true) - $started, 3);
    $goldenPath = __DIR__ . '/golden.json';

    if ($capture) {
        $golden = [
            'version' => 1,
            'captured_from' => 'untouched RosarioSIS code; see Characterization_Baseline_Run.md',
            'seed_counts' => $seedCounts,
            'scenarios' => $results,
        ];
        file_put_contents($goldenPath,
            json_encode($golden, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        foreach (array_keys($results) as $id) {
            echo "{$id} CAPTURED\n";
        }
        echo 'Captured ' . count($results) . " scenarios to golden.json\n";
        echo "Runtime: {$runtime}s (reset+seed+scenarios)\n";
        return 0;
    }

    if (!is_file($goldenPath)) {
        fwrite(STDERR, "golden.json not found. Capture a baseline first with --capture-golden on untouched code.\n");
        return 2;
    }
    $golden = json_decode((string) file_get_contents($goldenPath), true);
    $expected = $golden['scenarios'] ?? [];
    $passed = 0;
    $failed = [];
    foreach ($results as $id => $result) {
        $expectedOutput = $expected[$id]['output'] ?? null;
        if ($expectedOutput === $result['output']) {
            echo "{$id} PASS\n";
            $passed++;
        } else {
            echo "{$id} FAIL\n";
            $diffs = ct_diff_paths($expectedOutput, $result['output']);
            foreach (array_slice($diffs, 0, 20) as $diff) {
                echo "  differs: {$diff}\n";
            }
            if (count($diffs) > 20) {
                echo '  ... and ' . (count($diffs) - 20) . " more differing paths\n";
            }
            $failed[] = $id;
        }
    }
    $total = count($results);
    $percent = $total ? round($passed / $total * 100, 1) : 0;
    echo "Summary: {$passed}/{$total} scenarios identical to golden ({$percent}%)\n";
    echo "Runtime: {$runtime}s (reset+seed+scenarios)\n";
    $exitCode = 0;
    if ($failed) {
        echo 'Failed: ' . implode(', ', $failed) . "\n";
        echo "Classify each difference as intended change, defect fixed, or regression before updating golden.json.\n";
        $exitCode = 1;
    }
    // SCR gate (CT-15..CT-22): reported separately, never part of golden.
    $scrScript = __DIR__ . '/scr_scenarios.php';
    if (is_file($scrScript)) {
        echo "SCR audit-trail scenarios (separate gate, not in golden):\n";
        $scrCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($scrScript)
            . ' ' . escapeshellarg($appRoot);
        passthru($scrCmd, $scrExit);
        if ($scrExit !== 0) {
            $exitCode = 1;
        }
    }
    return $exitCode;
}

try {
    exit(ct_main($argv ?? []));
} catch (Throwable $e) {
    fwrite(STDERR, 'Characterization run failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
