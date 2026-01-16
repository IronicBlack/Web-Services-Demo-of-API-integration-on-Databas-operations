<?php
require_once 'config.php';

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$action = $_GET['action'] ?? 'list';
$pdo = getPDO();
$error = '';
$contact = null;
$contacts = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['action']) && $_POST['action'] === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '') {
            $error = "Name is required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email ?: null, $phone ?: null, $address ?: null]);
            header("Location: index.php?success=created");
            exit;
        }
    }

    if (!empty($_POST['action']) && $_POST['action'] === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($id <= 0 || $name === '') {
            $error = "Invalid submission.";
        } else {
            $stmt = $pdo->prepare("UPDATE contacts SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$name, $email ?: null, $phone ?: null, $address ?: null, $id]);
            header("Location: index.php?success=updated");
            exit;
        }
    }
}

if ($action === 'delete' && !empty($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: index.php?success=deleted");
        exit;
    }
}

if (($action === 'edit' || $action === 'view') && !empty($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->execute([$id]);
    $contact = $stmt->fetch();
    if (!$contact) {
        $action = 'list';
    }
}

if ($action === 'list') {
    $stmt = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC");
    $contacts = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Contact Book</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial; max-width: 900px; margin: 28px auto; padding: 0 12px; color: #111; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 20px; }
        a.button { background: #0b79d0; color: white; padding: 8px 12px; text-decoration: none; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #eee; text-align: left; }
        form { margin-top: 12px; background: #fafafa; padding: 12px; border-radius: 6px; border: 1px solid #f0f0f0; }
        label { display: block; margin: 6px 0 4px; font-weight: 600; font-size: 13px; }
        input[type="text"], input[type="email"], textarea { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #ddd; box-sizing: border-box; }
        .controls { margin-top: 10px; }
        .muted { color: #666; font-size: 13px; }
        .row { display: flex; gap: 8px; }
        .small { font-size: 13px; padding: 6px 10px; border-radius: 6px; text-decoration: none; display: inline-block; }
        .edit { background: #f0ad4e; color: white; }
        .del { background: #d9534f; color: white; }
        .view { background: #5bc0de; color: white; }
        .success { background: #e6ffed; border: 1px solid #b8f4c3; padding: 8px; border-radius: 6px; margin-bottom: 8px; color: #0b6a2b; }
        .error { background: #fff0f0; border: 1px solid #f1b7b7; padding: 8px; border-radius: 6px; margin-bottom: 8px; color: #b30000; }
    </style>
</head>
<body>
    <header>
        <h1>Contact Book</h1>
        <div>
            <a class="button" href="index.php?action=create">+ New Contact</a>
            <a class="muted" href="index.php" style="margin-left: 8px;">Refresh</a>
        </div>
    </header>

    <?php if (!empty($_GET['success'])): ?>
        <div class="success">
            <?php
            $s = $_GET['success'];
            if ($s === 'created') echo "Contact created.";
            elseif ($s === 'updated') echo "Contact updated.";
            elseif ($s === 'deleted') echo "Contact deleted.";
            ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($action === 'list'): ?>
        <p class="muted">Manage your contacts with full CRUD functionality.</p>

        <?php if (empty($contacts)): ?>
            <p>No contacts yet. <a href="index.php?action=create">Add your first contact</a>.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Added</th>
                        <th style="width: 170px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?></td>
                            <td><?= e($c['email']) ?></td>
                            <td><?= e($c['phone']) ?></td>
                            <td class="muted"><?= e($c['created_at']) ?></td>
                            <td>
                                <a class="small view" href="index.php?action=view&id=<?= $c['id'] ?>">View</a>
                                <a class="small edit" href="index.php?action=edit&id=<?= $c['id'] ?>">Edit</a>
                                <a class="small del" href="index.php?action=delete&id=<?= $c['id'] ?>" onclick="return confirm('Delete this contact?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php elseif ($action === 'create'): ?>
        <h2>Create Contact</h2>
        <form method="post" action="index.php">
            <input type="hidden" name="action" value="create">
            <label for="name">Name</label>
            <input id="name" name="name" type="text" required>
            <label for="email">Email</label>
            <input id="email" name="email" type="email">
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="text">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="4"></textarea>
            <div class="controls">
                <button class="button" type="submit">Save Contact</button>
                <a class="muted" href="index.php">Cancel</a>
            </div>
        </form>

    <?php elseif ($action === 'edit' && $contact): ?>
        <h2>Edit Contact</h2>
        <form method="post" action="index.php">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= e($contact['id']) ?>">
            <label for="name">Name</label>
            <input id="name" name="name" type="text" required value="<?= e($contact['name']) ?>">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($contact['email']) ?>">
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="text" value="<?= e($contact['phone']) ?>">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="4"><?= e($contact['address']) ?></textarea>
            <div class="controls">
                <button class="button" type="submit">Update Contact</button>
                <a class="muted" href="index.php">Cancel</a>
            </div>
        </form>

    <?php elseif ($action === 'view' && $contact): ?>
        <h2>Contact Details</h2>
        <div style="background: #fff; padding: 12px; border-radius: 6px; border: 1px solid #eee;">
            <p><strong>Name:</strong> <?= e($contact['name']) ?></p>
            <p><strong>Email:</strong> <?= e($contact['email']) ?></p>
            <p><strong>Phone:</strong> <?= e($contact['phone']) ?></p>
            <p><strong>Address:</strong><br><?= nl2br(e($contact['address'])) ?></p>
            <p class="muted"><small>Added: <?= e($contact['created_at']) ?></small></p>
            <div style="margin-top: 10px;">
                <a class="small edit" href="index.php?action=edit&id=<?= $contact['id'] ?>">Edit</a>
                <a class="small del" href="index.php?action=delete&id=<?= $contact['id'] ?>" onclick="return confirm('Delete this contact?')">Delete</a>
                <a class="muted" href="index.php" style="margin-left: 8px;">Back to List</a>
            </div>
        </div>

    <?php else: ?>
        <p>Page not found. <a href="index.php">Return to contact list</a></p>
    <?php endif; ?>
</body>
</html>