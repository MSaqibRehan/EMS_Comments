<?php
require_once __DIR__ . '/../mont_helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$activeMonths = mont_active_months($conn);
$sections     = mont_sections_for_user($conn, $user);      // teachers: only their own section(s)

/* classes available to this user + subjects per class (for the dropdowns) */
$classes = [];
foreach ($sections as $s) $classes[$s['class_id']] = $s['class_title'];
$subjectsByClass = [];
foreach (array_keys($classes) as $cid) $subjectsByClass[$cid] = mont_subjects_for_class($conn, (int)$cid);
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<style>
  /* Jameel Noori Nastaleeq (Urdu subset, downloaded only when Urdu text is on screen) */
  @font-face{font-family:'Jameel Noori Nastaleeq';font-display:swap;
    src:local('Jameel Noori Nastaleeq'),local('JameelNooriNastaleeq'),url('../assets/fonts/jameel-urdu-subset.woff2') format('woff2');
    unicode-range:U+0020-007E,U+0600-06FF,U+200C-200F}
  .mont-cell{display:flex;align-items:center;justify-content:center;min-height:42px;margin:0;cursor:pointer;width:100%}
  .mont-cell input{width:1.3em;height:1.3em;cursor:pointer}
  .mont-table th{font-size:.82rem;white-space:normal}
  .mont-table td.trait{font-weight:600}
  .mont-table td.trait.is-urdu{direction:rtl;text-align:right;font-family:'Jameel Noori Nastaleeq','Noto Nastaliq Urdu','Noto Naskh Arabic',Tahoma,serif;font-size:1.3rem;line-height:2.1}
  .mont-table th.urdu-h{font-family:'Jameel Noori Nastaleeq','Noto Nastaliq Urdu','Noto Naskh Arabic',Tahoma,serif;font-size:.95rem;line-height:1.7}
  .mont-table tr.missing td{background:#fde8e8}
  .mont-table tbody tr:hover td{background:#f4f8ff}
  .mont-savebar{position:sticky;bottom:0;z-index:20;background:#fff;border-top:2px solid #0d6efd;box-shadow:0 -4px 12px rgba(0,0,0,.08)}
</style>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-flower1"></i> Montessori Feedback</h1>
      <p>Pre-Nursery, Nursery and K.G &mdash; select a rating for every area, then save once</p>
    </div>
  </div>

  <div class="container-fluid p-0">

    <?php if (empty($sections)): ?>
      <div class="alert alert-warning shadow-sm">
        <i class="bi bi-exclamation-triangle"></i>
        No Montessori sections were found. Please contact the admin.
      </div>
    <?php elseif (empty($activeMonths)): ?>
      <div class="alert alert-warning shadow-sm">
        <i class="bi bi-exclamation-triangle"></i> No active Montessori month found. Please contact the admin.
      </div>
    <?php else: ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0"><i class="bi bi-filter"></i> Selection</h5>
      </div>
      <div class="card-body">
        <form id="selectorForm" class="row g-3" onsubmit="return false;">
          <div class="col-md-3">
            <label class="form-label fw-bold">Month</label>
            <select id="month_id" class="form-select">
              <?php foreach ($activeMonths as $m): ?>
                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars(mont_month_title($m)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Class</label>
            <select id="class_id" class="form-select">
              <option value="">-- Select Class --</option>
              <?php foreach ($classes as $cid => $ctitle): ?>
                <option value="<?= (int)$cid ?>"><?= htmlspecialchars($ctitle) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Section</label>
            <select id="section_id" class="form-select"><option value="">-- Select Section --</option></select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Subject</label>
            <select id="subject_id" class="form-select"><option value="">-- Select Class First --</option></select>
          </div>
          <div class="col-12 text-end">
            <button type="button" id="loadStudents" class="btn btn-primary px-4">
              <i class="bi bi-search"></i> Load Students
            </button>
          </div>
        </form>
      </div>
    </div>

    <div id="studentsContainer"></div>

    <?php endif; ?>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
const SECTIONS = <?= json_encode($sections, JSON_UNESCAPED_UNICODE) ?>;
const SUBJECTS = <?= json_encode($subjectsByClass, JSON_UNESCAPED_UNICODE) ?>;
const ORDER = [4, 3, 2, 1];                       // column order: best -> needs improvement
let dirty = false;
let loadedCtx = null;                              // month/class/section/subject currently on screen

function esc(s){ return $('<div/>').text(s == null ? '' : s).html(); }
const hasUrdu = t => /[\u0600-\u06FF]/.test(t);

$(function () {

  /* ---------- dependent dropdowns ---------- */
  $('#class_id').on('change', function () {
    const cid = $(this).val();
    const $sec = $('#section_id').html('<option value="">-- Select Section --</option>');
    const $sub = $('#subject_id').html('<option value="">-- Select Subject --</option>');
    if (!cid) { $sub.html('<option value="">-- Select Class First --</option>'); return; }
    SECTIONS.filter(s => String(s.class_id) === String(cid)).forEach(s => {
      $sec.append('<option value="' + s.section_id + '">' + esc(s.section_title) + '</option>');
    });
    (SUBJECTS[cid] || []).forEach(s => $sub.append('<option value="' + s.id + '">' + esc(s.title) + '</option>'));
    if ($sec.find('option').length === 2) $sec.prop('selectedIndex', 1);   // only one section -> pre-select
  });
  
  window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- load ---------- */
  $('#loadStudents').on('click', function () {
    if (dirty && !confirm('You have unsaved changes. Load again and lose them?')) return;
    const ctx = {
      month_id: $('#month_id').val(), class_id: $('#class_id').val(),
      section_id: $('#section_id').val(), subject_id: $('#subject_id').val()
    };
    if (!ctx.month_id || !ctx.class_id || !ctx.section_id || !ctx.subject_id) {
      alert('Please select month, class, section and subject.'); return;
    }
    $('#studentsContainer').html('<div class="text-center mt-5"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Loading students...</p></div>');

    $.post('../ajax_mont_load.php', ctx, function (resp) {
      if (!resp.success) {
        $('#studentsContainer').html('<div class="alert alert-danger shadow-sm">' + esc(resp.message) + '</div>');
        return;
      }
      loadedCtx = ctx; dirty = false;
      render(resp);
    }, 'json').fail(function () {
      $('#studentsContainer').html('<div class="alert alert-danger shadow-sm">Server error. Please try again.</div>');
    });
  });

  /* ---------- render ---------- */
  function render(d) {
    const N = d.traits.length;
    if (!d.students.length) {
      $('#studentsContainer').html('<div class="alert alert-info shadow-sm">No students found in this section.</div>');
      return;
    }
    const isUrduScale = d.subject.scale === 'urdu';
    let html = '<div id="montForm" data-traits="' + N + '">';
    html += '<div class="d-flex justify-content-between align-items-center mb-3">'
          + '<h5 class="mb-0">' + esc(d.subject.title) + ' <span class="text-muted fs-6">&mdash; ' + d.students.length + ' students, ' + N + ' areas</span></h5></div>';

    d.students.forEach(function (st) {
      html += '<div class="card shadow-sm border-0 mb-3 mont-student" data-student="' + st.id + '">';
      html += '<div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">';
      html += '<div><span class="badge bg-secondary me-2">' + esc(st.roll_no || '-') + '</span><strong class="text-primary">' + esc(st.name) + '</strong>'
            + (st.father_name ? ' <span class="text-muted small">s/d of ' + esc(st.father_name) + '</span>' : '') + '</div>';
      html += '<span class="badge prog bg-light text-dark border">0/' + N + '</span></div>';

      html += '<div class="table-responsive"><table class="table table-bordered mb-0 align-middle mont-table"><thead class="table-light"><tr>';
      html += '<th style="width:34%">Areas</th>';
      ORDER.forEach(function (v) {
        const en = isUrduScale && d.scale_en ? '<div class="small text-muted fw-normal">' + esc(d.scale_en[v]) + '</div>' : '';
        html += '<th class="text-center ' + (isUrduScale ? 'urdu-h' : '') + '" style="width:16.5%">' + esc(d.scale[v]) + en + '</th>';
      });
      html += '</tr></thead><tbody>';

      d.traits.forEach(function (t) {
        const saved = st.ratings[t.id] || 0;
        html += '<tr data-trait="' + t.id + '"><td class="trait ' + (hasUrdu(t.label) ? 'is-urdu' : '') + '">' + esc(t.label) + '</td>';
        ORDER.forEach(function (v) {
          html += '<td class="p-0"><label class="mont-cell"><input type="radio" class="form-check-input m-0" '
                + 'name="r_' + st.id + '_' + t.id + '" value="' + v + '"' + (saved === v ? ' checked' : '') + '></label></td>';
        });
        html += '</tr>';
      });
      html += '</tbody></table></div></div>';
    });

    html += '<div class="mont-savebar p-3 d-flex justify-content-between align-items-center rounded-top">'
          + '<div id="montSummary" class="text-muted"></div>'
          + '<button type="button" id="saveAll" class="btn btn-success btn-lg px-5"><i class="bi bi-save"></i> Save</button></div>';
    html += '</div>';
    $('#studentsContainer').html(html);
    refreshProgress();
  }

  /* ---------- progress ---------- */
  function studentCounts($card) {
    const N = parseInt($('#montForm').data('traits'), 10);
    const done = $card.find('tbody tr').filter(function () { return $(this).find('input:checked').length; }).length;
    return { done: done, total: N };
  }
  function refreshProgress() {
    let complete = 0, blank = 0, all = 0;
    $('.mont-student').each(function () {
      const c = studentCounts($(this)); all++;
      const $b = $(this).find('.prog').text(c.done + '/' + c.total)
        .removeClass('bg-light text-dark bg-success bg-warning');
      if (c.done === c.total) { $b.addClass('bg-success'); complete++; }
      else if (c.done > 0)    { $b.addClass('bg-warning text-dark'); }
      else                    { $b.addClass('bg-light text-dark'); blank++; }
    });
    $('#montSummary').html('<strong>' + complete + '</strong> of ' + all + ' students complete');
  }
  $(document).on('change', '#montForm input[type=radio]', function () {
    dirty = true;
    $(this).closest('tr').removeClass('missing');
    refreshProgress();
  });

  /* ---------- the single Save ---------- */
  $(document).on('click', '#saveAll', function () {
    if (!loadedCtx) return;
    const payload = {
      month_id: loadedCtx.month_id, class_id: loadedCtx.class_id,
      section_id: loadedCtx.section_id, subject_id: loadedCtx.subject_id, ratings: {}
    };
    let incomplete = 0, blank = 0, $firstBad = null;
    $('.mont-student').each(function () {
      const $card = $(this), sid = $card.data('student'), c = studentCounts($card);
      $card.find('tbody tr').removeClass('missing');
      if (c.done === 0) { blank++; return; }
      if (c.done < c.total) {
        incomplete++;
        $card.find('tbody tr').filter(function () { return !$(this).find('input:checked').length; }).addClass('missing');
        if (!$firstBad) $firstBad = $card;
        return;
      }
      const map = {};
      $card.find('tbody tr').each(function () { map[$(this).data('trait')] = $(this).find('input:checked').val(); });
      payload.ratings[sid] = map;
    });

    if (incomplete) {
      alert(incomplete + ' student(s) have areas without a rating (highlighted in red). Please select one option for every area.');
      $('html, body').animate({ scrollTop: $firstBad.offset().top - 90 }, 300);
      return;
    }
    if (!Object.keys(payload.ratings).length) { alert('Nothing to save yet. Select a rating for at least one student.'); return; }
    if (blank && !confirm(blank + ' student(s) have no ratings and will be left blank. Save anyway?')) return;

    const $btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
    $.ajax({
      url: '../ajax_mont_save.php', method: 'POST', contentType: 'application/json',
      data: JSON.stringify(payload), dataType: 'json'
    }).done(function (resp) {
      if (resp.success) {
        dirty = false;
        $btn.removeClass('btn-success').addClass('btn-outline-success').html('<i class="bi bi-check-lg"></i> Saved (' + resp.students_saved + ' students)');
        setTimeout(function () { $btn.prop('disabled', false).removeClass('btn-outline-success').addClass('btn-success').html('<i class="bi bi-save"></i> Save'); }, 2200);
      } else {
        $btn.prop('disabled', false).html('<i class="bi bi-save"></i> Save');
        alert(resp.message || 'Save failed');
      }
    }).fail(function () {
      $btn.prop('disabled', false).html('<i class="bi bi-save"></i> Save');
      alert('A server error occurred. Nothing was saved. Please try again.');
    });
  });
});
</script>
