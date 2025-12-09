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

// Predefined comments array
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

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-pencil-square"></i> Add / Update Comments</h1>
      <p>Select a class and subject to enter student remarks</p>
    </div>
  </div>

  <div class="container-fluid p-0">
    
    <?php if(empty($activeMonths)): ?>
      <div class="alert alert-warning shadow-sm"><i class="bi bi-exclamation-triangle"></i> No active month found. Please contact the admin.</div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0"><i class="bi bi-filter"></i> Selection Filters</h5>
      </div>
      <div class="card-body">
        <form id="selectorForm" class="row g-3">
          <div class="col-md-3">
            <label class="form-label fw-bold">Month</label>
            <select id="month_entry" name="month_entry" class="form-select" required>
              <option value="">-- Select Month --</option>
              <?php foreach($activeMonths as $m): ?>
                <option value="<?=$m['id']?>"><?=htmlspecialchars($m['title'] ?: ($m['year'].'-'.$m['month']))?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Class</label>
            <select id="class_id" name="class_id" class="form-select" required>
              <option value="">-- Select Class --</option>
              <?php while($c=mysqli_fetch_assoc($classes)): ?>
                <option value="<?=$c['id']?>"><?=htmlspecialchars($c['title'])?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Section (Optional)</label>
            <select id="section_id" name="section_id" class="form-select">
              <option value="">All Sections</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Subject</label>
            <select id="subject_id" name="subject_id" class="form-select" required>
              <option value="">-- Select Subject --</option>
              <?php while($s=mysqli_fetch_assoc($subjects)): ?>
                <option value="<?=$s['id']?>"><?=htmlspecialchars($s['title'])?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-12 text-end">
            <button id="loadStudents" class="btn btn-primary px-4">
                <i class="bi bi-search"></i> Load Students
            </button>
          </div>
        </form>
      </div>
    </div>

    <div id="studentsContainer"></div>

  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
const PREDEFINED_COMMENTS = <?= json_encode($predefinedComments) ?>;

$(function(){
  // 1. Load Sections based on Class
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

  // 2. Load Students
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

    $('#studentsContainer').html('<div class="text-center mt-5"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Loading students...</p></div>');
    
    $.post('../ajax_get_students.php', payload, function(resp){
      if(!resp.success){
        $('#studentsContainer').html('<div class="alert alert-danger shadow-sm">'+resp.message+'</div>');
        return;
      }
      
      var html = '<form id="commentsForm">';
      html += '<input type="hidden" name="month_entry" value="'+payload.month_entry+'">';
      html += '<input type="hidden" name="class_id" value="'+payload.class_id+'">';
      html += '<input type="hidden" name="section_id" value="'+(payload.section_id||'')+'">';
      html += '<input type="hidden" name="subject_id" value="'+payload.subject_id+'">';
      
      html += '<div class="card shadow-sm border-0 mb-5">';
      html += '<div class="card-header bg-white py-3"><h5 class="mb-0">Student List & Comments</h5></div>';
      html += '<div class="card-body p-0">';
      html += '<div class="table-responsive">';
      html += '<table class="table table-striped table-hover align-middle mb-0">';
      
      // --- UPDATED TABLE HEADER WITH FATHER NAME ---
      html += '<thead class="table-light"><tr>';
      html += '<th style="width:8%">Roll</th>';
      html += '<th style="width:15%">Name</th>';
      html += '<th style="width:15%">Father Name</th>'; // Added Column
      html += '<th style="width:22%">Input Method</th>';
      html += '<th style="width:30%">Comment</th>';
      html += '<th style="width:10%">Action</th>';
      html += '</tr></thead><tbody>';

      var categories = Object.keys(PREDEFINED_COMMENTS);

      resp.data.forEach(function(st){
        var commentVal = st.comment ? st.comment : '';
        var safe = $('<div/>').text(commentVal).html();
        
        html += '<tr data-student="'+st.id+'">';
        
        // Roll No
        html += '<td class="fw-bold text-center">'+(st.roll_no||'-')+'</td>';
        
        // Name
        html += '<td class="fw-bold text-primary">'+$('<div/>').text(st.name).html()+'</td>';
        
        // Father Name (Added Data)
        html += '<td>'+$('<div/>').text(st.father_name || '-').html()+'</td>';
        
        // Controls
        html += '<td>';
        html += '<div class="d-flex gap-3 mb-2">';
        html += '<div class="form-check"><input class="form-check-input commentTypeRadio" type="radio" name="commentType_'+st.id+'" id="predefined_'+st.id+'" value="predefined" checked><label class="form-check-label" for="predefined_'+st.id+'">Predefined</label></div>';
        html += '<div class="form-check"><input class="form-check-input commentTypeRadio" type="radio" name="commentType_'+st.id+'" id="custom_'+st.id+'" value="custom"><label class="form-check-label" for="custom_'+st.id+'">Custom</label></div>';
        html += '</div>';

        html += '<div class="predefined-controls" id="predefinedControls_'+st.id+'">';
        html += '<select class="form-select form-select-sm mb-2 commentCategory" data-student="'+st.id+'"><option value="">-- Category --</option>';
        categories.forEach(function(cat){ html += '<option value="'+cat+'">'+cat+'</option>'; });
        html += '</select>';
        
        html += '<select class="form-select form-select-sm commentList d-none" data-student="'+st.id+'"><option value="">-- Select Comment --</option></select>';
        html += '</div>';
        html += '</td>';
        
        // Text Area
        html += '<td><textarea class="form-control commentField" name="comment_'+st.id+'" rows="3" placeholder="Select a comment or type here...">'+safe+'</textarea></td>';
        
        // Save Button
        html += '<td><button class="btn btn-sm btn-success w-100 saveBtn" data-student="'+st.id+'"><i class="bi bi-save"></i> Save</button></td>';
        html += '</tr>';
      });
      
      html += '</tbody></table></div></div></div></form>';
      $('#studentsContainer').html(html);

      // Initial State Logic
      $('tr[data-student]').each(function() {
          var studentId = $(this).data('student');
          var commentField = $('.commentField[name="comment_'+studentId+'"]');
          var predefinedControls = $('#predefinedControls_' + studentId);

          if (commentField.val().trim() !== '') {
              $('#custom_' + studentId).prop('checked', true);
              predefinedControls.hide();
              commentField.prop('disabled', false);
          } else {
              $('#predefined_' + studentId).prop('checked', true);
              predefinedControls.show();
              commentField.prop('disabled', true);
          }
      });

    }, 'json');
  });
  
  // 3. Handle Category Selection
  $(document).on('change', '.commentCategory', function(){
    var studentId = $(this).data('student');
    var category = $(this).val();
    var commentList = $('.commentList[data-student="'+studentId+'"]');
    var commentField = $('.commentField[name="comment_'+studentId+'"]');

    commentList.html('<option value="">-- Select Comment --</option>');
    commentList.addClass('d-none');
    commentField.val(''); 

    if(category && PREDEFINED_COMMENTS[category]){
      PREDEFINED_COMMENTS[category].forEach(function(comment){
        var safeComment = $('<div/>').text(comment).html();
        commentList.append('<option value="'+safeComment+'">'+safeComment+'</option>');
      });
      commentList.removeClass('d-none');
    }
  });

  // 4. Handle Specific Comment Selection
  $(document).on('change', '.commentList', function(){
    var studentId = $(this).data('student');
    var selectedComment = $(this).val();
    $('.commentField[name="comment_'+studentId+'"]').val(selectedComment);
  });

  // 5. Handle Radio Toggle
  $(document).on('change', '.commentTypeRadio', function(){
    var studentId = $(this).closest('tr').data('student');
    var type = $(this).val();
    var commentField = $('.commentField[name="comment_'+studentId+'"]');
    var predefinedControls = $('#predefinedControls_' + studentId);
    
    if (type === 'custom') {
      commentField.prop('disabled', false).val('').focus();
      predefinedControls.hide(); 
    } else { 
      commentField.prop('disabled', true).val('');
      predefinedControls.show();
      predefinedControls.find('.commentCategory').val('');
      predefinedControls.find('.commentList').html('<option value="">-- Select Comment --</option>').addClass('d-none');
    }
  });
  
  // 6. Save Button Logic
  $(document).on('click', '.saveBtn', function(e){
    e.preventDefault();
    var tr = $(this).closest('tr');
    var student_id = tr.data('student');
    var comment = tr.find('.commentField').val();
    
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
    var originalIcon = btn.html();
    
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
    
    $.post('../ajax_save_comment.php', payload, function(resp){
      if(resp.success){
        btn.removeClass('btn-success').addClass('btn-outline-success').html('<i class="bi bi-check-lg"></i> Saved');
        setTimeout(function(){
          btn.prop('disabled', false).addClass('btn-success').removeClass('btn-outline-success').html('<i class="bi bi-save"></i> Save');
        }, 1500);
      } else {
        btn.prop('disabled', false).html(originalIcon);
        alert(resp.message || 'Save failed');
      }
    }, 'json').fail(function(){
      btn.prop('disabled', false).html(originalIcon);
      alert('A server error occurred. Please try again.');
    });
  });
});
</script>