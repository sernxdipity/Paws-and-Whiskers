<?php

declare(strict_types=1);

/**
 * Validate a contact phone number (8 to 20 chars, at least 8 digits).
 */
function isValidPhoneNumber(string $phoneNumber): bool
{
    $digitsOnly = preg_replace('/\D+/', '', $phoneNumber) ?? '';

    return $phoneNumber !== ''
        && strlen($phoneNumber) <= 20
        && preg_match('/^[0-9+\-\s()]{8,20}$/', $phoneNumber) === 1
        && strlen($digitsOnly) >= 8;
}

/**
 * Validate password strength (8+ chars with at least one letter and one number).
 */
function isStrongPassword(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

/**
 * Store a one-time flash message in session and redirect via PRG.
 */
function redirectDashboardWithFlash(string $tab, string $type, string $message, array $extraParams = []): never
{
    $_SESSION['dashboard_flash'] = [
        'type' => $type,
        'message' => $message,
    ];

    $params = array_merge(['tab' => $tab], $extraParams);
    header('Location: dashboard.php?' . http_build_query($params));
    exit;
}

/**
 * Parse and validate submitted years & months into total months for pets.Age.
 */
function parseSubmittedPetAgeMonths(mixed $rawYears, mixed $rawMonths): ?int
{
    $yearsStr = is_string($rawYears) ? trim($rawYears) : '';
    $monthsStr = is_string($rawMonths) ? trim($rawMonths) : '';

    if ($yearsStr === '' && $monthsStr === '') {
        return null;
    }

    $years = $yearsStr === '' ? 0 : filter_var($yearsStr, FILTER_VALIDATE_INT);
    $months = $monthsStr === '' ? 0 : filter_var($monthsStr, FILTER_VALIDATE_INT);

    if ($years === false || $months === false || $years < 0 || $years > 30 || $months < 0 || $months > 11) {
        return null;
    }

    $totalMonths = ($years * 12) + $months;
    if ($totalMonths < 1 || $totalMonths > 360) {
        return null;
    }

    return $totalMonths;
}

/**
 * Create or update a pet owned by the logged-in customer.
 */
function handleSavePet(PDO $pdo, int $userId): never
{
    $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT);
    $isEdit = $petId !== false && $petId !== null && $petId > 0;

    $petName = trim((string) ($_POST['pet_name'] ?? ''));
    $animalType = (string) ($_POST['animal_type'] ?? '');
    $breed = trim((string) ($_POST['breed'] ?? ''));
    $medicalNotes = trim((string) ($_POST['medical_notes'] ?? ''));
    $totalMonths = parseSubmittedPetAgeMonths($_POST['age_years'] ?? '', $_POST['age_months'] ?? '');

    $extra = $isEdit ? ['edit_pet' => (int) $petId] : [];

    if ($petName === '' || mb_strlen($petName) > 100) {
        redirectDashboardWithFlash('pets', 'error', 'Pet name is required (up to 100 characters).', $extra);
    }

    if (!in_array($animalType, ['Dog', 'Cat', 'Rabbit'], true)) {
        redirectDashboardWithFlash('pets', 'error', 'Please choose Dog, Cat, or Rabbit.', $extra);
    }

    if (mb_strlen($breed) > 100) {
        redirectDashboardWithFlash('pets', 'error', 'Breed cannot exceed 100 characters.', $extra);
    }

    if ($totalMonths === null) {
        redirectDashboardWithFlash(
            'pets',
            'error',
            'Please provide a valid age (Years 0–30, Months 0–11, at least 1 month total).',
            $extra
        );
    }

    if (mb_strlen($medicalNotes) > 1000) {
        redirectDashboardWithFlash('pets', 'error', 'Medical notes cannot exceed 1000 characters.', $extra);
    }

    $breedValue = $breed !== '' ? $breed : null;
    $notesValue = $medicalNotes !== '' ? $medicalNotes : null;

    if ($isEdit) {
        $ownerStmt = $pdo->prepare('SELECT PetID FROM pets WHERE PetID = ? AND UserID = ? LIMIT 1');
        $ownerStmt->execute([(int) $petId, $userId]);

        if (!$ownerStmt->fetch()) {
            redirectDashboardWithFlash('pets', 'error', 'Selected pet was not found in your account.');
        }

        $updateStmt = $pdo->prepare(
            'UPDATE pets
             SET PetName = ?, AnimalType = ?, Breed = ?, Age = ?, MedicalNotes = ?
             WHERE PetID = ? AND UserID = ?'
        );
        $updateStmt->execute([$petName, $animalType, $breedValue, $totalMonths, $notesValue, (int) $petId, $userId]);

        redirectDashboardWithFlash('pets', 'success', 'Updated pet profile for ' . $petName . '.');
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO pets (UserID, PetName, AnimalType, Breed, Age, MedicalNotes)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertStmt->execute([$userId, $petName, $animalType, $breedValue, $totalMonths, $notesValue]);

    redirectDashboardWithFlash('pets', 'success', 'Added ' . $petName . ' to your registered pets!');
}

/**
 * Delete a pet if it belongs to the user and has no linked appointments.
 */
function handleDeletePet(PDO $pdo, int $userId): never
{
    $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT);
    if (!$petId || $petId <= 0) {
        redirectDashboardWithFlash('pets', 'error', 'Invalid pet selected for removal.');
    }

    $petStmt = $pdo->prepare('SELECT PetID, PetName FROM pets WHERE PetID = ? AND UserID = ? LIMIT 1');
    $petStmt->execute([(int) $petId, $userId]);
    $pet = $petStmt->fetch();

    if (!$pet) {
        redirectDashboardWithFlash('pets', 'error', 'Pet not found in your account.');
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE PetID = ?');
    $countStmt->execute([(int) $petId]);
    if ((int) $countStmt->fetchColumn() > 0) {
        redirectDashboardWithFlash(
            'pets',
            'error',
            'Cannot remove ' . $pet['PetName'] . ' because they have existing appointment history.'
        );
    }

    $deleteStmt = $pdo->prepare('DELETE FROM pets WHERE PetID = ? AND UserID = ?');
    $deleteStmt->execute([(int) $petId, $userId]);

    redirectDashboardWithFlash('pets', 'success', 'Removed ' . $pet['PetName'] . ' from your pets.');
}

/**
 * Cancel a Pending appointment belonging to the logged-in customer.
 */
function handleCancelBooking(PDO $pdo, int $userId): never
{
    $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
    if (!$appointmentId || $appointmentId <= 0) {
        redirectDashboardWithFlash('bookings', 'error', 'Invalid booking selected.');
    }

    $stmt = $pdo->prepare(
        'SELECT a.AppointmentID, a.BookingStatus
         FROM appointments a
         INNER JOIN pets p ON a.PetID = p.PetID
         WHERE a.AppointmentID = ? AND p.UserID = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $appointmentId, $userId]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        redirectDashboardWithFlash('bookings', 'error', 'Booking not found in your account.');
    }

    if ($appointment['BookingStatus'] !== 'Pending') {
        redirectDashboardWithFlash(
            'bookings',
            'error',
            'Only Pending bookings can be cancelled online. Please contact our salon for assistance.'
        );
    }

    $updateStmt = $pdo->prepare(
        "UPDATE appointments
         SET BookingStatus = 'Cancelled'
         WHERE AppointmentID = ? AND BookingStatus = 'Pending'"
    );
    $updateStmt->execute([(int) $appointmentId]);

    if ($updateStmt->rowCount() !== 1) {
        redirectDashboardWithFlash('bookings', 'error', 'Booking status changed. Please refresh and try again.');
    }

    redirectDashboardWithFlash(
        'bookings',
        'success',
        'Appointment #' . (int) $appointmentId . ' has been cancelled.'
    );
}

/**
 * Update the customer's FullName and PhoneNumber.
 */
function handleUpdateProfile(PDO $pdo, int $userId): never
{
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $phoneNumber = trim((string) ($_POST['phone_number'] ?? ''));

    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
        redirectDashboardWithFlash('profile', 'error', 'Full name must be between 2 and 100 characters.');
    }

    if (!isValidPhoneNumber($phoneNumber)) {
        redirectDashboardWithFlash('profile', 'error', 'Please enter a valid phone number (8 to 20 characters).');
    }

    $stmt = $pdo->prepare('UPDATE users SET FullName = ?, PhoneNumber = ? WHERE UserID = ?');
    $stmt->execute([$fullName, $phoneNumber, $userId]);

    redirectDashboardWithFlash('profile', 'success', 'Profile details updated successfully.');
}

/**
 * Update the customer's password after verifying their current password.
 */
function handleChangePassword(PDO $pdo, int $userId): never
{
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        redirectDashboardWithFlash('profile', 'error', 'Please complete all password fields.');
    }

    if (!isStrongPassword($newPassword)) {
        redirectDashboardWithFlash(
            'profile',
            'error',
            'New password must be at least 8 characters and include both letters and numbers.'
        );
    }

    if ($newPassword !== $confirmPassword) {
        redirectDashboardWithFlash('profile', 'error', 'New password confirmation does not match.');
    }

    $stmt = $pdo->prepare('SELECT HashedPassword FROM users WHERE UserID = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, $row['HashedPassword'])) {
        redirectDashboardWithFlash('profile', 'error', 'Your current password is incorrect.');
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateStmt = $pdo->prepare('UPDATE users SET HashedPassword = ? WHERE UserID = ?');
    $updateStmt->execute([$newHash, $userId]);

    redirectDashboardWithFlash('profile', 'success', 'Password changed successfully.');
}
