CLASS TEACHERS - DEPLOY STEPS
=============================
1. Back up the database, then run sql/class_teachers_migration.sql in phpMyAdmin (adds ONE table: class_teachers).
2. Upload these files into the project (same folders, overwrite):
     helpers.php, ajax_get_sections.php
     admin/manage_students.php, admin/edit_student.php, admin/manage_class_teachers.php (new)
     teacher/dashboard.php
     includes/sidebar.php   (also contains the Montessori links: use this one, not the copy in montessori_module)
3. Admin / superadmin: sidebar > Class Teachers > choose the class teacher of each class-section > Save.
   ("Same teacher for all sections" fills every section of a class at once.)

How it works
- One class teacher per class-section; one teacher may be class teacher of several sections.
- Class teacher: sees ALL students of his/her own class-section(s) in Manage Students (not only the ones he/she added),
  can add students to and edit students of that class only, and cannot move a student to another class/section
  (an admin does that). A class teacher has no other extra rights; comments work as before.
- Manage Students: admins/superadmin see every student. A class teacher sees only the students of his/her own
  class-section(s), and can add/edit only there. A teacher who is not a class teacher of anything sees no students
  and a message asking them to contact the admin. The sidebar link and dashboard card stay visible to every teacher
  either way, so the page itself is never "missing" -- what changes is what it shows.

Fixed bug: on the Class Teachers page, assigning a user whose role wasn't stored as exactly "teacher" (e.g. a
different case) was silently skipped even though the page said "Class teachers saved." The role check is now
case-insensitive, and if a row is still skipped (the picked user isn't a teacher account) the page now says so.
- Admins (section in-charges) and superadmin: unchanged, they see and manage all students.
- "Manage Access" no longer affects what a teacher sees in Manage Students. To carry old assignments over, use the
  optional commented block at the bottom of the SQL file.


MERGE DUPLICATE STUDENTS + DELETE STUDENT (superadmin only)
=============================================================
New files/changes in this update:
  helpers.php                        (added is_superadmin_user())
  admin/manage_students.php          (added a Delete button, superadmin-only)
  includes/sidebar.php               (added "Merge Duplicate Students" link, superadmin-only)
  superadmin/merge_students.php      (new page)

No SQL migration needed -- this only uses existing tables (students, comments, and
mont_ratings if the Montessori module is installed).

Delete (Manage Students)
- Only the superadmin sees the trash-can button. Admins and class teachers can still only Edit.
- A student can only be deleted if they have ZERO comments and ZERO Montessori ratings.
  If they have any records, the button shows an error and tells you to use Merge instead.

Merge Duplicate Students (sidebar, superadmin only)
- Pick a class (and optionally a section) -> shows every student alphabetically, with
  same-name duplicates pre-ticked (also catches different spacing/capitalisation).
- Tick 2 or more students (auto-detected or picked by hand) -> Merge Selected.
- Choose which one of them to KEEP.
- The tool shows what will move over automatically (no overlap), and separately lists any
  conflicts -- cases where two of the selected students both have a comment or a Montessori
  rating for the exact same subject + month. For each conflict you pick which one survives.
- Confirm -> everything is moved in one transaction: non-conflicting comments/ratings are
  reassigned to the kept student, conflicts are resolved the way you chose, and the
  duplicate student record(s) are deleted only after all their records have been moved off.
  If anything fails partway, the whole merge is rolled back and nothing is changed.
