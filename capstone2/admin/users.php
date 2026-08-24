<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';

$result = $conn->query("SELECT user_id, name, email, role FROM users ORDER BY user_id ASC");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Users - Trimex Colleges</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Bootstrap (remove if already included) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<div class="sidebar">
    <h2>Admin</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="users.php" class="active">Manage Users</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main-content container-fluid py-3">

    <h2>Create User</h2>

     <?php if (isset($_SESSION['success'])): ?>
  <div class="alert alert-success">
    <?= htmlspecialchars($_SESSION['success']) ?>
  </div>
  <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
  <div class="alert alert-danger">
    <?= htmlspecialchars($_SESSION['error']) ?>
  </div>
  <?php unset($_SESSION['error']); ?>
<?php endif; ?>

    <form method="POST" action="create_user.php" class="login-form mb-4">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <div class="form-group">
            <label>Role</label>
            <select name="role" class="form-control" required>
                <option value="student">Student</option>
                <option value="faculty">Faculty</option>
                <option value="admin">Admin</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Create User</button>
    </form>

    <hr>
<section id=>
     <h2>All Users</h2>
    <div class="table-responsive">
      <table>
          <thead class="thead-light">
              <tr>
                  <th style="width:70px;">ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th style="width:120px;">Role</th>
                  <th style="width:220px;">Action</th>
              </tr>
          </thead>
          <tbody>
          <?php if (count($users) === 0): ?>
              <tr>
                <td colspan="5" class="text-center text-muted">No users found.</td>
              </tr>
          <?php else: ?>
              <?php foreach ($users as $u): ?>
              <tr>
                  <td><?= $u['user_id'] ?></td>
                  <td><?= htmlspecialchars($u['name']) ?></td>
                  <td><?= htmlspecialchars($u['email']) ?></td>
                  <td><?= htmlspecialchars($u['role']) ?></td>
                  <td>
                      <button
                        class="btn btn-sm btn-warning btn-edit-user"
                        data-user-id="<?= $u['user_id'] ?>"
                        data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>"
                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                        data-role="<?= htmlspecialchars($u['role'], ENT_QUOTES) ?>"
                      >
                        Edit
                      </button>

                      <a href="delete_user.php?id=<?= $u['user_id'] ?>"
                         class="btn btn-sm btn-danger"
                         onclick="return confirm('Are you sure you want to delete this user?');">
                         Delete
                      </a>
                  </td>
              </tr>
              <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
      </table>
    </div>
</div>

</section>
   

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" role="dialog" aria-labelledby="editUserLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form id="editUserForm" method="POST" action="edit_user.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editUserLabel">Edit User</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="user_id" id="edit_user_id">

        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" id="edit_name" class="form-control" required>
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" id="edit_email" class="form-control" required>
        </div>

        <div class="form-group">
          <label>Role</label>
          <select name="role" id="edit_role" class="form-control" required>
            <option value="student">Student</option>
            <option value="faculty">Faculty</option>
            <option value="admin">Admin</option>
          </select>
        </div>

        <div class="form-group">
          <label>New Password <small class="text-muted">(leave blank to keep current)</small></label>
          <input type="password" name="password" id="edit_password" class="form-control" placeholder="Optional">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- JS (Bootstrap + tiny script) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Open modal and fill fields
  document.querySelectorAll('.btn-edit-user').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('edit_user_id').value = btn.dataset.userId;
      document.getElementById('edit_name').value    = btn.dataset.name;
      document.getElementById('edit_email').value   = btn.dataset.email;
      document.getElementById('edit_role').value    = btn.dataset.role;
      document.getElementById('edit_password').value = '';
      $('#editUserModal').modal('show');
    });
  });
</script>
</body>
</html>
