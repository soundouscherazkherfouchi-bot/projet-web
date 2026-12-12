<?php

require_once __DIR__ . '/../config/db.php';

$success = "";
$error = "";

$name = "";
$email = "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if (
        $name === "" ||
        $email === "" ||
        $subject === "" ||
        $message === ""
    ) {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($name) < 2) {

        $error = "Name must contain at least 2 characters.";

    } elseif (strlen($message) < 10) {

        $error = "Message must contain at least 10 characters.";

    } else {

        try {

            $sql = "INSERT INTO messages_contact
                    (name, email, subject, message)
                    VALUES (:name, :email, :subject, :message)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':subject' => $subject,
                ':message' => $message
            ]);

            $success = "Your message has been sent successfully!";

            $name = "";
            $email = "";
            $subject = "";
            $message = "";

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = "An error occurred. Please try again.";

        }

    }

}

include '../includes/header.php';

?>

<main class="section">

    <span class="section-label">WE WOULD LOVE TO HEAR FROM YOU</span>

    <h1>Contact Us</h1>

    <p>
        Have a question about TECHCONF 2027?
        Feel free to contact our team.
    </p>


    <div class="contact-container">

        <div class="contact-info">

            <h2>Get in Touch</h2>

            <p>
                <strong>Conference:</strong>
                TECHCONF 2027
            </p>

            <p>
                <strong>Venue:</strong>
                <?= e($conference['venue_name'] ?? 'Congress Center') ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?= !empty($conference['start_date'])
                    ? date('d/m/Y', strtotime($conference['start_date']))
                    : 'Coming soon' ?>
            </p>

            <p>
                <strong>Message:</strong>
                Our team will be happy to answer your questions.
            </p>

        </div>


        <div class="contact-form">

            <h2>Send Us a Message</h2>


            <?php if ($success !== ""): ?>

                <p class="success-message">
                    <?= e($success) ?>
                </p>

            <?php endif; ?>


            <?php if ($error !== ""): ?>

                <p class="error-message">
                    <?= e($error) ?>
                </p>

            <?php endif; ?>


            <form action="" method="POST">

                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your name"
                    value="<?= e($name) ?>"
                    required
                >


                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= e($email) ?>"
                    required
                >


                <label for="subject">Subject</label>

                <input
                    type="text"
                    id="subject"
                    name="subject"
                    placeholder="Enter message subject"
                    value="<?= e($subject) ?>"
                    required
                >


                <label for="message">Message</label>

                <textarea
                    id="message"
                    name="message"
                    placeholder="Write your message"
                    rows="5"
                    required
                ><?= e($message) ?></textarea>


                <button type="submit">
                    Send Message →
                </button>

            </form>

        </div>

    </div>

</main>

<?php include '../includes/footer.php'; ?>

