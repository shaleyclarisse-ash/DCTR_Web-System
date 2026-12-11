# Database relationships

PostgreSQL enforces the following 102 foreign keys. Read the first cardinality from child to parent and the second from parent to children. Parent participation is optional in every relationship. A unique composite index does not make any single member unique. Actions below are those reported by PostgreSQL, including NO ACTION.

| Parent key | Child column | Parents / child | Children / parent | ON UPDATE | ON DELETE | Constraint | Meaning |
|---|---|---|---|---|---|---|---|
| `users.id` | `announcements.created_by` | 0–1 | 0–many | NO ACTION | SET NULL | `announcements_created_by_foreign` | Account that published the announcement. |
| `class_schedules.id` | `attendance_monthly_remarks.class_schedule_id` | 1 | 0–many | NO ACTION | CASCADE | `attendance_monthly_remarks_class_schedule_id_foreign` | SHS timetable slot to which the attendance entry belongs. |
| `enrollments.id` | `attendance_monthly_remarks.enrollment_id` | 1 | 0–many | NO ACTION | CASCADE | `attendance_monthly_remarks_enrollment_id_foreign` | SHS registration associated with this record. |
| `users.id` | `cash_reconciliations.cashier_id` | 1 | 0–many | NO ACTION | RESTRICT | `cash_reconciliations_cashier_id_foreign` | Cashier whose drawer or refund is recorded. |
| `driving_certificates.id` | `certificate_events.certificate_id` | 1 | 0–many | NO ACTION | NO ACTION | `certificate_events_certificate_id_foreign` | Issued certificate affected by the event. |
| `users.id` | `certificate_events.user_id` | 1 | 0–many | NO ACTION | NO ACTION | `certificate_events_user_id_foreign` | Linked user account. |
| `charges.id` | `charge_adjustments.charge_id` | 1 | 0–many | NO ACTION | RESTRICT | `charge_adjustments_charge_id_foreign` | Assessed charge affected by the record. |
| `users.id` | `charge_adjustments.user_id` | 1 | 0–many | NO ACTION | NO ACTION | `charge_adjustments_user_id_foreign` | Linked user account. |
| `course_enrollments.id` | `charges.course_enrollment_id` | 0–1 | 0–1 | NO ACTION | RESTRICT | `charges_course_enrollment_id_foreign` | Driving registration associated with this record. |
| `enrollments.id` | `charges.enrollment_id` | 0–1 | 0–1 | NO ACTION | SET NULL | `charges_enrollment_id_foreign` | SHS registration associated with this record. |
| `academic_terms.id` | `class_schedules.academic_term_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `class_schedules_academic_term_id_foreign` | Calendar term attached to this academic record. |
| `rooms.id` | `class_schedules.room_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `class_schedules_room_id_foreign` | Assigned classroom. |
| `sections.id` | `class_schedules.section_id` | 1 | 0–many | NO ACTION | CASCADE | `class_schedules_section_id_foreign` | SHS section associated with the record. |
| `subjects.id` | `class_schedules.subject_id` | 1 | 0–many | NO ACTION | RESTRICT | `class_schedules_subject_id_foreign` | SHS subject being taught or graded. |
| `teachers.user_id` | `class_schedules.teacher_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `class_schedules_teacher_id_foreign` | Teacher assigned to teach this class. |
| `courses.id` | `course_enrollments.course_id` | 1 | 0–many | NO ACTION | RESTRICT | `course_enrollments_course_id_foreign` | Driving course concerned. |
| `users.id` | `course_enrollments.reviewed_by` | 0–1 | 0–many | NO ACTION | SET NULL | `course_enrollments_reviewed_by_foreign` | Account responsible for the review. |
| `trainees.id` | `course_enrollments.trainee_id` | 1 | 0–many | NO ACTION | CASCADE | `course_enrollments_trainee_id_foreign` | Driving learner concerned. |
| `users.id` | `documents.reviewed_by` | 0–1 | 0–many | NO ACTION | SET NULL | `documents_reviewed_by_foreign` | Account responsible for the review. |
| `users.id` | `documents.uploaded_by` | 0–1 | 0–many | NO ACTION | SET NULL | `documents_uploaded_by_foreign` | Account that supplied the uploaded document. |
| `driving_assessments.id` | `driving_assessments.corrects_id` | 0–1 | 0–1 | NO ACTION | NO ACTION | `driving_assessments_corrects_id_foreign` | Earlier assessment revision superseded by this entry. |
| `course_enrollments.id` | `driving_assessments.course_enrollment_id` | 1 | 0–many | NO ACTION | NO ACTION | `driving_assessments_course_enrollment_id_foreign` | Driving registration associated with this record. |
| `users.id` | `driving_assessments.recorded_by` | 1 | 0–many | NO ACTION | NO ACTION | `driving_assessments_recorded_by_foreign` | Account that encoded the assessment. |
| `driving_assessments.id` | `driving_certificates.assessment_id` | 1 | 0–many | NO ACTION | NO ACTION | `driving_certificates_assessment_id_foreign` | Passing assessment used for issuance. |
| `course_enrollments.id` | `driving_certificates.course_enrollment_id` | 1 | 0–many | NO ACTION | NO ACTION | `driving_certificates_course_enrollment_id_foreign` | Driving registration associated with this record. |
| `users.id` | `driving_certificates.issued_by` | 1 | 0–many | NO ACTION | NO ACTION | `driving_certificates_issued_by_foreign` | Account that recorded certificate issuance. |
| `academic_terms.id` | `enrollments.academic_term_id` | 1 | 0–many | NO ACTION | RESTRICT | `enrollments_academic_term_id_foreign` | Calendar term attached to this academic record. |
| `users.id` | `enrollments.reviewed_by` | 0–1 | 0–many | NO ACTION | SET NULL | `enrollments_reviewed_by_foreign` | Account responsible for the review. |
| `sections.id` | `enrollments.section_id` | 1 | 0–many | NO ACTION | RESTRICT | `enrollments_section_id_foreign` | SHS section associated with the record. |
| `students.id` | `enrollments.student_id` | 1 | 0–many | NO ACTION | CASCADE | `enrollments_student_id_foreign` | SHS learner concerned. |
| `users.id` | `financial_requests.approved_by` | 0–1 | 0–many | NO ACTION | RESTRICT | `financial_requests_approved_by_foreign` | Independent approver of the financial action. |
| `charges.id` | `financial_requests.charge_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `financial_requests_charge_id_foreign` | Assessed charge affected by the record. |
| `payments.id` | `financial_requests.payment_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `financial_requests_payment_id_foreign` | Original receipt associated with the transaction. |
| `users.id` | `financial_requests.requested_by` | 1 | 0–many | NO ACTION | RESTRICT | `financial_requests_requested_by_foreign` | Account that submitted the request. |
| `students.id` | `financial_requests.student_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `financial_requests_student_id_foreign` | SHS learner concerned. |
| `trainees.id` | `financial_requests.trainee_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `financial_requests_trainee_id_foreign` | Driving learner concerned. |
| `enrollments.id` | `grades.enrollment_id` | 1 | 0–many | NO ACTION | CASCADE | `grades_enrollment_id_foreign` | SHS registration associated with this record. |
| `subjects.id` | `grades.subject_id` | 1 | 0–many | NO ACTION | CASCADE | `grades_subject_id_foreign` | SHS subject being taught or graded. |
| `users.id` | `instructors.user_id` | 0–1 | 0–many | NO ACTION | SET NULL | `instructors_user_id_foreign` | Linked user account. |
| `users.id` | `learner_notices.recipient_id` | 1 | 0–many | NO ACTION | CASCADE | `learner_notices_recipient_id_foreign` | Intended recipient account. |
| `users.id` | `learner_notices.sender_id` | 0–1 | 0–many | NO ACTION | SET NULL | `learner_notices_sender_id_foreign` | Sending account. |
| `charges.id` | `payment_allocations.charge_id` | 1 | 0–many | NO ACTION | RESTRICT | `payment_allocations_charge_id_foreign` | Assessed charge affected by the record. |
| `payment_events.id` | `payment_allocations.event_id` | 1 | 0–many | NO ACTION | RESTRICT | `payment_allocations_event_id_foreign` | Financial event that produced this signed allocation. |
| `payments.id` | `payment_allocations.payment_id` | 1 | 0–many | NO ACTION | RESTRICT | `payment_allocations_payment_id_foreign` | Original receipt associated with the transaction. |
| `users.id` | `payment_events.cashier_id` | 0–1 | 0–many | NO ACTION | NO ACTION | `payment_events_cashier_id_foreign` | Cashier whose drawer or refund is recorded. |
| `payments.id` | `payment_events.payment_id` | 1 | 0–many | NO ACTION | RESTRICT | `payment_events_payment_id_foreign` | Original receipt associated with the transaction. |
| `users.id` | `payment_events.user_id` | 1 | 0–many | NO ACTION | NO ACTION | `payment_events_user_id_foreign` | Linked user account. |
| `users.id` | `payments.approved_by` | 0–1 | 0–many | NO ACTION | RESTRICT | `payments_approved_by_foreign` | Independent approver of the financial action. |
| `users.id` | `payments.received_by` | 0–1 | 0–many | NO ACTION | SET NULL | `payments_received_by_foreign` | Account that received the payment. |
| `users.id` | `payments.requested_by` | 0–1 | 0–many | NO ACTION | RESTRICT | `payments_requested_by_foreign` | Account that submitted the request. |
| `permissions.id` | `permission_role.permission_id` | 1 | 0–many | NO ACTION | NO ACTION | `permission_role_permission_id_foreign` | Operation associated with the role. |
| `roles.id` | `permission_role.role_id` | 1 | 0–many | NO ACTION | NO ACTION | `permission_role_role_id_foreign` | Workspace role in this assignment. |
| `users.id` | `record_corrections.requested_by` | 1 | 0–many | NO ACTION | RESTRICT | `record_corrections_requested_by_foreign` | Account that submitted the request. |
| `users.id` | `record_corrections.reviewed_by` | 0–1 | 0–many | NO ACTION | RESTRICT | `record_corrections_reviewed_by_foreign` | Account responsible for the review. |
| `roles.id` | `role_user.role_id` | 1 | 0–many | NO ACTION | RESTRICT | `role_user_role_id_foreign` | Workspace role in this assignment. |
| `users.id` | `role_user.user_id` | 1 | 0–many | NO ACTION | CASCADE | `role_user_user_id_foreign` | Linked user account. |
| `users.id` | `schedule_notices.user_id` | 1 | 0–many | NO ACTION | CASCADE | `schedule_notices_user_id_foreign` | Linked user account. |
| `teachers.user_id` | `sections.adviser_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `sections_adviser_id_foreign` | Academic adviser assigned to the section. |
| `rooms.id` | `sections.room_id` | 0–1 | 0–many | NO ACTION | RESTRICT | `sections_room_id_foreign` | Assigned classroom. |
| `users.id` | `shared_profiles.linked_by` | 0–1 | 0–many | NO ACTION | SET NULL | `shared_profiles_linked_by_foreign` | Administrator who verified the cross-department link. |
| `students.id` | `shared_profiles.student_id` | 1 | 0–1 | NO ACTION | CASCADE | `shared_profiles_student_id_foreign` | SHS learner concerned. |
| `trainees.id` | `shared_profiles.trainee_id` | 1 | 0–1 | NO ACTION | CASCADE | `shared_profiles_trainee_id_foreign` | Driving learner concerned. |
| `users.id` | `student_attendances.attendance_verified_by` | 0–1 | 0–many | NO ACTION | SET NULL | `student_attendances_attendance_verified_by_foreign` | Account that verified the attendance. |
| `class_schedules.id` | `student_attendances.class_schedule_id` | 1 | 0–many | NO ACTION | CASCADE | `student_attendances_class_schedule_id_foreign` | SHS timetable slot to which the attendance entry belongs. |
| `enrollments.id` | `student_attendances.enrollment_id` | 1 | 0–many | NO ACTION | CASCADE | `student_attendances_enrollment_id_foreign` | SHS registration associated with this record. |
| `persons.id` | `students.person_id` | 1 | 0–1 | NO ACTION | RESTRICT | `students_person_id_foreign` | Shared identity behind the department profile. |
| `users.id` | `students.user_id` | 0–1 | 0–many | NO ACTION | SET NULL | `students_user_id_foreign` | Linked user account. |
| `courses.id` | `tdc_batches.course_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_batches_course_id_foreign` | Driving course concerned. |
| `instructors.id` | `tdc_batches.instructor_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_batches_instructor_id_foreign` | Driving instructor assigned to the training. |
| `tdc_batches.id` | `tdc_lectures.batch_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_lectures_batch_id_foreign` | TDC group associated with this roster entry or lecture. |
| `rooms.id` | `tdc_lectures.room_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_lectures_room_id_foreign` | Assigned classroom. |
| `tdc_batches.id` | `tdc_memberships.batch_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_memberships_batch_id_foreign` | TDC group associated with this roster entry or lecture. |
| `course_enrollments.id` | `tdc_memberships.course_enrollment_id` | 1 | 0–many | NO ACTION | NO ACTION | `tdc_memberships_course_enrollment_id_foreign` | Driving registration associated with this record. |
| `users.id` | `teachers.user_id` | 1 | 0–1 | NO ACTION | RESTRICT | `teachers_user_id_foreign` | Linked user account. |
| `persons.id` | `trainees.person_id` | 1 | 0–1 | NO ACTION | RESTRICT | `trainees_person_id_foreign` | Shared identity behind the department profile. |
| `users.id` | `trainees.user_id` | 0–1 | 0–many | NO ACTION | SET NULL | `trainees_user_id_foreign` | Linked user account. |
| `users.id` | `training_sessions.attendance_verified_by` | 0–1 | 0–many | NO ACTION | SET NULL | `training_sessions_attendance_verified_by_foreign` | Account that verified the attendance. |
| `course_enrollments.id` | `training_sessions.course_enrollment_id` | 1 | 0–many | NO ACTION | CASCADE | `training_sessions_course_enrollment_id_foreign` | Driving registration associated with this record. |
| `instructors.id` | `training_sessions.instructor_id` | 1 | 0–many | NO ACTION | RESTRICT | `training_sessions_instructor_id_foreign` | Driving instructor assigned to the training. |
| `tdc_lectures.id` | `training_sessions.lecture_id` | 0–1 | 0–many | NO ACTION | NO ACTION | `training_sessions_lecture_id_foreign` | Group lecture that generated the individual attendance slot. |
| `vehicles.id` | `training_sessions.vehicle_id` | 0–1 | 0–many | NO ACTION | SET NULL | `training_sessions_vehicle_id_foreign` | Vehicle booked for this lesson. |
| `grading_policies.id` | `grading_classifications.grading_policy_id` | 1 | 0–many | NO ACTION | NO ACTION | `grading_classifications_grading_policy_id_foreign` | Identifies the related grading policies record. |
| `grading_classifications.id` | `grading_component_weights.grading_classification_id` | 1 | 0–many | NO ACTION | NO ACTION | `grading_component_weights_grading_classification_id_foreign` | Identifies the related grading classifications record. |
| `grading_policies.id` | `grading_transmutations.grading_policy_id` | 1 | 0–many | NO ACTION | NO ACTION | `grading_transmutations_grading_policy_id_foreign` | Identifies the related grading policies record. |
| `grading_policies.id` | `class_gradebooks.grading_policy_id` | 1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_grading_policy_id_foreign` | Identifies the related grading policies record. |
| `academic_terms.id` | `class_gradebooks.academic_term_id` | 1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_academic_term_id_foreign` | Identifies the related academic terms record. |
| `sections.id` | `class_gradebooks.section_id` | 1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_section_id_foreign` | Identifies the related sections record. |
| `subjects.id` | `class_gradebooks.subject_id` | 1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_subject_id_foreign` | Identifies the related subjects record. |
| `users.id` | `class_gradebooks.submitted_by` | 0–1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_submitted_by_foreign` | Account that submitted this class record. |
| `users.id` | `class_gradebooks.reviewed_by` | 0–1 | 0–many | NO ACTION | NO ACTION | `class_gradebooks_reviewed_by_foreign` | Account responsible for the review decision. |
| `class_gradebooks.id` | `assessment_activities.class_gradebook_id` | 1 | 0–many | NO ACTION | NO ACTION | `assessment_activities_class_gradebook_id_foreign` | Identifies the related class gradebooks record. |
| `assessment_activities.id` | `assessment_scores.assessment_activity_id` | 1 | 0–many | NO ACTION | NO ACTION | `assessment_scores_assessment_activity_id_foreign` | Identifies the related assessment activities record. |
| `enrollments.id` | `assessment_scores.enrollment_id` | 1 | 0–many | NO ACTION | NO ACTION | `assessment_scores_enrollment_id_foreign` | Identifies the related enrollments record. |
| `class_gradebooks.id` | `term_grade_revisions.class_gradebook_id` | 1 | 0–many | NO ACTION | NO ACTION | `term_grade_revisions_class_gradebook_id_foreign` | Identifies the related class gradebooks record. |
| `enrollments.id` | `term_grade_revisions.enrollment_id` | 1 | 0–many | NO ACTION | NO ACTION | `term_grade_revisions_enrollment_id_foreign` | Identifies the related enrollments record. |
| `users.id` | `term_grade_revisions.approved_by` | 1 | 0–many | NO ACTION | NO ACTION | `term_grade_revisions_approved_by_foreign` | Approving School Head account. |
| `term_grade_revisions.id` | `final_grade_revisions.first_revision_id` | 1 | 0–many | NO ACTION | NO ACTION | `final_grade_revisions_first_revision_id_foreign` | Identifies the related term grade revisions record. |
| `term_grade_revisions.id` | `final_grade_revisions.second_revision_id` | 1 | 0–many | NO ACTION | NO ACTION | `final_grade_revisions_second_revision_id_foreign` | Identifies the related term grade revisions record. |
| `term_grade_revisions.id` | `final_grade_revisions.third_revision_id` | 1 | 0–many | NO ACTION | NO ACTION | `final_grade_revisions_third_revision_id_foreign` | Identifies the related term grade revisions record. |
| `assessment_scores.id` | `grade_corrections.assessment_score_id` | 1 | 0–many | NO ACTION | NO ACTION | `grade_corrections_assessment_score_id_foreign` | Identifies the related assessment scores record. |
| `users.id` | `grade_corrections.requested_by` | 1 | 0–many | NO ACTION | NO ACTION | `grade_corrections_requested_by_foreign` | Account initiating the correction. |
| `users.id` | `grade_corrections.reviewed_by` | 0–1 | 0–many | NO ACTION | NO ACTION | `grade_corrections_reviewed_by_foreign` | Account responsible for the review decision. |

## Application references without foreign keys

Neither update nor delete propagates through these references in PostgreSQL. A stored reference can outlive its source. For polymorphic owners, at most one of the two possible parent types applies to a row.

| Intended parent | Child / reference | Parents of this type / child | Children / parent | Resolution |
|---|---|---|---|---|
| `students.id` | `charges.payable_id` | 0–1 | 0–many | payable_type = student; the pair selects one learner account. |
| `trainees.id` | `charges.payable_id` | 0–1 | 0–many | payable_type = trainee; the pair selects one learner account. |
| `students.id` | `payments.payable_id` | 0–1 | 0–many | payable_type = student; the pair selects one learner account. |
| `trainees.id` | `payments.payable_id` | 0–1 | 0–many | payable_type = trainee; the pair selects one learner account. |
| `students.id` | `documents.documentable_id` | 0–1 | 0–many | documentable_type = student; the pair selects one learner account. |
| `trainees.id` | `documents.documentable_id` | 0–1 | 0–many | documentable_type = trainee; the pair selects one learner account. |
| `students.id` | `record_corrections.learner_id` | 0–1 | 0–many | learner_type = student; the pair selects one learner account. |
| `trainees.id` | `record_corrections.learner_id` | 0–1 | 0–many | learner_type = trainee; the pair selects one learner account. |
| `users.id` | `audit_logs.user_id` | 0–1 | 0–many | Historical actor ID; system events can have no actor. |
| `roles.name` | `users.role` | 0–1 | 0–many | Default workspace key matches roles.name; role_user is authoritative for membership. |
| `enrollments.id` | `enrollment_fee_reviews.enrollment_id` | 0–1 | 0–1 | Original SHS enrollment ID captured at migration. |
| `students.id` | `enrollment_fee_reviews.student_id` | 0–1 | 0–many | Original learner ID captured at migration. |
| `payments.id` | `financial_requests.details.payment_id` | 0–1 | 0–many | Refund request payload identifies the receipt before approval. The physical payment_id FK also records the posted outcome. |
| `grades.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = grade; other export events can store a report label or NULL. |
| `users.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = user; other export events can store a report label or NULL. |
| `roles.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = role; other export events can store a report label or NULL. |
| `persons.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = persons; other export events can store a report label or NULL. |
| `students.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = students; other export events can store a report label or NULL. |
| `trainees.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = trainees; other export events can store a report label or NULL. |
| `record_corrections.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = record_corrections; other export events can store a report label or NULL. |
| `payment_events.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = payment_events; other export events can store a report label or NULL. |
| `charge_adjustments.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = charge_adjustments; other export events can store a report label or NULL. |
| `shared_profiles.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = shared_profiles; other export events can store a report label or NULL. |
| `driving_assessments.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = driving_assessments; other export events can store a report label or NULL. |
| `driving_certificates.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = driving_certificates; other export events can store a report label or NULL. |
| `certificate_events.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = certificate_events; other export events can store a report label or NULL. |
| `documents.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = documents.download; other export events can store a report label or NULL. |
| `class_schedules.id` | `audit_logs.record_id` | 0–1 | 0–many | Source ID for record_type = attendance.sf2; other export events can store a report label or NULL. |

## Derived paths and limits

- Student and trainee profiles share an identity via persons. The shared_profiles row records a verified match; the two foreign keys alone do not establish equality of the profiles’ person_id values.
- Teacher-account and adviser-account lookups use teachers.user_id, which is itself the users.id foreign key. Student, trainee and instructor account relations are exposed as hasOne from User, but the profile user_id indexes are not unique in this schema. The physical FK rows above show the database cardinalities.
- The application derives an enrollment’s subject, term, teacher and attendance context through its section, schedules, subjects and academic term. Grades and attendance rows do not each store a second term ID. Nullable term assignments allow legacy schedules to recur by curriculum semester.
- Batch membership and lecture attendance connect through the batch and driving enrollment. The service checks course consistency, and verifies that the attendee belongs to the roster. Two ordinary foreign keys cannot express that condition.
- A receipt can pay several charges and a charge can receive several receipts through allocation lines. The ledger checks that both account discriminators and IDs match. It also keeps the payment on each allocation consistent with its event.
- An assessment on a certificate must belong to that same course enrollment; the issuance transaction performs this check. Revision chains use driving_assessments.corrects_id. Reissued certificates remain associated through the enrollment and event history.
- Migration totals are classified by department; receipt_counter is a sequence source. Neither table is a parent of individual receipt rows. Collections and migration snapshots are historical values, not live entity links.

A class book resolves its classification by policy ID and classification code. Its teacher authorization uses the class timetable for the section, subject and enrollment term. The application checks that the three final revision references select the same learner, subject and policy in period order. The physical foreign keys enforce existence of the referenced rows. A correction reaches the learner and subject through its score, activity and class book.
