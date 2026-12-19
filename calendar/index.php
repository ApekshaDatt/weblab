<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$current_user = get_current_user($pdo);

// Get current month and year from query parameters or default to current
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validate month and year
if ($current_month < 1 || $current_month > 12) {
    $current_month = date('n');
}
if ($current_year < 2000 || $current_year > 2100) {
    $current_year = date('Y');
}

// Get view mode (monthly, weekly, daily)
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'monthly';
if (!in_array($view_mode, ['monthly', 'weekly', 'daily'])) {
    $view_mode = 'monthly';
}

// Calculate dates for the calendar
$first_day_of_month = mktime(0, 0, 0, $current_month, 1, $current_year);
$days_in_month = date('t', $first_day_of_month);
$day_of_week = date('w', $first_day_of_month); // 0 (Sunday) to 6 (Saturday)
$month_name = date('F Y', $first_day_of_month);

// Calculate previous and next month/year
$prev_month = $current_month == 1 ? 12 : $current_month - 1;
$prev_year = $current_month == 1 ? $current_year - 1 : $current_year;
$next_month = $current_month == 12 ? 1 : $current_month + 1;
$next_year = $current_month == 12 ? $current_year + 1 : $current_year;

// Get events for the current month
$start_date = date('Y-m-01', $first_day_of_month);
$end_date = date('Y-m-t', $first_day_of_month);
$events = get_events_by_date_range($pdo, $_SESSION['user_id'], $start_date, $end_date);

// Organize events by date
$events_by_date = [];
foreach ($events as $event) {
    $event_date = date('Y-m-d', strtotime($event['start_datetime']));
    if (!isset($events_by_date[$event_date])) {
        $events_by_date[$event_date] = [];
    }
    $events_by_date[$event_date][] = $event;
}

$page_title = 'Academic Calendar';
$css_path = '../assets/css/style.css';
$active_page = 'calendar';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <!-- Calendar Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-calendar-event"></i> Academic Calendar</h2>
                    <p class="text-muted">Manage your exams, assignments, and academic events</p>
                </div>
                <div>
                    <a href="add_event.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Event
                    </a>
                    <a href="../tasks/index.php" class="btn btn-outline-primary">
                        <i class="bi bi-list-check"></i> Tasks
                    </a>
                </div>
            </div>
            
            <!-- Calendar Controls -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="btn-group" role="group">
                                <a href="?view=monthly&month=<?php echo $current_month; ?>&year=<?php echo $current_year; ?>" 
                                   class="btn btn-sm <?php echo $view_mode === 'monthly' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    Monthly
                                </a>
                                <a href="?view=weekly&month=<?php echo $current_month; ?>&year=<?php echo $current_year; ?>" 
                                   class="btn btn-sm <?php echo $view_mode === 'weekly' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    Weekly
                                </a>
                                <a href="?view=daily&month=<?php echo $current_month; ?>&year=<?php echo $current_year; ?>" 
                                   class="btn btn-sm <?php echo $view_mode === 'daily' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    Daily
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group" role="group">
                                <a href="?view=<?php echo $view_mode; ?>&month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" 
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                                <a href="?view=<?php echo $view_mode; ?>&month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" 
                                   class="btn btn-sm btn-outline-secondary">
                                    Today
                                </a>
                                <a href="?view=<?php echo $view_mode; ?>&month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" 
                                   class="btn btn-sm btn-outline-secondary">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($view_mode === 'monthly'): ?>
                <!-- Monthly Calendar View -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><?php echo $month_name; ?></h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="calendar-grid">
                            <!-- Calendar Header -->
                            <div class="calendar-header">
                                <div class="calendar-day-name">Sun</div>
                                <div class="calendar-day-name">Mon</div>
                                <div class="calendar-day-name">Tue</div>
                                <div class="calendar-day-name">Wed</div>
                                <div class="calendar-day-name">Thu</div>
                                <div class="calendar-day-name">Fri</div>
                                <div class="calendar-day-name">Sat</div>
                            </div>
                            
                            <!-- Calendar Body -->
                            <div class="calendar-body">
                                <?php
                                // Add empty cells for days before the first day of the month
                                for ($i = 0; $i < $day_of_week; $i++) {
                                    echo '<div class="calendar-day empty"></div>';
                                }
                                
                                // Add cells for each day of the month
                                for ($day = 1; $day <= $days_in_month; $day++) {
                                    $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                                    $is_today = $date === date('Y-m-d');
                                    $day_events = $events_by_date[$date] ?? [];
                                    
                                    $day_class = 'calendar-day';
                                    if ($is_today) {
                                        $day_class .= ' today';
                                    }
                                    ?>
                                    <div class="<?php echo $day_class; ?>">
                                        <div class="day-number"><?php echo $day; ?></div>
                                        <div class="day-events">
                                            <?php foreach (array_slice($day_events, 0, 3) as $event): ?>
                                                <a href="event_details.php?id=<?php echo $event['id']; ?>" 
                                                   class="event-badge" 
                                                   style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>;"
                                                   data-bs-toggle="tooltip" 
                                                   title="<?php echo escape($event['title']); ?>">
                                                    <i class="bi <?php echo get_event_icon($event['event_type']); ?>"></i>
                                                    <?php echo escape(substr($event['title'], 0, 15)); ?>
                                                    <?php echo strlen($event['title']) > 15 ? '...' : ''; ?>
                                                </a>
                                            <?php endforeach; ?>
                                            <?php if (count($day_events) > 3): ?>
                                                <small class="text-muted">+<?php echo count($day_events) - 3; ?> more</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php
                                }
                                
                                // Fill remaining cells to complete the grid
                                $total_cells = $day_of_week + $days_in_month;
                                $remaining_cells = (7 - ($total_cells % 7)) % 7;
                                for ($i = 0; $i < $remaining_cells; $i++) {
                                    echo '<div class="calendar-day empty"></div>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php elseif ($view_mode === 'weekly'): ?>
                <!-- Weekly View -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Week View - <?php echo $month_name; ?></h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Weekly view shows events for the current week.
                        </div>
                        <?php
                        $start_of_week = strtotime('monday this week', $first_day_of_month);
                        for ($i = 0; $i < 7; $i++) {
                            $day_timestamp = strtotime("+$i days", $start_of_week);
                            $day_date = date('Y-m-d', $day_timestamp);
                            $day_name = date('l, F j', $day_timestamp);
                            $day_events = $events_by_date[$day_date] ?? [];
                            ?>
                            <div class="mb-4">
                                <h5><?php echo $day_name; ?></h5>
                                <?php if (count($day_events) > 0): ?>
                                    <?php foreach ($day_events as $event): ?>
                                        <div class="event-item mb-2">
                                            <a href="event_details.php?id=<?php echo $event['id']; ?>" class="text-decoration-none">
                                                <div class="d-flex align-items-start">
                                                    <div class="event-time-badge" style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>;">
                                                        <?php echo $event['is_all_day'] ? 'All Day' : format_time_only($event['start_datetime']); ?>
                                                    </div>
                                                    <div class="ms-3 flex-grow-1">
                                                        <h6 class="mb-1"><?php echo escape($event['title']); ?></h6>
                                                        <small class="text-muted">
                                                            <span class="badge <?php echo get_event_color($event['event_type']); ?>">
                                                                <?php echo escape($event['event_type']); ?>
                                                            </span>
                                                            <?php if ($event['subject_name']): ?>
                                                                • <?php echo escape($event['subject_name']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No events scheduled</p>
                                <?php endif; ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Daily View -->
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Today - <?php echo date('l, F j, Y'); ?></h4>
                    </div>
                    <div class="card-body">
                        <?php
                        $today_date = date('Y-m-d');
                        $today_events = $events_by_date[$today_date] ?? [];
                        
                        if (count($today_events) > 0):
                            foreach ($today_events as $event):
                        ?>
                            <div class="event-card mb-3">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h5>
                                                    <i class="bi <?php echo get_event_icon($event['event_type']); ?>" 
                                                       style="color: <?php echo escape(get_event_color($event['event_type'])); ?>;"></i>
                                                    <?php echo escape($event['title']); ?>
                                                </h5>
                                                <p class="mb-2">
                                                    <span class="badge" style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>;">
                                                        <?php echo escape($event['event_type']); ?>
                                                    </span>
                                                    <?php if ($event['subject_name']): ?>
                                                        <span class="badge bg-secondary"><?php echo escape($event['subject_name']); ?></span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-muted mb-0">
                                                    <i class="bi bi-clock"></i>
                                                    <?php if ($event['is_all_day']): ?>
                                                        All Day Event
                                                    <?php else: ?>
                                                        <?php echo format_time_only($event['start_datetime']); ?>
                                                        <?php if ($event['end_datetime']): ?>
                                                            - <?php echo format_time_only($event['end_datetime']); ?>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </p>
                                                <?php if ($event['location']): ?>
                                                    <p class="text-muted mb-0">
                                                        <i class="bi bi-geo-alt"></i> <?php echo escape($event['location']); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php
                            endforeach;
                        else:
                        ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar-x" style="font-size: 3rem; color: var(--text-muted);"></i>
                                <p class="text-muted mt-3">No events scheduled for today</p>
                                <a href="add_event.php" class="btn btn-primary mt-2">
                                    <i class="bi bi-plus-circle"></i> Add Event
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Upcoming Events -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Upcoming Events</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $upcoming_events = get_upcoming_events($pdo, $_SESSION['user_id'], 10);
                            if (count($upcoming_events) > 0):
                            ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Event</th>
                                                <th>Type</th>
                                                <th>Subject</th>
                                                <th>Date & Time</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($upcoming_events as $event): ?>
                                                <tr>
                                                    <td>
                                                        <i class="bi <?php echo get_event_icon($event['event_type']); ?>" 
                                                           style="color: <?php echo escape(get_event_color($event['event_type'])); ?>;"></i>
                                                        <strong><?php echo escape($event['title']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <span class="badge" style="background-color: <?php echo escape(get_event_color($event['event_type'])); ?>;">
                                                            <?php echo escape($event['event_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $event['subject_name'] ? escape($event['subject_name']) : '-'; ?></td>
                                                    <td>
                                                        <?php echo format_date_only($event['start_datetime']); ?>
                                                        <?php if (!$event['is_all_day']): ?>
                                                            <br><small class="text-muted"><?php echo format_time_only($event['start_datetime']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            View
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center">No upcoming events</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>

<script>
// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl)
});
</script>
