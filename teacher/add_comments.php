<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$activeMonths = [];
$res = mysqli_query($conn, "SELECT id,year,month,title FROM month_entries WHERE is_active='Y' ORDER BY year DESC, month DESC");
while($r = mysqli_fetch_assoc($res)) $activeMonths[] = $r;

$classes = mysqli_query($conn, "SELECT * FROM classes ORDER BY id");
$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY title");

// Fetch all subjects once to handle via JavaScript
$subjects_res = mysqli_query($conn, "SELECT id, title FROM subjects ORDER BY title");
$allSubjects = [];
while($s = mysqli_fetch_assoc($subjects_res)) {
    $allSubjects[] = $s;
}
// --- 1. DEFINING COMMENT SETS ---

// Set A: Generic (Standard)
$genericComments = [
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

// Set B: Science Specific
$scienceComments = [
    'Positive Comments' => [
        'Shows keen interest in Science experiments and subject.',
        'Shows creativity in designing and executing experiments.',
        'Works well independently to complete science activities.',
        'Works well with other students to complete group science activities.',
        'Has strong analytical and problem solving skills.',
        'Displays a high level of critical thinking in scientific discussion and assignments.',
    ],
    'Needs Improvement' => [
        'Has worked hard in Science, however his/her progress has been slower than I would have expected.',
        'Has difficulty retaining science terms and concepts.',
        'Still needs strengthening in the concept of Science.',
        'Should work on asking more insightful questions in class.',
        'Should work on more on scientific problem-solving skills.',
    ]
];

// Set C: Urdu Specific
$urduComments = [
    'Positive Comments' => [
        'ان کا کام دن بدن بہتر ہوتا جا رہا ہے',
        'آپ سمجھ بوجھ رکھنے والے طالب علم ہیں اور اپنا کام ہمیشہ وقت پر ختم کرتے ہیں',
        'ذہین طالب علم اپنا کام ہمیشہ وقت پر ختم کرنے والے ذمہ دار اور قابل تحسین کارکردگی کا مظاہرہ کرتے ہیں ۔'
    ],
    'Needs Improvement' => [
        'لکھنے کی صلاحیت پر توجہ دیجئے۔ املا بہتر کرنے کی گنجائش ہے۔',
        'خوشخط اور صاف لکھنے کی طرف توجہ دیجئے',
        'دندانے ،نقطے شوشے اور الفاظ کے درمیان مناسب فاصلہ رکھ کر لکھنے کی ضرورت ہے',
        'جملوں کی ساخت پر اور ربط و تسلسل پر توجہ دیجئے',
        'تخلیقی صلاحیت پر توجہ دینے کی ضرورت ہے',
        'مجموعی طور پر توجہ دینے کی ضرورت ہے',
        'جماعت میں توجہ سے نہیں سنتے۔ رویہ غیر ذمہ دارانہ ہے ۔',
        'گھر کا کام اور جماعت کا کام توجہ سے نہیں کیا جاتا اور باقاعدگی سے نہیں کرتے',
        'کمرہ جماعت میں جب پڑھایا جاتا ہے تو توجہ کم ہوتی ہے اور سوالات کرنے سے ہچکچاتے ہیں',
        'جماعت میں کی جانے والی سرگرمیوں میں حصہ نہیں لیتے',
        'جماعتی سرگرمیوں اور جماعت کا کام کرنے کے حوالے سے لاپرواہی برتنے ہیں توجہ کی ضرورت ہے',
        'غیر حاضر رہتے ہیں جس کی وجہ سے پڑھائی کا حرج ہوتا ہے',
        'اساتذہ , ہم جماعت اور دیگر طلباء کے ساتھ رویہ بہتر کرنے کی ضرورت ہے.تابعدار نہیں ہے اساتدہ کی بات غور سے نہیں سنتے',
        'ٹائم مینجمنٹ پر توجہ دینے کی ضرورت ہے اور خود کو ارگنائز کرنے کی ضرورت ہے',
        'لکھنے میں روانی نہیں ہے جس کی وجہ سے جماعت کا کام رہ جاتا ہے۔',
        'پڑھنے کی صلاحیت پر مزید توجہ درکار ہے تلفظ روانی اور پہچان میں بہتری لانے کی گنجائش ہے',
        'قواعد اور ذخیرہ الفاظ پر مزید توجہ درکار ہے'
    ]
];

// Set D: Pakistan Studies
$pakStudiesComments = [
    'Performance Feedback' => [
        'You are a brilliant student.',
        'You should work hard to get good marks.',
        'You are a capable student to improve your studies but your continuous focus is required.',
        'You need to put serious efforts to upgrade your result.',
        'You are good in studies but your behavior needs to be improved.'
    ]
];

// Set E: English
$englishComments = [
    'Positive Behavior' => [
        'Is confident, positive and a great role model for the classmates.',
        'Has shown excellent ability to set goals and be persistent in achieving them.',
        'Is interested in his/her own learning, listens attentively, and makes a solid effort to avoid distractions.',
        'Is accountable and responsible. He/she makes smart decisions, admits mistakes and listens to opportunities to improve.',
        'Relates well to classmates and is appreciative of different perspectives and experiences.',
        'Manages his/her emotions maturely and responds to feedback appropriately.',
        'Always looks for ways to be helpful in the classroom.',
        'Is dependable and reliable, follows directions effectively.',
        'Is thoughtful, insightful and thorough in written and verbal communication.',
        'Works well with classmates in group work and often takes a leadership role.',
        'Shows maturity when solving problems with classmates and uses good communication.',
        'Excels at applying what he/she learns in the classroom to real-world situations.',
        'Is an enthusiastic member of the class and shows willingness to learn.',
        'Is focused in class and willingly participates in group discussion.',
        'Is very conscientious and shows excellent effort and care with daily work.',
        'Has done a great job facing and overcoming big challenges this year.',
        'Listens to and follows directions precisely and attentively.'
    ],
    'Needs Improvement' => [
        'Is encouraged to demonstrate more responsible attitudes and behavior in the classroom.',
        'Needs to show more appropriate behavior when interacting with classmates.',
        'Needs to pay attention to the use of appropriate language at all times.',
        'Requires encouragement to listen attentively during group sharing times.',
        'Needs to listen to directions more attentively during lessons.',
        'Would benefit from showing a greater desire to contribute ideas in class.',
        'Needs frequent reminders to be attentive during instructions and lessons.',
        'Needs to improve his/her cooperation in group settings.',
        'Needs to improve on working independently and be sure to ask for assistance only when it is needed.',
        'Often struggles to focus in class, which harms the ability to engage well with class activities.',
        'Is encouraged to use time wisely to finish tasks in the time required.',
        'He consistently needs reminders to use time effectively.'
    ],
    'Reading & Writing Skills' => [
        'He is able to offer direct responses to his/her readings and supports ideas with sound reasoning.',
        'He is learning to offer more direct responses to his reading experiences supported by reasons.',
        'Needs frequent support to offer direct responses to his/her reading experiences.',
        'Shows good ability when completing reading comprehension tests.',
        'He would benefit from extra practice with reading aloud and discussion of content.',
        'He consistently demonstrates comprehension of short spoken texts by answering questions.',
        'He consistently reads grade-level material independently.',
        'He uses good editing skills and correctly places capitals, quotation marks, and punctuation.',
        'He is doing a good job of breaking a story into paragraphs.',
        'He determines various forms of writing and identifies important ideas through insightful questions.',
        'He is able to analyze character actions, story plots, and shows strong fluency with reading.'
    ]
];
// Set F: Computer Science & ICT (Teacher & Lecturer Perspective)
$computerComments = [
    'Excellent' => [
        'Displays an exceptional grasp of computer science logic and a highly disciplined approach to learning.',
        'Consistently demonstrates high-level thinking and maturity in all classroom activities.',
        'An active and respectful participant who frequently enriches classroom discussions with insightful questions.',
        'Shows great dedication to mastering technical concepts and maintains an exemplary academic record.',
        'Demonstrates excellent self-discipline and stays focused on complex tasks without supervision.',
        'A role model for peers, balancing technical proficiency with a polite and professional attitude.'
    ],
    'Good' => [
        'A cooperative student who shows a steady and positive understanding of the computer curriculum.',
        'Maintains a good balance between academic effort and disciplined classroom behavior.',
        'Follows instructions well and shows a respectful attitude towards the learning environment.',
        'Punctual and consistent in completing classroom exercises and theoretical assignments.',
        'Demonstrates reliable technical skills and a willing attitude to improve further.',
        'Displays steady progress and a respectful, attentive manner during every lesson.'
    ],
    'Needs Improvement' => [
        'Needs to improve focus and reduce distractions to better understand the core technical concepts.',
        'Academic performance is hindered by inconsistent participation and a lack of concentration in class.',
        'Should strive to be more punctual and attentive during theoretical explanations.',
        'Needs to adopt a more proactive attitude toward completing classroom tasks on time.',
        'Encouraged to show more respect for classroom discipline and follow established instructions.',
        'Requires frequent reminders to stay on task and avoid wasting valuable lesson time.'
    ]
];
// Bundle them for JavaScript
// Update your bundle to include the new set
$allCommentsData = [
    'generic' => $genericComments,
    'science' => $scienceComments,
    'urdu'    => $urduComments,
    'pak_studies' => $pakStudiesComments,
    'english' => $englishComments,
    'computer' => $computerComments 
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
    <option value="">-- Select Class First --</option>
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
// 1. Pass all comment sets to JS
const ALL_COMMENTS_DATA = <?= json_encode($allCommentsData) ?>;
let CURRENT_ACTIVE_COMMENTS = {}; // Will hold the set selected based on subject
let IS_URDU = false;

const ALL_SUBJECT_LIST = <?= json_encode($allSubjects) ?>; // New list of all subjects
$(function(){

$('#class_id').on('change', function() {
    const classId = $(this).val();
    const classText = $(this).find('option:selected').text().toLowerCase();
    const subjectDropdown = $('#subject_id');
    const sectionDropdown = $('#section_id');

    // 1. Reset dropdowns immediately
    subjectDropdown.html('<option value="">-- Select Subject --</option>');
    sectionDropdown.html('<option value="">All Sections</option>');

    if (!classId) return;

    // 2. Single AJAX call for Sections
    $.get('../ajax_get_sections.php', { class_id: classId }, function(resp) {
      if (resp.success) {
        resp.data.forEach(s => {
          sectionDropdown.append(`<option value="${s.id}">${s.title}</option>`);
        });
      }
    }, 'json');

    // 3. Filter Subjects based on Class Title
   let allowedKeywords = [];

if (classText.includes('class 9') || classText.includes('class 10')) {
    allowedKeywords = ['islam', 'urdu', 'pakistan', 'math', 'english', 'computer', 'bio', 'physics', 'chemistry'];
}
else if (classText.includes('class 8')) {
    allowedKeywords = ['islam', 'urdu', 'social', 'math', 'english', 'sindhi', 'computer', 'bio', 'physics', 'chemistry'];
}
else if (classText.includes('class 5') || classText.includes('class 6') || classText.includes('class 7')) {
    allowedKeywords = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi', 'computer'];
}
else if (classText.includes('class 3') || classText.includes('class 4')) {
    allowedKeywords = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi'];
}
else if (classText.includes('class 1') || classText.includes('class 2')) {
    allowedKeywords = ['islam', 'urdu', 'social', 'science', 'math', 'english'];
}
else if (classText.includes('k.g') || classText.includes('nursery') || classText.includes('pre')) {
    allowedKeywords = ['english', 'urdu', 'math', 'information', 'islam'];
}

    // Populate the subject dropdown
    ALL_SUBJECT_LIST.forEach(function(sub) {
      const subTitle = sub.title.toLowerCase();
      const isAllowed = allowedKeywords.some(keyword => subTitle.includes(keyword));
      if (isAllowed) {
        subjectDropdown.append(`<option value="${sub.id}">${sub.title}</option>`);
      }
    });
  });
    // B. Filter Subjects based on Class Title
   // B. Filter Subjects based on Class Title (Corrected Order)


   
  
  

  // Load Students & Setup Comments
  $('#loadStudents').on('click', function(e){
    e.preventDefault();
    var payload = {
      month_entry: $('#month_entry').val(),
      class_id: $('#class_id').val(),
      section_id: $('#section_id').val(),
      subject_id: $('#subject_id').val()
    };
    
    // Validation
    if(!payload.month_entry || !payload.class_id || !payload.subject_id){
      alert('Please select month, class, and subject.');
      return;
    }

    // --- LOGIC TO SELECT COMMENT SET ---
    var subjectText = $("#subject_id option:selected").text().toLowerCase();
    IS_URDU = false; // Reset flag

    // 1. Science
    if (subjectText.includes('science') || subjectText.includes('bio') || subjectText.includes('physics') || subjectText.includes('chem')) {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['science'];
    } 
    // 2. Urdu
    else if (subjectText.includes('urdu')) {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['urdu'];
        IS_URDU = true;
    } 
    // 3. Pakistan Studies
    else if (subjectText.includes('pak') || subjectText.includes('pakistan')) {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['pak_studies'];
    }
    // 4. English
    else if (subjectText.includes('english')) {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['english'];
    }
    // 4. English
    else if (subjectText.includes('computer')) {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['computer'];
    }
    // 5. Default
    else {
        CURRENT_ACTIVE_COMMENTS = ALL_COMMENTS_DATA['generic'];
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
      
      html += '<thead class="table-light"><tr>';
      html += '<th style="width:8%">Roll</th>';
      html += '<th style="width:15%">Name</th>';
      html += '<th style="width:15%">Father Name</th>';
      html += '<th style="width:22%">Input Method</th>';
      html += '<th style="width:30%">Comment</th>';
      html += '<th style="width:10%">Action</th>';
      html += '</tr></thead><tbody>';

      var categories = Object.keys(CURRENT_ACTIVE_COMMENTS);
      var dirClass = IS_URDU ? 'text-end' : '';

      resp.data.forEach(function(st){
        console.log(st);
        var commentVal = st.comment ? st.comment : '';
        var safe = $('<div/>').text(commentVal).html();
        
        html += '<tr data-student="'+st.id+'">';
        html += '<td class="fw-bold text-center">'+(st.roll_no||'-')+'</td>';
        html += '<td class="fw-bold text-primary">'+$('<div/>').text(st.name).html()+'</td>';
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
        
        var selectClass = IS_URDU ? 'text-end' : '';
        html += '<select class="form-select form-select-sm commentList d-none '+selectClass+'" data-student="'+st.id+'"><option value="">-- Select Comment --</option></select>';
        html += '</div>';
        html += '</td>';
        
        // Text Area
        html += '<td><textarea class="form-control commentField '+dirClass+'" name="comment_'+st.id+'" rows="3" placeholder="Select a comment or type here...">'+safe+'</textarea></td>';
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
  
  // Handle Category Selection
  $(document).on('change', '.commentCategory', function(){
    var studentId = $(this).data('student');
    var category = $(this).val();
    var commentList = $('.commentList[data-student="'+studentId+'"]');
    var commentField = $('.commentField[name="comment_'+studentId+'"]');

    commentList.html('<option value="">-- Select Comment --</option>');
    commentList.addClass('d-none');
    commentField.val(''); 

    // Check against the set determined during "Load Students"
    if(category && CURRENT_ACTIVE_COMMENTS[category]){
      CURRENT_ACTIVE_COMMENTS[category].forEach(function(comment){
        var safeComment = $('<div/>').text(comment).html();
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

  // Handle Radio Toggle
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
  
  // Save Button Logic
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
    
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
    
    $.post('../ajax_save_comment.php', payload, function(resp){
      if(resp.success){
        btn.removeClass('btn-success').addClass('btn-outline-success').html('<i class="bi bi-check-lg"></i> Saved');
        setTimeout(function(){
          btn.prop('disabled', false).addClass('btn-success').removeClass('btn-outline-success').html('<i class="bi bi-save"></i> Save');
        }, 1500);
      } else {
        btn.prop('disabled', false).html('<i class="bi bi-save"></i> Save');
        alert(resp.message || 'Save failed');
      }
    }, 'json').fail(function(){
      btn.prop('disabled', false).html('<i class="bi bi-save"></i> Save');
      alert('A server error occurred. Please try again.');
    });
  });
});
</script>