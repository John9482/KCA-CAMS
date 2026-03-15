<?php
/**
 * CAMS - Evaluation API
 * Handles all evaluation-related operations
 */

session_start();
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../config/constants.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user = getCurrentUser($pdo);
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit();
}

// Handle different actions based on user type
switch ($action) {
    // Student actions
    case 'get_my_evaluations':
        requireStudent($pdo, $user);
        getMyEvaluations($pdo, $user);
        break;
        
    case 'get_evaluation_details':
        requireStudent($pdo, $user);
        getEvaluationDetails($pdo, $user);
        break;
        
    case 'get_evaluation_summary':
        requireStudent($pdo, $user);
        getEvaluationSummary($pdo, $user);
        break;
        
    // Supervisor actions
    case 'get_students_evaluations':
        requireSupervisor($pdo, $user);
        getStudentsEvaluations($pdo, $user);
        break;
        
    case 'get_pending_evaluations':
        requireSupervisor($pdo, $user);
        getPendingEvaluations($pdo, $user);
        break;
        
    case 'get_student_evaluation_form':
        requireSupervisor($pdo, $user);
        getStudentEvaluationForm($pdo, $user);
        break;
        
    case 'submit_evaluation':
        requireSupervisor($pdo, $user);
        submitEvaluation($pdo, $user);
        break;
        
    case 'update_evaluation':
        requireSupervisor($pdo, $user);
        updateEvaluation($pdo, $user);
        break;
        
    case 'get_student_evaluation_history':
        requireSupervisor($pdo, $user);
        getStudentEvaluationHistory($pdo, $user);
        break;
        
    // Admin actions
    case 'get_all_evaluations':
        requireAdmin($pdo, $user);
        getAllEvaluations($pdo, $user);
        break;
        
    case 'get_evaluation_statistics':
        requireAdmin($pdo, $user);
        getEvaluationStatistics($pdo, $user);
        break;
        
    case 'export_evaluations':
        requireAdmin($pdo, $user);
        exportEvaluations($pdo, $user);
        break;
        
    case 'get_student_performance_report':
        requireAdmin($pdo, $user);
        getStudentPerformanceReport($pdo, $user);
        break;
        
    case 'get_supervisor_evaluation_summary':
        requireAdmin($pdo, $user);
        getSupervisorEvaluationSummary($pdo, $user);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Require student access
 */
function requireStudent($pdo, $user) {
    if ($user['user_type'] != 'student') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Student access required.']);
        exit();
    }
}

/**
 * Require supervisor access
 */
function requireSupervisor($pdo, $user) {
    if ($user['user_type'] != 'supervisor') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Supervisor access required.']);
        exit();
    }
}

/**
 * Require admin access
 */
function requireAdmin($pdo, $user) {
    if ($user['user_type'] != 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin access required.']);
        exit();
    }
}

/**
 * Get student's own evaluations
 */
function getMyEvaluations($pdo, $user) {
    try {
        // Get student_id from user_id
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $studentId = $student['student_id'];
        
        // Get all evaluations for this student
        $stmt = $pdo->prepare("
            SELECT 
                e.*,
                u.first_name as supervisor_first_name,
                u.last_name as supervisor_last_name,
                u.email as supervisor_email
            FROM evaluations e
            JOIN supervisors s ON e.supervisor_id = s.supervisor_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.student_id = ?
            ORDER BY e.evaluation_date DESC
        ");
        $stmt->execute([$studentId]);
        $evaluations = $stmt->fetchAll();
        
        // Calculate average scores
        $averageScores = [];
        if (!empty($evaluations)) {
            $totalScores = [
                'technical_skills' => 0,
                'communication_skills' => 0,
                'professionalism' => 0,
                'initiative' => 0,
                'teamwork' => 0,
                'problem_solving' => 0,
                'punctuality' => 0,
                'total_score' => 0
            ];
            
            foreach ($evaluations as $eval) {
                $totalScores['technical_skills'] += $eval['technical_skills'];
                $totalScores['communication_skills'] += $eval['communication_skills'];
                $totalScores['professionalism'] += $eval['professionalism'];
                $totalScores['initiative'] += $eval['initiative'];
                $totalScores['teamwork'] += $eval['teamwork'];
                $totalScores['problem_solving'] += $eval['problem_solving'];
                $totalScores['punctuality'] += $eval['punctuality'];
                $totalScores['total_score'] += $eval['total_score'];
            }
            
            $count = count($evaluations);
            foreach ($totalScores as $key => $value) {
                $averageScores[$key] = round($value / $count, 2);
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'evaluations' => $evaluations,
                'average_scores' => $averageScores,
                'total_evaluations' => count($evaluations)
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getMyEvaluations: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluation details
 */
function getEvaluationDetails($pdo, $user) {
    try {
        $evaluationId = isset($_GET['evaluation_id']) ? (int)$_GET['evaluation_id'] : 0;
        
        if (!$evaluationId) {
            echo json_encode(['success' => false, 'message' => 'Evaluation ID is required']);
            return;
        }
        
        // Get student_id
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $studentId = $student['student_id'];
        
        // Get evaluation details
        $stmt = $pdo->prepare("
            SELECT 
                e.*,
                u.first_name as supervisor_first_name,
                u.last_name as supervisor_last_name,
                u.email as supervisor_email,
                s.department,
                s.designation
            FROM evaluations e
            JOIN supervisors sup ON e.supervisor_id = sup.supervisor_id
            JOIN users u ON sup.user_id = u.user_id
            LEFT JOIN students s ON e.student_id = s.student_id
            WHERE e.evaluation_id = ? AND e.student_id = ?
        ");
        $stmt->execute([$evaluationId, $studentId]);
        $evaluation = $stmt->fetch();
        
        if (!$evaluation) {
            echo json_encode(['success' => false, 'message' => 'Evaluation not found']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $evaluation
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getEvaluationDetails: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluation summary for student
 */
function getEvaluationSummary($pdo, $user) {
    try {
        // Get student_id
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student record not found']);
            return;
        }
        
        $studentId = $student['student_id'];
        
        // Get summary statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_evaluations,
                AVG(technical_skills) as avg_technical,
                AVG(communication_skills) as avg_communication,
                AVG(professionalism) as avg_professionalism,
                AVG(initiative) as avg_initiative,
                AVG(teamwork) as avg_teamwork,
                AVG(problem_solving) as avg_problem_solving,
                AVG(punctuality) as avg_punctuality,
                AVG(total_score) as avg_total_score,
                MAX(total_score) as max_score,
                MIN(total_score) as min_score
            FROM evaluations
            WHERE student_id = ?
        ");
        $stmt->execute([$studentId]);
        $summary = $stmt->fetch();
        
        // Get evaluations by type
        $stmt = $pdo->prepare("
            SELECT 
                evaluation_type,
                COUNT(*) as count,
                AVG(total_score) as avg_score
            FROM evaluations
            WHERE student_id = ?
            GROUP BY evaluation_type
        ");
        $stmt->execute([$studentId]);
        $byType = $stmt->fetchAll();
        
        // Get latest evaluation
        $stmt = $pdo->prepare("
            SELECT * FROM evaluations 
            WHERE student_id = ? 
            ORDER BY evaluation_date DESC 
            LIMIT 1
        ");
        $stmt->execute([$studentId]);
        $latest = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'by_type' => $byType,
                'latest_evaluation' => $latest
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getEvaluationSummary: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluations for all students assigned to supervisor
 */
function getStudentsEvaluations($pdo, $user) {
    try {
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Get all students with their evaluation summaries
        $stmt = $pdo->prepare("
            SELECT 
                s.student_id,
                u.first_name,
                u.last_name,
                u.email,
                s.student_number,
                s.department,
                s.course,
                s.attachment_status,
                s.start_date,
                s.end_date,
                (SELECT COUNT(*) FROM evaluations WHERE student_id = s.student_id) as evaluation_count,
                (SELECT AVG(total_score) FROM evaluations WHERE student_id = s.student_id) as average_score,
                (SELECT MAX(evaluation_date) FROM evaluations WHERE student_id = s.student_id) as last_evaluation,
                (SELECT evaluation_type FROM evaluations WHERE student_id = s.student_id ORDER BY evaluation_date DESC LIMIT 1) as last_evaluation_type
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ?
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute([$supervisorId]);
        $students = $stmt->fetchAll();
        
        // Get evaluation statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_evaluations,
                AVG(total_score) as overall_average,
                COUNT(DISTINCT student_id) as students_with_evaluations
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            WHERE s.supervisor_id = ?
        ");
        $stmt->execute([$supervisorId]);
        $stats = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'statistics' => $stats,
                'students' => $students
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getStudentsEvaluations: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get pending evaluations for supervisor
 */
function getPendingEvaluations($pdo, $user) {
    try {
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Determine pending evaluations based on attachment duration
        $today = date('Y-m-d');
        
        // Students who need mid-term evaluation (halfway through attachment)
        $stmt = $pdo->prepare("
            SELECT 
                s.student_id,
                u.first_name,
                u.last_name,
                u.email,
                s.student_number,
                s.start_date,
                s.end_date,
                DATEDIFF(s.end_date, s.start_date) as total_days,
                DATEDIFF(?, s.start_date) as days_completed,
                ROUND((DATEDIFF(?, s.start_date) / DATEDIFF(s.end_date, s.start_date)) * 100) as progress_percentage,
                CASE 
                    WHEN NOT EXISTS (SELECT 1 FROM evaluations WHERE student_id = s.student_id AND evaluation_type = 'midterm') 
                    THEN 'midterm'
                    WHEN NOT EXISTS (SELECT 1 FROM evaluations WHERE student_id = s.student_id AND evaluation_type = 'final')
                    THEN 'final'
                    ELSE NULL
                END as pending_evaluation_type
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.supervisor_id = ? 
            AND s.attachment_status = 'ongoing'
            AND s.start_date IS NOT NULL
            AND s.end_date IS NOT NULL
            HAVING pending_evaluation_type IS NOT NULL
            ORDER BY s.start_date
        ");
        $stmt->execute([$today, $today, $supervisorId]);
        $pending = $stmt->fetchAll();
        
        // Get count of pending evaluations
        $count = count($pending);
        
        echo json_encode([
            'success' => true,
            'count' => $count,
            'data' => $pending
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getPendingEvaluations: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluation form for a specific student
 */
function getStudentEvaluationForm($pdo, $user) {
    try {
        $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
        $type = isset($_GET['type']) ? $_GET['type'] : 'midterm';
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student ID is required']);
            return;
        }
        
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Check if student is assigned to this supervisor
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, s.student_number
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
            return;
        }
        
        // Check if evaluation already exists for this type
        $stmt = $pdo->prepare("
            SELECT * FROM evaluations 
            WHERE student_id = ? AND evaluation_type = ?
        ");
        $stmt->execute([$studentId, $type]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Return existing evaluation for editing
            $mode = 'edit';
        } else {
            $mode = 'new';
            $existing = null;
        }
        
        // Get attendance summary for context
        $attendanceSummary = getAttendanceSummary($pdo, $studentId);
        
        // Get previous evaluations for reference
        $stmt = $pdo->prepare("
            SELECT evaluation_type, evaluation_date, total_score, grade
            FROM evaluations 
            WHERE student_id = ? 
            ORDER BY evaluation_date DESC
        ");
        $stmt->execute([$studentId]);
        $previous = $stmt->fetchAll();
        
        // Evaluation criteria weights
        $criteria = [
            'technical_skills' => ['label' => 'Technical Skills', 'weight' => 20, 'max' => 100],
            'communication_skills' => ['label' => 'Communication Skills', 'weight' => 15, 'max' => 100],
            'professionalism' => ['label' => 'Professionalism', 'weight' => 15, 'max' => 100],
            'initiative' => ['label' => 'Initiative', 'weight' => 10, 'max' => 100],
            'teamwork' => ['label' => 'Teamwork', 'weight' => 15, 'max' => 100],
            'problem_solving' => ['label' => 'Problem Solving', 'weight' => 15, 'max' => 100],
            'punctuality' => ['label' => 'Punctuality', 'weight' => 10, 'max' => 100]
        ];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'mode' => $mode,
                'student' => $student,
                'evaluation' => $existing,
                'attendance_summary' => $attendanceSummary,
                'previous_evaluations' => $previous,
                'criteria' => $criteria,
                'evaluation_type' => $type
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getStudentEvaluationForm: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Submit new evaluation
 */
function submitEvaluation($pdo, $user) {
    try {
        // Verify CSRF token
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $studentId = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
        $evaluationType = isset($_POST['evaluation_type']) ? sanitize($_POST['evaluation_type']) : '';
        $evaluationDate = isset($_POST['evaluation_date']) ? $_POST['evaluation_date'] : date('Y-m-d');
        
        // Validate required fields
        if (!$studentId || !$evaluationType) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            return;
        }
        
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Check if student is assigned to this supervisor
        $stmt = $pdo->prepare("
            SELECT s.*, u.user_id as student_user_id, u.first_name, u.last_name
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ? AND s.supervisor_id = ?
        ");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
            return;
        }
        
        // Check if evaluation already exists for this type
        $stmt = $pdo->prepare("
            SELECT evaluation_id FROM evaluations 
            WHERE student_id = ? AND evaluation_type = ?
        ");
        $stmt->execute([$studentId, $evaluationType]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            echo json_encode(['success' => false, 'message' => ucfirst($evaluationType) . ' evaluation already exists for this student']);
            return;
        }
        
        // Get evaluation scores from POST
        $scores = [
            'technical_skills' => isset($_POST['technical_skills']) ? (int)$_POST['technical_skills'] : 0,
            'communication_skills' => isset($_POST['communication_skills']) ? (int)$_POST['communication_skills'] : 0,
            'professionalism' => isset($_POST['professionalism']) ? (int)$_POST['professionalism'] : 0,
            'initiative' => isset($_POST['initiative']) ? (int)$_POST['initiative'] : 0,
            'teamwork' => isset($_POST['teamwork']) ? (int)$_POST['teamwork'] : 0,
            'problem_solving' => isset($_POST['problem_solving']) ? (int)$_POST['problem_solving'] : 0,
            'punctuality' => isset($_POST['punctuality']) ? (int)$_POST['punctuality'] : 0
        ];
        
        // Validate scores are between 0 and 100
        foreach ($scores as $key => $value) {
            if ($value < 0 || $value > 100) {
                echo json_encode(['success' => false, 'message' => 'Scores must be between 0 and 100']);
                return;
            }
        }
        
        // Calculate total score based on weights
        $weights = [
            'technical_skills' => 20,
            'communication_skills' => 15,
            'professionalism' => 15,
            'initiative' => 10,
            'teamwork' => 15,
            'problem_solving' => 15,
            'punctuality' => 10
        ];
        
        $totalScore = 0;
        foreach ($weights as $key => $weight) {
            $totalScore += ($scores[$key] / 100) * $weight;
        }
        
        // Calculate grade
        $grade = calculateGrade($totalScore);
        
        // Get text fields
        $strengths = isset($_POST['strengths']) ? sanitize($_POST['strengths']) : '';
        $areasForImprovement = isset($_POST['areas_for_improvement']) ? sanitize($_POST['areas_for_improvement']) : '';
        $comments = isset($_POST['comments']) ? sanitize($_POST['comments']) : '';
        $recommendations = isset($_POST['recommendations']) ? sanitize($_POST['recommendations']) : '';
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // Insert evaluation
        $sql = "INSERT INTO evaluations (
                    student_id, supervisor_id, evaluation_type, evaluation_date,
                    technical_skills, communication_skills, professionalism,
                    initiative, teamwork, problem_solving, punctuality,
                    total_score, grade, strengths, areas_for_improvement,
                    comments, recommendations
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?
                )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $studentId, $supervisorId, $evaluationType, $evaluationDate,
            $scores['technical_skills'], $scores['communication_skills'], $scores['professionalism'],
            $scores['initiative'], $scores['teamwork'], $scores['problem_solving'], $scores['punctuality'],
            $totalScore, $grade, $strengths, $areasForImprovement,
            $comments, $recommendations
        ]);
        
        $evaluationId = $pdo->lastInsertId();
        
        // Update student status if final evaluation
        if ($evaluationType == 'final') {
            $stmt = $pdo->prepare("UPDATE students SET attachment_status = 'completed' WHERE student_id = ?");
            $stmt->execute([$studentId]);
        }
        
        // Log activity
        logActivity($pdo, 'evaluation_submitted', "Submitted $evaluationType evaluation for student ID: $studentId", $user['user_id']);
        
        // Send notification to student
        $message = "Your $evaluationType evaluation has been submitted. Score: $totalScore% (Grade: $grade)";
        sendNotification($pdo, $student['student_user_id'], 'New Evaluation Submitted', $message, 'info', $evaluationId, 'evaluation');
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Evaluation submitted successfully',
            'data' => [
                'evaluation_id' => $evaluationId,
                'total_score' => $totalScore,
                'grade' => $grade
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        logActivity($pdo, 'api_error', 'Error in submitEvaluation: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Update existing evaluation
 */
function updateEvaluation($pdo, $user) {
    try {
        // Verify CSRF token
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        $evaluationId = isset($_POST['evaluation_id']) ? (int)$_POST['evaluation_id'] : 0;
        
        if (!$evaluationId) {
            echo json_encode(['success' => false, 'message' => 'Evaluation ID is required']);
            return;
        }
        
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Check if evaluation belongs to this supervisor
        $stmt = $pdo->prepare("
            SELECT e.*, s.student_id, u.user_id as student_user_id
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.evaluation_id = ? AND e.supervisor_id = ?
        ");
        $stmt->execute([$evaluationId, $supervisorId]);
        $evaluation = $stmt->fetch();
        
        if (!$evaluation) {
            echo json_encode(['success' => false, 'message' => 'Evaluation not found or not authorized to update']);
            return;
        }
        
        // Get updated scores from POST
        $scores = [
            'technical_skills' => isset($_POST['technical_skills']) ? (int)$_POST['technical_skills'] : $evaluation['technical_skills'],
            'communication_skills' => isset($_POST['communication_skills']) ? (int)$_POST['communication_skills'] : $evaluation['communication_skills'],
            'professionalism' => isset($_POST['professionalism']) ? (int)$_POST['professionalism'] : $evaluation['professionalism'],
            'initiative' => isset($_POST['initiative']) ? (int)$_POST['initiative'] : $evaluation['initiative'],
            'teamwork' => isset($_POST['teamwork']) ? (int)$_POST['teamwork'] : $evaluation['teamwork'],
            'problem_solving' => isset($_POST['problem_solving']) ? (int)$_POST['problem_solving'] : $evaluation['problem_solving'],
            'punctuality' => isset($_POST['punctuality']) ? (int)$_POST['punctuality'] : $evaluation['punctuality']
        ];
        
        // Calculate total score
        $weights = [
            'technical_skills' => 20,
            'communication_skills' => 15,
            'professionalism' => 15,
            'initiative' => 10,
            'teamwork' => 15,
            'problem_solving' => 15,
            'punctuality' => 10
        ];
        
        $totalScore = 0;
        foreach ($weights as $key => $weight) {
            $totalScore += ($scores[$key] / 100) * $weight;
        }
        
        $grade = calculateGrade($totalScore);
        
        // Update evaluation
        $sql = "UPDATE evaluations SET 
                    technical_skills = ?,
                    communication_skills = ?,
                    professionalism = ?,
                    initiative = ?,
                    teamwork = ?,
                    problem_solving = ?,
                    punctuality = ?,
                    total_score = ?,
                    grade = ?,
                    strengths = ?,
                    areas_for_improvement = ?,
                    comments = ?,
                    recommendations = ?
                WHERE evaluation_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $scores['technical_skills'],
            $scores['communication_skills'],
            $scores['professionalism'],
            $scores['initiative'],
            $scores['teamwork'],
            $scores['problem_solving'],
            $scores['punctuality'],
            $totalScore,
            $grade,
            $_POST['strengths'] ?? $evaluation['strengths'],
            $_POST['areas_for_improvement'] ?? $evaluation['areas_for_improvement'],
            $_POST['comments'] ?? $evaluation['comments'],
            $_POST['recommendations'] ?? $evaluation['recommendations'],
            $evaluationId
        ]);
        
        // Log activity
        logActivity($pdo, 'evaluation_updated', "Updated evaluation ID: $evaluationId", $user['user_id']);
        
        // Send notification to student
        $message = "Your {$evaluation['evaluation_type']} evaluation has been updated. New score: $totalScore% (Grade: $grade)";
        sendNotification($pdo, $evaluation['student_user_id'], 'Evaluation Updated', $message, 'info', $evaluationId, 'evaluation');
        
        echo json_encode([
            'success' => true,
            'message' => 'Evaluation updated successfully',
            'data' => [
                'total_score' => $totalScore,
                'grade' => $grade
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in updateEvaluation: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluation history for a specific student
 */
function getStudentEvaluationHistory($pdo, $user) {
    try {
        $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student ID is required']);
            return;
        }
        
        // Get supervisor_id
        $stmt = $pdo->prepare("SELECT supervisor_id FROM supervisors WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor record not found']);
            return;
        }
        
        $supervisorId = $supervisor['supervisor_id'];
        
        // Check if student is assigned to this supervisor
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE student_id = ? AND supervisor_id = ?");
        $stmt->execute([$studentId, $supervisorId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to you']);
            return;
        }
        
        // Get evaluation history
        $stmt = $pdo->prepare("
            SELECT 
                e.*,
                DATE_FORMAT(e.evaluation_date, '%Y-%m-%d') as formatted_date,
                DATE_FORMAT(e.submitted_at, '%Y-%m-%d %H:%i') as submitted_at_formatted
            FROM evaluations e
            WHERE e.student_id = ?
            ORDER BY e.evaluation_date DESC
        ");
        $stmt->execute([$studentId]);
        $history = $stmt->fetchAll();
        
        // Calculate progress over time
        $progress = [];
        foreach ($history as $index => $eval) {
            $progress[] = [
                'evaluation_number' => $index + 1,
                'date' => $eval['formatted_date'],
                'type' => $eval['evaluation_type'],
                'score' => $eval['total_score'],
                'grade' => $eval['grade']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'history' => $history,
                'progress' => $progress,
                'total_evaluations' => count($history)
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getStudentEvaluationHistory: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get all evaluations (admin view)
 */
function getAllEvaluations($pdo, $user) {
    try {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $offset = ($page - 1) * $limit;
        
        $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
        $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;
        $department = isset($_GET['department']) ? $_GET['department'] : null;
        $evaluationType = isset($_GET['evaluation_type']) ? $_GET['evaluation_type'] : null;
        
        // Build query
        $sql = "
            SELECT 
                e.*,
                s.student_number,
                stu.first_name as student_first_name,
                stu.last_name as student_last_name,
                stu.email as student_email,
                sup.staff_id,
                su.first_name as supervisor_first_name,
                su.last_name as supervisor_last_name,
                su.email as supervisor_email
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users stu ON s.user_id = stu.user_id
            JOIN supervisors sup ON e.supervisor_id = sup.supervisor_id
            JOIN users su ON sup.user_id = su.user_id
            WHERE 1=1
        ";
        $params = [];
        
        if ($startDate && $endDate) {
            $sql .= " AND e.evaluation_date BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }
        
        if ($department) {
            $sql .= " AND s.department = ?";
            $params[] = $department;
        }
        
        if ($evaluationType) {
            $sql .= " AND e.evaluation_type = ?";
            $params[] = $evaluationType;
        }
        
        // Get total count
        $countSql = str_replace("SELECT e.*, s.student_number, stu.first_name, stu.last_name, stu.email, sup.staff_id, su.first_name, su.last_name, su.email", "SELECT COUNT(*) as count", $sql);
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalCount = $stmt->fetch()['count'];
        
        // Get paginated results
        $sql .= " ORDER BY e.evaluation_date DESC, e.submitted_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $evaluations = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $evaluations,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getAllEvaluations: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get evaluation statistics (admin view)
 */
function getEvaluationStatistics($pdo, $user) {
    try {
        $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
        
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Overall statistics
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_evaluations,
                AVG(total_score) as average_score,
                MAX(total_score) as highest_score,
                MIN(total_score) as lowest_score,
                COUNT(DISTINCT student_id) as students_evaluated,
                COUNT(DISTINCT supervisor_id) as supervisors_evaluated,
                SUM(CASE WHEN evaluation_type = 'midterm' THEN 1 ELSE 0 END) as midterm_count,
                SUM(CASE WHEN evaluation_type = 'final' THEN 1 ELSE 0 END) as final_count,
                SUM(CASE WHEN evaluation_type = 'weekly' THEN 1 ELSE 0 END) as weekly_count,
                SUM(CASE WHEN evaluation_type = 'monthly' THEN 1 ELSE 0 END) as monthly_count
            FROM evaluations
            WHERE evaluation_date BETWEEN ? AND ?
        ");
        $stmt->execute([$startDate, $endDate]);
        $overall = $stmt->fetch();
        
        // Average scores by department
        $stmt = $pdo->prepare("
            SELECT 
                s.department,
                COUNT(*) as evaluations,
                AVG(e.total_score) as avg_score,
                AVG(e.technical_skills) as avg_technical,
                AVG(e.communication_skills) as avg_communication,
                AVG(e.professionalism) as avg_professionalism
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            WHERE e.evaluation_date BETWEEN ? AND ?
            GROUP BY s.department
            ORDER BY avg_score DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        $byDepartment = $stmt->fetchAll();
        
        // Grade distribution
        $stmt = $pdo->prepare("
            SELECT 
                grade,
                COUNT(*) as count
            FROM evaluations
            WHERE evaluation_date BETWEEN ? AND ?
            GROUP BY grade
            ORDER BY grade
        ");
        $stmt->execute([$startDate, $endDate]);
        $gradeDistribution = $stmt->fetchAll();
        
        // Monthly trend
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(evaluation_date, '%Y-%m') as month,
                COUNT(*) as count,
                AVG(total_score) as avg_score
            FROM evaluations
            WHERE evaluation_date >= DATE_SUB(?, INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(evaluation_date, '%Y-%m')
            ORDER BY month
        ");
        $stmt->execute([$startDate]);
        $monthlyTrend = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'overall' => $overall,
                'by_department' => $byDepartment,
                'grade_distribution' => $gradeDistribution,
                'monthly_trend' => $monthlyTrend,
                'period' => [
                    'year' => $year,
                    'month' => $month,
                    'month_name' => date('F', strtotime($startDate)),
                    'start_date' => $startDate,
                    'end_date' => $endDate
                ]
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getEvaluationStatistics: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Export evaluations (admin view)
 */
function exportEvaluations($pdo, $user) {
    try {
        $format = isset($_GET['format']) ? $_GET['format'] : 'csv';
        $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
        $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
        
        // Get evaluation data
        $stmt = $pdo->prepare("
            SELECT 
                e.evaluation_date,
                e.evaluation_type,
                stu.first_name as student_first_name,
                stu.last_name as student_last_name,
                stu.email as student_email,
                s.student_number,
                s.department,
                s.course,
                su.first_name as supervisor_first_name,
                su.last_name as supervisor_last_name,
                su.email as supervisor_email,
                e.technical_skills,
                e.communication_skills,
                e.professionalism,
                e.initiative,
                e.teamwork,
                e.problem_solving,
                e.punctuality,
                e.total_score,
                e.grade,
                e.strengths,
                e.areas_for_improvement,
                e.comments,
                e.recommendations
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users stu ON s.user_id = stu.user_id
            JOIN supervisors sup ON e.supervisor_id = sup.supervisor_id
            JOIN users su ON sup.user_id = su.user_id
            WHERE e.evaluation_date BETWEEN ? AND ?
            ORDER BY e.evaluation_date DESC, stu.last_name
        ");
        $stmt->execute([$startDate, $endDate]);
        $data = $stmt->fetchAll();
        
        if ($format == 'csv') {
            // Generate CSV
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="evaluations_export_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($output, [
                'Date', 'Type', 'Student First Name', 'Student Last Name', 'Student Email', 
                'Student Number', 'Department', 'Course', 'Supervisor First Name', 'Supervisor Last Name',
                'Supervisor Email', 'Technical Skills', 'Communication Skills', 'Professionalism',
                'Initiative', 'Teamwork', 'Problem Solving', 'Punctuality', 'Total Score',
                'Grade', 'Strengths', 'Areas for Improvement', 'Comments', 'Recommendations'
            ]);
            
            // Add data
            foreach ($data as $row) {
                fputcsv($output, [
                    $row['evaluation_date'],
                    $row['evaluation_type'],
                    $row['student_first_name'],
                    $row['student_last_name'],
                    $row['student_email'],
                    $row['student_number'],
                    $row['department'],
                    $row['course'],
                    $row['supervisor_first_name'],
                    $row['supervisor_last_name'],
                    $row['supervisor_email'],
                    $row['technical_skills'],
                    $row['communication_skills'],
                    $row['professionalism'],
                    $row['initiative'],
                    $row['teamwork'],
                    $row['problem_solving'],
                    $row['punctuality'],
                    $row['total_score'],
                    $row['grade'],
                    $row['strengths'],
                    $row['areas_for_improvement'],
                    $row['comments'],
                    $row['recommendations']
                ]);
            }
            
            fclose($output);
            exit();
            
        } elseif ($format == 'excel') {
            // For Excel, we'll generate HTML table
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="evaluations_export_' . date('Y-m-d') . '.xls"');
            
            echo "<table border='1'>";
            echo "<tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Student Name</th>
                    <th>Student Number</th>
                    <th>Department</th>
                    <th>Course</th>
                    <th>Supervisor</th>
                    <th>Technical</th>
                    <th>Communication</th>
                    <th>Professionalism</th>
                    <th>Initiative</th>
                    <th>Teamwork</th>
                    <th>Problem Solving</th>
                    <th>Punctuality</th>
                    <th>Total Score</th>
                    <th>Grade</th>
                  </tr>";
            
            foreach ($data as $row) {
                echo "<tr>
                        <td>{$row['evaluation_date']}</td>
                        <td>{$row['evaluation_type']}</td>
                        <td>{$row['student_first_name']} {$row['student_last_name']}</td>
                        <td>{$row['student_number']}</td>
                        <td>{$row['department']}</td>
                        <td>{$row['course']}</td>
                        <td>{$row['supervisor_first_name']} {$row['supervisor_last_name']}</td>
                        <td>{$row['technical_skills']}</td>
                        <td>{$row['communication_skills']}</td>
                        <td>{$row['professionalism']}</td>
                        <td>{$row['initiative']}</td>
                        <td>{$row['teamwork']}</td>
                        <td>{$row['problem_solving']}</td>
                        <td>{$row['punctuality']}</td>
                        <td>{$row['total_score']}</td>
                        <td>{$row['grade']}</td>
                      </tr>";
            }
            
            echo "</table>";
            exit();
            
        } else {
            echo json_encode(['success' => false, 'message' => 'Unsupported export format']);
        }
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in exportEvaluations: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get student performance report (admin view)
 */
function getStudentPerformanceReport($pdo, $user) {
    try {
        $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
        
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Student ID is required']);
            return;
        }
        
        // Get student info
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone
            FROM students s
            JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch();
        
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            return;
        }
        
        // Get all evaluations
        $stmt = $pdo->prepare("
            SELECT 
                e.*,
                u.first_name as supervisor_first_name,
                u.last_name as supervisor_last_name
            FROM evaluations e
            JOIN supervisors sup ON e.supervisor_id = sup.supervisor_id
            JOIN users u ON sup.user_id = u.user_id
            WHERE e.student_id = ?
            ORDER BY e.evaluation_date
        ");
        $stmt->execute([$studentId]);
        $evaluations = $stmt->fetchAll();
        
        // Get attendance summary
        $attendance = getAttendanceSummary($pdo, $studentId);
        
        // Calculate progress
        $progress = getAttachmentProgress($pdo, $studentId);
        
        // Calculate overall grade
        $overallGrade = 'N/A';
        $averageScore = 0;
        if (!empty($evaluations)) {
            $totalScore = array_sum(array_column($evaluations, 'total_score'));
            $averageScore = $totalScore / count($evaluations);
            $overallGrade = calculateGrade($averageScore);
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'student' => $student,
                'evaluations' => $evaluations,
                'attendance' => $attendance,
                'progress' => $progress,
                'overall' => [
                    'average_score' => round($averageScore, 2),
                    'overall_grade' => $overallGrade,
                    'total_evaluations' => count($evaluations)
                ]
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getStudentPerformanceReport: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Get supervisor evaluation summary (admin view)
 */
function getSupervisorEvaluationSummary($pdo, $user) {
    try {
        $supervisorId = isset($_GET['supervisor_id']) ? (int)$_GET['supervisor_id'] : 0;
        
        if (!$supervisorId) {
            echo json_encode(['success' => false, 'message' => 'Supervisor ID is required']);
            return;
        }
        
        // Get supervisor info
        $stmt = $pdo->prepare("
            SELECT sup.*, u.first_name, u.last_name, u.email
            FROM supervisors sup
            JOIN users u ON sup.user_id = u.user_id
            WHERE sup.supervisor_id = ?
        ");
        $stmt->execute([$supervisorId]);
        $supervisor = $stmt->fetch();
        
        if (!$supervisor) {
            echo json_encode(['success' => false, 'message' => 'Supervisor not found']);
            return;
        }
        
        // Get evaluation statistics for this supervisor
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_evaluations,
                AVG(total_score) as average_score,
                COUNT(DISTINCT student_id) as students_evaluated,
                SUM(CASE WHEN evaluation_type = 'midterm' THEN 1 ELSE 0 END) as midterm_count,
                SUM(CASE WHEN evaluation_type = 'final' THEN 1 ELSE 0 END) as final_count,
                SUM(CASE WHEN evaluation_type = 'weekly' THEN 1 ELSE 0 END) as weekly_count,
                SUM(CASE WHEN evaluation_type = 'monthly' THEN 1 ELSE 0 END) as monthly_count
            FROM evaluations
            WHERE supervisor_id = ?
        ");
        $stmt->execute([$supervisorId]);
        $stats = $stmt->fetch();
        
        // Get students evaluated by this supervisor
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                s.student_id,
                u.first_name,
                u.last_name,
                u.email,
                s.student_number,
                (SELECT COUNT(*) FROM evaluations WHERE student_id = s.student_id) as eval_count,
                (SELECT AVG(total_score) FROM evaluations WHERE student_id = s.student_id) as avg_score
            FROM evaluations e
            JOIN students s ON e.student_id = s.student_id
            JOIN users u ON s.user_id = u.user_id
            WHERE e.supervisor_id = ?
            ORDER BY u.last_name
        ");
        $stmt->execute([$supervisorId]);
        $students = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'supervisor' => $supervisor,
                'statistics' => $stats,
                'students' => $students
            ]
        ]);
        
    } catch (Exception $e) {
        logActivity($pdo, 'api_error', 'Error in getSupervisorEvaluationSummary: ' . $e->getMessage(), $user['user_id']);
        echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
}

/**
 * Calculate grade based on score
 */
function calculateGrade($score) {
    if ($score >= 85) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 55) return 'C';
    if ($score >= 40) return 'D';
    return 'F';
}
?>