<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$user_id = $_SESSION['user_id'];
$current_user = get_logged_in_user($pdo);

// Check for active session
$active_session = get_active_session($pdo, $user_id);

$page_title = 'Focus Room';
$css_path = '../assets/css/style.css';
$active_page = 'focus';
include '../includes/header.php';
?>

<div class="dashboard-layout">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php display_flash(); ?>
            
            <!-- Page Header -->
            <div class="focus-header">
                <div>
                    <h2><i class="bi bi-clock-history"></i> Focus Room</h2>
                    <p class="text-muted">Stay focused and track your study time effectively</p>
                </div>
                <div class="focus-header-actions">
                    <span class="text-muted"><i class="bi bi-calendar"></i> <span class="live-date"><?php echo date('l, F j, Y'); ?></span></span>
                    <a href="session_statistics.php" class="btn btn-outline-primary ms-3">
                        <i class="bi bi-graph-up"></i> Study Insights
                    </a>
                    <a href="session_history.php" class="btn btn-outline-primary ms-2">
                        <i class="bi bi-clock-history"></i> Study History
                    </a>
                </div>
            </div>
            
            <?php if ($active_session): ?>
                <!-- Active Session Interface -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card focus-card active-session-card">
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> You have an active study session
                                </div>
                                
                                <div class="row">
                                    <div class="col-lg-8">
                                        <?php if ($active_session['topic_id']): ?>
                                            <?php
                                            $stmt = $pdo->prepare("
                                                SELECT s.subject_name, u.unit_name, t.topic_name
                                                FROM topics t
                                                INNER JOIN units u ON t.unit_id = u.id
                                                INNER JOIN subjects s ON u.subject_id = s.id
                                                WHERE t.id = ?
                                            ");
                                            $stmt->execute([$active_session['topic_id']]);
                                            $topic_info = $stmt->fetch();
                                            ?>
                                            <div class="session-info mb-4">
                                                <h5>Studying:</h5>
                                                <p class="mb-1"><strong>Subject:</strong> <?php echo escape($topic_info['subject_name']); ?></p>
                                                <p class="mb-1"><strong>Unit:</strong> <?php echo escape($topic_info['unit_name']); ?></p>
                                                <p class="mb-1"><strong>Topic:</strong> <?php echo escape($topic_info['topic_name']); ?></p>
                                                <span class="badge bg-primary"><?php echo escape($active_session['session_type']); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="session-info mb-4">
                                                <h5>General Study Session</h5>
                                                <span class="badge bg-primary"><?php echo escape($active_session['session_type']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Timer Display -->
                                        <div class="timer-display" id="timerDisplay">
                                            <div class="timer-digits" id="timerDigits">00:00:00</div>
                                            <div class="timer-status" id="timerStatus">
                                                <?php echo $active_session['status'] === 'Running' ? 'Running' : 'Paused'; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Timer Controls -->
                                        <div class="timer-controls" id="timerControls">
                                            <?php if ($active_session['status'] === 'Running'): ?>
                                                <button class="btn btn-warning btn-lg" onclick="pauseSession()">
                                                    <i class="bi bi-pause-fill"></i> Pause
                                                </button>
                                                <button class="btn btn-success btn-lg" onclick="stopSession()">
                                                    <i class="bi bi-stop-fill"></i> Stop & Save
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-primary btn-lg" onclick="resumeSession()">
                                                    <i class="bi bi-play-fill"></i> Resume
                                                </button>
                                                <button class="btn btn-success btn-lg" onclick="stopSession()">
                                                    <i class="bi bi-stop-fill"></i> Stop & Save
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4">
                                        <div class="session-stats">
                                            <h6>Session Details</h6>
                                            <div class="stat-item">
                                                <span class="stat-label">Started:</span>
                                                <span class="stat-value"><?php echo date('h:i A', strtotime($active_session['start_time'])); ?></span>
                                            </div>
                                            <div class="stat-item">
                                                <span class="stat-label">Type:</span>
                                                <span class="stat-value"><?php echo escape($active_session['session_type']); ?></span>
                                            </div>
                                            <?php if ($active_session['paused_duration'] > 0): ?>
                                            <div class="stat-item">
                                                <span class="stat-label">Paused Time:</span>
                                                <span class="stat-value"><?php echo format_time_hms($active_session['paused_duration']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <script>
                // Session data
                const sessionData = {
                    id: <?php echo $active_session['id']; ?>,
                    startTime: '<?php echo $active_session['start_time']; ?>',
                    status: '<?php echo $active_session['status']; ?>',
                    pausedDuration: <?php echo $active_session['paused_duration']; ?>,
                    serverTime: '<?php echo date('Y-m-d H:i:s'); ?>'
                };
                
                let timerInterval;
                let elapsedSeconds = <?php echo calculate_session_elapsed_time($active_session); ?>;
                
                function updateTimerDisplay() {
                    if (sessionData.status === 'Running') {
                        elapsedSeconds++;
                    }
                    
                    const hours = Math.floor(elapsedSeconds / 3600);
                    const minutes = Math.floor((elapsedSeconds % 3600) / 60);
                    const seconds = elapsedSeconds % 60;
                    
                    document.getElementById('timerDigits').textContent = 
                        String(hours).padStart(2, '0') + ':' +
                        String(minutes).padStart(2, '0') + ':' +
                        String(seconds).padStart(2, '0');
                }
                
                function startTimer() {
                    updateTimerDisplay();
                    if (sessionData.status === 'Running') {
                        timerInterval = setInterval(updateTimerDisplay, 1000);
                    }
                }
                
                function pauseSession() {
                    if (confirm('Pause your study session?')) {
                        fetch('pause_session.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'session_id=' + sessionData.id
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert(data.message || 'Failed to pause session');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred');
                        });
                    }
                }
                
                function resumeSession() {
                    fetch('resume_session.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'session_id=' + sessionData.id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to resume session');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred');
                    });
                }
                
                function stopSession() {
                    if (confirm('Stop and save your study session?')) {
                        fetch('stop_session.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'session_id=' + sessionData.id
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.location.href = 'session_details.php?id=' + sessionData.id;
                            } else {
                                alert(data.message || 'Failed to stop session');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred');
                        });
                    }
                }
                
                // Start the timer
                startTimer();
                </script>
                
            <?php else: ?>
                <!-- New Session Interface -->
                <div class="row mt-4">
                    <div class="col-lg-8">
                        <div class="card focus-card">
                            <div class="card-body">
                                <h5 class="card-title mb-4">Start a Study Session</h5>
                                
                                <form id="sessionForm" onsubmit="startSession(event)">
                                    <!-- Timer Mode Selection -->
                                    <div class="mb-4">
                                        <label class="form-label"><strong>Timer Mode</strong></label>
                                        <div class="timer-mode-selector">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="session_type" id="stopwatch" value="Stopwatch" checked>
                                                <label class="form-check-label" for="stopwatch">
                                                    <strong>Stopwatch</strong>
                                                    <small class="d-block text-muted">Track time from zero</small>
                                                </label>
                                            </div>
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="radio" name="session_type" id="pomodoro" value="Pomodoro">
                                                <label class="form-check-label" for="pomodoro">
                                                    <strong>Pomodoro</strong>
                                                    <small class="d-block text-muted">25-minute focused intervals</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Subject Selection -->
                                    <div class="mb-3">
                                        <label for="semester_select" class="form-label">Semester</label>
                                        <select class="form-select" id="semester_select" onchange="loadSubjects()">
                                            <option value="">Select Semester (Optional)</option>
                                            <?php
                                            $stmt = $pdo->prepare("SELECT * FROM semesters WHERE user_id = ? ORDER BY semester_number ASC");
                                            $stmt->execute([$user_id]);
                                            $semesters = $stmt->fetchAll();
                                            foreach ($semesters as $semester):
                                            ?>
                                                <option value="<?php echo $semester['id']; ?>">
                                                    <?php echo !empty($semester['semester_name']) ? escape($semester['semester_name']) : 'Semester ' . $semester['semester_number']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="subject_select" class="form-label">Subject</label>
                                        <select class="form-select" id="subject_select" onchange="loadUnits()" disabled>
                                            <option value="">Select Subject (Optional)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="unit_select" class="form-label">Unit</label>
                                        <select class="form-select" id="unit_select" onchange="loadTopics()" disabled>
                                            <option value="">Select Unit (Optional)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="topic_select" class="form-label">Topic</label>
                                        <select class="form-select" id="topic_select" disabled>
                                            <option value="">Select Topic (Optional)</option>
                                        </select>
                                        <small class="text-muted">Link your study session to a specific topic to track progress</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-lg" id="startBtn">
                                        <i class="bi bi-play-fill"></i> Start Studying
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <?php
                        $stats = get_study_statistics($pdo, $user_id);
                        $recent_sessions = get_recent_sessions($pdo, $user_id, 3);
                        ?>
                        
                        <div class="card focus-card mb-3">
                            <div class="card-body">
                                <h6 class="card-title">Today's Progress</h6>
                                <div class="today-stats">
                                    <div class="stat-large">
                                        <?php echo format_time_hms($stats['today_time']); ?>
                                    </div>
                                    <div class="stat-label">Study Time Today</div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($recent_sessions)): ?>
                        <div class="card focus-card">
                            <div class="card-body">
                                <h6 class="card-title">Recent Sessions</h6>
                                <?php foreach ($recent_sessions as $session): ?>
                                <div class="recent-session-item">
                                    <div class="session-topic">
                                        <?php if ($session['topic_name']): ?>
                                            <?php echo escape($session['topic_name']); ?>
                                        <?php else: ?>
                                            General Study
                                        <?php endif; ?>
                                    </div>
                                    <div class="session-duration">
                                        <?php echo format_time_hms($session['duration_seconds']); ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <script>
                // Load subjects based on semester
                function loadSubjects() {
                    const semesterId = document.getElementById('semester_select').value;
                    const subjectSelect = document.getElementById('subject_select');
                    const unitSelect = document.getElementById('unit_select');
                    const topicSelect = document.getElementById('topic_select');
                    
                    // Reset dependent dropdowns
                    subjectSelect.innerHTML = '<option value="">Select Subject (Optional)</option>';
                    unitSelect.innerHTML = '<option value="">Select Unit (Optional)</option>';
                    topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
                    subjectSelect.disabled = !semesterId;
                    unitSelect.disabled = true;
                    topicSelect.disabled = true;
                    
                    if (semesterId) {
                        fetch('get_syllabus_data.php?type=subjects&semester_id=' + semesterId)
                            .then(response => response.json())
                            .then(data => {
                                data.forEach(subject => {
                                    const option = document.createElement('option');
                                    option.value = subject.id;
                                    option.textContent = subject.subject_name;
                                    subjectSelect.appendChild(option);
                                });
                            });
                    }
                }
                
                function loadUnits() {
                    const subjectId = document.getElementById('subject_select').value;
                    const unitSelect = document.getElementById('unit_select');
                    const topicSelect = document.getElementById('topic_select');
                    
                    unitSelect.innerHTML = '<option value="">Select Unit (Optional)</option>';
                    topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
                    unitSelect.disabled = !subjectId;
                    topicSelect.disabled = true;
                    
                    if (subjectId) {
                        fetch('get_syllabus_data.php?type=units&subject_id=' + subjectId)
                            .then(response => response.json())
                            .then(data => {
                                data.forEach(unit => {
                                    const option = document.createElement('option');
                                    option.value = unit.id;
                                    option.textContent = 'Unit ' + unit.unit_number + ': ' + unit.unit_name;
                                    unitSelect.appendChild(option);
                                });
                            });
                    }
                }
                
                function loadTopics() {
                    const unitId = document.getElementById('unit_select').value;
                    const topicSelect = document.getElementById('topic_select');
                    
                    topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
                    topicSelect.disabled = !unitId;
                    
                    if (unitId) {
                        fetch('get_syllabus_data.php?type=topics&unit_id=' + unitId)
                            .then(response => response.json())
                            .then(data => {
                                data.forEach(topic => {
                                    const option = document.createElement('option');
                                    option.value = topic.id;
                                    option.textContent = topic.topic_name;
                                    topicSelect.appendChild(option);
                                });
                            });
                    }
                }
                
                function startSession(event) {
                    event.preventDefault();
                    
                    const formData = new FormData();
                    formData.append('session_type', document.querySelector('input[name="session_type"]:checked').value);
                    formData.append('subject_id', document.getElementById('subject_select').value);
                    formData.append('unit_id', document.getElementById('unit_select').value);
                    formData.append('topic_id', document.getElementById('topic_select').value);
                    
                    document.getElementById('startBtn').disabled = true;
                    document.getElementById('startBtn').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Starting...';
                    
                    fetch('start_session.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to start session');
                            document.getElementById('startBtn').disabled = false;
                            document.getElementById('startBtn').innerHTML = '<i class="bi bi-play-fill"></i> Start Studying';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred');
                        document.getElementById('startBtn').disabled = false;
                        document.getElementById('startBtn').innerHTML = '<i class="bi bi-play-fill"></i> Start Studying';
                    });
                }
                </script>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$js_path = '../assets/js/script.js';
include '../includes/footer.php';
?>
