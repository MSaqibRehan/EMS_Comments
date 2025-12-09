// main.js - AJAX helpers for manage students and teachers
$(function(){

  // Students CRUD
  function loadStudents(){
    $.getJSON('/ems_comments/ajax_students_list.php', function(resp){
      if(!resp.success){ $('#studentsAlert').html('<div class="alert alert-danger">'+resp.message+'</div>'); return; }
      var tbody = '';
      resp.data.forEach(function(s){
        tbody += '<tr data-id="'+s.id+'"><td>'+s.id+'</td><td>'+ (s.roll_no||'') +'</td><td>'+escapeHtml(s.name)+'</td><td>'+escapeHtml(s.class_title||'')+'</td><td>'+escapeHtml(s.section_title||'')+'</td><td>'+escapeHtml(s.gender||'')+'</td><td><button class="btn btn-sm btn-primary edit-student">Edit</button> <button class="btn btn-sm btn-danger del-student">Delete</button></td></tr>';
      });
      $('#studentsTable tbody').html(tbody);
    });
  }

  function loadTeachers(){
    $.getJSON('/ems_comments/ajax_teachers_list.php', function(resp){
      if(!resp.success){ $('#teachersAlert').html('<div class="alert alert-danger">'+resp.message+'</div>'); return; }
      var tbody = '';
      resp.data.forEach(function(t){
        tbody += '<tr data-id="'+t.id+'"><td>'+t.id+'</td><td>'+escapeHtml(t.name)+'</td><td>'+escapeHtml(t.email)+'</td><td>'+t.created_at+'</td><td><button class="btn btn-sm btn-primary edit-teacher">Edit</button> <button class="btn btn-sm btn-danger del-teacher">Delete</button></td></tr>';
      });
      $('#teachersTable tbody').html(tbody);
    });
  }

  function escapeHtml(str){ if(!str) return ''; return $('<div/>').text(str).html(); }

  // initial load when on those pages
  if($('#studentsTable').length) loadStudents();
  if($('#teachersTable').length) loadTeachers();

  // New student
  $('#btnNewStudent').on('click', function(){ $('#studentForm')[0].reset(); $('#student_id').val(''); var m = new bootstrap.Modal(document.getElementById('studentModal')); m.show(); });

  // Save student
  $(document).on('submit', '#studentForm', function(e){
    e.preventDefault();
    var form = $(this);
    $('#saveStudentBtn').prop('disabled', true);
    $.post('/ems_comments/ajax_student_save.php', form.serialize(), function(resp){
      $('#saveStudentBtn').prop('disabled', false);
      if(resp.success){ $('#studentModal').modal('hide'); loadStudents(); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // Edit student
  $(document).on('click', '.edit-student', function(){
    var tr = $(this).closest('tr'); var id = tr.data('id');
    // fetch list and find
    $.getJSON('/ems_comments/ajax_students_list.php', function(resp){
      var rec = resp.data.find(x=>x.id==id);
      if(!rec) return alert('Record not found');
      $('#student_id').val(rec.id); $('#roll_no').val(rec.roll_no); $('#name').val(rec.name); $('#class_id').val(rec.class_id || ''); $('#section_id_modal').val(rec.section_id || ''); $('#gender').val(rec.gender || '');
      var m = new bootstrap.Modal(document.getElementById('studentModal')); m.show();
    });
  });

  // Delete student
  $(document).on('click', '.del-student', function(){
    if(!confirm('Delete this student?')) return;
    var id = $(this).closest('tr').data('id');
    $.post('/ems_comments/ajax_student_delete.php', {id:id}, function(resp){
      if(resp.success) loadStudents(); else alert(resp.message || 'Error');
    }, 'json');
  });

  // New teacher
  $('#btnNewTeacher').on('click', function(){ $('#teacherForm')[0].reset(); $('#teacher_id').val(''); var m = new bootstrap.Modal(document.getElementById('teacherModal')); m.show(); });

  // Save teacher
  $(document).on('submit', '#teacherForm', function(e){
    e.preventDefault();
    $('#saveTeacherBtn').prop('disabled', true);
    $.post('/ems_comments/ajax_teacher_save.php', $(this).serialize(), function(resp){
      $('#saveTeacherBtn').prop('disabled', false);
      if(resp.success){ $('#teacherModal').modal('hide'); loadTeachers(); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // Edit teacher
  $(document).on('click', '.edit-teacher', function(){
    var id = $(this).closest('tr').data('id');
    $.getJSON('/ems_comments/ajax_teachers_list.php', function(resp){
      var rec = resp.data.find(x=>x.id==id);
      if(!rec) return alert('Not found');
      $('#teacher_id').val(rec.id); $('#t_name').val(rec.name); $('#t_email').val(rec.email); $('#t_password').val('');
      var m = new bootstrap.Modal(document.getElementById('teacherModal')); m.show();
    });
  });

  // Delete teacher
  $(document).on('click', '.del-teacher', function(){
    if(!confirm('Delete this teacher?')) return;
    var id = $(this).closest('tr').data('id');
    $.post('/ems_comments/ajax_teacher_delete.php', {id:id}, function(resp){
      if(resp.success) loadTeachers(); else alert(resp.message || 'Error');
    }, 'json');
  });

});
