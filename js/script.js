// js/script.js - Main Frontend JavaScript

document.addEventListener('DOMContentLoaded', function() {

    // --- Mobile Navigation Toggle ---
    const mobileNavToggle = document.querySelector('.mobile-nav-toggle');
    const mainNavigation = document.querySelector('.main-navigation');

    if (mobileNavToggle && mainNavigation) {
        mobileNavToggle.addEventListener('click', function() {
            mainNavigation.classList.toggle('active');
            // Optional: Change toggle button icon (e.g., hamburger to X)
            if (mainNavigation.classList.contains('active')) {
                this.setAttribute('aria-expanded', 'true');
                // this.innerHTML = '&times;'; // Example: Change to X icon
            } else {
                this.setAttribute('aria-expanded', 'false');
                // this.innerHTML = '&#9776;'; // Example: Change back to hamburger
            }
        });
    }

    // --- Property Detail Page: Image Gallery Thumbnail Click ---
    // This was already inline in property_detail.php, but can be centralized if preferred.
    // However, for a single-page use, inline is fine. If this becomes a reusable gallery component, move here.
    /*
    const mainPropertyImage = document.getElementById('mainPropertyImage');
    const thumbnailImages = document.querySelectorAll('.thumbnail-image');

    if (mainPropertyImage && thumbnailImages.length > 0) {
        thumbnailImages.forEach(thumbnail => {
            thumbnail.addEventListener('click', function() {
                mainPropertyImage.src = this.src;
                mainPropertyImage.alt = this.alt; // Update alt text too

                // Remove 'active' class from previously active thumbnail
                document.querySelector('.thumbnail-image.active')?.classList.remove('active');
                // Add 'active' class to clicked thumbnail
                this.classList.add('active');
            });
        });
    }
    */


    // --- Smooth Scrolling for Anchor Links (Optional) ---
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const hrefAttribute = this.getAttribute('href');
            // Ensure it's not just a hash for other JS functionality
            if (hrefAttribute.length > 1 && document.querySelector(hrefAttribute)) {
                e.preventDefault();
                document.querySelector(hrefAttribute).scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });


    // --- "Back to Top" Button (Optional) ---
    const backToTopButton = document.createElement('button');
    backToTopButton.innerText = '↑'; // Or use an icon
    backToTopButton.id = 'backToTop';
    backToTopButton.style.position = 'fixed';
    backToTopButton.style.bottom = '20px';
    backToTopButton.style.right = '20px';
    backToTopButton.style.padding = '10px 15px';
    backToTopButton.style.backgroundColor = '#007bff';
    backToTopButton.style.color = 'white';
    backToTopButton.style.border = 'none';
    backToTopButton.style.borderRadius = '5px';
    backToTopButton.style.cursor = 'pointer';
    backToTopButton.style.display = 'none'; // Hidden by default
    backToTopButton.style.zIndex = '999';
    document.body.appendChild(backToTopButton);

    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) { // Show button after scrolling 300px
            backToTopButton.style.display = 'block';
        } else {
            backToTopButton.style.display = 'none';
        }
    });

    backToTopButton.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });


    // --- Sticky Header (Optional - CSS solution is often better) ---
    // CSS `position: sticky; top: 0;` on .site-header is generally preferred.
    // This is a JS alternative if more complex behavior is needed.
    /*
    const siteHeader = document.querySelector('.site-header');
    if (siteHeader) {
        let sticky = siteHeader.offsetTop;
        function stickyHeader() {
            if (window.pageYOffset > sticky) {
                siteHeader.classList.add("sticky-header");
            } else {
                siteHeader.classList.remove("sticky-header");
            }
        }
        // window.onscroll = function() {stickyHeader()}; // Can be performance intensive
        // Use IntersectionObserver for better performance if implementing complex sticky
    }
    */

    // Add other general frontend scripts here:
    // - Form validations (though HTML5 validation is used, JS can enhance)
    // - Cookie consent banner
    // - Animations on scroll
    // - Initializing sliders/carousels if any are added

}); // End DOMContentLoaded
