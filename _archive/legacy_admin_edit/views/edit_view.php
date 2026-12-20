<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="box">
    <h1>Edit User #<?= $user['id'] ?></h1>

    <?php if ($success): ?>
        <p class="success"><?= $success ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>">
        <span class="error"><?= $errors['name'] ?? '' ?></span>

        <label>Email</label>
        <input type="text" name="email" value="<?= htmlspecialchars($user['email']) ?>">
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        <label>Phone number</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
        <span class="error"><?= $errors['phone'] ?? '' ?></span>

        <label>Specialty</label>
        <input type="text" name="specialty" value="<?= htmlspecialchars($user['specialty']) ?>">
        <span class="error"><?= $errors['specialty'] ?? '' ?></span>

        <label>New password (leave empty to keep the current one)</label>
        <input type="password" name="password">
        <span class="error"><?= $errors['password'] ?? '' ?></span>

        <label>Confirm password</label>
        <input type="password" name="confirm">

        <button type="submit">Save</button>
        <a href="users_list_controller.php">Back to list</a>
    </form>
</div>
<script src="../js/admin-edit.js"></script>
</body>
</html>