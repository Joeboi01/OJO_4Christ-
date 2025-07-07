<?php
// about.php - About Us Page

$page_title = "About Us";
require_once 'templates/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1><?php echo htmlspecialchars($page_title); ?></h1>
        <p>Learn more about our company, mission, and the team dedicated to helping you find your perfect property.</p>
    </div>
</div>

<div class="container section-padding">
    <div class="row align-items-center">
        <div class="col-lg-7 col-md-6 order-md-1">
            <h2 class="section-title-left">Our Story</h2>
            <p class="lead">Welcome to <strong><?php echo htmlspecialchars($GLOBALS['site_title'] ?? 'Real Estate Pro'); ?></strong>! Founded in [Year], we embarked on a journey to redefine the real estate experience. We believe that finding a home or an investment property should be an exciting and seamless process, not a daunting one.</p>
            <p>Our founders, with decades of combined experience in the property market, saw a need for a client-focused agency that leverages technology while maintaining a personal touch. We are passionate about properties, but more importantly, we are passionate about helping people achieve their dreams. From first-time homebuyers to seasoned investors, we provide the expertise and resources necessary to navigate the complexities of the real estate market with confidence.</p>

            <h3 class="mt-4 section-subtitle">Our Mission</h3>
            <p>To provide unparalleled real estate services with integrity, professionalism, and a commitment to achieving the best outcomes for our clients. We aim to be leaders in the market by fostering innovation, building lasting relationships, and contributing positively to our communities.</p>

            <h3 class="mt-4 section-subtitle">Our Values</h3>
            <ul class="values-list">
                <li><i class="icon-checkmark"></i> <strong>Client First:</strong> Your needs and goals are our top priority. We listen, we understand, and we deliver.</li>
                <li><i class="icon-checkmark"></i> <strong>Integrity:</strong> We operate with unwavering honesty and transparency in all our dealings. Trust is the foundation of our business.</li>
                <li><i class="icon-checkmark"></i> <strong>Excellence:</strong> We strive for the highest quality in our services, advice, and market knowledge. Continuous improvement is our standard.</li>
                <li><i class="icon-checkmark"></i> <strong>Innovation:</strong> We embrace technology and new ideas to serve you better, making the process more efficient and effective.</li>
                <li><i class="icon-checkmark"></i> <strong>Community:</strong> We are committed to making a positive impact where we live and work, supporting local initiatives and sustainable practices.</li>
            </ul>
        </div>
        <div class="col-lg-5 col-md-6 order-md-2 text-center">
            <?php // TODO: Add an actual about-us-image.jpg to the images folder ?>
            <img src="<?php echo $base_url; ?>images/about-us-placeholder.jpg" alt="Our dedicated team working together" class="img-fluid rounded shadow-lg about-us-main-image">

            <div class="team-highlight mt-4 p-3 bg-light rounded shadow-sm">
                <h4>Meet the Team (Excerpt)</h4>
                <p>Our diverse team of experienced agents, market analysts, and support staff are the backbone of our success. Each member brings unique skills and a shared dedication to client satisfaction.</p>
                <p><a href="<?php echo $base_url; ?>contact.php#team-section" class="btn btn-sm btn-outline-primary">Learn More About Our Experts</a></p>
            </div>
        </div>
    </div>

    <div class="why-choose-us-section mt-5 pt-5 border-top">
        <h2 class="section-title">Why Choose Us?</h2>
        <div class="row">
            <div class="col-md-4 feature-box">
                <div class="feature-icon"><i class="icon-expertise"></i></div>
                <h4>Expert Knowledge</h4>
                <p>In-depth understanding of local market trends, property values, and neighborhood dynamics to guide your decisions effectively.</p>
            </div>
            <div class="col-md-4 feature-box">
                <div class="feature-icon"><i class="icon-wide-selection"></i></div>
                <h4>Wide Selection</h4>
                <p>Access to an extensive and diverse portfolio of residential, commercial, and investment properties to suit all needs.</p>
            </div>
            <div class="col-md-4 feature-box">
                <div class="feature-icon"><i class="icon-personalized-service"></i></div>
                <h4>Personalized Service</h4>
                <p>We offer tailored support and dedicated attention throughout your buying, selling, or renting journey, ensuring a smooth experience.</p>
            </div>
        </div>
    </div>
</div>
<style>
    .page-header h1 { font-weight: 700; }
    .section-title-left { text-align: left; font-size:1.8rem; margin-bottom:20px; color: #333; }
    .section-title-left::after { display:none; } /* No global accent for left-aligned title */
    .section-subtitle { font-size: 1.4rem; color: #0056b3; margin-bottom: 10px; }
    .lead { font-size: 1.15rem; color: #555; margin-bottom: 1.5rem; }
    .values-list { list-style: none; padding-left: 0; }
    .values-list li { margin-bottom: 10px; display: flex; align-items: flex-start; }
    .values-list li i { margin-right: 10px; color: #28a745; font-size: 1.1em; margin-top: 4px; }

    .about-us-main-image {
        border: 5px solid #fff;
        box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.15);
    }
    .team-highlight { border: 1px solid #e9ecef; }
    .team-highlight h4 { color: #007bff; }

    .why-choose-us-section .feature-box { text-align: center; margin-bottom: 30px; padding: 20px; }
    .why-choose-us-section .feature-icon {
        font-size: 2.8rem; /* Placeholder icon size */
        color: #007bff;
        margin-bottom: 15px;
        display: inline-block;
        /* background-color: #e7f3ff; */
        /* width: 70px; height: 70px; line-height: 70px; border-radius: 50%; */
    }
    .why-choose-us-section .feature-box h4 { font-size: 1.25rem; margin-bottom: 10px; color: #333; }
    .why-choose-us-section .feature-box p { font-size: 0.95rem; color: #666; }

    /* Placeholder icons for "Why Choose Us" section */
    .icon-expertise:before { content: "🌟"; } /* Star */
    .icon-wide-selection:before { content: "🏘️"; } /* Houses */
    .icon-personalized-service:before { content: "🤝"; } /* Handshake */

    /* Align items center for the main two columns for better visual balance */
    .align-items-center { align-items: center; }
    /* Order classes for responsive column ordering */
    @media (min-width: 768px) {
        .order-md-1 { order: 1; }
        .order-md-2 { order: 2; }
    }
</style>

<?php
require_once 'templates/footer.php';
?>
