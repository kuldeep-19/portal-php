<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['student_id'])) { echo json_encode(['error'=>'Unauthorized']); exit(); }

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$id AND student_id={$_SESSION['student_id']}");
}
echo json_encode(['success'=>true]);
?>
