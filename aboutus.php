<!DOCTYPE html>
<!-- company story page with shared store actions -->
<html lang="en" data-theme="light"> 
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        
        <title>CSSP Garments Trading</title>
        <link rel="icon" href="./assets/logo.png" />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <script src="./js files/site_state.js"></script>
        <link rel="icon" type="image/x-icon" href="./assets/logo.png">
        <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

        <link rel="stylesheet" href="./css files/style.css?v=11">
        <link rel="stylesheet" href="./css files/about_style.css">
        <link rel="stylesheet" href="./css files/checkout-modal.css?v=4">

        <!-- ===== FontAwesome for icons ===== -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    
        <script src="https://kit.fontawesome.com/493ae0299a.js" crossorigin="anonymous"></script>
    </head>

    <body class="about-page">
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
                            <a href="./contactus.php"><i class="fa-solid fa-envelope"></i>Contact Us</a>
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

        <header class="ab-hero" id="top">
            <div class="ab-hero-bg" aria-hidden="true">
            <img class="slot" src="./assets/AboutUs/about-hero.JPG" alt="" data-slot="hero-photo-1">
            </div>
            <div class="ab-hero-copy">
            <div class="lbl ab-hero-kicker">[ Maritime Grade Equipment ]</div>
            <h1>
                Designed in <span class="ab-ph-font">Philippines</span>
                <span class="ab-hero-since">Since 2024.</span>
            </h1>
            <p class="ab-lead">
                We've been in the business for 3 years. We specialized in tailoring premium quality of seaman clothing in the Philippines. Since 2024, we have continuously improved our craft to ensure every piece we create provides comfort, reliability, and well-made garments trusted by the seafarers.
            </p>
            </div>
        </header>

        
        <div class="wave ab-hero-wave" aria-hidden="true">
            <svg viewBox="0 0 1200 60" preserveAspectRatio="none">
                <path d="M0 30 Q150 0 300 30 T600 30 T900 30 T1200 30 V60 H0Z" fill="currentColor"/>
            </svg>
        </div>

        <!-- COMPANY OVERVIEW -->
        <section id="overview">
            <div class="ab-two-col">
                <div>
                    <div class="lbl">[ Company Overview ]</div>
                    <h2>Who we are and how we started?</h2>
                </div>
                <div class="ab-copy">
                    <p>
                        <b>CSSP Garments Trading</b> is a Philippine-based garments and workwear trading enterprise rooted in
                        <b>Antipolo, Rizal</b>, operating since <b>2024</b> with a clear commitment to supplying
                        dependable, well-constructed uniforms, work garments, and safety equipment built for everyday operational
                        demands.
                    </p><br>
                    <p>
                        What began as hands-on garment production and direct, personal coordination with local clients steadily grew
                        into a dedicated supplier for maritime crews, culinary and hospitality teams, industrial workplaces, schools,
                        and organizations that require consistent bulk orders without sacrificing fabric durability, clean stitching, or
                        agreed delivery schedules.
                    </p><br>
                    <p>
                        We understand that reliable workwear directly supports comfort, confidence, and safety on the job, whether a
                        crew member is working long shifts onboard a vessel, inside a busy commercial kitchen, or on an active field
                        and warehouse floor. Because of this, we pay close attention to material selection, practical cuts, and
                        consistent sizing across batches.
                    </p><br>
                    <p>
                        Every batch that leaves our workshop goes through careful fabric, sizing, and seam inspections before
                        release, so whether a client is placing an initial team order, requesting samples, or scheduling repeat
                        restocks, every piece arrives ready for dependable daily wear from day one.
                    </p>
                </div>
            </div>
        </section>

        <!-- SHOWCASE -->
        <section class="ab-showcase" id="manifesto">
            <div class="ab-showcase-slides" aria-hidden="true">
                <img class="slot active" src="./assets/AboutUs/craft.JPG" alt="" data-slot="showcase-slide-1">
                <img class="slot" src="./assets/AboutUs/safe.JPG" alt="" data-slot="showcase-slide-2">
                <img class="slot" src="./assets/AboutUs/standard.JPG" alt="" data-slot="showcase-slide-3">
                <img class="slot" src="./assets/AboutUs/pure.JPG" alt="" data-slot="showcase-slide-4">
            </div>

            <div class="ab-showcase-copy">
                <h2 class="ab-stack-words" aria-label="Craft. Safe. Standard. Pure.">
                    <span>CRAFT.</span>
                    <span>SAFE.</span>
                    <span>STANDARD.</span>
                    <span>PURE.</span>
                </h2>
            </div>
        </section>

        <!-- OWNERS AND MAKERS -->
        <section class="ab-people-section" id="owner">
            <div class="ab-ppl-aes-head">
                <div class="lbl">[ THE PEOPLE BEHIND IT ]</div>
                <h2 class="ab-people-title ab-section-question">Who makes every piece?</h2>
            </div>

            <!-- BLOCK 1: OWNERS -->
            <div class="ab-ppl-aes-grid is-owner">
                <div class="ab-ppl-aes-visual">
                    <img src="./assets/AboutUs/owners.jpg" alt="Mr. and Mrs. Pacleb of CSSP Garments Trading">
                </div>

                <section class="ab-ppl-aes-panel" aria-label="Owners Story">
                    <span class="ab-ppl-aes-pill">OWNERS AND FOUNDERS</span>
                    <h3 class="ab-ppl-aes-title">Mr. and Mrs. Pacleb</h3>
                    <p class="ab-ppl-aes-text">
                        At the heart of CSSP Garments Trading are Mr. and Mrs. Pacleb. They are hands-on leaders who built the business from practical experience, patience, and a steady commitment to quality. Rather than treating workwear as an afterthought or taking shortcuts when schedules get tight, they stay closely involved in every stage of the operation. From choosing fabrics that can handle real working conditions to refining fit and keeping timelines dependable.
                    </p>
                    <p class="ab-ppl-aes-text">
                        For them, every order represents trust placed in CSSP Garments Trading by teams and crews who rely on their gear day after day. Their leadership sets a grounded tone across the floor: build things properly the first time, stand behind every specification, and treat every client’s requirement with seriousness and care.
                    </p>
                </section>
            </div>

            <!-- BLOCK 2: MAKERS -->
            <div class="ab-ppl-aes-grid is-makers" id="makers">
                <section class="ab-ppl-aes-panel is-accent" aria-label="Makers Story">
                    <span class="ab-ppl-aes-pill">THE MAKERS</span>
                    <h3 class="ab-ppl-aes-title">Hands Behind Every Piece</h3>
                    <p class="ab-ppl-aes-text">
                        Alongside them is a dedicated team of makers who turn raw materials into finished workwear built for daily performance. From laying out and cutting patterns with care to guiding heavy and light fabrics cleanly through every seam, their work relies on steady focus, practiced skill, and quiet coordination from start to finish.
                    </p>
                    <p class="ab-ppl-aes-text">
                        Before a single piece leaves for delivery, every stitch, measurement, and finish is checked so crews receive uniforms and gear that hold up when put to work. It is a shared craft shaped by consistency, pride in honest labor, and the collective effort of people who care about what they make long after the machine stops.
                    </p>
                </section>

                <div class="ab-ppl-aes-reel" data-makers-slideshow aria-label="Makers photo slideshow">
                    <div class="ab-ppl-aes-slides">
                        <figure class="ab-ppl-aes-slide is-active" data-aes-caption="Pattern cutting and fabric layout">
                            <img src="./assets/AboutUs/makers-pattern-cutting.JPG" alt="Pattern cutting and fabric layout by the makers team">
                        </figure>
                        <figure class="ab-ppl-aes-slide" data-aes-caption="Sewing work in progress">
                            <img src="./assets/AboutUs/makers-sewing.JPG" alt="Sewing work in progress at CSSP Garments Trading">
                        </figure>
                        <figure class="ab-ppl-aes-slide" data-aes-caption="Makers team working together">
                            <img src="./assets/AboutUs/makers-teamwork.JPG" alt="Makers team working together on garments">
                        </figure>
                        <figure class="ab-ppl-aes-slide" data-aes-caption="Stitching and seam finishing">
                            <img src="./assets/AboutUs/makers-stitching.JPG" alt="Stitching and seam finishing by the makers team">
                        </figure>
                    </div>

                    <div class="ab-ppl-aes-controls">
                        <span class="ab-ppl-aes-cap" data-aes-label>Pattern cutting and fabric layout</span>
                        <div class="ab-ppl-aes-actions">
                            <div class="ab-ppl-aes-dots" role="tablist" aria-label="Slide indicators">
                                <button type="button" class="ab-ppl-aes-dot is-active" data-aes-dot="0" aria-label="Slide 1"></button>
                                <button type="button" class="ab-ppl-aes-dot" data-aes-dot="1" aria-label="Slide 2"></button>
                                <button type="button" class="ab-ppl-aes-dot" data-aes-dot="2" aria-label="Slide 3"></button>
                                <button type="button" class="ab-ppl-aes-dot" data-aes-dot="3" aria-label="Slide 4"></button>
                            </div>
                            <div class="ab-ppl-aes-arrows">
                                <button type="button" class="ab-ppl-aes-btn" data-aes-prev aria-label="Previous photo">&larr;</button>
                                <button type="button" class="ab-ppl-aes-btn" data-aes-next aria-label="Next photo">&rarr;</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- MISSION AND VISION -->
        <section class="ab-mv-section" id="mission-vision">
            <div class="ab-mv-wrap">
                <div class="ab-mv-sticky">
                    <div class="lbl">[ PURPOSE AND DIRECTION ]</div>
                    <h2 class="ab-people-title ab-section-question">What drives every stitch?</h2>
                    <p class="ab-mv-note">
                        Every uniform and safety piece we produce starts with a clear standard, built for durability on the floor and trust in the field.
                    </p>
                </div>

                <div class="ab-mv-stack">
                    <article class="ab-mv-panel is-solid" data-wm="MISSION">
                        <div class="ab-mv-kicker">OUR MISSION</div>
                        <h3 class="ab-mv-heading">Dependable gear built for real working conditions</h3>
                        <p class="ab-mv-copy">
                            To provide maritime crews, culinary teams, and industrial workplaces with durable, well-fitted uniforms and protective equipment, backed by careful quality checks, clear communication, and reliable fulfillment from Antipolo to key ports and hubs.
                        </p>
                    </article>

                    <article class="ab-mv-panel is-outline" data-wm="VISION">
                        <div class="ab-mv-kicker">OUR VISION</div>
                        <h3 class="ab-mv-heading">A trusted partner for safety and readiness across industries</h3>
                        <p class="ab-mv-copy">
                            To be recognized as a dependable garments and PPE partner across the Philippines, known for consistent craftsmanship, practical innovation, and long-term relationships built on honesty, precision, and everyday readiness.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <!-- WHERE DO WE OPERATE -->
        <section class="ab-loc-section" id="locations">
            <div class="ab-loc-grn-stage">
                <div class="ab-loc-grn-head">
                    <div class="lbl">[ LOCATIONS AND REACH ]</div>
                    <h2 class="ab-loc-title ab-section-question">Where do we operate?</h2>
                </div>

                <div class="ab-loc-grn-grid">
                    <!-- LEFT: EMBEDDED MAP -->
                    <div class="ab-loc-grn-mapwrap">
                        <iframe
                            class="ab-loc-grn-map"
                            src="https://www.google.com/maps?q=34+Summerville+Road,+Antipolo,+Rizal,+Philippines&output=embed"
                            title="CSSP Garments Trading Location Map at 34 Summerville Road, Antipolo, Rizal"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen>
                        </iframe>
                    </div>

                    <!-- RIGHT: TWO DIVIDED LOCATION ENTRIES (LONGER DESCRIPTIONS, NO SUB-BOXES) -->
                    <div class="ab-loc-grn-zones">
                        <div class="ab-loc-grn-entry">
                            <span class="ab-loc-grn-tag">PRIMARY BASE</span>
                            <h3 class="ab-loc-grn-place">Summerville Road, Brgy. Dela Paz Antipolo, Rizal</h3>
                            <p class="ab-loc-grn-desc">
                            Our home base in Antipolo is where day-to-day operations stay closely connected, from order planning and fabric selection to specification checks, garment inspections, and organized batch coordination. Keeping these steps grounded at one location helps our team catch details early, maintain steady quality across every run, and keep communication clear from initial inquiry to final turnover.
                            </p>
                        </div>

                        <div class="ab-loc-grn-entry">
                            <span class="ab-loc-grn-tag">DOMESTIC &amp; INTERNATIONAL REACH</span>
                            <h3 class="ab-loc-grn-place">Metro Manila, Maritime Hubs &amp; International</h3>
                            <p class="ab-loc-grn-desc">
                            Beyond Antipolo and Metro Manila, CSSP Garments Trading serves local and overseas clients with a wide reach across the seafarer and maritime industry. We support structured scheduling, coordinated dispatch, and reliable shipping arrangements so crews, workplaces, and partners, whether nearby or abroad, receive uniforms and gear built for real working conditions.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        <!-- CLOSING QUOTE -->
        <section class="ab-q-tone" id="closing" aria-label="Closing Quote">
            <p class="lbl">[ FROM THREAD TO DUTY ]</p>
            <blockquote class="ab-qt-text">
                “Every seam holds a promise. <span>Cut for movement</span>, <span>stitched for pride</span>, and worn where hard work happens.”
            </blockquote>
            <p class="ab-qt-sub">WHEREVER THE JOB TAKES YOU, WE'LL OUTFIT YOU THERE.</p>
            <div class="ab-qt-links">
                <a href="products.php" class="pill">
                <span>Explore the Collection</span>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <a href="contactus.php" class="pill o">
                <span>Custom, Bulk Orders &amp; Inquiries</span>
                </a>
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
            <button class="pill" type="button" data-proceed-checkout>Proceed to checkout</button>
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
                <div class="err"></div><label>Message</label><textarea name="msg" rows="3" maxlength="3000" required></textarea><button class="pill">Send request</button>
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
                        <button type="button" class="up" data-tab="up">Create account</button>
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
                <input id="q" placeholder="Coveralls, chef wear, jackets, safety shoes..." autocomplete="off">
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
        <script src="./js files/shop-core.js"></script>
        <script src="./js files/cart-extras.js?v=5"></script>
        <script src="./js files/receipt.js"></script>
        <script src="./js files/checkout-modal.js?v=5"></script>

        
    </body>
</html>
