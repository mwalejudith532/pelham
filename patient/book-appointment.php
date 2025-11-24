<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];
$patient_name = $_SESSION['name'];

// === 2. FETCH PATIENT ID ===
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$user_id]);
$patient_id = $stmt->fetchColumn();

if (!$patient_id) {
    session_destroy();
    redirect('../authentication/pages/login.php');
}

// === 3. HANDLE FORM SUBMISSION ===
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $time_slot = $_POST['time_slot'];
    $notes = trim($_POST['notes'] ?? '');

    // Combine date and time
    $appointment_datetime = $appointment_date . ' ' . $time_slot;

    // Validate future date
    if (strtotime($appointment_datetime) <= time()) {
        $message = '<div class="alert alert-danger">Cannot book past or current time.</div>';
    } 
    // Check if slot is already booked
    else {
        $stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ?");
        $stmt->execute([$doctor_id, $appointment_datetime]);
        if ($stmt->fetch()) {
            $message = '<div class="alert alert-warning">This time slot is already booked. Please choose another.</div>';
        } else {
            // Book appointment
            $stmt = $pdo->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, status, notes) 
                VALUES (?, ?, ?, 'scheduled', ?)
            ");
            $success = $stmt->execute([$patient_id, $doctor_id, $appointment_datetime, $notes]);

            if ($success) {
                $message = '<div class="alert alert-success">
                    <strong>Appointment Booked!</strong><br>
                    Date: <strong>' . date('d M Y', strtotime($appointment_datetime)) . '</strong><br>
                    Time: <strong>' . date('h:i A', strtotime($appointment_datetime)) . '</strong><br>
                    <small>You will receive an SMS reminder 1 hour before.</small>
                </div>';
            } else {
                $message = '<div class="alert alert-danger">Booking failed. Try again.</div>';
            }
        }
    }
}

// === 4. FETCH DOCTORS ===
$stmt = $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'doctor' ORDER BY first_name");
$doctors = $stmt->fetchAll();

// === 5. LIVE ZAMBIA TIME ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('H:i');
$zm_date = date('l, F j, Y');
$min_date = date('Y-m-d'); // Today
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Book Appointment | Pelham Clinic</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;   /* Aquamarine */
            --secondary: #808080; /* Gray */
            --dark: #2c3e50;
            --success: #28a745;
            --info: #17a2b8;
        }

        * { 
            font-family: 'Poppins', sans-serif; 
            box-sizing: border-box;
        }
        
        .container {
            padding-left: 15px;
            padding-right: 15px;
        }
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 20px;
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav-link {
            color: var(--dark) !important;
            font-weight: 500;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            margin-top: 0;
        }

        .booking-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px;
            width: 100%;
            box-sizing: border-box;
        }

        .btn-book {
            background: var(--secondary);
            color: white;
            font-weight: 600;
            border-radius: 50px;
            padding: 12px 32px;
            transition: 0.3s;
        }
        .btn-book:hover {
            background: #555;
            transform: translateY(-2px);
        }

        .time-slot {
            display: inline-block;
            margin: 5px;
            padding: 8px 16px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 50px;
            cursor: pointer;
            transition: 0.3s;
            white-space: nowrap;
            word-wrap: normal;
        }
        .time-slot:hover {
            background: var(--primary);
            color: var(--dark);
            border-color: var(--primary);
        }
        .time-slot.selected {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }

        .live-clock {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.9rem;
            display: inline-block;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?> 
<!-- Page Header -->
<div class="page-header text-center">
    <div class="container">
        <h2><i class="fas fa-calendar-plus"></i> Book Appointment</h2>
        <p class="lead">Choose your doctor, date, and preferred time</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="booking-card">
                <div class="card-body p-4 p-md-5">

                    <?= $message ?? '' ?>

                    <form method="POST" id="bookingForm" onsubmit="return validateBookingForm()">
                        <!-- Doctor Selection -->
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-user-md"></i> Select Doctor</label>
                            <select name="doctor_id" class="form-select" required onchange="loadAvailableSlots()">
                                <option value="">-- Choose Doctor --</option>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?= $doc['id'] ?>">
                                        Dr. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Date Picker -->
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-calendar"></i> Appointment Date</label>
                            <input type="date" name="appointment_date" class="form-control" 
                                   min="<?= $min_date ?>" required onchange="loadAvailableSlots()">
                        </div>

                        <!-- Time Slots -->
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-clock"></i> Available Time Slots</label>
                            <div id="timeSlots" class="text-center">
                                <p class="text-muted">Select a doctor and date to see available times.</p>
                            </div>
                            <input type="hidden" name="time_slot" id="selectedTimeSlot">
                        </div>

                        <!-- Notes -->
                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-sticky-note"></i> Reason for Visit (Optional)</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="e.g., Follow-up for cough, annual checkup..."></textarea>
                        </div>

                        <!-- Submit -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-book btn-lg">
                                <i class="fas fa-check-circle"></i> Confirm Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic ECMS | Woodlands, Lusaka, Zambia</p>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Clock
    setInterval(() => {
        const now = new Date();
        const opts = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
        document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', opts);
    }, 1000);

    // Load Available Time Slots
    function loadAvailableSlots() {
        const doctorId = document.querySelector('[name="doctor_id"]').value;
        const date = document.querySelector('[name="appointment_date"]').value;
        const timeSlotsDiv = document.getElementById('timeSlots');
        const hiddenInput = document.getElementById('selectedTimeSlot');

        if (!doctorId || !date) {
            timeSlotsDiv.innerHTML = '<p class="text-muted">Select a doctor and date to see available times.</p>';
            hiddenInput.value = '';
            return;
        }

        // Show loading state
        timeSlotsDiv.innerHTML = '<p class="text-muted"><i class="fas fa-spinner fa-spin"></i> Loading available times...</p>';
        hiddenInput.value = '';

        // Fetch available slots from server
        fetch(`get-available-slots.php?doctor_id=${doctorId}&date=${date}`)
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(`HTTP ${response.status}: ${text}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                console.log('Received data:', data);
                if (data.success && data.slots && data.slots.length > 0) {
                    let html = '';
                    data.slots.forEach(slot => {
                        html += `<span class="time-slot" onclick="selectSlot('${slot.time}', this)" title="Available at ${slot.display}">
                                    ${slot.display}
                                </span>`;
                    });
                    timeSlotsDiv.innerHTML = html;
                    console.log(`Loaded ${data.slots.length} time slots`);
                } else {
                    console.log('No slots available or error:', data);
                    if (data.debug) {
                        console.log('Debug info:', data.debug);
                    }
                    timeSlotsDiv.innerHTML = '<p class="text-warning"><i class="fas fa-exclamation-triangle"></i> No available time slots for this date. Please choose another date.</p>';
                }
            })
            .catch(error => {
                console.error('Error loading time slots:', error);
                
                // Fallback: Generate basic time slots if AJAX fails
                console.log('Using fallback time slots');
                const fallbackSlots = [
                    '08:00', '08:30', '09:00', '09:30', '10:00', '10:30',
                    '11:00', '11:30', '12:00', '12:30', '13:00', '13:30',
                    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'
                ];
                
                let html = '';
                fallbackSlots.forEach(slot => {
                    const display = new Date(`2000-01-01 ${slot}`).toLocaleTimeString('en-US', {
                        hour: 'numeric',
                        minute: '2-digit',
                        hour12: true
                    });
                    html += `<span class="time-slot" onclick="selectSlot('${slot}', this)" title="Available at ${display}">
                                ${display}
                            </span>`;
                });
                
                timeSlotsDiv.innerHTML = html;
                console.log('Fallback slots loaded');
            });
    }

    function selectSlot(slot, element) {
        // Remove selected class from all time slots
        document.querySelectorAll('.time-slot').forEach(el => el.classList.remove('selected'));
        
        // Add selected class to clicked element
        element.classList.add('selected');
        
        // Set the hidden input value
        document.getElementById('selectedTimeSlot').value = slot;
        
        // Visual feedback
        element.style.transform = 'scale(1.1)';
        setTimeout(() => {
            element.style.transform = 'scale(1)';
        }, 200);
    }

    function validateBookingForm() {
        const doctorId = document.querySelector('[name="doctor_id"]').value;
        const date = document.querySelector('[name="appointment_date"]').value;
        const timeSlot = document.getElementById('selectedTimeSlot').value;

        if (!doctorId) {
            alert('Please select a doctor.');
            return false;
        }

        if (!date) {
            alert('Please select an appointment date.');
            return false;
        }

        if (!timeSlot) {
            alert('Please select a time slot.');
            return false;
        }

        return true;
    }
</script>
</body>
</html>