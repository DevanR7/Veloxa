/**
 * Trois Dinamika Sentosa / IndustrialPRO Public Web Script
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Image Lazy Loading Fade-In Handler
    const lazyImages = document.querySelectorAll('img[loading="lazy"]');
    lazyImages.forEach(img => {
        if (img.complete) {
            img.classList.add('loaded');
        } else {
            img.addEventListener('load', () => {
                img.classList.add('loaded');
            });
            img.addEventListener('error', () => {
                img.classList.add('loaded');
            });
        }
    });

    // 2. Mobile Menu Toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileMenuClose = document.getElementById('mobile-menu-close');

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }

    if (mobileMenuClose && mobileMenu) {
        mobileMenuClose.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
        });
    }

    // 3. Product Gallery Image Switcher (Detail Page)
    const mainProductImage = document.getElementById('main-product-image');
    const thumbnailButtons = document.querySelectorAll('.product-thumb-btn');

    if (mainProductImage && thumbnailButtons.length > 0) {
        thumbnailButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetSrc = btn.getAttribute('data-img-src');
                if (targetSrc) {
                    mainProductImage.style.opacity = '0';
                    setTimeout(() => {
                        mainProductImage.src = targetSrc;
                        mainProductImage.style.opacity = '1';
                    }, 150);
                    thumbnailButtons.forEach(b => b.classList.remove('ring-2', 'ring-amber-500', 'border-amber-500'));
                    btn.classList.add('ring-2', 'ring-amber-500', 'border-amber-500');
                }
            });
        });
    }

    // 4. RFQ Modal Toggle
    const rfqModal = document.getElementById('rfq-modal');
    const openRfqBtns = document.querySelectorAll('.open-rfq-modal');
    const closeRfqBtns = document.querySelectorAll('.close-rfq-modal');

    if (rfqModal) {
        openRfqBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const productName = btn.getAttribute('data-product-name');
                const productCode = btn.getAttribute('data-product-code');
                
                const inputProductName = document.getElementById('rfq-product-name');
                const inputProductCode = document.getElementById('rfq-product-code');
                
                if (inputProductName && productName) inputProductName.value = productName;
                if (inputProductCode && productCode) inputProductCode.value = productCode;

                rfqModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
        });

        closeRfqBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                rfqModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            });
        });

        rfqModal.addEventListener('click', (e) => {
            if (e.target === rfqModal) {
                rfqModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        });
    }

    // 5. Auto Dismiss Alerts
    const alertDismissBtns = document.querySelectorAll('.dismiss-alert');
    alertDismissBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const parentAlert = btn.closest('.alert-box');
            if (parentAlert) {
                parentAlert.remove();
            }
        });
    });
});
