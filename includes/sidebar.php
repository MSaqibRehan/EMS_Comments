<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar bg-dark border-end border-secondary">
  <ul class="app-menu">
    <?php
    $dash = "";
    $role = $user['role']; // Create a variable for cleaner code

    if ($role == 'superadmin') {
      $dash = '../superadmin/dashboard.php';
    } elseif ($role == 'admin') {
      $dash = '../admin/dashboard.php';
    } elseif ($role == 'teacher') {
      $dash = '../teacher/dashboard.php';
    }
    ?>
    
    <li>
      <a class="app-menu__item" href="<?= $dash ?>">
        <i class="app-menu__icon bi bi-speedometer"></i>
        <span class="app-menu__label">Dashboard</span>
      </a>
    </li>

    <?php if ($role == 'superadmin'): ?>
      <li>
        <a class="app-menu__item" href="../superadmin/manage_teachers.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Teachers</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../superadmin/manage_admins.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Coordinators</span>
        </a>
      </li>
    <?php endif; ?>
    <li>
        <a class="app-menu__item" href="../admin/manage_students.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Students</span>
        </a>
      </li>

    <?php if ($role == 'admin' || $role == 'superadmin'): ?>
      <li>
        <a class="app-menu__item" href="../admin/manage_months.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Months</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../admin/manage_classes.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Classes</span>
        </a>
      </li>
      
      <li>
        <a class="app-menu__item" href="../admin/manage_subjects.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Subjects</span>
        </a>
      </li>
      
      <li>
        <a class="app-menu__item" href="../admin/generate_report.php">
          <i class="app-menu__icon bi bi-file-earmark-pdf"></i>
          <span class="app-menu__label">Reports</span>
        </a>
      </li>
    <?php endif; ?>

    <?php if ($role == 'teacher'): ?>
      <li>
        <a class="app-menu__item" href="../teacher/add_comments.php">
          <i class="app-menu__icon bi bi-chat-left-text"></i>
          <span class="app-menu__label">Add Comments</span>
        </a>
      </li>
    <?php endif; ?>

    <li>
      <a class="app-menu__item text-danger" href="../auth/logout.php">
        <i class="app-menu__icon bi bi-box-arrow-right"></i>
        <span class="app-menu__label">Logout</span>
      </a>
    </li>
  </ul>
</aside>