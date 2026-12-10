<!DOCTYPE html>
<!-- visitor messages and quote requests start here -->
<html lang="en" data-theme="light"> 
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CSSP Garments Trading</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <script src="js files/site_state.js"></script>
        <link rel="icon" type="image/x-icon" href="./assets/logo.png">
        <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

       <link rel="stylesheet" href="./css files/style.css?v=11">
       <link rel="stylesheet" href="./css files/checkout-modal.css?v=3">
       <link rel="stylesheet" href="./css files/contactus_style.css?v=100">
        
    
        <script src="https://kit.fontawesome.com/493ae0299a.js" crossorigin="anonymous"></script>
    </head>

    <body class="contacts-page">
        <div class="prog" id="prog"></div>
        <nav class="nav" id="nav" aria-label="Main">
            <a class="brand" href="./index.php#top" aria-label="CSSP home"><img src="./assets/logo.png" alt="">CSSP</a>
            <ul class="menu" id="menu">
                <li class="dd">
                    <button class="ddb" aria-expanded="false">Products <i class="fa-solid fa-chevron-down"></i></button>
                    <div class="panel mega">
                        <div class="col">
                            <h4>Uniforms</h4>
                            <div class="mega-feature-card">
                                <img src="./assets/UNIFORM_MEGA MENU.png" />
                            </div>
                            <!-- <div class="thumb"><i class="fa-solid fa-user-tie"></i></div> -->
                            <p>Maritime &amp; Culinary Uniforms</p>
                            <a class="pill" href="./products.php#uniforms">Gear Up</a>
                        </div>
                        <div class="col">
                            <h4>Safety Footwear</h4>
                            <div class="mega-feature-card">
                                <img src="./assets/SAFETYFOOTWEAR_MEGA MENU.png" />
                            </div>
                            <!-- <div class="thumb"><i class="fa-solid fa-shoe-prints"></i></div> -->
                            <p>Steel-toe Safety Shoe</p>
                            <a class="pill" href="./products.php#safety-footwears">Secure Step</a>
                        </div>
                    </div>
                </li>
                <li class="dd">
                    <button class="ddb" aria-expanded="false">About Us <i class="fa-solid fa-chevron-down"></i></button>
                    <div class="panel cols">
                        <div class="col">
                            <h4>Company</h4>
                            <a href="./aboutus.php#overview"><i class="fa-solid fa-anchor"></i>Our Story</a>
                            <a href="./aboutus.php#owner"><i class="fa-solid fa-people-group"></i>Our Craft</a>
                            <a href="./aboutus.php#locations"><i class="fa-solid fa-house"></i>Location</a>
                        </div>
                        <div class="col">
                            <h4>Support</h4>
                            <a href="./index.php#support"><i class="fa-solid fa-circle-question"></i>FAQ</a>
                            <a href="./contactus.php#cu-section"><i class="fa-solid fa-envelope"></i>Contact Us</a>
                        </div>
                    </div>
                </li>
                <li class="only-m"><a class="ddb" data-account-link href="./account.php"><span><i class="fa-solid fa-circle-user"></i>&nbsp; Account</span></a></li>
                <li class="only-m"><button class="ddb" data-open="search"><span><i class="fa-solid fa-magnifying-glass"></i>&nbsp; Search</span></button></li>
            </ul>
            <div class="ctl">
                <div class="dd">
                    <button class="cur" aria-expanded="false" aria-label="Currency">
                        <i class="fa-solid fa-coins"></i><span id="curCode">PHP</span><i class="fa-solid fa-chevron-down"></i>
                    </button>
                
                    <div class="panel curp">
                        <button data-cur="PHP">₱ PHP</button>
                        <button data-cur="USD">$ USD</button>
                        <button data-cur="EUR">€ EUR</button>
                    </div>
                </div>
                <button class="ib" id="cartBtn" aria-label="Open cart"><i class="fa-solid fa-cart-shopping"></i><span class="badge-c" id="cartCount">0</span></button>
                <button class="ib" id="searchBtn" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                <a class="ib" id="acct" data-account-link href="./account.php" aria-label="Account"><i class="fa-solid fa-circle-user"></i></a>
                <button class="ib" id="tg" aria-label="Toggle theme"><i class="fa-solid fa-moon"></i></button>
                <button class="pill" data-open="quote">Get a Quote</button>
                <button class="ib burger" id="burger" aria-label="Menu" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
            </div>
        </nav>

        <section class="cu-section" id="contact" aria-labelledby="contact-heading">
            <div class="cu-wrap">
                <div class="cu-head">
                    <div class="lbl">[ CONTACT US ]</div>
                    <h2 id="contact-heading">Let’s outfit your crew!</h2>
                    <p class="cu-lead">
                        Need maritime uniforms, culinary workwear, safety footwear, or bulk order details? Send us a message or reach out directly to our Antipolo team.
                    </p>
                </div>

                <div class="cu-grid">
                    <!-- LEFT: CONTACT INFO & HOURS -->
                    <aside class="cu-info-panel" aria-label="Direct contact information">
                        <span class="cu-pill">DIRECT CHANNELS</span>
                        <h3 class="cu-info-title">Talk to CSSP Garments Trading</h3>
                        <p class="cu-info-copy">
                            Please feel free to reach out through the form or our contact details below for sizing, stock, and order inquiries.
                        </p>

                        <ul class="cu-info-list">
                        <li>
                            <span class="cu-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                            <div>
                                <strong>Workshop &amp; Base</strong>
                                <span> Summerville Road, Brgy. Dela Paz, Antipolo, Rizal, Philippines</span>
                            </div>
                        </li>

                        <li>
                            <span class="cu-icon" aria-hidden="true"><i class="fa-solid fa-phone-volume"></i></span>
                            <div>
                                <strong>Telephone</strong>
                                <a href="tel:0285598176">8559-8176</a>
                            </div>
                        </li>

                        <li>
                            <span class="cu-icon" aria-hidden="true"><i class="fa-solid fa-mobile-screen-button"></i></span>
                            <div>
                                <strong>Phone</strong>
                                <a href="tel:+639226537181">0922-653-7181</a>
                            </div>
                        </li>

                        <li>
                            <span class="cu-icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
                            <div>
                                <strong>Email</strong>
                                <a href="mailto:csspgarments@gmail.com">csspgarments@gmail.com</a>
                            </div>
                        </li>

                        <li>
                            <span class="cu-icon" aria-hidden="true"><i class="fa-solid fa-clock"></i></span>
                            <div>
                                <strong>Operating Hours</strong>
                                <div class="cu-hours-stack">
                                    <span>Mon–Fri: 7AM – 7PM</span>
                                    <span>Saturday: 7AM – 12PM</span>
                                    <span>Sunday: Closed</span>
                                </div>
                            </div>
                        </li>
                        </ul>
                    </aside>

                    <!-- RIGHT: INQUIRY FORM -->
                    <form class="cu-form-card" id="contactForm" novalidate>
                        <div class="cu-form-intro">
                            <h3 class="cu-form-title">Send an Inquiry</h3>
                            <p class="cu-form-note">
                                Have questions or custom requests? Send us a message and we'll get back to you soon.
                            </p>
                        </div>

                        <div class="cu-form-row">
                            <div class="cu-field">
                                <label for="cuName">Your Full Name</label>
                                <input id="cuName" name="name" type="text" placeholder="Your name" required>
                                <span class="err" id="cuNameErr" aria-live="polite"></span>
                            </div>

                            <div class="cu-field">
                                <label for="cuEmail">Your Email Address</label>
                                <input id="cuEmail" name="email" type="email" placeholder="you@example.com" required>
                                <span class="err" id="cuEmailErr" aria-live="polite"></span>
                            </div>
                        </div>

                        <div class="cu-form-row">
                            <div class="cu-field">
                                <label for="cuPhone">Your Phone</label>
                                <input id="cuPhone" name="phone" type="tel" inputmode="numeric" maxlength="11" placeholder="Up to 11 numbers" required>
                                <span class="err" id="cuPhoneErr" aria-live="polite"></span>
                            </div>

                            <div class="cu-field">
                                <label for="cuSubject">Subject</label>
                                <input id="cuSubject" name="subject" type="text" placeholder="What is your message about?" required>
                                <span class="err" id="cuSubjectErr" aria-live="polite"></span>
                            </div>
                        </div>

                        <div class="cu-field cu-field-msg">
                            <label for="cuMessage">Your Message</label>
                            <textarea
                                id="cuMessage"
                                name="message"
                                placeholder="Share item names, estimated quantity, target schedule, or delivery location..."
                                required
                            ></textarea>
                            <span class="err" id="cuMessageErr" aria-live="polite"></span>
                        </div>

                        <div class="cu-actions">
                            <button type="submit" class="pill" id="cuSubmitBtn">
                                <span>Send Message</span>
                                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            </button>
                            <span class="cu-status" id="cuStatus" role="status" aria-live="polite"></span>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- ===== FOOTER ===== -->
        <footer id="site-footer">
            <div class="wave" aria-hidden="true">
                <svg class="wv wv1" viewBox="0 0 2400 120" preserveAspectRatio="none">
                    <path d="M0,70 Q300,10 600,70 T1200,70 T1800,70 T2400,70 V120 H0 Z" />
                </svg>
                <svg class="wv wv2" viewBox="0 0 2400 120" preserveAspectRatio="none">
                    <path d="M0,66 Q150,14 300,66 T600,66 T900,66 T1200,66 T1500,66 T1800,66 T2100,66 T2400,66 V120 H0 Z" />
                </svg>
                <svg class="wv wv3" viewBox="0 0 2400 120" preserveAspectRatio="none">
                    <path
                        d="M0,88 Q100,48 200,88 T400,88 T600,88 T800,88 T1000,88 T1200,88 T1400,88 T1600,88 T1800,88 T2000,88 T2200,88 T2400,88 V120 H0 Z" />
                </svg>
            </div>
            <div class="fgrid">
                <div class="fbrand"><img src="assets/logo.png" alt="CSSP logo">CSSP</div>
                <div>
                    <h4>Navigation</h4>
                    <a href="./aboutus.php">Story</a>
                    <a href="./aboutus.php#owner">Craft</a>
                    <a href="./products.php">Products</a>
                </div>
                <div>
                    <h4>Contact</h4><a href="tel:+639226537181">+63 922 653 7181</a>
                    <a href="mailto:csspgarments@gmail.com">csspgarments@gmail.com</a>
                    <a href="./contactus.php">Support</a>
                </div>
            </div>
            <div class="legal"><span>© 2026 CSSP Garments Trading</span><span>Privacy · Terms</span></div>
            <div class="ftk" aria-hidden="true">
                <div class="trk">
                    <span>Maritime Coveralls <i class="fa-solid fa-anchor"></i></span>
                    <span>Chef Uniforms <i class="fa-solid fa-anchor"></i></span>
                    <span>Steel-toe Shoes <i class="fa-solid fa-anchor"></i></span>
                    <span>Safety Helmets <i class="fa-solid fa-anchor"></i></span>
                    <span>Life Jackets <i class="fa-solid fa-anchor"></i></span>
                    <span>Winter Jackets <i class="fa-solid fa-anchor"></i></span>
                    <span>Work Gloves <i class="fa-solid fa-anchor"></i></span>
                    <span>Maritime Coveralls <i class="fa-solid fa-anchor"></i></span>
                    <span>Chef Uniforms <i class="fa-solid fa-anchor"></i></span>
                    <span>Steel-toe Shoes <i class="fa-solid fa-anchor"></i></span>
                    <span>Safety Helmets <i class="fa-solid fa-anchor"></i></span>
                    <span>Life Jackets <i class="fa-solid fa-anchor"></i></span>
                    <span>Winter Jackets <i class="fa-solid fa-anchor"></i></span>
                    <span>Work Gloves <i class="fa-solid fa-anchor"></i></span>
                </div>
            </div>
        </footer>

        <div class="fabs">
            <button class="fb" id="toTop" aria-label="Back to top"><i class="fa-solid fa-chevron-up"></i></button>
            <div class="fm" id="fm">
                <div class="fm-list">
                    <button class="fb" data-info="call" aria-label="Call us" style="--k:2">
                        <i class="fa-solid fa-phone"></i>
                    </button>
                    <button class="fb" data-info="msg" aria-label="Email us" style="--k:1">
                        <i class="fa-solid fa-envelope"></i>
                    </button>
                    <button class="fb" data-info="share" aria-label="Share link" style="--k:0">
                        <i class="fa-solid fa-share-nodes"></i>
                    </button>
                </div>
                <button class="fb main" id="fmMain" aria-expanded="false" aria-label="Contact options">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
        </div>
      
        <div class="finfo" id="finfo" aria-live="polite"><b></b><span></span><a href="#"></a></div>

        <aside class="drawer" id="drawer" aria-label="Cart" aria-hidden="true">
            <div class="drawer-heading">
                <div>
                    <span class="drawer-kicker">YOUR SELECTION</span>
                    <h3>Your cart</h3>
                </div>
                <button class="ib" type="button" data-close aria-label="Close cart">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div id="cartList" aria-live="polite"></div>
            <div class="tot"><span>Selected total</span><span id="cartTot"></span></div>
            <p class="cart-rate-note">Currency conversions are indicative; CSSP will confirm final pricing and delivery costs.</p>
            <button class="pill" type="button" data-checkout>Proceed to checkout</button>
            <button class="pill o" type="button" data-open="quote">Request a Quote</button>
            <button class="pill o" type="button" data-cart-clear>Clear cart</button>
        </aside>

        <div class="ov" id="quote">
            <form class="box" novalidate>
                <button type="button" class="ib x" data-close aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <h3>Request a quote</h3>
                <label>Name</label><input name="name" required>
                <div class="err"></div><label>Email</label><input name="email" type="email" required>
                <div class="err"></div>

                <label>Product type</label>
                <select name="type">
                    <option>Coveralls &amp; uniforms</option>
                    <option>Chef &amp; kitchen</option>
                    <option>Jackets &amp; rainwear</option>
                    <option>Safety footwear</option>
                    <option>PPE</option>
                    <option>Seafarer essentials</option>
                </select>
                <label>Quantity</label><input name="qty" type="number" min="1" required>
                <div class="err"></div><label>Message</label><textarea name="msg" rows="3"></textarea><button class="pill">Send request</button>
            </form>
        </div>

        <div class="ov" id="account">
            <form class="box" id="accountForm" novalidate>
                <button type="button" class="ib x" data-close aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <h3>CSSP account</h3>
                <p class="account-message" id="accountMessage" aria-live="polite"></p>
                <div id="accountFields">
                    <div class="tabs">
                        <button type="button" class="on" data-tab="in">Log in</button>
                        <button type="button" data-tab="up">Create account</button>
                    </div>
                    <div id="nameRow" hidden><label>Full name</label><input name="full_name" autocomplete="name">
                        <div class="err"></div>
                    </div>
                    <label>Email</label><input name="email" type="email" autocomplete="email" required>
                    <div class="err"></div>
                    <label>Password</label><input name="password" type="password" minlength="8" autocomplete="current-password" required>
                    <div class="err"></div>
                    <button class="pill" id="acctGo">Log in</button>
                </div>
                <div class="account-session" id="accountSession" hidden>
                    <b id="accountUserName"></b>
                    <span id="accountUserEmail"></span>
                    <a class="pill o" id="adminDashboard" href="./dashboard.php" hidden>Open admin dashboard</a>
                    <button class="pill o" id="logoutBtn" type="button">Sign out</button>
                </div>
            </form>
        </div>
      
        <div class="ov sov" id="search">
            <div class="box">
                <button type="button" class="ib x" data-close aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>

                <h3>Search products</h3>
                <input id="q" placeholder="Coverall, boots, helmet..." autocomplete="off">
                <div class="sr" id="sr"></div>
            </div>
        </div>

        <div class="ov" id="productOptions">
            <form class="box product-detail-dialog" id="productOptionsForm" novalidate>
                <button type="button" class="ib x" data-close aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <div class="product-detail-layout">
                    <div class="product-gallery">
                        <div class="product-gallery-stage">
                            <img id="productDetailImage" alt="">
                            <span class="product-gallery-fallback" id="productGalleryFallback" hidden>
                                <i class="fa-solid fa-shirt" aria-hidden="true"></i>
                            </span>
                            <button class="gallery-arrow previous" type="button" data-gallery-step="-1" aria-label="Previous product view">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <button class="gallery-arrow next" type="button" data-gallery-step="1" aria-label="Next product view">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                        <span class="gallery-caption" id="galleryCaption">Front view</span>
                    </div>
                    <div class="product-detail-content">
                        <span class="drawer-kicker" id="productDetailCategory"></span>
                        <h3 id="productOptionsName">Product name</h3>
                        <strong class="product-detail-price" id="productDetailPrice"></strong>
                        <p class="product-detail-stock"><i class="fa-solid fa-circle-check"></i> Stock availability is confirmed when your order is submitted.</p>

                        <div class="detail-block">
                            <h4>Materials</h4>
                            <div class="material-chips" id="productMaterials"></div>
                        </div>

                        <div class="detail-block">
                            <div class="size-heading">
                                <h4>Choose a size</h4>
                                <span id="selectedSizeLabel">Select one to continue</span>
                            </div>
                            <div class="size-choice-list" id="productSizeChoices" role="group" aria-label="Available sizes"></div>
                            <div class="size-reference">
                                <h4>Size reference</h4>
                                <div class="size-reference-table-wrap">
                                    <table class="size-reference-table">
                                        <thead id="sizeReferenceHead"></thead>
                                        <tbody id="sizeReferenceBody"></tbody>
                                    </table>
                                </div>
                                <p class="size-reference-note" id="uniformSizeNote" hidden>All garment measurements are in centimeters. If you are between sizes, contact CSSP before ordering.</p>
                            </div>
                        </div>

                        <div class="product-order-row">
                            <label for="productQuantity">Quantity</label>
                            <input id="productQuantity" name="quantity" type="number" min="1" max="999" step="1" value="1" required>
                            <button class="pill" type="submit"><i class="fa-solid fa-cart-plus"></i> Add to cart</button>
                        </div>
                        <div class="err" id="productOptionsError" aria-live="polite"></div>
                    </div>
                </div>
            </form>
        </div>

        <div class="ov" id="checkout">
            <form class="box checkout-form" id="checkoutForm" novalidate>
                <button type="button" class="ib x" data-close aria-label="Close checkout">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <span class="drawer-kicker">SECURE CHECKOUT</span>
                <h3>Delivery details</h3>
                <p class="checkout-account" id="checkoutAccount"></p>
                <label for="checkoutPhone">Phone number</label>
                <input id="checkoutPhone" name="phone" type="tel" autocomplete="tel" required>
                <div class="err"></div>
                <label for="checkoutAddress">Street address</label>
                <textarea id="checkoutAddress" name="address" rows="3" autocomplete="street-address" required></textarea>
                <div class="err"></div>
                <div class="checkout-location-row">
                    <div>
                        <label for="checkoutCity">City / municipality</label>
                        <input id="checkoutCity" name="city" autocomplete="address-level2" required>
                        <div class="err"></div>
                    </div>
                    <div>
                        <label for="checkoutPostal">Postal code</label>
                        <input id="checkoutPostal" name="postal_code" autocomplete="postal-code" required>
                        <div class="err"></div>
                    </div>
                </div>
                <label for="checkoutNotes">Order notes <span>(optional)</span></label>
                <textarea id="checkoutNotes" name="notes" rows="2"></textarea>
                <div class="checkout-summary">
                    <span>Items subtotal</span><strong id="checkoutSubtotal"></strong>
                    <small>Delivery cost will be confirmed by CSSP before fulfillment.</small>
                </div>
                <div class="err checkout-error" id="checkoutError" aria-live="polite"></div>
                <button class="pill" type="submit"><i class="fa-solid fa-lock"></i> Place order</button>
            </form>
        </div>

        <div id="toastContainer"></div>

        <script src="./js files/input-guards.js?v=3"></script>
        <script src="./js files/script.js?v=12"></script>
        <script src="./js files/aboutus_script.js"></script>
        <script src="./js files/contactus_script.js"></script>
        <script src="./js files/shop-core.js"></script>
        <script src="./js files/cart-extras.js?v=5"></script>
        <script src="./js files/receipt.js"></script>
        <script src="./js files/checkout-modal.js?v=4"></script>
    </body>
</html>
