<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $title = $_POST['title'];
        $amount = $_POST['amount'];
        $type = $_POST['type'];
        $category = $_POST['category'];
        $date = $_POST['date'];

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO transactions (title, amount, type, category, transaction_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $amount, $type, $category, $date]);
        } else {
            $stmt = $pdo->prepare("UPDATE transactions SET title = ?, amount = ?, type = ?, category = ?, transaction_date = ? WHERE id = ?");
            $stmt->execute([$title, $amount, $type, $category, $date, $id]);
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
        $stmt->execute([$id]);
    }

    $redirect_url = 'index.php?view=' . ($_POST['view'] ?? 'all');
    if (isset($_POST['month'])) $redirect_url .= '&month=' . $_POST['month'];
    if (isset($_POST['year'])) $redirect_url .= '&year=' . $_POST['year'];
    
    header('Location: ' . $redirect_url);
    exit;
}
?>
