# Part 4: Testing & Verification Guide

## 🧪 Complete Testing Protocol for Academic Calendar & Task Management

---

## 📋 Pre-Testing Setup

### Step 1: Database Migration
```bash
# Option A: Using MySQL command line
mysql -u root studyspace_db < database/migration_calendar_tasks.sql

# Option B: Using phpMyAdmin
1. Open http://localhost/phpmyadmin
2. Select database: studyspace_db
3. Click "Import" tab
4. Choose file: migration_calendar_tasks.sql
5. Click "Go"
```

### Step 2: Verify Tables Created
```sql
-- Run in phpMyAdmin SQL tab
SHOW TABLES LIKE '%calendar%';
SHOW TABLES LIKE '%task%';

-- Should show:
-- calendar_events
-- tasks
```

### Step 3: Verify File Structure
```bash
# Check calendar files
ls -la calendar/

# Check task files
ls -la tasks/

# Should see all PHP files listed in documentation
```

---

## 🔍 Testing Workflow

### Test Session 1: Calendar Module

#### Test 1.1: Access Calendar
- [ ] Log in to StudySpace
- [ ] Click "Academic Calendar" in sidebar
- [ ] Verify calendar loads without errors
- [ ] Verify current month is displayed
- [ ] Verify today's date is highlighted

**Expected Result:** Calendar displays with current month, today is highlighted in blue

#### Test 1.2: Add Exam Event
- [ ] Click "Add Event" button
- [ ] Fill in:
  - Title: "Database Management Final Exam"
  - Event Type: Exam
  - Date: Select a future date
  - Start Time: 10:00
  - End Time: 12:00
  - Subject: Select from dropdown
  - Location: "Room 301"
  - Description: "Final exam covering all units"
- [ ] Click "Add Event"
- [ ] Verify redirect to event details
- [ ] Verify success message

**Expected Result:** Event created, shows in red color (exam type)

#### Test 1.3: Add All-Day Personal Event
- [ ] Go to calendar
- [ ] Click "Add Event"
- [ ] Fill in:
  - Title: "Birthday Celebration"
  - Event Type: Personal
  - Date: Select a date
  - Check "All-day event"
  - Description: "My birthday!"
- [ ] Verify time fields are hidden
- [ ] Click "Add Event"

**Expected Result:** Event created, shows in purple color (personal type)

#### Test 1.4: Add Assignment Event
- [ ] Add event:
  - Title: "Web Development Assignment"
  - Type: Assignment
  - Date: Future date
  - Subject: Select subject
  - Due time: 23:59
- [ ] Click "Add Event"

**Expected Result:** Event created in orange color (assignment type)

#### Test 1.5: Verify Calendar Views
- [ ] Switch to "Monthly" view → Verify events appear on correct dates
- [ ] Switch to "Weekly" view → Verify events appear with times
- [ ] Switch to "Daily" view → Verify today's events listed
- [ ] Click "Previous" → Verify goes to previous month
- [ ] Click "Today" → Verify returns to current month
- [ ] Click "Next" → Verify goes to next month

**Expected Result:** All views work correctly, navigation is smooth

#### Test 1.6: Edit Event
- [ ] Click on an event from calendar
- [ ] Click "Edit Event"
- [ ] Change title, add location
- [ ] Click "Save Changes"
- [ ] Verify changes are saved
- [ ] Verify updated timestamp changed

**Expected Result:** Event updates successfully, changes persist

#### Test 1.7: View Event Details
- [ ] Click on an event
- [ ] Verify all details display correctly:
  - Title, type, subject
  - Date and time
  - Location (if set)
  - Description (if set)
  - Created/Updated timestamps
- [ ] Verify "Associated Tasks" section exists

**Expected Result:** All event details display correctly

#### Test 1.8: Delete Event
- [ ] Go to event details
- [ ] Click "Delete Event"
- [ ] Verify confirmation dialog appears
- [ ] Confirm deletion
- [ ] Verify redirect to calendar
- [ ] Verify event no longer appears
- [ ] Verify success message

**Expected Result:** Event deleted, no longer visible in calendar

---

### Test Session 2: Task Module

#### Test 2.1: Access Task Manager
- [ ] Click task icon or sidebar link
- [ ] Verify task manager loads
- [ ] Verify statistics cards show:
  - Total tasks
  - Pending tasks
  - Overdue tasks
  - Completed tasks

**Expected Result:** Task manager displays with statistics at top

#### Test 2.2: Create Basic Task
- [ ] Click "Add Task"
- [ ] Fill in:
  - Title: "Complete Chapter 5 reading"
  - Description: "Read pages 100-150"
  - Priority: High
  - Due Date: Tomorrow
  - Due Time: 18:00
- [ ] Click "Create Task"
- [ ] Verify redirect to task details

**Expected Result:** Task created with high priority (red badge)

#### Test 2.3: Create Task Linked to Event
- [ ] Go to calendar
- [ ] Open an assignment event
- [ ] Click "Add Task" from event details
- [ ] Fill in:
  - Title: "Research for assignment"
  - Priority: Medium
  - Due Date: 2 days before event
- [ ] Verify event is pre-selected
- [ ] Click "Create Task"

**Expected Result:** Task created and linked to event

#### Test 2.4: Create Task with Subject and Topic
- [ ] Go to Tasks
- [ ] Click "Add Task"
- [ ] Fill in:
  - Title: "Practice SQL queries"
  - Priority: Medium
  - Subject: Select "Database Management"
- [ ] Wait for topics to load in dropdown
- [ ] Select a topic
- [ ] Click "Create Task"

**Expected Result:** Task created with subject and topic links

#### Test 2.5: Update Task Status
**Method 1: From Task List**
- [ ] Go to task list
- [ ] Find a pending task
- [ ] Change dropdown from "Pending" to "In Progress"
- [ ] Verify page refreshes or status updates
- [ ] Verify badge changes to blue

**Method 2: From Task Details**
- [ ] Open a task
- [ ] Change status dropdown to "Completed"
- [ ] Click "Update Status"
- [ ] Verify success message
- [ ] Verify badge changes to green
- [ ] Verify "Completed at" timestamp appears

**Expected Result:** Status updates work via both methods

#### Test 2.6: Edit Task
- [ ] Open a task
- [ ] Click "Edit Task"
- [ ] Change:
  - Title
  - Priority (High → Low)
  - Add estimated time (60 minutes)
- [ ] Click "Save Changes"
- [ ] Verify changes saved
- [ ] Verify priority badge changed

**Expected Result:** Task updates successfully

#### Test 2.7: Filter Tasks
- [ ] Go to task list
- [ ] Use status filter dropdown:
  - [ ] Select "Pending" → Verify only pending tasks show
  - [ ] Select "In Progress" → Verify only in-progress tasks show
  - [ ] Select "Completed" → Verify only completed tasks show
  - [ ] Select "Overdue" → Verify only overdue tasks show
  - [ ] Select "All" → Verify all tasks show

**Expected Result:** Filtering works correctly for all statuses

#### Test 2.8: Sort Tasks
- [ ] Use sort dropdown:
  - [ ] "Due Date" → Verify tasks sorted by due date
  - [ ] "Priority" → Verify high priority tasks first
  - [ ] "Recently Created" → Verify newest tasks first
  - [ ] "Recently Updated" → Verify recently updated first

**Expected Result:** Sorting works for all options

#### Test 2.9: Search Tasks
- [ ] Enter "reading" in search box
- [ ] Click search
- [ ] Verify only tasks with "reading" in title/description show
- [ ] Clear search
- [ ] Verify all tasks return

**Expected Result:** Search filters tasks correctly

#### Test 2.10: Overdue Task Highlighting
- [ ] Create a task with due date in the past
- [ ] Go to task list
- [ ] Verify task card has red border
- [ ] Verify due date shown in red/bold
- [ ] Filter by "Overdue"
- [ ] Verify task appears

**Expected Result:** Overdue tasks clearly highlighted in red

#### Test 2.11: Delete Task
- [ ] Open a task
- [ ] Click "Delete Task"
- [ ] Confirm deletion
- [ ] Verify redirect to task list
- [ ] Verify task no longer appears
- [ ] Verify success message

**Expected Result:** Task deleted successfully

---

### Test Session 3: Integration Testing

#### Test 3.1: Event-Task Relationship
- [ ] Create an event: "Project Presentation"
- [ ] From event details, add 3 tasks:
  - "Prepare slides"
  - "Practice presentation"
  - "Submit project report"
- [ ] Go back to event details
- [ ] Verify all 3 tasks appear in "Associated Tasks"
- [ ] Click on a task from event
- [ ] Verify event link appears in task details

**Expected Result:** Event-task bidirectional navigation works

#### Test 3.2: Subject-Topic Integration
- [ ] Go to Syllabus
- [ ] Note a subject and one of its topics
- [ ] Create a task
- [ ] Select the noted subject
- [ ] Wait for topic dropdown to populate
- [ ] Verify only topics from that subject appear
- [ ] Select a different subject
- [ ] Verify different topics load

**Expected Result:** Topic dropdown correctly filtered by subject

#### Test 3.3: Dashboard Widgets
- [ ] Go to Dashboard
- [ ] Verify "Upcoming Events" widget shows next 3 events
- [ ] Verify "Tasks" widget shows statistics:
  - Pending count
  - Overdue count
  - Completed count
- [ ] If tasks due today exist, verify alert appears
- [ ] Click "View All" links
- [ ] Verify correct navigation

**Expected Result:** Dashboard widgets display and navigate correctly

#### Test 3.4: Event Deletion with Tasks
- [ ] Create event with 2 linked tasks
- [ ] Delete the event
- [ ] Verify confirmation about linked tasks
- [ ] Confirm deletion
- [ ] Go to task list
- [ ] Open the previously linked tasks
- [ ] Verify "Related Event" field is empty/none

**Expected Result:** Tasks remain but are unlinked when event deleted

#### Test 3.5: Subject Deletion Impact
- [ ] Note a subject used in events and tasks
- [ ] Go to Syllabus
- [ ] Delete that subject
- [ ] Go to Calendar
- [ ] Open events that had that subject
- [ ] Verify subject field is empty
- [ ] Go to Tasks
- [ ] Open tasks that had that subject
- [ ] Verify subject field is empty

**Expected Result:** Events and tasks remain but subject link removed

---

### Test Session 4: Security Testing

#### Test 4.1: Authentication Required
- [ ] Log out of StudySpace
- [ ] Try to access: http://localhost/studyspace/calendar/index.php
- [ ] Verify redirect to login page
- [ ] Try to access: http://localhost/studyspace/tasks/index.php
- [ ] Verify redirect to login page

**Expected Result:** Unauthenticated access denied, redirects to login

#### Test 4.2: Cross-User Access Prevention
**Setup:** Need two user accounts
- [ ] Log in as User A
- [ ] Create an event, note its ID from URL
- [ ] Log out
- [ ] Log in as User B
- [ ] Try to access: event_details.php?id=[User A's event ID]
- [ ] Verify "Access Denied" or redirect

**Expected Result:** Cannot access another user's events/tasks

#### Test 4.3: CSRF Protection
- [ ] Open browser developer tools
- [ ] Go to add event form
- [ ] In console, modify or remove CSRF token from form
- [ ] Submit form
- [ ] Verify error message about invalid request

**Expected Result:** Form submission fails without valid CSRF token

#### Test 4.4: SQL Injection Prevention
- [ ] Try searching for: `' OR 1=1 --`
- [ ] Verify no SQL errors
- [ ] Verify search handles it safely
- [ ] Try in event title: `Test'; DROP TABLE tasks; --`
- [ ] Verify event creates normally
- [ ] Verify tables still exist

**Expected Result:** SQL injection attempts safely handled

#### Test 4.5: XSS Prevention
- [ ] Create event with title: `<script>alert('XSS')</script>`
- [ ] Save and view event
- [ ] Verify script doesn't execute
- [ ] Verify displayed as plain text
- [ ] Try in task description: `<img src=x onerror="alert('XSS')">`
- [ ] Verify image doesn't render
- [ ] Verify displayed safely

**Expected Result:** XSS attempts escaped and displayed as text

---

### Test Session 5: Edge Cases & Validation

#### Test 5.1: Empty Form Submissions
- [ ] Try to create event without title
- [ ] Verify validation error
- [ ] Try to create event without date
- [ ] Verify validation error
- [ ] Try to create task without title
- [ ] Verify validation error

**Expected Result:** Required field validation works

#### Test 5.2: Invalid Date/Time
- [ ] Create event with end time before start time
- [ ] Verify validation error
- [ ] Try to create event with invalid date format
- [ ] Verify handled gracefully

**Expected Result:** Date/time validation prevents invalid data

#### Test 5.3: Long Text Handling
- [ ] Create event with 500-character description
- [ ] Verify saves correctly
- [ ] Verify displays without breaking layout
- [ ] Try task title with 200 characters
- [ ] Verify truncates or displays properly in list

**Expected Result:** Long text handled gracefully

#### Test 5.4: Special Characters
- [ ] Create event with title: `Testing & "Quotes" <Brackets>`
- [ ] Verify saves and displays correctly
- [ ] Create task with special chars in description
- [ ] Verify no encoding issues

**Expected Result:** Special characters handled correctly

#### Test 5.5: No Events/Tasks State
- [ ] Create new user account
- [ ] Go to Calendar
- [ ] Verify empty state message
- [ ] Verify "Add Event" prompt
- [ ] Go to Tasks
- [ ] Verify empty state message
- [ ] Verify "Create First Task" prompt

**Expected Result:** Helpful empty states displayed

---

### Test Session 6: Responsive Design Testing

#### Test 6.1: Mobile View (< 768px)
- [ ] Resize browser to mobile size or use device emulator
- [ ] Verify sidebar collapses to hamburger menu
- [ ] Verify calendar grid adjusts to smaller cells
- [ ] Verify task cards stack vertically
- [ ] Verify forms remain usable
- [ ] Verify buttons are touch-friendly

**Expected Result:** Fully functional on mobile devices

#### Test 6.2: Tablet View (768px - 1199px)
- [ ] Resize to tablet width
- [ ] Verify 2-column task layout
- [ ] Verify calendar remains readable
- [ ] Verify navigation works

**Expected Result:** Optimized layout for tablets

#### Test 6.3: Desktop View (≥ 1200px)
- [ ] View at full desktop width
- [ ] Verify 3-column task layout
- [ ] Verify full calendar grid
- [ ] Verify all features accessible

**Expected Result:** Full-featured desktop experience

---

### Test Session 7: Performance Testing

#### Test 7.1: Many Events
- [ ] Create 20+ events across multiple months
- [ ] Navigate calendar
- [ ] Verify load times are acceptable
- [ ] Verify no lag when switching views

**Expected Result:** Performs well with many events

#### Test 7.2: Many Tasks
- [ ] Create 50+ tasks
- [ ] Apply filters and sorting
- [ ] Search for tasks
- [ ] Verify responsive performance

**Expected Result:** Performs well with large task lists

#### Test 7.3: Dashboard Load Time
- [ ] With events and tasks created
- [ ] Reload dashboard
- [ ] Verify widgets load quickly
- [ ] Verify no visible lag

**Expected Result:** Dashboard loads quickly

---

### Test Session 8: Regression Testing

#### Test 8.1: Part 1 (Authentication)
- [ ] Login works
- [ ] Logout works
- [ ] Profile view works
- [ ] Edit profile works
- [ ] Change password works
- [ ] Session management works

**Expected Result:** All Part 1 features still functional

#### Test 8.2: Part 2 (Syllabus)
- [ ] View syllabus
- [ ] Add semester
- [ ] Add subject
- [ ] Add unit
- [ ] Add topic
- [ ] Update topic status
- [ ] View progress statistics
- [ ] Delete operations work

**Expected Result:** All Part 2 features still functional

#### Test 8.3: Part 3 (Focus Room)
- [ ] Start study session
- [ ] Pause session
- [ ] Resume session
- [ ] Stop session
- [ ] View session history
- [ ] View statistics
- [ ] Link to subjects/topics

**Expected Result:** All Part 3 features still functional

#### Test 8.4: Navigation
- [ ] All sidebar links work
- [ ] Dashboard link works
- [ ] All module links work
- [ ] Breadcrumb navigation works
- [ ] Back buttons work

**Expected Result:** Complete navigation intact

---

## ✅ Testing Completion Checklist

### Critical Tests (Must Pass)
- [ ] Database migration successful
- [ ] Calendar loads and displays events
- [ ] Tasks load and display correctly
- [ ] Can create events
- [ ] Can create tasks
- [ ] Can update task status
- [ ] Dashboard widgets appear
- [ ] Authentication required
- [ ] Cross-user access denied
- [ ] No SQL injection vulnerabilities
- [ ] No XSS vulnerabilities

### Important Tests (Should Pass)
- [ ] All calendar views work
- [ ] Event-task linking works
- [ ] Subject-topic integration works
- [ ] Filtering and sorting work
- [ ] Search functionality works
- [ ] Edit operations work
- [ ] Delete operations work
- [ ] Validation works
- [ ] Responsive design works
- [ ] Parts 1-3 still work

### Nice-to-Have Tests (Good to Pass)
- [ ] Empty states display
- [ ] Long text handling
- [ ] Special characters work
- [ ] Performance acceptable
- [ ] Error messages helpful
- [ ] Success messages clear

---

## 🐛 Bug Reporting Template

If you find issues during testing, document them:

```
BUG REPORT #001

Title: [Brief description]

Severity: [Critical / High / Medium / Low]

Steps to Reproduce:
1. 
2. 
3. 

Expected Result:
[What should happen]

Actual Result:
[What actually happened]

Environment:
- Browser: 
- OS: 
- PHP Version: 
- MySQL Version: 

Screenshots/Error Messages:
[Attach if applicable]

Additional Notes:
[Any other relevant information]
```

---

## 📊 Testing Report Template

After completing tests, fill out:

```
PART 4 TESTING REPORT

Date: [Testing Date]
Tester: [Your Name]
Environment: [Browser, OS, Server details]

SUMMARY:
Total Tests: [Number]
Passed: [Number]
Failed: [Number]
Success Rate: [Percentage]

CRITICAL ISSUES:
[List any critical bugs found]

MINOR ISSUES:
[List minor bugs or improvements]

RECOMMENDATIONS:
[Any suggestions for improvements]

OVERALL STATUS:
[ ] Ready for Production
[ ] Minor fixes needed
[ ] Major issues need resolution
```

---

## 🎉 Testing Complete!

Once all critical and important tests pass, **Part 4 is verified and ready for use!**

Remember to:
1. Document any issues found
2. Report bugs with clear reproduction steps
3. Suggest improvements based on user experience
4. Test on different browsers (Chrome, Firefox, Safari, Edge)
5. Test with realistic data volumes

**Happy Testing! 🧪**
