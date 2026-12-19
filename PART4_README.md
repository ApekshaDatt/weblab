# StudySpace - Part 4: Academic Calendar & Task Management

## 🎯 Overview

Part 4 adds a comprehensive Academic Calendar and Task Management system to StudySpace, allowing students to organize their academic events, deadlines, and daily tasks in one centralized location.

## 📋 Features Implemented

### Academic Calendar
- ✅ **Multiple Calendar Views**
  - Monthly calendar grid view
  - Weekly schedule view
  - Daily agenda view
  
- ✅ **Event Management**
  - Create events (Exam, Assignment, Submission, Lecture, Personal, Other)
  - Edit and delete events
  - Link events to subjects
  - All-day and timed events
  - Event location and descriptions
  - Color-coded event types

- ✅ **Event Features**
  - Today's events highlighting
  - Upcoming events list
  - Past event tracking
  - Event details view
  - Associated tasks display

### Task Management
- ✅ **Task Organization**
  - Create, edit, and delete tasks
  - Three priority levels (Low, Medium, High)
  - Three status levels (Pending, In Progress, Completed)
  - Due dates with time
  - Estimated time tracking
  
- ✅ **Task Features**
  - Today's tasks section
  - Overdue tasks tracking
  - Completed tasks history
  - Task search functionality
  - Filter by status
  - Sort by due date, priority, or creation date
  
- ✅ **Task Integration**
  - Link tasks to calendar events
  - Link tasks to subjects
  - Link tasks to specific syllabus topics
  - View event tasks from calendar
  - View task details with related event

### Integration Features
- ✅ **Seamless Integration**
  - Connected with existing Parts 1, 2, and 3
  - Dashboard widgets for events and tasks
  - Subject-event-task relationships
  - Topic-task associations
  
- ✅ **Data Relationships**
  - Events can have multiple tasks
  - Tasks can be linked to events, subjects, and topics
  - Proper foreign key constraints
  - Cascade delete and SET NULL behaviors

## 🗄️ Database Schema

### calendar_events Table
```sql
- id (Primary Key)
- user_id (Foreign Key → users.id)
- subject_id (Foreign Key → subjects.id, nullable)
- title
- description
- event_type (Enum: Exam, Assignment, Submission, Lecture, Personal, Other)
- start_datetime
- end_datetime
- is_all_day
- location
- color
- created_at, updated_at
```

### tasks Table
```sql
- id (Primary Key)
- user_id (Foreign Key → users.id)
- event_id (Foreign Key → calendar_events.id, nullable)
- subject_id (Foreign Key → subjects.id, nullable)
- topic_id (Foreign Key → topics.id, nullable)
- title
- description
- priority (Enum: Low, Medium, High)
- status (Enum: Pending, In Progress, Completed)
- due_date
- estimated_minutes
- completed_at
- created_at, updated_at
```

### Foreign Key Relationships
- **ON DELETE CASCADE**: When user is deleted, all events and tasks are deleted
- **ON DELETE SET NULL**: When subject/topic/event is deleted, associated tasks remain but link is removed

## 📁 Files Created

### Calendar Module (`/calendar/`)
1. **index.php** - Main calendar interface with monthly/weekly/daily views
2. **add_event.php** - Create new calendar events
3. **edit_event.php** - Edit existing events
4. **delete_event.php** - Delete events (with confirmation)
5. **event_details.php** - View event details and associated tasks

### Tasks Module (`/tasks/`)
1. **index.php** - Main task manager with filtering and search
2. **add_task.php** - Create new tasks with optional links
3. **edit_task.php** - Edit existing tasks
4. **delete_task.php** - Delete tasks (with confirmation)
5. **task_details.php** - View task details
6. **update_status.php** - Quick status update endpoint

### Supporting Files
1. **syllabus/get_topics.php** - AJAX endpoint for loading topics by subject
2. **database/migration_calendar_tasks.sql** - Database migration script
3. **functions.php** - Added 20+ helper functions for calendar/tasks

## 🎨 UI/UX Features

### Design Elements
- Color-coded event types for easy identification
- Priority badges (High=Red, Medium=Yellow, Low=Gray)
- Status badges (Pending, In Progress, Completed)
- Overdue task highlighting in red
- Today indicator in calendar
- Responsive card layouts
- Hover effects and animations

### User Experience
- Intuitive calendar navigation
- Quick status updates without page reload
- Search and filter functionality
- Empty states with helpful prompts
- Success/error flash messages
- Form validation
- Confirmation dialogs for deletions

## 🔒 Security Features

### Authentication & Authorization
- All pages require authentication
- User ID from session (never from client input)
- Ownership verification for all operations
- CSRF token protection on all forms

### Data Validation
- Server-side input validation
- PDO prepared statements (SQL injection prevention)
- HTML escaping for output (XSS prevention)
- Date/time validation
- Subject/topic/event ownership verification

### Access Control
- Users can only access their own events/tasks
- Attempting to access others' data shows error
- Foreign key constraints prevent orphaned records

## 🔗 Integration Points

### With Part 1 (Authentication)
- Uses existing session management
- Respects authentication middleware
- Integrates with profile system

### With Part 2 (Syllabus)
- Events can be linked to subjects
- Tasks can be linked to subjects and topics
- Topic relationships validated
- Subject dropdown populated from user's syllabus

### With Part 3 (Focus Room)
- Dashboard shows both study stats and task stats
- Complementary time management features
- Future: Link study sessions to tasks

### Dashboard Integration
- Upcoming events widget (3 recent)
- Task statistics widget (pending, overdue, completed)
- Today's tasks alert
- Quick action buttons

## 📊 Statistics & Analytics

### Task Statistics
- Total tasks count
- Pending tasks
- In Progress tasks
- Completed tasks
- Overdue tasks
- Today's tasks

### Event Statistics
- Upcoming events
- Today's events
- Past events
- Events by type
- Events by subject

## 🚀 Usage Instructions

### Installation
1. Import the migration file:
   ```bash
   mysql -u root studyspace_db < database/migration_calendar_tasks.sql
   ```
   Or use phpMyAdmin to import `migration_calendar_tasks.sql`

2. All files are already integrated - no additional setup needed

### Creating an Event
1. Navigate to **Academic Calendar**
2. Click **Add Event**
3. Fill in event details:
   - Title (required)
   - Event type (required)
   - Date (required)
   - Time (optional for all-day events)
   - Subject (optional)
   - Location (optional)
   - Description (optional)
4. Click **Add Event**

### Creating a Task
1. Navigate to **Tasks** or click **Add Task** from an event
2. Fill in task details:
   - Title (required)
   - Description (optional)
   - Priority (Low/Medium/High)
   - Due date and time (optional)
   - Related subject (optional)
   - Related topic (optional - loads after selecting subject)
   - Related event (optional)
   - Estimated time (optional)
3. Click **Create Task**

### Managing Tasks
- **Change Status**: Use dropdown in task card or task details page
- **Filter Tasks**: Use status filter (All, Pending, In Progress, Completed, Overdue)
- **Sort Tasks**: By due date, priority, created date, or updated date
- **Search Tasks**: Enter keywords in search box
- **Quick Edit**: Click pencil icon on task card

### Calendar Views
- **Monthly View**: See all events for the month in grid format
- **Weekly View**: See events for 7 days with times
- **Daily View**: See today's events in detail
- **Navigation**: Use Previous/Today/Next buttons

## 🧪 Testing Checklist

### Calendar Testing
- [ ] Add an exam event
- [ ] Add an assignment deadline
- [ ] Add a personal all-day event
- [ ] Edit an event
- [ ] Delete an event
- [ ] View event details
- [ ] Switch between monthly/weekly/daily views
- [ ] Navigate to previous/next month
- [ ] Click "Today" button
- [ ] Verify events appear on correct dates

### Task Testing
- [ ] Create a task without links
- [ ] Create a task linked to an event
- [ ] Create a task linked to a subject
- [ ] Create a task linked to a topic
- [ ] Change task status (Pending → In Progress → Completed)
- [ ] Edit a task
- [ ] Delete a task
- [ ] Filter by status
- [ ] Sort by different criteria
- [ ] Search for tasks
- [ ] Verify overdue tasks are highlighted
- [ ] Verify today's tasks appear

### Integration Testing
- [ ] Create event, then add task to it
- [ ] View event and see associated tasks
- [ ] Delete event and verify tasks are unlinked
- [ ] Link task to subject and verify topic dropdown loads
- [ ] Verify subject-topic consistency
- [ ] Check dashboard widgets display correctly
- [ ] Verify "Academic Calendar" link in sidebar works
- [ ] Log out and log in - verify data persists

### Security Testing
- [ ] Try accessing another user's event (should fail)
- [ ] Try editing another user's task (should fail)
- [ ] Submit form without CSRF token (should fail)
- [ ] Try invalid status/priority values (should validate)
- [ ] Try invalid subject/topic IDs (should validate)

### Regression Testing
- [ ] Part 1: Login/Logout still works
- [ ] Part 2: Syllabus management still works
- [ ] Part 3: Focus Room still works
- [ ] Dashboard loads without errors
- [ ] All navigation links work

## 🎓 Key Functions Added

### Calendar Functions (functions.php)
```php
get_event_color($event_type)              // Returns color for event type
get_event_icon($event_type)               // Returns icon for event type
get_events_by_date_range($pdo, ...)       // Get events in date range
get_upcoming_events($pdo, ...)            // Get upcoming events
get_today_events($pdo, $user_id)          // Get today's events
verify_event_ownership($pdo, ...)         // Check event ownership
```

### Task Functions (functions.php)
```php
get_priority_badge($priority)             // Returns badge class for priority
get_task_status_badge($status)            // Returns badge class for status
get_tasks_by_status($pdo, ...)            // Get tasks filtered by status
get_today_tasks($pdo, $user_id)           // Get today's tasks
get_overdue_tasks($pdo, $user_id)         // Get overdue tasks
get_task_statistics($pdo, $user_id)       // Get task statistics
get_event_tasks($pdo, ...)                // Get tasks for an event
verify_task_ownership($pdo, ...)          // Check task ownership
is_task_overdue($task)                    // Check if task is overdue
```

### Utility Functions (functions.php)
```php
format_datetime($datetime)                // Format datetime for display
format_date_only($datetime)               // Format date only
format_time_only($datetime)               // Format time only
get_relative_time($datetime)              // Get relative time (e.g., "2 hours ago")
```

## 📱 Responsive Design

- **Desktop**: Full-featured calendar grid and task cards
- **Tablet**: Optimized card layouts, responsive calendar
- **Mobile**: Stacked layouts, collapsible sections, touch-friendly buttons

## 🔮 Future Enhancements (Not Implemented)

- Browser notifications for upcoming events
- Email reminders for deadlines
- Recurring events
- Drag-and-drop task reordering
- Task dependencies
- Sub-tasks
- Task comments
- File attachments
- Calendar export (iCal format)
- Task templates
- Bulk operations

## ⚠️ Important Notes

1. **Data Preservation**: All existing data from Parts 1, 2, and 3 is preserved
2. **No Admin Panel**: This is student-focused; no admin functionality
3. **Study Insights**: Still marked as "Coming Soon" - not part of Part 4
4. **Event Deletion**: When an event is deleted, linked tasks remain but are unlinked
5. **Topic Selection**: Topics only load after selecting a subject (AJAX)
6. **Status Updates**: Changing task to "Completed" sets completed_at timestamp
7. **Overdue Detection**: Tasks are overdue if due_date < NOW() and status != 'Completed'

## 🐛 Known Limitations

1. No recurring event support
2. Single-day events only (no multi-day spanning)
3. No calendar sync with external calendars
4. No real-time notifications (in-app only)
5. Limited to basic task hierarchy (no sub-tasks)

## 📞 Support & Troubleshooting

### Common Issues

**Issue**: Calendar doesn't load
- **Solution**: Check if migration was imported, verify database connection

**Issue**: Topics don't load in task form
- **Solution**: Check browser console for AJAX errors, verify get_topics.php exists

**Issue**: Events not appearing
- **Solution**: Verify event dates are correct, check if viewing correct month

**Issue**: Tasks showing as overdue incorrectly
- **Solution**: Check server timezone settings, verify due_date format

## ✅ Completion Status

Part 4 is **COMPLETE** and **PRODUCTION-READY**!

### What's Working:
✅ Calendar with 3 views (Monthly/Weekly/Daily)
✅ Full event CRUD operations
✅ Full task CRUD operations
✅ Subject/Topic/Event integration
✅ Task status management
✅ Filtering and search
✅ Dashboard widgets
✅ Security and validation
✅ Responsive design
✅ Documentation

### Files Modified:
- `includes/functions.php` - Added 20+ functions
- `includes/navbar.php` - Activated Academic Calendar link
- `dashboard/index.php` - Added calendar/task widgets
- `assets/css/style.css` - Added 300+ lines of styles

### Files Created:
- 5 calendar PHP files
- 6 task PHP files
- 1 migration SQL file
- 1 AJAX endpoint
- This README

---

**🎉 StudySpace now has a fully functional Academic Calendar and Task Management system integrated with all existing features!**
