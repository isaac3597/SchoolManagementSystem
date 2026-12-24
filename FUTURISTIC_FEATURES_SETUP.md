# EduManage Futuristic Features Setup

## Included
- Persistent dark/light theme toggle.
- Detailed results register with one subject per row, Chart.js subject averages and automated rule-based academic insights.
- Printable report card at `public/report_card.php` (choose Print / Save as PDF).
- Parent portal with linked-child performance/fee summaries and read/unread notifications.
- Administrator notification composer at `public/parent_notifications.php` for sending parent updates.
- Additive notification table and parent permission migration.

## Installation
1. Back up the existing `edumanage` database. Do not drop or recreate it.
2. Copy the project folder into `C:\xampp\htdocs\` and replace the existing project files after keeping a backup copy.
3. In phpMyAdmin select `edumanage`, open Import, and import `database/futuristic_features_migration.sql`. This creates only the new notification table and permission entries.
4. Confirm the existing `results_migration.sql`, `student_dashboard_migration.sql`, `student_portal_link_migration.sql`, and parent-account setup have already been applied. Do not rerun demo-data scripts unless you intend to add demo records.
5. Open `http://localhost/SchoolManagementSystem/public/`.

## Parent notifications
Notifications are stored per parent account in `parent_notifications`. Administrators can use the Parent Notifications item in the sidebar to send messages. SQL insertion is also available for testing, for example:

```sql
INSERT INTO parent_notifications(parent_user_id, student_id, title, message, notification_type)
VALUES (PARENT_USER_ID, STUDENT_ID, 'Academic update', 'Your child has new results available.', 'results');
```

Replace the two ID placeholders with actual numeric IDs. The portal only fetches notifications belonging to the logged-in parent.

## Notes
- The academic insight engine is rules-based and runs locally. It does not send student data to an external AI service.
- Chart.js is loaded from a CDN, so charts need internet access. The detailed table and other pages continue to work if the CDN is unavailable.
- Report cards use the browser print engine; choose `Save as PDF` in the print dialog.
- Student report cards resolve the student ID from `student_user_links`; they cannot select another student's record. Parent portal links are scoped to `parent_student_links`.
