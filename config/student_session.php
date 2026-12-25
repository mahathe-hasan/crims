<?php
require_once __DIR__ . '/security.php';
crims_start_session();

// যদি স্টুডেন্ট আইডি সেশনে না থাকে, তবে স্টুডেন্ট লগইন পেজে পাঠিয়ে দেবে
if (!isset($_SESSION['student_portal_id']) || ($_SESSION['auth_role'] ?? '') !== 'student') {
    header("Location: ../student_profile/login.php");
    exit();
}
?>