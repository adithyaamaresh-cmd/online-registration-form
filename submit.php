<?php
declare(strict_types=1);

/**
 * Online Application & Registration Form Processor
 *
 * Accepts POST submissions from index.html (both jQuery AJAX JSON requests
 * and standard HTML form POST fallback), validates and sanitizes all fields,
 * and returns either JSON or a formatted HTML confirmation page.
 */

$isAjax = (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) || (
    isset($_SERVER['HTTP_ACCEPT']) &&
    strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed. Please submit the form using POST.'
        ]);
        exit;
    }

    header('Location: index.html');
    exit;
}

function clean_text(string $value): string
{
    $trimmed = trim($value);
    return preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
}

function escape_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}

// Allowed option whitelists
$allowedGenders = ['Female', 'Male', 'Non-binary', 'Prefer not to say'];
$allowedCountries = ['India', 'United States', 'United Kingdom', 'Canada', 'Australia', 'Germany', 'Singapore', 'Other'];
$allowedContactMethods = ['Email', 'Phone', 'WhatsApp / SMS'];
$allowedApplicationTypes = [
    'Program / Course Enrollment',
    'Workshop / Event Registration',
    'Internship / Career Application',
    'Community Membership'
];
$allowedQualifications = [
    'High School / Diploma',
    "Bachelor's Degree",
    "Master's Degree",
    'Doctorate (Ph.D.)',
    'Professional Certification'
];
$allowedSkills = [
    'Web Development',
    'UI/UX Design',
    'Data Science & AI',
    'Cloud & DevOps',
    'Mobile Apps',
    'Project Management'
];

// Collect and normalize POST inputs
$fullName = clean_text((string) ($_POST['full_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = clean_text((string) ($_POST['phone'] ?? ''));
$dob = trim((string) ($_POST['dob'] ?? ''));
$gender = trim((string) ($_POST['gender'] ?? ''));
$address = clean_text((string) ($_POST['address'] ?? ''));
$city = clean_text((string) ($_POST['city'] ?? ''));
$state = clean_text((string) ($_POST['state'] ?? ''));
$postalCode = clean_text((string) ($_POST['postal_code'] ?? ''));
$country = trim((string) ($_POST['country'] ?? ''));
$contactMethod = trim((string) ($_POST['contact_method'] ?? ''));
$applicationType = trim((string) ($_POST['application_type'] ?? ''));
$qualification = trim((string) ($_POST['qualification'] ?? ''));
$organization = clean_text((string) ($_POST['organization'] ?? ''));
$rawSkills = $_POST['skills'] ?? [];
$bio = trim((string) ($_POST['bio'] ?? ''));
$terms = isset($_POST['terms']) && $_POST['terms'] === '1';

$skills = [];
if (is_array($rawSkills)) {
    foreach ($rawSkills as $skill) {
        $skillStr = trim((string) $skill);
        if (in_array($skillStr, $allowedSkills, true) && !in_array($skillStr, $skills, true)) {
            $skills[] = $skillStr;
        }
    }
}

// Server-side validation
$errors = [];

if (text_length($fullName) < 2 || text_length($fullName) > 100) {
    $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_length($email) > 120) {
    $errors['email'] = 'Please enter a valid email address.';
}

$phoneDigits = preg_replace('/\D/', '', $phone) ?? '';
if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15 || !preg_match('/^[+\d\s\-().]+$/', $phone)) {
    $errors['phone'] = 'Please enter a valid phone number (7–15 digits).';
}

$dobFormatted = '';
$age = 0;
$dobObject = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
$today = new DateTimeImmutable('today');
if (!$dobObject || $dobObject->format('Y-m-d') !== $dob) {
    $errors['dob'] = 'Please enter a valid date of birth.';
} elseif ($dobObject > $today) {
    $errors['dob'] = 'Date of birth cannot be in the future.';
} else {
    $age = $dobObject->diff($today)->y;
    if ($age > 120) {
        $errors['dob'] = 'Please enter a realistic date of birth.';
    } else {
        $dobFormatted = $dobObject->format('F j, Y');
    }
}

if (!in_array($gender, $allowedGenders, true)) {
    $errors['gender'] = 'Please select a valid gender option.';
}

if (text_length($address) < 5 || text_length($address) > 200) {
    $errors['address'] = 'Street address must be between 5 and 200 characters.';
}

if (text_length($city) < 2 || text_length($city) > 80) {
    $errors['city'] = 'Please enter a valid city name.';
}

if (text_length($state) < 2 || text_length($state) > 80) {
    $errors['state'] = 'Please enter a valid state or province.';
}

if (!preg_match('/^[A-Za-z0-9\s\-]{3,15}$/', $postalCode)) {
    $errors['postal_code'] = 'Please enter a valid postal or ZIP code.';
}

if (!in_array($country, $allowedCountries, true)) {
    $errors['country'] = 'Please select a valid country.';
}

if (!in_array($contactMethod, $allowedContactMethods, true)) {
    $errors['contact_method'] = 'Please select a valid preferred contact method.';
}

if (!in_array($applicationType, $allowedApplicationTypes, true)) {
    $errors['application_type'] = 'Please select a valid application category.';
}

if (!in_array($qualification, $allowedQualifications, true)) {
    $errors['qualification'] = 'Please select a valid qualification.';
}

if (text_length($organization) > 120) {
    $errors['organization'] = 'Organization name cannot exceed 120 characters.';
}

if (count($skills) === 0) {
    $errors['skills'] = 'Select at least one area of interest or skill.';
}

if (text_length($bio) < 20 || text_length($bio) > 500) {
    $errors['bio'] = 'Statement of purpose must be between 20 and 500 characters.';
}

if (!$terms) {
    $errors['terms'] = 'You must confirm the declaration before submitting.';
}

if (!empty($errors)) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Validation failed. Please check the highlighted fields.',
            'errors' => $errors
        ]);
        exit;
    }

    http_response_code(422);
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submission Errors - Online Registration Form</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="page-wrapper">
        <div class="card form-card">
            <div class="alert alert-error">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $errorMsg): ?>
                        <li><?= escape_html($errorMsg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="form-actions">
                <a href="index.html" class="btn btn-primary">Return to Form</a>
            </div>
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}

$referenceId = 'APP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
$submittedAt = gmdate('F j, Y \a\t H:i \U\T\C');

$payload = [
    'reference_id' => $referenceId,
    'submitted_at' => $submittedAt,
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'dob' => $dob,
    'dob_formatted' => $dobFormatted,
    'age' => $age,
    'gender' => $gender,
    'address' => $address,
    'city' => $city,
    'state' => $state,
    'postal_code' => $postalCode,
    'country' => $country,
    'contact_method' => $contactMethod,
    'application_type' => $applicationType,
    'qualification' => $qualification,
    'organization' => $organization !== '' ? $organization : 'Not specified',
    'skills' => $skills,
    'bio' => $bio
];

if ($isAjax) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => true,
        'data' => $payload
    ]);
    exit;
}

// Direct POST fallback: render a full formatted HTML confirmation page
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted - <?= escape_html($payload['reference_id']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="page-wrapper">
        <header class="app-header">
            <div class="header-badge">Online Portal</div>
            <h1>Application &amp; Registration Summary</h1>
        </header>

        <main class="main-container">
            <section class="card result-card">
                <div class="result-banner">
                    <div class="status-icon" aria-hidden="true">&#10003;</div>
                    <div>
                        <span class="status-label">Registration Confirmed</span>
                        <h2>Application Submitted Successfully</h2>
                    </div>
                </div>

                <div class="meta-strip">
                    <div class="meta-item">
                        <span class="meta-key">Reference ID</span>
                        <span class="meta-val code-font"><?= escape_html($payload['reference_id']) ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-key">Submitted On</span>
                        <span class="meta-val"><?= escape_html($payload['submitted_at']) ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-key">Status</span>
                        <span class="status-badge">Verified &amp; Recorded</span>
                    </div>
                </div>

                <div class="summary-grid">
                    <div class="summary-block">
                        <h3>Personal Information</h3>
                        <dl class="detail-list">
                            <div class="detail-row">
                                <dt>Full Name</dt>
                                <dd><?= escape_html($payload['full_name']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Email Address</dt>
                                <dd><?= escape_html($payload['email']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Phone Number</dt>
                                <dd><?= escape_html($payload['phone']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Date of Birth</dt>
                                <dd><?= escape_html($payload['dob_formatted']) ?> (Age <?= (int) $payload['age'] ?>)</dd>
                            </div>
                            <div class="detail-row">
                                <dt>Gender</dt>
                                <dd><?= escape_html($payload['gender']) ?></dd>
                            </div>
                        </dl>
                    </div>

                    <div class="summary-block">
                        <h3>Address &amp; Contact</h3>
                        <dl class="detail-list">
                            <div class="detail-row">
                                <dt>Street Address</dt>
                                <dd><?= escape_html($payload['address']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>City &amp; State</dt>
                                <dd><?= escape_html($payload['city'] . ', ' . $payload['state']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Postal / ZIP Code</dt>
                                <dd><?= escape_html($payload['postal_code']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Country</dt>
                                <dd><?= escape_html($payload['country']) ?></dd>
                            </div>
                            <div class="detail-row">
                                <dt>Preferred Contact</dt>
                                <dd><?= escape_html($payload['contact_method']) ?></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="summary-block mt-20">
                    <h3>Application Profile</h3>
                    <dl class="detail-list two-col-dl">
                        <div class="detail-row">
                            <dt>Application Category</dt>
                            <dd><?= escape_html($payload['application_type']) ?></dd>
                        </div>
                        <div class="detail-row">
                            <dt>Highest Qualification</dt>
                            <dd><?= escape_html($payload['qualification']) ?></dd>
                        </div>
                        <div class="detail-row">
                            <dt>Institution / Organization</dt>
                            <dd><?= escape_html($payload['organization']) ?></dd>
                        </div>
                    </dl>

                    <div class="mt-16">
                        <span class="sub-label">Selected Areas of Interest / Skills</span>
                        <div class="tag-list">
                            <?php foreach ($payload['skills'] as $skill): ?>
                                <span class="tag-pill"><?= escape_html($skill) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mt-16">
                        <span class="sub-label">Statement of Purpose / Notes</span>
                        <blockquote class="statement-box"><?= escape_html($payload['bio']) ?></blockquote>
                    </div>
                </div>

                <div class="result-actions no-print">
                    <button type="button" onclick="window.print()" class="btn btn-secondary">Print / Save PDF</button>
                    <a href="index.html" class="btn btn-primary">Submit Another Application</a>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
