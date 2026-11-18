<?php
$pageTitle = 'Contact';
include 'header.php';
?>

<section class="page-hero">
    <span class="eyebrow">Let’s connect</span>

    <h1>Your next joyful moment is one message away.</h1>

    <p>
        Join a workshop, invite us to your workplace,
        or simply ask a question.
    </p>
</section>

<section class="section">
    <div class="container contact-layout">

        <aside class="contact-info-card">
            <h2>We would love to hear from you.</h2>

            <p>
                <b>WhatsApp</b><br>
                <a href="https://wa.me/919909925133">
                    +91 99099 25133
                </a>
            </p>

            <p>
                <b>Email</b><br>
                <a href="mailto:info@laughteryogi.in">
                    info@laughteryogi.in
                </a>
            </p>

            <p>
                <b>Based in</b><br>
                Surat, Gujarat · Sessions worldwide
            </p>
        </aside>

        <form class="contact-form" action="sendmail.php" method="post">

            <input
                type="hidden"
                name="form_token"
                value="<?= htmlspecialchars($publicFormToken) ?>"
            >

            <input type="hidden" name="website_url" value="">

            <div class="form-row">
                <div>
                    <label for="name">Your name</label>

                    <input
                        id="name"
                        type="text"
                        name="name"
                        autocomplete="name"
                        required
                    >
                </div>

                <div>
                    <label for="email">Email address</label>

                    <input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label for="phone">Phone</label>

                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        autocomplete="tel"
                    >
                </div>

                <div>
                    <label for="subject">I’m interested in</label>

                    <select id="subject" name="subject">
                        <option value="Free workshop">
                            Free workshop
                        </option>

                        <option value="Course guidance">
                            Course guidance
                        </option>

                        <option value="Corporate wellness">
                            Corporate wellness
                        </option>
                    </select>
                </div>
            </div>

            <label for="message">Your message</label>

            <textarea
                id="message"
                name="message"
                placeholder="Tell us a little more..."
            ></textarea>

            <button class="button orange" type="submit">
                Send message →
            </button>

        </form>
    </div>
</section>

<?php include 'footer.php'; ?>