<?php
// ============================================
// CAMS - CONSTANTS CONFIGURATION
// ============================================

// Session configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds

// User types
define('USER_STUDENT', 'student');
define('USER_SUPERVISOR', 'supervisor');
define('USER_ADMIN', 'admin');

// Application statuses
define('APP_PENDING', 'pending');
define('APP_UNDER_REVIEW', 'under_review');
define('APP_APPROVED', 'approved');
define('APP_REJECTED', 'rejected');
define('APP_REQUIRES_REVISION', 'requires_revision');

// Attachment statuses
define('ATTACH_NOT_APPLIED', 'not_applied');
define('ATTACH_PENDING', 'pending');
define('ATTACH_APPROVED', 'approved');
define('ATTACH_REJECTED', 'rejected');
define('ATTACH_ONGOING', 'ongoing');
define('ATTACH_COMPLETED', 'completed');
define('ATTACH_TERMINATED', 'terminated');

// Document types
define('DOC_LOGBOOK', 'logbook');
define('DOC_REPORT', 'report');
define('DOC_CERTIFICATE', 'certificate');
define('DOC_OTHER', 'other');
define('DOC_LETTER', 'letter');
define('DOC_CV', 'cv');
define('DOC_INSURANCE', 'insurance');

// Evaluation types
define('EVAL_MIDTERM', 'midterm');
define('EVAL_FINAL', 'final');
define('EVAL_WEEKLY', 'weekly');
define('EVAL_MONTHLY', 'monthly');

// File upload settings
define('MAX_UPLOAD_SIZE', 10485760); // 10MB in bytes
define('ALLOWED_DOC_TYPES', serialize([
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
    'image/gif'
]));

// Path constants
define('BASE_URL', 'http://localhost/camss/');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/camss/assets/uploads/');
define('DOCUMENTS_PATH', UPLOAD_PATH . 'documents/');
define('PROFILES_PATH', UPLOAD_PATH . 'profiles/');
define('TEMP_PATH', UPLOAD_PATH . 'temp/');

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0777, true);
if (!file_exists(DOCUMENTS_PATH)) mkdir(DOCUMENTS_PATH, 0777, true);
if (!file_exists(PROFILES_PATH)) mkdir(PROFILES_PATH, 0777, true);
if (!file_exists(TEMP_PATH)) mkdir(TEMP_PATH, 0777, true);

// Email domains - CORRECTED as per database
define('STUDENT_EMAIL_DOMAIN', '@students.kca.ac.ke');
define('SUPERVISOR_EMAIL_DOMAIN', '@kca.ac.ke');
define('ADMIN_EMAIL_DOMAIN', '@kca.ac.ke');

// System settings keys
define('SETTING_SITE_NAME', 'site_name');
define('SETTING_SITE_EMAIL', 'site_email');
define('SETTING_ATTACHMENT_DURATION', 'attachment_duration');
?>