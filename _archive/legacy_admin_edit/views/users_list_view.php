<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Users</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="box">
    <h1>Users</h1>
    <?php foreach ($users as $u): ?>
        <p>
            <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)
            <a href="admin_controller.php?id=<?= $u['id'] ?>">Edit</a>
        </p>
    <?php endforeach; ?>
</div>
</body>
</html> 