<?php
require 'auth.php';
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $event_id = $_POST['id'];
    $reason = $_POST['reason'] ?? 'No reason provided';
    $user_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Get the event data before deleting
        $stmt = $pdo->prepare("
            SELECT e.*, u.username 
            FROM events e 
            LEFT JOIN users u ON e.created_by = u.id 
            WHERE e.id = ?
        ");
        $stmt->execute([$event_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$event) {
            throw new Exception("Event not found");
        }
        
        // 2. Insert into history table
        $history_stmt = $pdo->prepare("
            INSERT INTO deleted_events_history 
            (original_id, event_name, event_date, year, umrah_packs, holiday_packs, 
             created_by, deleted_by, username, reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $history_stmt->execute([
            $event['id'],
            $event['event_name'],
            $event['event_date'],
            $event['year'],
            $event['umrah_packs'],
            $event['holiday_packs'],
            $event['created_by'],
            $user_id,
            $event['username'],
            $reason
        ]);
        
        // 3. Now delete from events table
        $delete_stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $delete_stmt->execute([$event_id]);
        
        $pdo->commit();
        
        $_SESSION['success_message'] = "Event deleted successfully. It has been saved to history.";
        header("Location: dashboard.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error deleting event: " . $e->getMessage();
        header("Location: dashboard.php");
        exit();
    }
} else {
    header("Location: dashboard.php");
    exit();
}