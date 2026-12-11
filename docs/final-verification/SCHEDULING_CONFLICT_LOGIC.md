# Chapter 6 · Scheduling conflict detection

The application checks the same day or training date and a strict overlap: existing start < proposed end and existing end > proposed start. Adjacent intervals can share an endpoint. For SHS bookings, the academic term and recurring timetable scope also matter. For driving bookings, cancelled sessions are omitted and a trainee is resolved through the course enrollment.

| Resource | Source and line | Excerpt from predicate | Interpretation / observed race |
| --- | --- | --- | --- |
| SHS teacher | ScheduleController.php:202 | `(clone $base)->where('teacher_id', $data['teacher_id'])->exists()` | Same teacher, different section/room. Overlap rejected. |
| SHS classroom | ScheduleController.php:206–208 | `$q->where('room_id', $room->id)` | Matches the room ID or normalized legacy classroom text. Overlap rejected. |
| SHS section | ScheduleController.php:199 | `(clone $base)->where('section_id', $data['section_id'])->exists()` | Same section with a different teacher and room. Overlap rejected. |
| Driving instructor | TrainingSession.php:110–123 | `(clone $base)->where('instructor_id', $data['instructor_id'])` | Checks individual sessions and existing group lectures. Overlap rejected. |
| Training vehicle | TrainingSession.php:124 | `(clone $base)->where('vehicle_id', $data['vehicle_id'])->exists()` | Different learners and instructors, same vehicle. Overlap rejected. |
| Driving trainee | TrainingSession.php:128–129 | `$query->where('trainee_id', $trainee)` | Searches the learner across course enrollments. Race used the same enrollment. Overlap rejected. |
| Shared SHS/TDC facility | DrivingRecordsController.php:106–118; ScheduleController.php:212–219 | `! $occupied && ! $overlap($academic)->exists()` | Dated lecture checks recurring class weekday, room and term bounds. Reverse SHS path checks TDC lectures. SHS-first race rejected. |

[ScheduleController.php](../../app/Http/Controllers/ScheduleController.php) · [TrainingSession.php](../../app/Models/TrainingSession.php) · [DrivingRecordsController.php](../../app/Http/Controllers/DrivingRecordsController.php) · [test-postgres-scheduling.php](../../scripts/test-postgres-scheduling.php)

SHS saves lock the first section and selected room (ScheduleController lines 238–241). Driving saves serialize on an instructor row (TrainingSession line 69); TDC room allocation locks the room. The independent worker reached a database lock while the first transaction held the booking. After commit it returned the expected conflict field. An adjacent booking succeeded in all seven cases. Result: 7/7 predefined conflict types detected, 7/7 adjacent controls accepted. The experiment covers the tested controller entry points and acquisition order.
