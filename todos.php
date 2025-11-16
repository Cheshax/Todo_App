<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit;
}

include 'db.php';
include 'utils.php';
$user_id = $_SESSION['user_id'];

// Fetch categories for filters
$catsStmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY name");
$catsStmt->execute([$user_id]);
$cats = $catsStmt->fetchAll();

// Sorting map (whitelist to avoid SQL injection)
$sortParam = $_GET['sort'] ?? 'created_desc';
$sortMap = [
  'created_desc' => 't.created_at DESC',
  'created_asc' => 't.created_at ASC',
  'due_asc' => 't.due_date ASC',
  'due_desc' => 't.due_date DESC',
  'priority_desc' => "FIELD(t.priority, 'high','medium','low') DESC",
  'priority_asc' => "FIELD(t.priority, 'high','medium','low') ASC",
  'status_asc' => 't.status ASC',
  'status_desc' => 't.status DESC'
  , 'category_asc' => 'c.name ASC',
  'category_desc' => 'c.name DESC'
];
$order = $sortMap[$sortParam] ?? 't.created_at DESC';

// === Export to CSV ===
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
  $where = "WHERE t.user_id = ?";
  $params = [$user_id];

  if ($_GET['search'] ?? '') {
    $s = "%{$_GET['search']}%";
    $where .= " AND (t.title LIKE ? OR t.description LIKE ?)";
    $params[] = $s;
    $params[] = $s;
  }
  if ($_GET['status'] ?? '') {
    // $where .= " AND t.status = ?";
    $where .= " AND LOWER(t.status) = LOWER(?)";

    $params[] = $_GET['status'];
  }
  if ($_GET['category'] ?? '') {
    $where .= " AND t.category_id = ?";
    $params[] = $_GET['category'];
  }

  $stmt = $pdo->prepare("SELECT t.id, t.title, t.description, t.status, t.priority, t.notifications,
                           t.due_date, c.name AS category, t.attachment, t.created_at
                           FROM todos t
                           LEFT JOIN categories c ON t.category_id = c.id
                           $where
                           ORDER BY " . $order);
  $stmt->execute($params);
  $todos = $stmt->fetchAll(PDO::FETCH_ASSOC);

  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename=todos_export.csv');

  $output = fopen('php://output', 'w');
  fputcsv($output, ['ID', 'Title', 'Description', 'Status', 'Priority', 'Notifications', 'Due Date', 'Category', 'Attachment', 'Created At']);

  foreach ($todos as $t) {
    fputcsv($output, [
      $t['id'],
      $t['title'],
      $t['description'],
      ucfirst($t['status']),
      ucfirst($t['priority']),
      $t['notifications'] ? 'Yes' : 'No',
      $t['due_date'],
      $t['category'] ?? 'None',
      $t['attachment'] ? basename($t['attachment']) : '—',
      $t['created_at']
    ]);
  }
  fclose($output);
  exit;
}

// === QUICK COMPLETE ===
if (isset($_GET['complete'])) {
  $id = (int)$_GET['complete'];
  $stmt = $pdo->prepare("UPDATE todos SET status = 'completed' WHERE id = ? AND user_id = ?");
  $stmt->execute([$id, $user_id]);
  header("Location: todos.php");
  exit;
}

// === CRUD LOGIC ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title']);
  $desc = $_POST['description'] ?? '';
  $status = $_POST['status'];
  $priority = $_POST['priority'];
  $notifications = isset($_POST['notifications']) ? 1 : 0;
  $due_date = $_POST['due_date'] ?: null;
  $category_id = $_POST['category_id'] ?: null;
  $attachment = '';

  if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
    $file = $_FILES['attachment'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png']) && $file['size'] < 5000000) {
      $attachment = "uploads/" . time() . "_" . $file['name'];
      move_uploaded_file($file['tmp_name'], $attachment);
    }
  }

  if ($_POST['action'] === 'add') {
    $stmt = $pdo->prepare("INSERT INTO todos 
            (user_id, category_id, title, description, status, priority, notifications, due_date, attachment) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
      $user_id,
      $category_id,
      $title,
      $desc,
      $status,
      $priority,
      $notifications,
      $due_date,
      $attachment
    ]);
  } elseif ($_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $oldStmt = $pdo->prepare("SELECT status, notifications, attachment FROM todos WHERE id = ? AND user_id = ?");
    $oldStmt->execute([$id, $user_id]);
    $old = $oldStmt->fetch(PDO::FETCH_ASSOC);

    if (!$old) {
      die("Task not found.");
    }

    if ($status === 'completed' && $old['status'] !== 'completed' && $notifications) {
      $emailStmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
      $emailStmt->execute([$user_id]);
      $user = $emailStmt->fetch(PDO::FETCH_ASSOC);
      if ($user && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        simulate_email($user['email'], "Task Done!", "Task '$title' completed!");
      }
    }

    $stmt = $pdo->prepare("UPDATE todos 
            SET category_id=?, title=?, description=?, status=?, priority=?, notifications=?, 
                due_date=?, attachment=? 
            WHERE id=? AND user_id=?");
    $stmt->execute([
      $category_id,
      $title,
      $desc,
      $status,
      $priority,
      $notifications,
      $due_date,
      $attachment ?: $old['attachment'],
      $id,
      $user_id
    ]);
  }
  // Preserve return query parameters (so after add/edit we return to same filtered/sorted view)
  $redirect = 'todos.php';
  $returnParams = [];
  $map = ['return_search' => 'search', 'return_status' => 'status', 'return_category' => 'category', 'return_sort' => 'sort', 'return_page' => 'page'];
  foreach ($map as $from => $to) {
    if (!empty($_POST[$from])) {
      $returnParams[$to] = $_POST[$from];
    }
  }
  if (!empty($returnParams)) {
    $redirect .= '?' . http_build_query($returnParams);
  }
  header("Location: $redirect");
  exit;
}

// === DELETE ===
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $stmt = $pdo->prepare("DELETE FROM todos WHERE id = ? AND user_id = ?");
  $stmt->execute([$id, $user_id]);
  header("Location: todos.php");
  exit;
}

// === PAGINATION & FILTERS ===
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;

$where = "WHERE t.user_id = ?";
$params = [$user_id];

if (!empty($_GET['search'])) {
  $s = "%" . trim($_GET['search']) . "%";
  $where .= " AND (t.title LIKE ? OR t.description LIKE ?)";
  $params[] = $s;
  $params[] = $s;
}




if (!empty($_GET['status'])) {
    $where .= " AND LOWER(t.status) = LOWER(?)";
    $params[] = $_GET['status'];
}








if (!empty($_GET['category'])) {
  $where .= " AND t.category_id = ?";
  $params[] = $_GET['category'];
}

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM todos t $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$pages = max(1, ceil($total / $limit));

// === FETCH TODOS WITH LIMIT & OFFSET ===
$sql = "SELECT t.*, c.name AS cat_name 
  FROM todos t 
  LEFT JOIN categories c ON t.category_id = c.id 
  $where 
  ORDER BY " . $order . " 
  LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);

// Bind filter params
foreach ($params as $i => $value) {
  $stmt->bindValue($i + 1, $value);
}

// Bind LIMIT and OFFSET as integers
$stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);

// Now execute
$stmt->execute();
$todos = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo $_COOKIE['theme'] ?? 'light'; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tasks</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/site.css">
  <link rel="stylesheet" href="assets/spinner.css">
  <style>
    .due-cell .countdown-text { font-size: 0.85rem; }
    .overdue { background-color: #ffe6e6; }
    .due-today { background-color: #fff3cd; }
    .due-soon { background-color: #d4edda; }
  </style>
</head>
<body>
  <?php
  // Include spinner HTML if it exists. Use absolute path to avoid include warnings.
  $__spinner_path = __DIR__ . '/assets/spinner.html';
  if (file_exists($__spinner_path)) { include $__spinner_path; }
  ?>

  <div class="d-flex">
    <?php include 'navbar.php'; ?>

    <button id="sidebarToggle" class="btn btn-primary sidebar-toggle" aria-label="Toggle sidebar">☰</button>

    <div class="content-area flex-grow-1 p-4">


      <div class="container mt-3">
    <h3>My Tasks</h3>

    <form method="GET" class="row g-2 mb-3">
      <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      </div>
      <div class="col-md-3">


          
            <select name="status" class="form-select" onchange="this.form.submit()">
              <option value="" <?= (empty($_GET['status']) ? 'selected' : '') ?>>All</option>
              <option value="pending" <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
              <option value="in_progress" <?= (isset($_GET['status']) && $_GET['status'] === 'in_progress') ? 'selected' : '' ?>>In Progress</option>
              <option value="completed" <?= (isset($_GET['status']) && $_GET['status'] === 'completed') ? 'selected' : '' ?>>Completed</option>
          </select>
       

      </div>
      <div class="col-md-3">
        <select name="category" class="form-select" onchange="this.form.submit()">
        <!-- <select name="category" class="form-select"> -->
          <option value="">All Categories</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($_GET['category'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select name="sort" class="form-select" onchange="this.form.submit()">
          <option value="created_desc" <?= ($sortParam ?? '') === 'created_desc' ? 'selected' : '' ?>>Newest</option>
          <option value="created_asc" <?= ($sortParam ?? '') === 'created_asc' ? 'selected' : '' ?>>Oldest</option>
          <option value="status_asc" <?= ($sortParam ?? '') === 'status_asc' ? 'selected' : '' ?>>Status A→Z</option>
          <option value="status_desc" <?= ($sortParam ?? '') === 'status_desc' ? 'selected' : '' ?>>Status Z→A</option>
          <option value="category_asc" <?= ($sortParam ?? '') === 'category_asc' ? 'selected' : '' ?>>Category A→Z</option>
          <option value="category_desc" <?= ($sortParam ?? '') === 'category_desc' ? 'selected' : '' ?>>Category Z→A</option>
          <option value="due_asc" <?= ($sortParam ?? '') === 'due_asc' ? 'selected' : '' ?>>Due Date ↑</option>
          <option value="due_desc" <?= ($sortParam ?? '') === 'due_desc' ? 'selected' : '' ?>>Due Date ↓</option>
          <option value="priority_desc" <?= ($sortParam ?? '') === 'priority_desc' ? 'selected' : '' ?>>Priority</option>
        </select>
      </div>
     
    </form>

    <div class="justify-content-between mb-3">
      <button class="btn" style="background-color: var(--c2); color: white;" data-bs-toggle="modal" data-bs-target="#addModal">+ Add Task</button>
      <a href="?export=csv&<?= http_build_query(['search' => $_GET['search'] ?? '', 'status' => $_GET['status'] ?? '', 'category' => $_GET['category'] ?? '', 'sort' => $_GET['sort'] ?? '']) ?>"
        class="btn btn-outline-dark" style="border-color: var(--c1) !important; color: var(--c1) !important;">Export to CSV</a>
    </div>

    <div class="table-responsive table-todo">
      <table class="table table-striped table-hover">
        <thead style="background-color: var(--c1); color: white;">
  <tr>
    <th>Title</th>
    <th>Status</th>
    <th>Due</th>
    <th>Priority</th> <!-- Added -->
    <th>File</th>
    <th>Actions</th>
  </tr>
</thead>
        <tbody>
<?php if (empty($todos)): ?>
  <tr>
    <td colspan="6" class="text-center py-4 text-muted">No tasks found.</td>
  </tr>
<?php else: foreach ($todos as $t): ?>
  <tr>
    <td><?= htmlspecialchars($t['title']) ?></td>
    <td>
      <span class="badge bg-<?= $t['status'] === 'completed' ? 'success' : ($t['status'] === 'in_progress' ? 'info' : 'warning') ?>">
        <?= ucfirst(str_replace('_', ' ', $t['status'])) ?>
      </span>
    </td>
    <?php
    $dueText = $countdownText = '';
    if (!empty($t['due_date'])) {
      $dueTs = strtotime($t['due_date'] . ' 23:59:59');
      $nowTs = time();
      $diffDays = floor(($dueTs - $nowTs) / 86400);
      if ($diffDays > 1) $countdownText = "$diffDays days left";
      elseif ($diffDays === 1) $countdownText = "Due tomorrow";
      elseif ($diffDays === 0) $countdownText = "Due today";
      else $countdownText = "Overdue by " . abs($diffDays) . " days";
      $dueText = $t['due_date'];
    }

    // Priority badge
    $priorityClass = match($t['priority']) {
        'high' => 'danger',
        'medium' => 'warning',
        'low' => 'success',
        default => 'secondary'
    };
    ?>
    <td class="due-cell" data-duedate="<?= htmlspecialchars($t['due_date']) ?>">
      <div class="due-date-text"><?= $dueText ?: '—' ?></div>
      <div class="countdown-text small text-muted"><?= $countdownText ?></div>
    </td>

    <!-- Priority column -->
    <td>
      <span class="badge bg-<?= $priorityClass ?>"><?= ucfirst($t['priority']) ?></span>
    </td>

    <td>
      <?= $t['attachment'] ? '<a href="' . htmlspecialchars($t['attachment']) . '" target="_blank" class="text-decoration-none">View</a>' : '—' ?>
    </td>
    <td>
      <a href="?complete=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success" title="Mark complete">✓</a>
      <button class="btn btn-sm btn-light" onclick='editTodo(<?= json_encode($t, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' data-bs-toggle="modal" data-bs-target="#editModal">
        Edit
      </button>
      <a href="#" 
         class="confirm-delete btn btn-sm btn-outline-danger" 
         data-id="<?= $t['id'] ?>" 
         data-name="<?= htmlspecialchars($t['title']) ?>">Delete</a>
    </td>
  </tr>
<?php endforeach; endif; ?>
</tbody>


      </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
      <nav>
        <ul class="pagination justify-content-center">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $page == $i ? 'active' : '' ?>">
              <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(['search' => $_GET['search'] ?? '', 'status' => $_GET['status'] ?? '', 'category' => $_GET['category'] ?? '', 'sort' => $_GET['sort'] ?? '']) ?>">
                <?= $i ?>
              </a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>
  </div>

  <!-- Add/Edit Modals -->
  <div class="modal fade" id="addModal">
    <div class="modal-dialog modal-lg">
      <form method="POST" enctype="multipart/form-data" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Task</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="add">
          <?php $todo = null;
          include 'todo_form.php'; ?>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="editModal">
    <div class="modal-dialog modal-lg">
      <form method="POST" enctype="multipart/form-data" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Task</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="id" id="edit_id">
          <?php $todo = null;
          include 'todo_form.php'; ?>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-light">Update</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function editTodo(t) {
      document.getElementById('edit_id').value = t.id;
      const f = document.querySelector('#editModal form');
      f.querySelector('[name="title"]').value = t.title || '';
      f.querySelector('[name="description"]').value = t.description || '';
      f.querySelector('[name="status"]').value = t.status;
      f.querySelector('[name="due_date"]').value = t.due_date || '';
      f.querySelector('[name="category_id"]').value = t.category_id || '';
      f.querySelectorAll('[name="priority"]').forEach(r => r.checked = r.value === t.priority);
      f.querySelector('[name="notifications"]').checked = t.notifications == 1;
    }

    // Countdown
    (function() {
      function pad(n) {
        return n < 10 ? '0' + n : n;
      }

      function update() {
        const now = new Date();
        document.querySelectorAll('.due-cell').forEach(td => {
          const raw = td.dataset.duedate;
          const textEl = td.querySelector('.countdown-text');
          if (!raw || !textEl) return;
          const due = new Date(raw + 'T23:59:59');
          const diffMs = due - now;
          const diffDays = Math.floor(diffMs / 86400000);
          let label = '';
          if (diffDays > 1) label = diffDays + ' days left';
          else if (diffDays === 1) label = 'Due tomorrow';
          else if (diffDays === 0) {
            const h = Math.floor(diffMs / 3600000);
            const m = Math.floor((diffMs % 3600000) / 60000);
            label = (h > 0 ? h + 'h ' : '') + m + 'm left';
          } else label = 'Overdue by ' + Math.abs(diffDays) + ' days';
          textEl.textContent = label;
        });
      }
      update();
      setInterval(update, 60000);
    })();
  </script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/delete.js"></script>
<script src="assets/sidebar.js"></script>
<script src="assets/theme.js"></script>

      </div>
    </div>
  </div>


<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header" style="background-color: var(--c1); color: white;">
        <h5 class="modal-title" id="deleteConfirmModalLabel">Confirm Delete</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to delete <strong id="deleteItemName">this task</strong>?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <a href="#" id="confirmDeleteBtn" class="btn" style="background-color: var(--c1); color: white;">Delete</a>
      </div>
    </div>
  </div>
</div>





</body>

</html>