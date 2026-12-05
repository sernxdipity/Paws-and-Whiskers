<?php
require_once __DIR__ . '/includes/helpers.php';
startAppSession();
require_once __DIR__ . '/config/db_connect.php';

$currentUser = fetchAuthenticatedUser($pdo);
if ($currentUser === null) {
    header('Location: login.php?next=' . rawurlencode('dashboard.php'));
    exit;
}

if ($currentUser['Role'] === 'Admin') {
    header('Location: admin.php');
    exit;
}

$userId = (int) $currentUser['UserID'];
$csrfToken = getCsrfToken('csrf_token');

$allowedTabs = ['bookings', 'pets', 'profile'];
$activeTab = $_GET['tab'] ?? 'bookings';
if (!is_string($activeTab) || !in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'bookings';
}

$allowedBookingStatuses = ['All', 'Pending', 'Confirmed', 'Completed', 'Cancelled'];
$statusFilter = $_GET['status'] ?? 'All';
if (!is_string($statusFilter) || !in_array($statusFilter, $allowedBookingStatuses, true)) {
    $statusFilter = 'All';
}

$flash = $_SESSION['dashboard_flash'] ?? null;
unset($_SESSION['dashboard_flash']);
if (!is_array($flash) || empty($flash['message'])) {
    $flash = null;
}

/**
 * Store a one-time status message and redirect via PRG to the target dashboard tab.
 */
function redirectDashboardWithFlash(string $tab, string $type, string $message): never
{
    $_SESSION['dashboard_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
    header('Location: dashboard.php?tab=' . rawurlencode($tab));
    exit;
}

/**
 * Parse separate Years and Months form fields into total months for pets.Age.
 */
function parsePetAgeMonths(mixed $yearsRaw, mixed $monthsRaw): ?int
{
    $yearsStr = is_string($yearsRaw) ? trim($yearsRaw) : '';
    $monthsStr = is_string($monthsRaw) ? trim($monthsRaw) : '';

    if ($yearsStr === '' && $monthsStr === '') {
        return null;
    }

    $years = $yearsStr === '' ? 0 : filter_var($yearsStr, FILTER_VALIDATE_INT);
    $months = $monthsStr === '' ? 0 : filter_var($monthsStr, FILTER_VALIDATE_INT);

    if (
        $years === false ||
        $months === false ||
        $years < 0 ||
        $years > 30 ||
        $months < 0 ||
        $months > 11
    ) {
        return null;
    }

    $totalMonths = ($years * 12) + $months;
    if ($totalMonths < 1 || $totalMonths > 360) {
        return null;
    }

    return $totalMonths;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $redirectTab = match ($action) {
        'save_pet', 'delete_pet' => 'pets',
        'update_profile', 'change_password' => 'profile',
        default => 'bookings',
    };

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '', 'csrf_token')) {
        redirectDashboardWithFlash(
            $redirectTab,
            'error',
            'Invalid security token. Please refresh the page and try again.'
        );
    }

    if ($action === 'save_pet') {
        $petId = filter_var($_POST['pet_id'] ?? 0, FILTER_VALIDATE_INT);
        $petName = trim((string) ($_POST['pet_name'] ?? ''));
        $animalType = trim((string) ($_POST['animal_type'] ?? ''));
        $breed = trim((string) ($_POST['breed'] ?? ''));
        $medicalNotes = trim((string) ($_POST['medical_notes'] ?? ''));
        $ageMonths = parsePetAgeMonths($_POST['age_years'] ?? '', $_POST['age_months'] ?? '');

        if ($petName === '' || mb_strlen($petName) > 100) {
            redirectDashboardWithFlash('pets', 'error', 'Pet name is required (up to 100 characters).');
        }

        if (!in_array($animalType, ['Dog', 'Cat', 'Rabbit'], true)) {
            redirectDashboardWithFlash('pets', 'error', 'Please choose a valid animal type (Dog, Cat, or Rabbit).');
        }

        if (mb_strlen($breed) > 100) {
            redirectDashboardWithFlash('pets', 'error', 'Breed must be 100 characters or fewer.');
        }

        if ($ageMonths === null) {
            redirectDashboardWithFlash(
                'pets',
                'error',
                'Please enter a valid pet age (at least 1 month, Years 0–30, Months 0–11).'
            );
        }

        if (mb_strlen($medicalNotes) > 1000) {
            redirectDashboardWithFlash('pets', 'error', 'Medical notes must be 1000 characters or fewer.');
        }

        $breedValue = $breed === '' ? null : $breed;
        $notesValue = $medicalNotes === '' ? null : $medicalNotes;

        if ($petId && $petId > 0) {
            $ownStmt = $pdo->prepare('SELECT PetID FROM pets WHERE PetID = ? AND UserID = ? LIMIT 1');
            $ownStmt->execute([$petId, $userId]);
            if (!$ownStmt->fetch()) {
                redirectDashboardWithFlash('pets', 'error', 'Pet record not found under your account.');
            }

            $updateStmt = $pdo->prepare(
                'UPDATE pets
                 SET PetName = ?, AnimalType = ?, Breed = ?, Age = ?, MedicalNotes = ?
                 WHERE PetID = ? AND UserID = ?'
            );
            $updateStmt->execute([
                $petName,
                $animalType,
                $breedValue,
                $ageMonths,
                $notesValue,
                $petId,
                $userId,
            ]);

            redirectDashboardWithFlash('pets', 'success', $petName . "'s profile has been updated.");
        }

        $insertStmt = $pdo->prepare(
            'INSERT INTO pets (UserID, PetName, AnimalType, Breed, Age, MedicalNotes)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertStmt->execute([
            $userId,
            $petName,
            $animalType,
            $breedValue,
            $ageMonths,
            $notesValue,
        ]);

        redirectDashboardWithFlash('pets', 'success', $petName . ' has been added to your pets!');
    }

    if ($action === 'delete_pet') {
        $petId = filter_var($_POST['pet_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$petId || $petId <= 0) {
            redirectDashboardWithFlash('pets', 'error', 'Invalid pet selected for removal.');
        }

        $petStmt = $pdo->prepare('SELECT PetID, PetName FROM pets WHERE PetID = ? AND UserID = ? LIMIT 1');
        $petStmt->execute([$petId, $userId]);
        $targetPet = $petStmt->fetch();

        if (!$targetPet) {
            redirectDashboardWithFlash('pets', 'error', 'Pet record not found under your account.');
        }

        $apptCountStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE PetID = ?');
        $apptCountStmt->execute([$petId]);
        if ((int) $apptCountStmt->fetchColumn() > 0) {
            redirectDashboardWithFlash(
                'pets',
                'error',
                'Cannot remove ' . $targetPet['PetName'] . ' because they have existing appointment records.'
            );
        }

        $deleteStmt = $pdo->prepare('DELETE FROM pets WHERE PetID = ? AND UserID = ?');
        $deleteStmt->execute([$petId, $userId]);

        redirectDashboardWithFlash('pets', 'success', $targetPet['PetName'] . ' has been removed from your pets.');
    }

    if ($action === 'cancel_booking') {
        $appointmentId = filter_var($_POST['appointment_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$appointmentId || $appointmentId <= 0) {
            redirectDashboardWithFlash('bookings', 'error', 'Invalid appointment selected.');
        }

        $apptStmt = $pdo->prepare(
            'SELECT a.AppointmentID, a.BookingStatus
             FROM appointments a
             INNER JOIN pets p ON a.PetID = p.PetID
             WHERE a.AppointmentID = ? AND p.UserID = ?
             LIMIT 1'
        );
        $apptStmt->execute([$appointmentId, $userId]);
        $appointment = $apptStmt->fetch();

        if (!$appointment) {
            redirectDashboardWithFlash('bookings', 'error', 'Appointment not found under your account.');
        }

        if ($appointment['BookingStatus'] !== 'Pending') {
            redirectDashboardWithFlash(
                'bookings',
                'error',
                'Only Pending appointments can be cancelled online. Please contact our salon for confirmed bookings.'
            );
        }

        $cancelStmt = $pdo->prepare(
            "UPDATE appointments
             SET BookingStatus = 'Cancelled'
             WHERE AppointmentID = ? AND BookingStatus = 'Pending'"
        );
        $cancelStmt->execute([$appointmentId]);

        if ($cancelStmt->rowCount() !== 1) {
            redirectDashboardWithFlash(
                'bookings',
                'error',
                'Booking status changed before cancellation could complete. Please review your history.'
            );
        }

        redirectDashboardWithFlash(
            'bookings',
            'success',
            'Appointment #' . $appointmentId . ' has been cancelled.'
        );
    }

    if ($action === 'update_profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phoneNumber = trim((string) ($_POST['phone_number'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            redirectDashboardWithFlash('profile', 'error', 'Full name must be between 2 and 100 characters.');
        }

        $digitsOnly = preg_replace('/\D+/', '', $phoneNumber) ?? '';
        if (
            $phoneNumber === '' ||
            strlen($phoneNumber) > 20 ||
            !preg_match('/^[0-9+\-\s()]{8,20}$/', $phoneNumber) ||
            strlen($digitsOnly) < 8
        ) {
            redirectDashboardWithFlash('profile', 'error', 'Please enter a valid contact phone number (8–20 characters).');
        }

        $profileStmt = $pdo->prepare('UPDATE users SET FullName = ?, PhoneNumber = ? WHERE UserID = ?');
        $profileStmt->execute([$fullName, $phoneNumber, $userId]);

        redirectDashboardWithFlash('profile', 'success', 'Your profile details have been updated.');
    }

    if ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            redirectDashboardWithFlash('profile', 'error', 'Please fill in all password fields.');
        }

        if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            redirectDashboardWithFlash(
                'profile',
                'error',
                'New password must be at least 8 characters with both letters and numbers.'
            );
        }

        if ($newPassword !== $confirmPassword) {
            redirectDashboardWithFlash('profile', 'error', 'New password and confirmation do not match.');
        }

        $passStmt = $pdo->prepare('SELECT HashedPassword FROM users WHERE UserID = ? LIMIT 1');
        $passStmt->execute([$userId]);
        $userPassRow = $passStmt->fetch();

        if (!$userPassRow || !password_verify($currentPassword, $userPassRow['HashedPassword'])) {
            redirectDashboardWithFlash('profile', 'error', 'Your current password is incorrect.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updatePassStmt = $pdo->prepare('UPDATE users SET HashedPassword = ? WHERE UserID = ?');
        $updatePassStmt->execute([$newHash, $userId]);

        redirectDashboardWithFlash('profile', 'success', 'Password changed successfully.');
    }

    redirectDashboardWithFlash('bookings', 'error', 'Unsupported action requested.');
}

// Fetch customer pets with appointment counts so Delete availability is clear.
$petsStmt = $pdo->prepare(
    'SELECT p.PetID, p.PetName, p.AnimalType, p.Breed, p.Age, p.MedicalNotes,
            COUNT(a.AppointmentID) AS AppointmentCount
     FROM pets p
     LEFT JOIN appointments a ON p.PetID = a.PetID
     WHERE p.UserID = ?
     GROUP BY p.PetID
     ORDER BY p.PetName ASC'
);
$petsStmt->execute([$userId]);
$pets = $petsStmt->fetchAll();

// Determine if editing a specific pet.
$editPet = null;
$editPetId = filter_input(INPUT_GET, 'edit_pet', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editPetId) {
    foreach ($pets as $petRow) {
        if ((int) $petRow['PetID'] === $editPetId) {
            $editPet = $petRow;
            $activeTab = 'pets';
            break;
        }
    }
}

$editPetYears = $editPet !== null ? intdiv((int) $editPet['Age'], 12) : '';
$editPetMonths = $editPet !== null ? ((int) $editPet['Age'] % 12) : '';

// Fetch chronological appointment history + optional spa add-ons.
$bookingsStmt = $pdo->prepare(
    "SELECT
        a.AppointmentID,
        p.PetName,
        p.AnimalType,
        s.ServiceName,
        s.ServiceTier,
        a.GroomerName,
        a.BookingDate,
        a.BookingTime,
        a.TotalPrice,
        a.BookingStatus,
        a.DateCreated,
        GROUP_CONCAT(sa.AddonName ORDER BY sa.AddonName SEPARATOR ', ') AS AddonNames
     FROM appointments a
     INNER JOIN pets p ON a.PetID = p.PetID
     INNER JOIN services s ON a.ServiceID = s.ServiceID
     LEFT JOIN appointment_addons aa ON a.AppointmentID = aa.AppointmentID
     LEFT JOIN spa_addons sa ON aa.AddonID = sa.AddonID
     WHERE p.UserID = ?
     GROUP BY a.AppointmentID
     ORDER BY a.BookingDate DESC, a.BookingTime DESC, a.AppointmentID DESC"
);
$bookingsStmt->execute([$userId]);
$allBookings = $bookingsStmt->fetchAll();

$bookingCounts = [
    'Total' => count($allBookings),
    'Pending' => 0,
    'Confirmed' => 0,
    'Completed' => 0,
    'Cancelled' => 0,
];

foreach ($allBookings as $row) {
    $status = $row['BookingStatus'];
    if (isset($bookingCounts[$status])) {
        $bookingCounts[$status]++;
    }
}

$visibleBookings = $statusFilter === 'All'
    ? $allBookings
    : array_values(array_filter(
        $allBookings,
        static fn (array $row): bool => $row['BookingStatus'] === $statusFilter
    ));

$todayIso = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
$todayDisplay = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Paws &amp; Whiskers</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/global.css">
    <style>
        .dashboard-container {
            max-width: 1200px;
            margin: 40px auto 90px;
            padding: 0 25px;
        }
        .welcome-banner {
            background: white;
            border-radius: 24px;
            padding: 32px 36px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
            border-left: 6px solid #789b75;
        }
        .section-label {
            color: #789b75;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 6px;
        }
        .welcome-banner h1 {
            font-size: 36px;
            color: #2f352f;
            margin-bottom: 4px;
        }
        .welcome-sub {
            color: #666;
            font-size: 14px;
        }
        .banner-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-primary {
            background: #789b75;
            color: white;
            padding: 12px 22px;
            border-radius: 25px;
            border: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: 0.25s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
        }
        .btn-primary:hover {
            background: #5f815c;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #f4efe8;
            color: #2f352f;
            padding: 12px 20px;
            border-radius: 25px;
            border: 1px solid #dfd7cc;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: 0.25s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
        }
        .btn-secondary:hover {
            background: #e9e1d5;
        }
        .btn-danger-outline {
            background: white;
            color: #c53030;
            border: 1px solid #f1c0c0;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            font-family: inherit;
        }
        .btn-danger-outline:hover {
            background: #fff1f0;
            border-color: #c53030;
        }
        .btn-small {
            padding: 8px 14px;
            font-size: 13px;
            border-radius: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            border-bottom: 4px solid #e4eee2;
        }
        .stat-card h3 {
            font-size: 13px;
            color: #666;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .stat-value {
            font-size: 30px;
            font-weight: 700;
            color: #456b4f;
        }

        .flash-banner {
            border-radius: 14px;
            padding: 15px 20px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 500;
        }
        .flash-banner.success {
            background: #edf7ed;
            color: #2c5e2e;
            border: 1px solid #b9dfc0;
        }
        .flash-banner.error {
            background: #fff1f0;
            color: #a33232;
            border: 1px solid #f1c0c0;
        }

        .tab-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            border-bottom: 2px solid #eee7dd;
            padding-bottom: 12px;
        }
        .tab-link {
            padding: 11px 22px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 14px;
            color: #555;
            background: white;
            border: 1px solid #e3ded5;
            transition: 0.2s;
        }
        .tab-link:hover {
            border-color: #789b75;
            color: #456b4f;
        }
        .tab-link.active {
            background: #789b75;
            color: white;
            border-color: #789b75;
        }

        .panel-card {
            background: white;
            border-radius: 22px;
            padding: 30px;
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.06);
        }
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 22px;
        }
        .panel-header h2 {
            font-size: 28px;
            color: #2f352f;
        }

        .filter-pills {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filter-pill {
            padding: 7px 14px;
            border-radius: 18px;
            font-size: 13px;
            font-weight: 500;
            background: #f6f4ef;
            color: #555;
            border: 1px solid #e4dfd6;
        }
        .filter-pill.active {
            background: #2f352f;
            color: white;
            border-color: #2f352f;
        }

        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
        }
        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            vertical-align: middle;
        }
        th {
            background: #f4efe8;
            color: #2f352f;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        tr:hover td {
            background: #fafcfa;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Confirmed { background: #dbeafe; color: #1e40af; }
        .status-Completed { background: #dcfce7; color: #166534; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }

        .pets-layout {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 28px;
            align-items: start;
        }
        .pets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 18px;
        }
        .pet-card {
            border: 1px solid #e7e2d9;
            border-radius: 18px;
            padding: 20px;
            background: #fffdf9;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .pet-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .pet-card-top h3 {
            font-size: 20px;
            color: #2f352f;
        }
        .animal-pill {
            background: #e4eee2;
            color: #456b4f;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 15px;
        }
        .pet-meta {
            font-size: 13px;
            color: #555;
            line-height: 1.5;
        }
        .pet-notes {
            background: #f7f4ee;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 13px;
            color: #555;
        }
        .pet-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: auto;
            padding-top: 8px;
        }

        .form-box {
            background: #f9fbf8;
            border: 1px solid #e4eee2;
            border-radius: 18px;
            padding: 24px;
        }
        .form-box h3 {
            font-size: 22px;
            color: #2f352f;
            margin-bottom: 16px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            color: #333;
            margin-bottom: 6px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #d8d8d8;
            border-radius: 11px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            background: white;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #789b75;
            box-shadow: 0 0 0 3px rgba(120, 155, 117, 0.14);
        }
        .age-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .helper-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            display: block;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 26px;
        }
        .empty-state {
            text-align: center;
            padding: 45px 20px;
            color: #666;
            background: #faf8f4;
            border-radius: 16px;
            border: 1px dashed #dcd4c8;
        }
        .empty-state p {
            margin-bottom: 16px;
        }

        /* Double-confirmation Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(24, 30, 24, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 2000;
        }
        .modal-backdrop.open {
            display: flex;
        }
        .modal-dialog {
            background: white;
            border-radius: 22px;
            max-width: 460px;
            width: 100%;
            padding: 30px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }
        .modal-dialog h3 {
            font-size: 24px;
            color: #2f352f;
            margin-bottom: 10px;
        }
        .modal-dialog p {
            font-size: 14px;
            color: #555;
            margin-bottom: 16px;
        }
        .modal-summary {
            background: #f4efe8;
            border-radius: 12px;
            padding: 12px 15px;
            font-size: 13px;
            color: #333;
            margin-bottom: 20px;
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-confirm-danger {
            background: #c53030;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 22px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-confirm-danger:hover {
            background: #9b2c2c;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .pets-layout,
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 520px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .welcome-banner {
                padding: 24px 20px;
            }
            .panel-card {
                padding: 22px 16px;
            }
            .age-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <header>
        <nav class="navbar">
            <a href="index.html" class="logo">🐾Paws &amp; Whiskers</a>
            <button class="menu-toggle" id="menuToggle">☰</button>
            <div class="nav-links" id="navLinks">
                <a href="index.html">Home</a>
                <a href="service.html">Services</a>
                <a href="packages.php">Packages</a>
                <a href="groomers.html">Our Groomers</a>
                <a href="contact.html">Contact</a>
                <a href="booking.php" class="book-btn">Book Appointment</a>
            </div>
        </nav>
    </header>

    <main class="dashboard-container">

        <section class="welcome-banner">
            <div>
                <p class="section-label">CUSTOMER PORTAL · <?= e($todayDisplay) ?></p>
                <h1>Welcome, <?= e($currentUser['FullName']) ?></h1>
                <p class="welcome-sub">
                    Manage your registered pets, track appointment statuses in real time, and keep your contact details updated.
                </p>
            </div>
            <div class="banner-actions">
                <a href="dashboard.php?tab=pets#petFormSection" class="btn-secondary">+ Add Pet</a>
                <a href="booking.php" class="btn-primary">Book Appointment</a>
            </div>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <h3>Registered Pets</h3>
                <div class="stat-value"><?= count($pets) ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Bookings</h3>
                <div class="stat-value"><?= (int) $bookingCounts['Total'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Pending Confirmation</h3>
                <div class="stat-value"><?= (int) $bookingCounts['Pending'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Confirmed / Completed</h3>
                <div class="stat-value"><?= (int) ($bookingCounts['Confirmed'] + $bookingCounts['Completed']) ?></div>
            </div>
        </section>

        <?php if ($flash !== null): ?>
            <div class="flash-banner <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <nav class="tab-bar" aria-label="Customer dashboard sections">
            <a href="dashboard.php?tab=bookings" class="tab-link <?= $activeTab === 'bookings' ? 'active' : '' ?>">
                Booking History (<?= (int) $bookingCounts['Total'] ?>)
            </a>
            <a href="dashboard.php?tab=pets" class="tab-link <?= $activeTab === 'pets' ? 'active' : '' ?>">
                My Pets (<?= count($pets) ?>)
            </a>
            <a href="dashboard.php?tab=profile" class="tab-link <?= $activeTab === 'profile' ? 'active' : '' ?>">
                Profile Settings
            </a>
        </nav>

        <?php if ($activeTab === 'bookings'): ?>
            <section class="panel-card">
                <div class="panel-header">
                    <h2>Appointment Booking History</h2>
                    <div class="filter-pills">
                        <?php foreach ($allowedBookingStatuses as $statusOption): ?>
                            <a
                                href="dashboard.php?tab=bookings&amp;status=<?= e($statusOption) ?>"
                                class="filter-pill <?= $statusFilter === $statusOption ? 'active' : '' ?>"
                            >
                                <?= e($statusOption) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (empty($visibleBookings)): ?>
                    <div class="empty-state">
                        <p>
                            <?= $statusFilter === 'All'
                                ? 'You have not booked any grooming sessions yet.'
                                : 'No ' . e(strtolower($statusFilter)) . ' appointments found.' ?>
                        </p>
                        <?php if (empty($pets)): ?>
                            <a href="dashboard.php?tab=pets" class="btn-primary">Register Your First Pet</a>
                        <?php else: ?>
                            <a href="booking.php" class="btn-primary">Book a Grooming Session</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Pet</th>
                                    <th>Service / Package</th>
                                    <th>Groomer</th>
                                    <th>Scheduled Date &amp; Time</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($visibleBookings as $booking): ?>
                                    <?php
                                        $formattedDate = date('d M Y', strtotime($booking['BookingDate']));
                                        $formattedTime = date('g:i A', strtotime($booking['BookingTime']));
                                        $statusClass = 'status-' . $booking['BookingStatus'];
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="booking_success.php?id=<?= (int) $booking['AppointmentID'] ?>" style="color: #456b4f; font-weight: 600;">
                                                #<?= (int) $booking['AppointmentID'] ?>
                                            </a>
                                        </td>
                                        <td>
                                            <strong><?= e($booking['PetName']) ?></strong><br>
                                            <small style="color: #666;"><?= e($booking['AnimalType']) ?></small>
                                        </td>
                                        <td>
                                            <?= e($booking['ServiceName']) ?>
                                            <?php if (!empty($booking['AddonNames'])): ?>
                                                <br><small style="color: #666;">Add-ons: <?= e($booking['AddonNames']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($booking['GroomerName']) ?></td>
                                        <td>
                                            <?= e($formattedDate) ?><br>
                                            <small style="color: #666;"><?= e($formattedTime) ?></small>
                                        </td>
                                        <td><strong>RM <?= number_format((float) $booking['TotalPrice'], 2) ?></strong></td>
                                        <td>
                                            <span class="status-badge <?= e($statusClass) ?>">
                                                <?= e($booking['BookingStatus']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                                <a href="booking_success.php?id=<?= (int) $booking['AppointmentID'] ?>" class="btn-secondary btn-small">
                                                    Receipt
                                                </a>
                                                <?php if ($booking['BookingStatus'] === 'Pending'): ?>
                                                    <button
                                                        type="button"
                                                        class="btn-danger-outline js-confirm-action"
                                                        data-action="cancel_booking"
                                                        data-id="<?= (int) $booking['AppointmentID'] ?>"
                                                        data-title="Cancel Appointment #<?= (int) $booking['AppointmentID'] ?>?"
                                                        data-message="Are you sure you want to cancel this pending grooming appointment? This cannot be undone."
                                                        data-summary="<?= e($booking['PetName'] . ' — ' . $booking['ServiceName'] . ' on ' . $formattedDate . ' at ' . $formattedTime) ?>"
                                                        data-confirm-label="Yes, Cancel Appointment"
                                                    >
                                                        Cancel
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($activeTab === 'pets'): ?>
            <section class="panel-card">
                <div class="panel-header">
                    <h2>My Registered Pets</h2>
                    <a href="booking.php" class="btn-secondary btn-small">Go to Booking Form →</a>
                </div>

                <div class="pets-layout">
                    <div>
                        <?php if (empty($pets)): ?>
                            <div class="empty-state">
                                <p>No pets registered yet. Add your first pet using the form on the right to start booking!</p>
                            </div>
                        <?php else: ?>
                            <div class="pets-grid">
                                <?php foreach ($pets as $pet): ?>
                                    <article class="pet-card">
                                        <div class="pet-card-top">
                                            <h3><?= e($pet['PetName']) ?></h3>
                                            <span class="animal-pill"><?= e($pet['AnimalType']) ?></span>
                                        </div>
                                        <div class="pet-meta">
                                            <div><strong>Breed:</strong> <?= e($pet['Breed'] ?: 'Not specified') ?></div>
                                            <div><strong>Age:</strong> <?= e(formatPetAgeFromMonths((int) $pet['Age'])) ?></div>
                                            <div><strong>Bookings:</strong> <?= (int) $pet['AppointmentCount'] ?></div>
                                        </div>
                                        <?php if (!empty($pet['MedicalNotes'])): ?>
                                            <div class="pet-notes">
                                                <strong>Notes:</strong> <?= e($pet['MedicalNotes']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="pet-actions">
                                            <a href="dashboard.php?tab=pets&amp;edit_pet=<?= (int) $pet['PetID'] ?>#petFormSection" class="btn-secondary btn-small">
                                                Edit
                                            </a>
                                            <a href="booking.php" class="btn-primary btn-small">
                                                Book Session
                                            </a>
                                            <?php if ((int) $pet['AppointmentCount'] === 0): ?>
                                                <button
                                                    type="button"
                                                    class="btn-danger-outline js-confirm-action"
                                                    data-action="delete_pet"
                                                    data-id="<?= (int) $pet['PetID'] ?>"
                                                    data-title="Remove <?= e($pet['PetName']) ?>?"
                                                    data-message="Are you sure you want to delete this pet profile? This action cannot be undone."
                                                    data-summary="<?= e($pet['PetName'] . ' (' . $pet['AnimalType'] . ' · ' . formatPetAgeFromMonths((int) $pet['Age']) . ')') ?>"
                                                    data-confirm-label="Yes, Remove Pet"
                                                >
                                                    Delete
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-box" id="petFormSection">
                        <h3><?= $editPet !== null ? 'Edit Pet: ' . e($editPet['PetName']) : 'Register a New Pet' ?></h3>

                        <form id="petForm" method="POST" action="dashboard.php?tab=pets">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="save_pet">
                            <input type="hidden" name="pet_id" value="<?= $editPet !== null ? (int) $editPet['PetID'] : 0 ?>">

                            <div class="form-group">
                                <label for="petName">Pet Name</label>
                                <input
                                    type="text"
                                    id="petName"
                                    name="pet_name"
                                    maxlength="100"
                                    placeholder="e.g., Mochi"
                                    value="<?= $editPet !== null ? e($editPet['PetName']) : '' ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="animalType">Animal Type</label>
                                <select id="animalType" name="animal_type" required>
                                    <option value="">Select type...</option>
                                    <?php foreach (['Dog', 'Cat', 'Rabbit'] as $typeOption): ?>
                                        <option
                                            value="<?= e($typeOption) ?>"
                                            <?= ($editPet !== null && $editPet['AnimalType'] === $typeOption) ? 'selected' : '' ?>
                                        >
                                            <?= e($typeOption) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="breed">Breed (Optional)</label>
                                <input
                                    type="text"
                                    id="breed"
                                    name="breed"
                                    maxlength="100"
                                    placeholder="e.g., Golden Retriever, British Shorthair"
                                    value="<?= $editPet !== null ? e($editPet['Breed'] ?? '') : '' ?>"
                                >
                            </div>

                            <div class="form-group">
                                <label for="petBirthDate">Birth Date Helper (Optional)</label>
                                <input type="date" id="petBirthDate" max="<?= e($todayIso) ?>">
                                <span class="helper-text">
                                    Optional — pick a birth date to auto-fill exact years &amp; months based on today (<?= e($todayDisplay) ?>), or leave blank for adopted pets.
                                </span>
                            </div>

                            <div class="age-row">
                                <div class="form-group">
                                    <label for="ageYears">Age (Years)</label>
                                    <input
                                        type="number"
                                        id="ageYears"
                                        name="age_years"
                                        min="0"
                                        max="30"
                                        placeholder="e.g., 2"
                                        value="<?= e((string) $editPetYears) ?>"
                                    >
                                </div>
                                <div class="form-group">
                                    <label for="ageMonths">Months (Optional)</label>
                                    <input
                                        type="number"
                                        id="ageMonths"
                                        name="age_months"
                                        min="0"
                                        max="11"
                                        placeholder="0–11"
                                        value="<?= e((string) $editPetMonths) ?>"
                                    >
                                </div>
                            </div>
                            <span class="helper-text" style="margin-top: -8px; margin-bottom: 14px;">
                                Enter years only, months only, or both for full format.
                            </span>

                            <div class="form-group">
                                <label for="medicalNotes">Medical Notes / Allergies (Optional)</label>
                                <textarea
                                    id="medicalNotes"
                                    name="medical_notes"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Sensitive skin, ear infection history, fearful of dryers..."
                                ><?= $editPet !== null ? e($editPet['MedicalNotes'] ?? '') : '' ?></textarea>
                            </div>

                            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                <button type="submit" class="btn-primary">
                                    <?= $editPet !== null ? 'Save Changes' : 'Add Pet' ?>
                                </button>
                                <?php if ($editPet !== null): ?>
                                    <a href="dashboard.php?tab=pets" class="btn-secondary">Cancel Edit</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

        <?php elseif ($activeTab === 'profile'): ?>
            <section class="panel-card">
                <div class="panel-header">
                    <h2>Profile &amp; Account Security</h2>
                </div>

                <div class="profile-grid">
                    <div class="form-box">
                        <h3>Contact Information</h3>
                        <form method="POST" action="dashboard.php?tab=profile">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label for="profileEmail">Email Address</label>
                                <input
                                    type="email"
                                    id="profileEmail"
                                    value="<?= e($currentUser['Email']) ?>"
                                    readonly
                                >
                                <span class="helper-text">Registered email cannot be changed here.</span>
                            </div>

                            <div class="form-group">
                                <label for="profileName">Full Name</label>
                                <input
                                    type="text"
                                    id="profileName"
                                    name="full_name"
                                    maxlength="100"
                                    value="<?= e($currentUser['FullName']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="profilePhone">Phone Number</label>
                                <input
                                    type="tel"
                                    id="profilePhone"
                                    name="phone_number"
                                    maxlength="20"
                                    value="<?= e($currentUser['PhoneNumber']) ?>"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn-primary">Update Profile</button>
                        </form>
                    </div>

                    <div class="form-box">
                        <h3>Change Password</h3>
                        <form method="POST" action="dashboard.php?tab=profile">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label for="currentPassword">Current Password</label>
                                <input type="password" id="currentPassword" name="current_password" required>
                            </div>

                            <div class="form-group">
                                <label for="newPassword">New Password</label>
                                <input type="password" id="newPassword" name="new_password" minlength="8" required>
                                <span class="helper-text">At least 8 characters with letters and numbers.</span>
                            </div>

                            <div class="form-group">
                                <label for="confirmNewPassword">Confirm New Password</label>
                                <input type="password" id="confirmNewPassword" name="confirm_password" minlength="8" required>
                            </div>

                            <button type="submit" class="btn-secondary">Update Password</button>
                        </form>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    </main>

    <!-- Double-confirmation Modal for Delete Pet and Cancel Appointment -->
    <div id="confirmModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-dialog">
            <h3 id="modalTitle">Confirm Action</h3>
            <p id="modalMessage"></p>
            <div id="modalSummary" class="modal-summary"></div>
            <form id="confirmModalForm" method="POST" action="dashboard.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" id="modalActionInput" value="">
                <input type="hidden" name="appointment_id" id="modalApptIdInput" value="">
                <input type="hidden" name="pet_id" id="modalPetIdInput" value="">
                <div class="modal-actions">
                    <button type="button" id="modalCancelBtn" class="btn-secondary">Go Back</button>
                    <button type="submit" id="modalConfirmBtn" class="btn-confirm-danger">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 Paws &amp; Whiskers Pet Care &amp; Grooming Centre. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/navigation.js"></script>
    <script>
        (function () {
            // Optional Birth Date -> live Years & Months calculation against live local date.
            const birthDateInput = document.getElementById('petBirthDate');
            const ageYearsInput = document.getElementById('ageYears');
            const ageMonthsInput = document.getElementById('ageMonths');

            if (birthDateInput && ageYearsInput && ageMonthsInput) {
                birthDateInput.addEventListener('change', function () {
                    if (!this.value) {
                        return;
                    }
                    const parts = this.value.split('-').map(Number);
                    const birth = new Date(parts[0], parts[1] - 1, parts[2]);
                    const today = new Date();

                    if (birth > today) {
                        return;
                    }

                    let totalMonths =
                        (today.getFullYear() - birth.getFullYear()) * 12 +
                        (today.getMonth() - birth.getMonth());

                    if (today.getDate() < birth.getDate()) {
                        totalMonths -= 1;
                    }

                    if (totalMonths < 1) {
                        totalMonths = 1;
                    }
                    if (totalMonths > 360) {
                        totalMonths = 360;
                    }

                    ageYearsInput.value = Math.floor(totalMonths / 12);
                    ageMonthsInput.value = totalMonths % 12;
                });
            }

            // Validate at least 1 month total before submitting pet form.
            const petForm = document.getElementById('petForm');
            if (petForm && ageYearsInput && ageMonthsInput) {
                petForm.addEventListener('submit', function (event) {
                    const years = parseInt(ageYearsInput.value || '0', 10);
                    const months = parseInt(ageMonthsInput.value || '0', 10);
                    const total = (Number.isNaN(years) ? 0 : years) * 12 + (Number.isNaN(months) ? 0 : months);

                    if (total < 1 || months < 0 || months > 11 || years < 0 || years > 30) {
                        event.preventDefault();
                        alert('Please enter a valid pet age (at least 1 month total; months 0–11).');
                    }
                });
            }

            // Custom double-confirmation modal for Cancel Booking & Delete Pet.
            const modal = document.getElementById('confirmModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const modalSummary = document.getElementById('modalSummary');
            const modalAction = document.getElementById('modalActionInput');
            const modalApptId = document.getElementById('modalApptIdInput');
            const modalPetId = document.getElementById('modalPetIdInput');
            const modalConfirmBtn = document.getElementById('modalConfirmBtn');
            const modalCancelBtn = document.getElementById('modalCancelBtn');

            function closeModal() {
                modal.classList.remove('open');
            }

            document.querySelectorAll('.js-confirm-action').forEach(function (button) {
                button.addEventListener('click', function () {
                    const actionType = button.dataset.action || '';
                    const targetId = button.dataset.id || '';

                    modalTitle.textContent = button.dataset.title || 'Confirm Action';
                    modalMessage.textContent = button.dataset.message || '';
                    modalSummary.textContent = button.dataset.summary || '';
                    modalConfirmBtn.textContent = button.dataset.confirmLabel || 'Confirm';

                    modalAction.value = actionType;
                    modalApptId.value = actionType === 'cancel_booking' ? targetId : '';
                    modalPetId.value = actionType === 'delete_pet' ? targetId : '';

                    modal.classList.add('open');
                    modalCancelBtn.focus();
                });
            });

            modalCancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('open')) {
                    closeModal();
                }
            });
        })();
    </script>
</body>
</html>
