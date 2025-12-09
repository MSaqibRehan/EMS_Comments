<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='teacher') die('Access denied');
$conn = db_connect();

$activeMonths = [];
$res = mysqli_query($conn, "SELECT id,year,month,title FROM month_entries WHERE is_active='Y' ORDER BY year DESC, month DESC");
while($r = mysqli_fetch_assoc($res)) $activeMonths[] = $r;

$classes = mysqli_query($conn, "SELECT * FROM classes ORDER BY id");
$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY title");
$predefinedComments = [
    'Excellent' => [
        'A truly exceptional student. Demonstrates a profound understanding of the subject matter and consistently exceeds expectations.',
        'Outstanding work this month. Shows high levels of effort and engagement in all activities.',
    ],
    'Good' => [
        'A capable student who performs well. Shows solid understanding and a positive attitude towards learning.',
        'Met all core requirements and shows potential for higher achievement with continued effort.',
    ],
    'Fair' => [
        'Performance is satisfactory, but there are areas that require more attention. Needs to focus on improving consistency.',
        'Shows a basic understanding but should aim to engage more actively in class discussions.',
    ],
    'Needs Improvement' => [
        'Struggling with key concepts. Encouraged to seek extra help and dedicate more time to practice.',
        'Inconsistent effort. Needs significant improvement in participation and homework completion.',
    ],
    'Very Poor' => [
        'Major difficulties observed in the subject. Immediate intervention and consistent study are required.',
        'Minimal effort and frequent absence or lack of submission. Performance is a serious concern.',
    ],
];

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Add / Update Comments</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <style>
    .btn-primary { background-color: #238636; border: none; }
    .btn-primary:hover { background-color: #2ea043; }
    .btn-outline-light { color: #c9d1d9; border-color: #30363d; }
    .btn-outline-light:hover { background-color: #30363d; }
    table { color: #c9d1d9; }
    table thead { background-color: #21262d; }
    textarea.form-control { resize: vertical; min-height: 50px; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light px-4 py-2">
  <div class="container-fluid">
    <span class="navbar-brand fw-semibold">Teacher Panel</span>
    <div class="d-flex align-items-center gap-2">
      <span class="text-muted small"><?= htmlspecialchars($user['name']) ?></span>
      <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-semibold">Add / Update Comments</h3>
  </div>

  <?php if(empty($activeMonths)): ?>
    <div class="alert alert-warning mt-3">No active month found. Please contact the admin.</div>
  <?php endif; ?>

  <div class="card p-3 mt-3">
    <form id="selectorForm" class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Month</label>
        <select id="month_entry" name="month_entry" class="form-select" required>
          <option value="">-- select month --</option>
          <?php foreach($activeMonths as $m): ?>
            <option value="<?=$m['id']?>"><?=htmlspecialchars($m['title'] ?: ($m['year'].'-'.$m['month']))?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Class</label>
        <select id="class_id" name="class_id" class="form-select" required>
          <option value="">-- select class --</option>
          <?php while($c=mysqli_fetch_assoc($classes)): ?>
            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['title'])?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Section (optional)</label>
        <select id="section_id" name="section_id" class="form-select">
          <option value="">All Sections</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Subject</label>
        <select id="subject_id" name="subject_id" class="form-select" required>
          <option value="">-- select subject --</option>
          <?php while($s=mysqli_fetch_assoc($subjects)): ?>
            <option value="<?=$s['id']?>"><?=htmlspecialchars($s['title'])?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-12">
        <button id="loadStudents" class="btn btn-primary mt-2 w-100">Load Students</button>
      </div>
    </form>
  </div>

  <div id="studentsContainer" class="mt-4"></div>
</div>

<script>
const PREDEFINED_COMMENTS = <?= json_encode($predefinedComments) ?>;

$(function(){
  $('#class_id').on('change', function(){
    var class_id = $(this).val();
    $('#section_id').html('<option value="">All Sections</option>');
    if(!class_id) return;
    $.get('../ajax_get_sections.php', { class_id: class_id }, function(resp){
      if(resp.success){
        resp.data.forEach(function(s){
          $('#section_id').append('<option value="'+s.id+'">'+s.title+'</option>');
        });
      }
    }, 'json');
  });

  $('#loadStudents').on('click', function(e){
    e.preventDefault();
    var payload = {
      month_entry: $('#month_entry').val(),
      class_id: $('#class_id').val(),
      section_id: $('#section_id').val(),
      subject_id: $('#subject_id').val()
    };
    if(!payload.month_entry || !payload.class_id || !payload.subject_id){
      alert('Please select month, class, and subject.');
      return;
    }

    $('#studentsContainer').html('<div class="text-center mt-4"><div class="spinner-border text-primary"></div></div>');
    $.post('../ajax_get_students.php', payload, function(resp){
      if(!resp.success){
        $('#studentsContainer').html('<div class="alert alert-danger">'+resp.message+'</div>');
        return;
      }
      var html = '<form id="commentsForm">';
      html += '<input type="hidden" name="month_entry" value="'+payload.month_entry+'">';
      html += '<input type="hidden" name="class_id" value="'+payload.class_id+'">';
      html += '<input type="hidden" name="section_id" value="'+(payload.section_id||'')+'">';
      html += '<input type="hidden" name="subject_id" value="'+payload.subject_id+'">';
      html += '<div class="card p-3 mt-3"><h5 class="mb-3">Student Comments</h5>';
      html += '<table class="table table-hover align-middle">';
      html += '<thead><tr><th>Roll</th><th>Name</th><th>Comment Options</th><th>Comment Text</th><th>Action</th></tr></thead><tbody>';

      var categories = Object.keys(PREDEFINED_COMMENTS);

      resp.data.forEach(function(st){
        var commentVal = st.comment ? st.comment : '';
        var safe = $('<div/>').text(commentVal).html();
        html += '<tr data-student="'+st.id+'">';
        html += '<td>'+(st.roll_no||'')+'</td>';
        html += '<td>'+$('<div/>').text(st.name).html()+'</td>';
        
        // Column for selection controls
        html += '<td>';
        html += '<div class="form-check">';
        html += '<input class="form-check-input commentTypeRadio" type="radio" name="commentType_'+st.id+'" id="predefined_'+st.id+'" value="predefined" checked>';
        html += '<label class="form-check-label" for="predefined_'+st.id+'">Predefined</label>';
        html += '</div>';
        html += '<div class="form-check">';
        html += '<input class="form-check-input commentTypeRadio" type="radio" name="commentType_'+st.id+'" id="custom_'+st.id+'" value="custom">';
        html += '<label class="form-check-label" for="custom_'+st.id+'">Custom</label>';
        html += '</div>';

        // **MODIFICATION**: Group predefined selects in a div for easy hiding/showing
        html += '<div class="predefined-controls mt-2" id="predefinedControls_'+st.id+'">';
        html += '<select class="form-select mb-2 commentCategory" data-student="'+st.id+'">';
        html += '<option value="">-- Select Category --</option>';
        categories.forEach(function(cat){
          html += '<option value="'+cat+'">'+cat+'</option>';
        });
        html += '</select>';
        html += '<select class="form-select commentList d-none" data-student="'+st.id+'">';
        html += '<option value="">-- Select Comment --</option>';
        html += '</select>';
        html += '</div>';
        html += '</td>';
        
        // Column for comment textarea
        html += '<td><textarea class="form-control commentField" name="comment_'+st.id+'" rows="2">'+safe+'</textarea></td>';
        html += '<td><button class="btn btn-sm btn-success saveBtn" data-student="'+st.id+'">Save</button></td></tr>';
      });
      html += '</tbody></table></div></form>';
      $('#studentsContainer').html(html);

      // **MODIFICATION**: Simplified and corrected initial state logic
      $('tr[data-student]').each(function() {
          var studentId = $(this).data('student');
          var commentField = $('.commentField[name="comment_'+studentId+'"]');
          var predefinedControls = $('#predefinedControls_' + studentId);

          if (commentField.val().trim() !== '') {
              // If there's an existing comment, switch to custom mode
              $('#custom_' + studentId).prop('checked', true);
              predefinedControls.hide();
              commentField.prop('disabled', false);
          } else {
              // Default to predefined mode for new comments
              $('#predefined_' + studentId).prop('checked', true);
              predefinedControls.show();
              commentField.prop('disabled', true);
          }
      });

    }, 'json');
  });
  
  // Handle Category Selection
 $(document).on('change', '.commentCategory', function(){
    var studentId = $(this).data('student');
    var category = $(this).val();
    var commentList = $('.commentList[data-student="'+studentId+'"]');
    var commentField = $('.commentField[name="comment_'+studentId+'"]');

    commentList.html('<option value="">-- Select Comment --</option>');
    commentList.addClass('d-none');
    commentField.val(''); // Clear the textarea

    if(category && PREDEFINED_COMMENTS[category]){
      PREDEFINED_COMMENTS[category].forEach(function(comment, index){
        // **MODIFICATION HERE**
        // Use the full comment text as the option's value AND its visible text.
        var safeComment = $('<div/>').text(comment).html(); // HTML escape for safety
        commentList.append('<option value="'+safeComment+'">'+safeComment+'</option>');
      });
      commentList.removeClass('d-none');
    }
});

  // Handle Specific Comment Selection
  $(document).on('change', '.commentList', function(){
    var studentId = $(this).data('student');
    var selectedComment = $(this).val();
    $('.commentField[name="comment_'+studentId+'"]').val(selectedComment);
  });

  // **MODIFICATION**: Handle Radio Button Toggle with show/hide
  $(document).on('change', '.commentTypeRadio', function(){
    var studentId = $(this).closest('tr').data('student');
    var type = $(this).val();
    var commentField = $('.commentField[name="comment_'+studentId+'"]');
    var predefinedControls = $('#predefinedControls_' + studentId);
    
    if (type === 'custom') {
      commentField.prop('disabled', false).val('').focus(); // Enable and clear field
      predefinedControls.hide(); // Hide the dropdowns
    } else { // 'predefined'
      commentField.prop('disabled', true).val(''); // Disable and clear field
      predefinedControls.show(); // Show the dropdowns
      // Reset dropdowns
      predefinedControls.find('.commentCategory').val('');
      predefinedControls.find('.commentList').html('<option value="">-- Select Comment --</option>').addClass('d-none');
    }
  });
  
  // Existing Save Button Handler (no changes needed here)
  $(document).on('click', '.saveBtn', function(e){
    e.preventDefault();
    var tr = $(this).closest('tr');
    var student_id = tr.data('student');
    var comment = tr.find('.commentField').val();
    
    // Validation check: if in predefined mode, a comment must be selected.
    if ($('#predefined_' + student_id).is(':checked') && !comment) {
        alert('Please select a predefined comment from the list.');
        return;
    }
    
    if (!comment.trim()) {
        alert('Comment cannot be empty.');
        return;
    }
    
    var payload = {
      month_entry: $('#month_entry').val(),
      class_id: $('#class_id').val(),
      section_id: $('#section_id').val(),
      subject_id: $('#subject_id').val(),
      student_id: student_id,
      comment: comment
    };
    var btn = $(this);
    btn.prop('disabled', true).text('Saving...');
    $.post('../ajax_save_comment.php', payload, function(resp){
      btn.prop('disabled', false).text('Save');
      if(resp.success){
        btn.removeClass('btn-success').addClass('btn-outline-success').text('Saved');
        setTimeout(function(){
          btn.addClass('btn-success').removeClass('btn-outline-success').text('Save');
        }, 1500);
      } else {
        alert(resp.message || 'Save failed');
      }
    }, 'json').fail(function(){
      btn.prop('disabled', false).text('Save');
      alert('A server error occurred. Please try again.');
    });
  });
});
</script>

</body>
</html>