<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user(); 
$conn = db_connect();

if ($user['role'] !== 'superadmin') { die("Unauthorized Access"); }

$msg = '';

// --- SAVE PERMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_access'])) {
    $target_user = intval($_POST['target_user_id']);
    $selected_sections = $_POST['section_ids'] ?? [];

    mysqli_query($conn, "DELETE FROM user_section_access WHERE user_id = $target_user");
    foreach ($selected_sections as $sid) {
        $sid = intval($sid);
        mysqli_query($conn, "INSERT INTO user_section_access (user_id, section_id) VALUES ($target_user, $sid)");
    }
    $msg = "✅ Permissions updated successfully.";
}

// Fetch Users
$users = mysqli_query($conn, "SELECT id, name, role FROM users WHERE role != 'superadmin' ORDER BY name ASC");

// Fetch Classes and Sections using the relationship from your image
$class_data = mysqli_query($conn, "SELECT c.id as cid, c.title as class_name, s.id as sid, s.title as section_name 
                                   FROM classes c 
                                   JOIN sections s ON c.id = s.class_id 
                                   ORDER BY c.id ASC, s.title ASC");

$grouped_sections = [];
while($row = mysqli_fetch_assoc($class_data)) {
    $grouped_sections[$row['cid']]['name'] = $row['class_name'];
    $grouped_sections[$row['cid']]['sections'][] = $row;
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-shield-lock"></i> User Access Control</h1>
      <p>Assign specific sections to Coordinators</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?>
        <div class="alert alert-success shadow-sm alert-dismissible fade show"><?= $msg ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <form method="post">
          <div class="row g-4">
            <div class="col-md-4 border-end">
              <label class="form-label fw-bold">1. Select User</label>
              <select name="target_user_id" id="user_select" class="form-select" size="15" required>
                <?php mysqli_data_seek($users, 0); while($u = mysqli_fetch_assoc($users)): ?>
                  <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= strtoupper($u['role']) ?>)</option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="col-md-8">
              <label class="form-label fw-bold mb-3">2. Assign Sections</label>
              <div class="row overflow-auto" style="max-height: 600px;">
                <?php foreach($grouped_sections as $classId => $data): ?>
                  <div class="col-12 mb-3 class-group">
                    <div class="bg-light p-2 border-start border-primary border-4 d-flex justify-content-between align-items-center">
                      <span class="fw-bold text-primary"><?= htmlspecialchars($data['name']) ?></span>
                      <div class="form-check form-switch mb-0">
                        <input class="form-check-input select-all-class" type="checkbox" data-class-id="<?= $classId ?>">
                        <label class="form-check-label small">Select All</label>
                      </div>
                    </div>
                    <div class="ps-3 py-2 d-flex flex-wrap gap-3 border-start border-end border-bottom rounded-bottom">
                      <?php foreach($data['sections'] as $sec): ?>
                        <div class="form-check">
                          <input class="form-check-input section-checkbox cls-child-<?= $classId ?>" 
                                 type="checkbox" name="section_ids[]" 
                                 value="<?= $sec['sid'] ?>" id="sec_<?= $sec['sid'] ?>">
                          <label class="form-check-label" for="sec_<?= $sec['sid'] ?>">
                            <?= htmlspecialchars($sec['section_name']) ?>
                          </label>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="text-end mt-4 pt-3 border-top">
            <button type="submit" name="save_access" class="btn btn-primary px-5 shadow-sm">
                <i class="bi bi-save"></i> Save Access Rights
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>



<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // 1. Class-wise "Select All" Logic
    $('.select-all-class').on('change', function() {
        const classId = $(this).data('class-id');
        $(`.cls-child-${classId}`).prop('checked', $(this).is(':checked'));
    });

    // 2. Sync "Select All" switch if children are clicked manually
    $('.section-checkbox').on('change', function() {
        const classId = $(this).attr('class').split(' ').find(c => c.startsWith('cls-child-')).replace('cls-child-', '');
        const total = $(`.cls-child-${classId}`).length;
        const checked = $(`.cls-child-${classId}:checked`).length;
        $(`.select-all-class[data-class-id="${classId}"]`).prop('checked', total === checked);
    });

    // 3. AJAX to load existing access
    $('#user_select').on('change', function() {
        const userId = $(this).val();
        $('.section-checkbox, .select-all-class').prop('checked', false); // Reset all
        
        $.get('ajax_get_user_access.php', { user_id: userId }, function(resp) {
            if(resp.success) {
                resp.section_ids.forEach(id => {
                    $(`#sec_${id}`).prop('checked', true).trigger('change');
                });
            }
        }, 'json');
    });
});
</script>