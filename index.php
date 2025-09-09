<?php
include 'db.php';

// Fungsi untuk mendapatkan satu tugas berdasarkan ID
function getTodoById($id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM todos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $todo = $result->fetch_assoc();
    $stmt->close();
    return $todo;
}

// Menangani penambahan atau pengeditan tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_task'])) {
    $title = $_POST['title'];
    $deadline = $_POST['deadline'] ?: null;
    $priority = $_POST['priority'];
    $description = $_POST['description'];
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;

    if ($id) {
        // Logika untuk mengedit tugas
        $stmt = $conn->prepare("UPDATE todos SET title=?, deadline=?, priority=?, description=? WHERE id=?");
        $stmt->bind_param("ssssi", $title, $deadline, $priority, $description, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        // Logika untuk menambahkan tugas baru
        $stmt = $conn->prepare("INSERT INTO todos (title, deadline, priority, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $deadline, $priority, $description);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: index.php');
    exit();
}

// Menangani aksi penghapusan atau menandai selesai
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id = intval($_POST['id']);

    if ($action == 'toggle_complete') {
        $stmt = $conn->prepare("UPDATE todos SET completed = NOT completed WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM todos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: index.php');
    exit();
}

// Cek jika ada mode edit
$edit_todo = null;
if (isset($_GET['edit_id'])) {
    $edit_todo = getTodoById(intval($_GET['edit_id']), $conn);
}

// Menentukan filter untuk tampilan
$filter = isset($_GET['show']) ? $_GET['show'] : 'all';
$sql = "SELECT * FROM todos";
$orderBy = " ORDER BY completed ASC, deadline ASC";

if ($filter == 'unfinished') {
    $sql .= " WHERE completed = FALSE";
} elseif ($filter == 'completed') {
    $sql .= " WHERE completed = TRUE";
}

$sql .= $orderBy;
$result = $conn->query($sql);
$todos = [];
while ($row = $result->fetch_assoc()) {
    $todos[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Todo List</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1>To Do List</h1>
        
        <form method="post" class="add-task-form">
            <input type="hidden" name="submit_task" value="1">
            <input type="hidden" name="id" value="<?= $edit_todo['id'] ?? '' ?>">
            <label>Judul Task:</label>
            <input type="text" name="title" required placeholder="Masukkan judul task..." value="<?= htmlspecialchars($edit_todo['title'] ?? '') ?>">
            
            <label>Deadline:</label>
            <input type="date" name="deadline" value="<?= htmlspecialchars($edit_todo['deadline'] ?? '') ?>">
            
            <label>Prioritas:</label>
            <select name="priority">
                <option value="Low" <?= (isset($edit_todo['priority']) && $edit_todo['priority'] == 'Low') ? 'selected' : '' ?>>Low</option>
                <option value="Medium" <?= (isset($edit_todo['priority']) && $edit_todo['priority'] == 'Medium') ? 'selected' : '' ?>>Medium</option>
                <option value="High" <?= (isset($edit_todo['priority']) && $edit_todo['priority'] == 'High') ? 'selected' : '' ?>>High</option>
            </select>
            
            <label>Deskripsi:</label>
            <textarea name="description" placeholder="Deskripsi detail task..."><?= htmlspecialchars($edit_todo['description'] ?? '') ?></textarea>
            
            <button type="submit"><?= $edit_todo ? 'Simpan Perubahan' : 'Tambah Task' ?></button>
            <?php if ($edit_todo): ?>
                <a href="index.php" class="cancel-button">Batal</a>
            <?php endif; ?>
        </form>

        <div class="filter-buttons">
            <a href="?show=all" class="filter-button <?= ($filter == 'all') ? 'active' : '' ?>">Semua Tugas</a>
            <a href="?show=unfinished" class="filter-button <?= ($filter == 'unfinished') ? 'active' : '' ?>">Belum Selesai</a>
            <a href="?show=completed" class="filter-button <?= ($filter == 'completed') ? 'active' : '' ?>">Selesai</a>
        </div>

        <ul class="todo-list">
            <?php foreach ($todos as $todo): ?>
                <li class="todo-item <?= $todo['completed'] ? 'completed' : '' ?>">
                    <div class="task-info">
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $todo['id'] ?>">
                            <input type="hidden" name="action" value="toggle_complete">
                            <input type="checkbox" onchange="this.form.submit()" <?= $todo['completed'] ? 'checked' : '' ?>>
                        </form>
                        <div class="task-details">
                            <strong style="text-decoration: <?= $todo['completed'] ? 'line-through' : 'none' ?>;"><?= htmlspecialchars($todo['title']) ?></strong>
                            <span class="priority priority-<?= $todo['priority'] ?>">
                                <?= $todo['priority'] ?>
                            </span>
                            <small>Deadline: <?= $todo['deadline'] ? date('d/m/Y', strtotime($todo['deadline'])) : '-' ?></small>
                            <p style="text-decoration: <?= $todo['completed'] ? 'line-through' : 'none' ?>;"><?= nl2br(htmlspecialchars($todo['description'])) ?></p>
                        </div>
                    </div>
                    
                    <div class="actions">
                        <a href="index.php?edit_id=<?= $todo['id'] ?>" class="edit-button" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus task ini?');">
                            <input type="hidden" name="id" value="<?= $todo['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="delete-button" title="Hapus"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>