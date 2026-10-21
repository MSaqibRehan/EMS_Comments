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
      <li>
        <a class="app-menu__item" href="../superadmin/manage_access.php">
          <i class="app-menu__icon bi bi-person-badge"></i>
          <span class="app-menu__label">Manage Access</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../superadmin/merge_students.php">
          <i class="app-menu__icon bi bi-people"></i>
          <span class="app-menu__label">Merge Duplicate Students</span>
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
          <i class="app-menu__icon bi bi-calendar3"></i>
          <span class="app-menu__label">Manage Months</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../admin/manage_class_teachers.php">
          <i class="app-menu__icon bi bi-person-check"></i>
          <span class="app-menu__label">Class Teachers</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../admin/manage_classes.php">
          <i class="app-menu__icon bi bi-building"></i>
          <span class="app-menu__label">Manage Classes</span>
        </a>
      </li>
      
      <li>
        <a class="app-menu__item" href="../admin/manage_subjects.php">
          <i class="app-menu__icon bi bi-book"></i>
          <span class="app-menu__label">Manage Subjects</span>
        </a>
      </li>

      <li>
        <a class="app-menu__item" href="../admin/promote_students.php">
          <i class="app-menu__icon bi bi-arrow-up-circle"></i>
          <span class="app-menu__label">Promote Students</span>
        </a>
      </li>
      
      <li>
        <a class="app-menu__item" href="../admin/generate_report.php">
          <i class="app-menu__icon bi bi-file-earmark-pdf"></i>
          <span class="app-menu__label">Reports</span>
        </a>
      </li>
    <?php endif; ?>

      <li>
        <a class="app-menu__item" href="../teacher/add_comments.php">
          <i class="app-menu__icon bi bi-chat-left-text"></i>
          <span class="app-menu__label">Add Comments</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../teacher/mont_feedback.php">
          <i class="app-menu__icon bi bi-flower1"></i>
          <span class="app-menu__label">Montessori Feedback</span>
        </a>
      </li>
      <li>
        <a class="app-menu__item" href="../admin/mont_reports.php">
          <i class="app-menu__icon bi bi-file-earmark-pdf"></i>
          <span class="app-menu__label">Montessori Reports</span>
        </a>
      </li>
    <?php if ($role == 'admin' || $role == 'superadmin'): ?>
      <li>
        <a class="app-menu__item" href="../admin/manage_mont_months.php">
          <i class="app-menu__icon bi bi-calendar-check"></i>
          <span class="app-menu__label">Montessori Months</span>
        </a>
      </li>
    <?php endif; ?>
   
 <li>
      <a class="app-menu__item" href="../teacher/profile.php">
        <i class="app-menu__icon bi bi-person-circle"></i>
        <span class="app-menu__label">My Profile</span>
      </a>
    </li>
    <li>
      <a class="app-menu__item text-danger" href="../auth/logout.php">
        <i class="app-menu__icon bi bi-box-arrow-right"></i>
        <span class="app-menu__label">Logout</span>
      </a>
    </li>
  </ul>
</aside>